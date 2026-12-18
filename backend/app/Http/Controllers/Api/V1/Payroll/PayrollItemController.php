<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollItemFormulaVersion;
use App\Services\Payroll\PayrollFormulaEvaluator;
use InvalidArgumentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PayrollItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollItem::query()->where('business_id', $businessId)->orderBy('sort_order')->orderBy('item_code');
        if ($request->filled('type')) $query->where('item_type', $request->query('type'));
        if ($request->has('active')) $query->where('is_active', filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN));
        if ($request->filled('q')) $query->where(fn ($q) => $q->where('title', 'like', '%'.$request->query('q').'%')->orWhere('item_code', 'like', '%'.$request->query('q').'%'));
        return response()->json(['data' => $query->paginate(min(100, max(1, $request->integer('per_page', 50))))]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:160', Rule::unique('payroll_items', 'title')->where('business_id', $businessId)],
            'item_type' => ['required', Rule::in(['earning', 'deduction', 'employer_contribution'])],
            'calculation_method' => ['required', Rule::in(['manual', 'fixed', 'formula', 'attendance', 'piece_rate', 'commission'])],
            'unit' => ['sometimes', 'string', 'max:24'],
            'is_taxable' => ['sometimes', 'boolean'],
            'is_insurable' => ['sometimes', 'boolean'],
            'is_fixed' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'description' => ['nullable', 'string', 'max:3000'],
            'item_code' => ['prohibited'],
            'business_id' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        $item = DB::transaction(function () use ($businessId, $data): PayrollItem {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $last = PayrollItem::where('business_id', $businessId)->orderByDesc('id')->value('item_code');
            $sequence = $last && preg_match('/^PAY-(\d+)$/', $last, $m) ? (int) $m[1] + 1
                : PayrollItem::where('business_id', $businessId)->count() + 1;
            do {
                $code = 'PAY-'.str_pad((string) $sequence++, 6, '0', STR_PAD_LEFT);
            } while (PayrollItem::where('business_id', $businessId)->where('item_code', $code)->exists());
            return PayrollItem::create([...$data, 'business_id' => $businessId, 'item_code' => $code]);
        });
        return response()->json(['data' => $item], 201);
    }

    public function formulas(Request $request, int $item): JsonResponse
    {
        $record = $this->findItem($request, $item);
        return response()->json(['data' => $record->formulaVersions()->orderByDesc('version')->paginate(50)]);
    }

    public function storeFormula(Request $request, int $item): JsonResponse
    {
        $record = $this->findItem($request, $item);
        $businessId = (int) $record->business_id;
        $validator = Validator::make($request->all(), [
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'expression' => ['required', 'string', 'max:2000'],
            'variables' => ['sometimes', 'array', 'max:50'],
            'variables.*' => ['string', 'max:80'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());

        // Expressions are stored as a versioned DSL definition only. They are never evaluated as PHP or passed to eval().
        $expression = trim((string) $request->input('expression'));
        if ($expression === '' || preg_match('/[;{}<>]|\b(eval|exec|system|shell_exec|php)\b/i', $expression)) {
            return $this->invalid(['expression' => ['فرمول شامل عبارت یا نویسه غیرمجاز است.']]);
        }
        $formula = DB::transaction(function () use ($record, $businessId, $validator, $request, $expression): PayrollItemFormulaVersion {
            DB::table('payroll_items')->where('id', $record->id)->lockForUpdate()->first();
            $version = (int) PayrollItemFormulaVersion::where('business_id', $businessId)
                ->where('payroll_item_id', $record->id)->max('version') + 1;
            return PayrollItemFormulaVersion::create([
                'business_id' => $businessId,
                'payroll_item_id' => $record->id,
                'version' => $version,
                'effective_from' => $validator->validated()['effective_from'],
                'effective_until' => $validator->validated()['effective_until'] ?? null,
                'expression' => $expression,
                'variables' => $validator->validated()['variables'] ?? [],
                'status' => 'draft',
                'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]);
        });
        return response()->json(['data' => $formula], 201);
    }

    public function previewFormula(Request $request, int $item, int $formula): JsonResponse
    {
        $record = $this->findItem($request, $item);
        $version = $record->formulaVersions()->where('business_id', $record->business_id)->findOrFail($formula);
        $data = $request->validate(['values' => ['required', 'array', 'max:50']]);
        try {
            $result = app(PayrollFormulaEvaluator::class)->evaluate(
                $version->expression,
                $version->variables ?? [],
                $data['values']
            );
        } catch (InvalidArgumentException $exception) {
            return $this->invalid(['values' => [$exception->getMessage()]]);
        }
        return response()->json(['data' => ['formula_id' => $version->id, 'version' => $version->version, 'result' => $result]]);
    }

    public function approveFormula(Request $request, int $item, int $formula): JsonResponse
    {
        $record = $this->findItem($request, $item);
        $version = DB::transaction(function () use ($request, $record, $formula) {
            DB::table('payroll_items')->where('id', $record->id)->lockForUpdate()->first();
            $candidate = PayrollItemFormulaVersion::query()
                ->where('business_id', $record->business_id)
                ->where('payroll_item_id', $record->id)
                ->lockForUpdate()->findOrFail($formula);
            if ($candidate->status !== 'draft') abort(409, 'فقط فرمول پیش‌نویس قابل تأیید است.');
            $overlap = PayrollItemFormulaVersion::query()
                ->where('business_id', $record->business_id)
                ->where('payroll_item_id', $record->id)
                ->where('status', 'approved')
                ->whereDate('effective_from', '<=', $candidate->effective_until ?? '9999-12-31')
                ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $candidate->effective_from))
                ->exists();
            if ($overlap) abort(409, 'بازه اعتبار این فرمول با نسخه تأییدشده دیگری هم‌پوشانی دارد.');
            $sample = array_fill_keys($candidate->variables ?? [], 1);
            try {
                app(PayrollFormulaEvaluator::class)->evaluate($candidate->expression, $candidate->variables ?? [], $sample);
            } catch (InvalidArgumentException $exception) {
                abort(422, $exception->getMessage());
            }
            $candidate->update(['status' => 'approved']);
            return $candidate->fresh();
        });
        return response()->json(['data' => $version]);
    }

    private function findItem(Request $request, int $id): PayrollItem
    {
        return PayrollItem::query()->where('business_id', $request->attributes->get('current_business')->id)->findOrFail($id);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => [
            'code' => 'VALIDATION_ERROR',
            'message' => 'اطلاعات آیتم یا فرمول حقوقی معتبر نیست.',
            'fields' => $fields,
        ]], 422);
    }
}
