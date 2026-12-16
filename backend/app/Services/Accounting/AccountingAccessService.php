<?php

namespace App\Services\Accounting;

use App\Models\BusinessMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingAccessService
{
    private function selectedIds(Request $request, string $resource): ?array
    {
        $membership = $request->attributes->get('accounting_access_membership');
        if (! $membership) {
            $businessId = $request->attributes->get('current_business')?->id;
            $customerId = $request->user()?->getAuthIdentifier();
            $membership = ($businessId && $customerId)
                ? BusinessMembership::query()
                    ->where('business_id', (int) $businessId)
                    ->where('customer_id', (int) $customerId)
                    ->where('status', 'active')
                    ->first()
                : $request->attributes->get('business_membership');
            $request->attributes->set('accounting_access_membership', $membership);
        }
        if (! $membership || in_array($membership->role, ['owner', 'admin'], true)) {
            return null;
        }

        $rule = data_get($membership->permissions ?? [], 'accounting.'.$resource);
        if (! is_array($rule) || ($rule['mode'] ?? 'all') !== 'selected') {
            return null;
        }

        return array_values(array_unique(array_filter(
            array_map('intval', is_array($rule['ids'] ?? null) ? $rule['ids'] : []),
            fn (int $id): bool => $id > 0
        )));
    }

    public function selectedAccountIds(Request $request): ?array
    {
        return $this->selectedIds($request, 'accounts');
    }

    public function selectedDocumentIds(Request $request): ?array
    {
        return $this->selectedIds($request, 'documents');
    }

    public function canAccessAccount(Request $request, int $accountId): bool
    {
        $ids = $this->selectedAccountIds($request);

        return $ids === null || in_array($accountId, $ids, true);
    }

    public function canAccessJournalEntry(Request $request, int $entryId, int $businessId): bool
    {
        $documentIds = $this->selectedDocumentIds($request);
        if ($documentIds !== null && ! in_array($entryId, $documentIds, true)) {
            return false;
        }

        $accountIds = $this->selectedAccountIds($request);
        if ($accountIds === null) {
            return true;
        }

        $query = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.business_id', $businessId)
            ->where('journal_entry_lines.journal_entry_id', $entryId);
        if ($accountIds === []) {
            return ! $query->exists();
        }

        return ! $query->whereNotIn('journal_entry_lines.business_account_id', $accountIds)->exists();
    }

    public function applyJournalVisibility(Builder $query, Request $request): void
    {
        $documentIds = $this->selectedDocumentIds($request);
        if ($documentIds !== null) {
            $query->whereIn('id', $documentIds);
        }

        $accountIds = $this->selectedAccountIds($request);
        if ($accountIds !== null) {
            if ($accountIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereDoesntHave('lines', fn (Builder $lines) => $lines->whereNotIn('business_account_id', $accountIds));
            }
        }
    }

    public function applyAccountVisibility(Builder|QueryBuilder $query, Request $request, string $qualifiedId = 'id'): void
    {
        $accountIds = $this->selectedAccountIds($request);
        if ($accountIds !== null) {
            $query->whereIn($qualifiedId, $accountIds);
        }
    }
}
