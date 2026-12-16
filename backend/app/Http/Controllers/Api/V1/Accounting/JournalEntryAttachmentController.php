<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\JournalEntryAttachment;
use App\Services\Accounting\AccountingAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalEntryAttachmentController extends Controller
{
    public function index(Request $request, int $entry, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $journal = JournalEntry::query()->where('business_id', $businessId)->findOrFail($entry);
        abort_unless($access->canAccessJournalEntry($request, (int) $journal->id, $businessId), 404);
        $attachments = JournalEntryAttachment::query()
            ->where('business_id', $businessId)
            ->where('journal_entry_id', $journal->id)
            ->orderBy('id')
            ->get(['id', 'journal_entry_id', 'original_name', 'mime_type', 'size', 'created_at']);

        return response()->json(['data' => $attachments]);
    }

    public function store(Request $request, int $entry, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,xls,xlsx,csv,doc,docx'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $journal = JournalEntry::query()->where('business_id', $businessId)->findOrFail($entry);
        abort_unless($access->canAccessJournalEntry($request, (int) $journal->id, $businessId), 404);
        $file = $validated['file'];
        $path = $file->store('accounting/journals/'.$businessId.'/'.$journal->id, 'local');
        $attachment = JournalEntryAttachment::create([
            'business_id' => $businessId,
            'journal_entry_id' => $journal->id,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()?->id,
        ]);

        return response()->json([
            'data' => $attachment->only(['id', 'journal_entry_id', 'original_name', 'mime_type', 'size', 'created_at']),
        ], 201);
    }

    public function download(Request $request, int $attachment, AccountingAccessService $access): StreamedResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = JournalEntryAttachment::query()
            ->where('business_id', $businessId)
            ->findOrFail($attachment);
        abort_unless($access->canAccessJournalEntry($request, (int) $record->journal_entry_id, $businessId), 404);
        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return Storage::disk('local')->download($record->path, $record->original_name);
    }

    public function destroy(Request $request, int $attachment, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = JournalEntryAttachment::query()
            ->where('business_id', $businessId)
            ->findOrFail($attachment);
        abort_unless($access->canAccessJournalEntry($request, (int) $record->journal_entry_id, $businessId), 404);
        Storage::disk('local')->delete($record->path);
        $id = $record->id;
        $record->delete();

        return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
    }
}
