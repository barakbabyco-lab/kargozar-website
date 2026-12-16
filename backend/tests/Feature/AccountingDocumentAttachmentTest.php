<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Models\JournalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingDocumentAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_journal_attachments_can_be_uploaded_listed_downloaded_and_deleted(): void
    {
        Storage::fake('local');
        [$owner, $business, $token] = $this->workspace('09121116001', 'پیوست‌های مالی');
        $entry = JournalEntry::create([
            'business_id' => $business->id,
            'number' => 1,
            'entry_date' => now()->toDateString(),
            'status' => 'draft',
            'source_type' => 'manual',
            'description' => 'سند دارای پیوست',
        ]);
        $headers = ['X-Business-Id' => (string) $business->id];

        $uploaded = $this->withToken($token)->withHeaders($headers)->post('/api/v1/accounting/document-attachments', [
            'document_type' => 'journal_entry',
            'document_id' => $entry->id,
            'description' => 'تصویر فاکتور پشتیبان',
            'file' => UploadedFile::fake()->create('supporting-invoice.pdf', 128, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('data.original_name', 'supporting-invoice.pdf');

        $attachmentId = $uploaded->json('data.id');
        $storedPath = DB::table('business_document_attachments')->where('id', $attachmentId)->value('file_path');
        Storage::disk('local')->assertExists($storedPath);

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/document-attachments?document_type=journal_entry&document_id='.$entry->id)
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attachmentId);

        $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/document-attachments/'.$attachmentId.'/download')
            ->assertOk();

        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/document-attachments/'.$attachmentId)
            ->assertOk()->assertJsonPath('data.deleted', true);
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_attachment_endpoints_are_tenant_scoped_and_reject_unsafe_file_types(): void
    {
        Storage::fake('local');
        [$ownerA, $businessA, $tokenA] = $this->workspace('09121116002', 'کسب‌وکار الف');
        $entry = JournalEntry::create([
            'business_id' => $businessA->id,
            'number' => 1,
            'entry_date' => now()->toDateString(),
            'status' => 'draft',
            'source_type' => 'manual',
        ]);
        $headersA = ['X-Business-Id' => (string) $businessA->id];

        $this->withToken($tokenA)->withHeaders($headersA)->post('/api/v1/accounting/document-attachments', [
            'document_type' => 'journal_entry',
            'document_id' => $entry->id,
            'file' => UploadedFile::fake()->create('unsafe.exe', 32, 'application/x-msdownload'),
        ])->assertUnprocessable();

        $uploaded = $this->withToken($tokenA)->withHeaders($headersA)->post('/api/v1/accounting/document-attachments', [
            'document_type' => 'journal_entry',
            'document_id' => $entry->id,
            'file' => UploadedFile::fake()->image('evidence.png'),
        ])->assertCreated();
        $attachmentId = $uploaded->json('data.id');

        [$ownerB, $businessB, $tokenB] = $this->workspace('09121116003', 'کسب‌وکار ب');
        $headersB = ['X-Business-Id' => (string) $businessB->id];
        $this->withToken($tokenB)->withHeaders($headersB)
            ->getJson('/api/v1/accounting/document-attachments?document_type=journal_entry&document_id='.$entry->id)
            ->assertNotFound();
        $this->withToken($tokenB)->withHeaders($headersB)
            ->get('/api/v1/accounting/document-attachments/'.$attachmentId.'/download')
            ->assertNotFound();
        $this->withToken($tokenB)->withHeaders($headersB)
            ->deleteJson('/api/v1/accounting/document-attachments/'.$attachmentId)
            ->assertNotFound();
    }

    private function workspace(string $mobile, string $name): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => $name,
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [$owner, $business, $owner->createToken('attachment-test')->plainTextToken];
    }
}
