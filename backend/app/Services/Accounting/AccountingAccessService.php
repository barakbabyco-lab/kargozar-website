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
        $businessId = (int) ($request->attributes->get('current_business')?->id ?? 0);
        $customerId = (int) ($request->user()?->getAuthIdentifier() ?? 0);
        $membership = null;
        if ($businessId > 0 && $customerId > 0) {
            $membership = DB::table('business_memberships')
                ->where('business_id', $businessId)
                ->where('customer_id', $customerId)
                ->where('status', 'active')
                ->first(['role', 'permissions']);
        }
        if (! $membership) {
            $membership = $request->attributes->get('business_membership');
        }
        if (! $membership || in_array($membership->role, ['owner', 'admin'], true)) {
            return null;
        }

        $permissions = $membership->permissions ?? [];
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true) ?: [];
        }
        $rule = data_get($permissions, 'accounting.'.$resource);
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

    /**
     * Restrict operational source records by the journal entry they generated.
     * Draft source records remain visible when no journal exists; document-only
     * restrictions require a linked journal entry selected by the manager.
     */
    public function applySourceJournalVisibility(Builder $query, Request $request, array $sourceTypes): void
    {
        $table = $query->getModel()->getTable();
        $key = $query->getModel()->getQualifiedKeyName();
        $documentIds = $this->selectedDocumentIds($request);
        $accountIds = $this->selectedAccountIds($request);

        if ($documentIds !== null) {
            $query->whereExists(function (QueryBuilder $entries) use ($table, $key, $sourceTypes, $documentIds): void {
                $entries->selectRaw('1')->from('journal_entries')
                    ->whereColumn('journal_entries.source_id', $key)
                    ->whereIn('journal_entries.source_type', $sourceTypes)
                    ->whereIn('journal_entries.id', $documentIds);
            });
        }

        if ($accountIds !== null) {
            $query->whereNotExists(function (QueryBuilder $entries) use ($table, $key, $sourceTypes, $accountIds): void {
                $entries->selectRaw('1')->from('journal_entries')
                    ->whereColumn('journal_entries.source_id', $key)
                    ->whereIn('journal_entries.source_type', $sourceTypes)
                    ->whereExists(function (QueryBuilder $lines) use ($accountIds): void {
                        $lines->selectRaw('1')->from('journal_entry_lines')
                            ->whereColumn('journal_entry_lines.journal_entry_id', 'journal_entries.id')
                            ->whereNotIn('journal_entry_lines.business_account_id', $accountIds);
                    });
            });
        }
    }

    public function applyAccountVisibility(Builder|QueryBuilder $query, Request $request, string $qualifiedId = 'id'): void
    {
        $accountIds = $this->selectedAccountIds($request);
        if ($accountIds !== null) {
            $query->whereIn($qualifiedId, $accountIds);
        }
    }

    public function canAccessInventoryLedger(Request $request): bool
    {
        return $this->canAccessAccount($request, (int) DB::table('business_accounts')
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->where('code', '1200')->value('id'));
    }
}
