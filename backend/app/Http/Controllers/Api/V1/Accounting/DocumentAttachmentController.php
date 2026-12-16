<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessDocumentAttachment;
use App\Models\BusinessCheque;
use App\Models\InventoryDocument;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\TreasuryDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentAttachmentController extends Controller
{
    private const DOCUMENT_TYPES = ['journal_entry', 'sales_invoice', 'purchase_invoice', 'treasury_document', 'inventory_document', 'business_cheque'];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'in:'.implode(',', self::DOCUMENT_TYPES)],
            'document_id' => ['required', 'integer', 'min:1'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $this->assertDocumentExists($businessId, $validated['document_type'], (int) $validated['document_id']);

        $attachments = BusinessDocumentAttachment::query()
            ->where('business_id', $businessId)
            ->where('document_type', $validated['document_type'])
            ->where('document_id', $validated['document_id'])
            ->with('uploadedBy:id,full_name')
            ->orderBy('created_at')
            ->get(['id', 'business_id', 'document_type', 'document_id', 'original_name', 'mime_type', 'size_bytes', 'description', 'uploaded_by_customer_id', 'created_at'])
            ->map(fn (BusinessDocumentAttachment $attachment): array => [
                'id' => $attachment->id,
                'document_type' => $attachment->document_type,
                'document_id' => $attachment->document_id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size_bytes' => $attachment->size_bytes,
                'description' => $attachment->description,
                'uploaded_by' => $attachment->uploadedBy?->full_name,
                'created_at' => $attachment->created_at,
            ]);

        return response()->json(['data' => $attachments]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'in:'.implode(',', self::DOCUMENT_TYPES)],
            'document_id' => ['required', 'integer', 'min:1'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $this->assertDocumentExists($businessId, $validated['document_type'], (int) $validated['document_id']);
        $file = $validated['file'];
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $directory = 'accounting-attachments/'.$businessId.'/'.$validated['document_type'].'/'.$validated['document_id'];
        $storedName = Str::uuid()->toString().'.'.$extension;
        $disk = Storage::disk('local');
        $path = $disk->putFileAs($directory, $file, $storedName);

        if (! $path) {
            return response()->json(['error' => ['code' => 'ATTACHMENT_STORAGE_FAILED', 'message' => 'ذخیره فایل پیوست انجام نشد.']], 500);
        }

        try {
            $attachment = BusinessDocumentAttachment::create([
                'business_id' => $businessId,
                'document_type' => $validated['document_type'],
                'document_id' => (int) $validated['document_id'],
                'disk' => 'local',
                'file_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $file->getSize(),
                'description' => $validated['description'] ?? null,
                'uploaded_by_customer_id' => $request->user()->id,
            ]);
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        return response()->json(['data' => $attachment->only(['id', 'document_type', 'document_id', 'original_name', 'mime_type', 'size_bytes', 'description', 'created_at'])], 201);
    }

    public function download(Request $request, int $attachment): StreamedResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = BusinessDocumentAttachment::query()->where('business_id', $businessId)->findOrFail($attachment);
        $disk = Storage::disk($record->disk);
        abort_unless($disk->exists($record->file_path), 404);

        return $disk->download($record->file_path, $record->original_name, [
            'Content-Type' => $record->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, int $attachment): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = BusinessDocumentAttachment::query()->where('business_id', $businessId)->findOrFail($attachment);
        $membership = DB::table('business_memberships')->where('business_id', $businessId)
            ->where('customer_id', $request->user()->id)->where('status', 'active')->first();
        if (! $membership || (! in_array($membership->role, ['owner', 'admin'], true) && (int) $record->uploaded_by_customer_id !== (int) $request->user()->id)) {
            abort(403, 'اجازه حذف این پیوست را ندارید.');
        }

        Storage::disk($record->disk)->delete($record->file_path);
        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function assertDocumentExists(int $businessId, string $type, int $id): void
    {
        $exists = match ($type) {
            'journal_entry' => JournalEntry::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            'sales_invoice' => SalesInvoice::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            'purchase_invoice' => PurchaseInvoice::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            'treasury_document' => TreasuryDocument::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            'inventory_document' => InventoryDocument::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            'business_cheque' => BusinessCheque::query()->where('business_id', $businessId)->whereKey($id)->exists(),
            default => false,
        };
        abort_unless($exists, 404);
    }
}
