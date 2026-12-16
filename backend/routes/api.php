<?php

use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\OtpController;
use App\Http\Controllers\Api\V1\CustomerAccountController;
use App\Http\Controllers\Api\V1\BusinessWorkspaceController;
use App\Http\Controllers\Api\V1\Accounting\InvoiceController;
use App\Http\Controllers\Api\V1\Accounting\ItemController;
use App\Http\Controllers\Api\V1\Accounting\PartyController;
use App\Http\Controllers\Api\V1\Accounting\WarehouseController;
use App\Http\Controllers\Api\V1\Accounting\InventoryDocumentController;
use App\Http\Controllers\Api\V1\Accounting\JournalEntryController;
use App\Http\Controllers\Api\V1\Accounting\DocumentAttachmentController;
use App\Http\Controllers\Api\V1\Accounting\AccountController;
use App\Http\Controllers\Api\V1\Accounting\AnalyticDimensionController;
use App\Http\Controllers\Api\V1\Accounting\AccountingPeriodController;
use App\Http\Controllers\Api\V1\Accounting\CashAccountController;
use App\Http\Controllers\Api\V1\Accounting\CashTransferController;
use App\Http\Controllers\Api\V1\Accounting\TreasuryController;
use App\Http\Controllers\Api\V1\Accounting\BusinessChequeController;
use App\Http\Controllers\Api\V1\ServiceCategoryController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\SupportChatController;
use App\Http\Controllers\Api\V1\Staff\Auth\StaffLoginController;
use App\Http\Controllers\Api\V1\Staff\StaffCatalogController;
use App\Http\Controllers\Api\V1\Staff\StaffServiceRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('otp/request', [OtpController::class, 'request'])->middleware('throttle:10,1');
        Route::post('otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1');
    });

    Route::get('service-categories', [ServiceCategoryController::class, 'index']);
    Route::get('services', [ServiceController::class, 'index']);
    Route::get('services/{slug}', [ServiceController::class, 'show']);

    Route::prefix('guest')->middleware('throttle:30,1')->group(function (): void {
        Route::post('support-conversations', [SupportChatController::class, 'guestStart'])->middleware('throttle:10,1');
        Route::get('support-conversations/{conversationId}/messages', [SupportChatController::class, 'guestMessages']);
        Route::post('support-conversations/{conversationId}/messages', [SupportChatController::class, 'guestSend']);
    });

    Route::post('staff/auth/login', StaffLoginController::class)->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'staff.role:admin,supervisor,expert,finance,support'])
        ->prefix('staff')
        ->group(function (): void {
            Route::post('auth/logout', LogoutController::class);
            Route::get('catalog/categories', [StaffCatalogController::class, 'categories']);
            Route::get('catalog/services', [StaffCatalogController::class, 'services']);
            Route::post('catalog/categories', [StaffCatalogController::class, 'storeCategory'])
                ->middleware('staff.manager:admin,supervisor');
            Route::patch('catalog/categories/{categoryId}', [StaffCatalogController::class, 'updateCategory'])
                ->middleware('staff.manager:admin,supervisor');
            Route::post('catalog/services', [StaffCatalogController::class, 'storeService'])
                ->middleware('staff.manager:admin,supervisor');
            Route::patch('catalog/services/{serviceId}', [StaffCatalogController::class, 'updateService'])
                ->middleware('staff.manager:admin,supervisor');
            Route::get('service-requests', [StaffServiceRequestController::class, 'index']);
            Route::get('support-conversations', [SupportChatController::class, 'staffIndex']);
            Route::get('support-conversations/{conversationId}/messages', [SupportChatController::class, 'staffMessages']);
            Route::post('support-conversations/{conversationId}/messages', [SupportChatController::class, 'staffSend'])->middleware('staff.editor:admin,supervisor,expert,support');
            Route::patch('support-conversations/{conversationId}/status', [SupportChatController::class, 'staffUpdateStatus'])->middleware('staff.editor:admin,supervisor,support');
            Route::get('service-requests/{trackingCode}', [StaffServiceRequestController::class, 'show']);
            Route::post('service-requests/{trackingCode}/documents', [StaffServiceRequestController::class, 'uploadDocument'])
                ->middleware('staff.editor:admin,supervisor,expert');
            Route::post('service-requests/{trackingCode}/events', [StaffServiceRequestController::class, 'recordEvent'])
                ->middleware('staff.editor:admin,supervisor,expert');
            Route::patch('service-requests/{trackingCode}/assignment', [StaffServiceRequestController::class, 'assign'])
                ->middleware('staff.manager:admin,supervisor');
        });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('businesses', [BusinessWorkspaceController::class, 'index']);
        Route::post('businesses', [BusinessWorkspaceController::class, 'store']);
        Route::get('businesses/{business}', [BusinessWorkspaceController::class, 'show'])
            ->middleware('business.context');
        Route::patch('businesses/{business}', [BusinessWorkspaceController::class, 'update'])
            ->middleware('business.context');
        Route::post('businesses/{business}/branding/{asset}', [BusinessWorkspaceController::class, 'uploadBrandingAsset'])
            ->middleware('business.context');

        Route::prefix('accounting')->middleware('business.context')->group(function (): void {
            Route::get('periods', [AccountingPeriodController::class, 'index']);
            Route::post('periods', [AccountingPeriodController::class, 'store']);
            Route::post('periods/{period}/close', [AccountingPeriodController::class, 'close']);
            Route::post('periods/{period}/reopen', [AccountingPeriodController::class, 'reopen']);
            Route::apiResource('parties', PartyController::class);
            Route::apiResource('items', ItemController::class);
            Route::apiResource('warehouses', WarehouseController::class);
            Route::get('analytic-dimensions/{kind}/{dimension}/ledger', [AnalyticDimensionController::class, 'ledger'])->whereIn('kind', ['cost-centers', 'projects']);
            Route::get('analytic-dimensions/{kind}', [AnalyticDimensionController::class, 'index'])->whereIn('kind', ['cost-centers', 'projects']);
            Route::post('analytic-dimensions/{kind}', [AnalyticDimensionController::class, 'store'])->whereIn('kind', ['cost-centers', 'projects']);
            Route::patch('analytic-dimensions/{kind}/{dimension}', [AnalyticDimensionController::class, 'update'])->whereIn('kind', ['cost-centers', 'projects']);
            Route::delete('analytic-dimensions/{kind}/{dimension}', [AnalyticDimensionController::class, 'destroy'])->whereIn('kind', ['cost-centers', 'projects']);
            Route::get('accounts', [AccountController::class, 'index']);
            Route::post('accounts', [AccountController::class, 'store']);
            Route::patch('accounts/{account}', [AccountController::class, 'update']);
            Route::delete('accounts/{account}', [AccountController::class, 'destroy']);
            Route::get('general-ledger', [JournalEntryController::class, 'generalLedger']);
            Route::get('party-ledger', [JournalEntryController::class, 'partyLedger']);
            Route::get('journal-entries', [JournalEntryController::class, 'index']);
Route::get('journal-book', [JournalEntryController::class, 'journalBook']);
Route::get('document-attachments', [DocumentAttachmentController::class, 'index']);
Route::post('document-attachments', [DocumentAttachmentController::class, 'store']);
Route::get('document-attachments/{attachment}/download', [DocumentAttachmentController::class, 'download']);
Route::delete('document-attachments/{attachment}', [DocumentAttachmentController::class, 'destroy']);
            Route::get('journal-templates', [JournalEntryController::class, 'templates']);
            Route::post('journal-templates', [JournalEntryController::class, 'storeTemplate']);
            Route::get('journal-templates/{template}', [JournalEntryController::class, 'showTemplate']);
            Route::delete('journal-templates/{template}', [JournalEntryController::class, 'destroyTemplate']);
            Route::post('journal-entries', [JournalEntryController::class, 'store']);
            Route::patch('journal-entries/{entry}', [JournalEntryController::class, 'update']);
            Route::post('journal-entries/{entry}/transition', [JournalEntryController::class, 'transition']);
            Route::post('journal-entries/{entry}/post', [JournalEntryController::class, 'post']);
Route::post('journal-entries/{entry}/reverse', [JournalEntryController::class, 'reverse']);
            Route::get('trial-balance', [JournalEntryController::class, 'trialBalance']);
            Route::get('party-balances', [JournalEntryController::class, 'partyBalances']);
            Route::get('account-reconciliation', [JournalEntryController::class, 'reconciliation']);
            Route::get('journal-entries/{entry}', [JournalEntryController::class, 'show']);
            Route::get('inventory-balances', [InventoryDocumentController::class, 'balances']);
            Route::get('cash-transfers', [CashTransferController::class, 'index']);
            Route::post('cash-transfers', [CashTransferController::class, 'store']);
            Route::get('cash-transfers/{transfer}', [CashTransferController::class, 'show']);
            Route::post('cash-transfers/{transfer}/post', [CashTransferController::class, 'post']);
Route::post('cash-transfers/{transfer}/reverse', [CashTransferController::class, 'reverse']);
            Route::get('cash-accounts', [CashAccountController::class, 'index']);
            Route::post('cash-accounts', [CashAccountController::class, 'store']);
Route::patch('cash-accounts/{cashAccount}', [CashAccountController::class, 'update']);
            Route::get('treasury-open-invoices', [TreasuryController::class, 'openInvoices']);
            // Cheques remain pending until their linked treasury document is posted.
            Route::get('cheques', [BusinessChequeController::class, 'index']);
            Route::get('cheques/{cheque}', [BusinessChequeController::class, 'show']);
            Route::post('cheques', [BusinessChequeController::class, 'store']);
            Route::post('cheques/{cheque}/transition', [BusinessChequeController::class, 'transition']);
            Route::get('treasury-documents', [TreasuryController::class, 'index']);
            Route::post('treasury-documents', [TreasuryController::class, 'store']);
            Route::get('treasury-documents/{document}', [TreasuryController::class, 'show']);
            Route::post('treasury-documents/{document}/post', [TreasuryController::class, 'post']);
Route::post('treasury-documents/{document}/reverse', [TreasuryController::class, 'reverse']);
            Route::get('inventory-documents', [InventoryDocumentController::class, 'index']);
            Route::post('inventory-documents', [InventoryDocumentController::class, 'store']);
            Route::get('inventory-documents/{document}', [InventoryDocumentController::class, 'show']);
            Route::post('inventory-documents/{document}/post', [InventoryDocumentController::class, 'post']);
            Route::delete('inventory-documents/{document}', [InventoryDocumentController::class, 'destroy']);
            Route::get('{kind}-invoices', [InvoiceController::class, 'index'])->whereIn('kind', ['sales', 'purchase']);
            Route::post('{kind}-invoices', [InvoiceController::class, 'store'])->whereIn('kind', ['sales', 'purchase']);
            Route::get('{kind}-invoices/{invoice}', [InvoiceController::class, 'show'])->whereIn('kind', ['sales', 'purchase']);
            Route::patch('{kind}-invoices/{invoice}', [InvoiceController::class, 'update'])->whereIn('kind', ['sales', 'purchase']);
            Route::post('{kind}-invoices/{invoice}/post', [InvoiceController::class, 'post'])->whereIn('kind', ['sales', 'purchase']);
            Route::delete('{kind}-invoices/{invoice}', [InvoiceController::class, 'destroy'])->whereIn('kind', ['sales', 'purchase']);
        });

        Route::post('auth/logout', LogoutController::class);
        Route::get('me', [CustomerAccountController::class, 'show']);
        Route::patch('me/profile', [CustomerAccountController::class, 'update']);
        Route::get('me/documents', [CustomerAccountController::class, 'documents']);
        Route::post('me/documents', [CustomerAccountController::class, 'uploadDocument'])->middleware('throttle:20,1');
        Route::get('me/documents/{documentId}', [CustomerAccountController::class, 'downloadDocument']);
        Route::post('service-requests', [ServiceRequestController::class, 'store']);
        Route::get('me/support-conversations', [SupportChatController::class, 'customerIndex']);
        Route::post('support-conversations', [SupportChatController::class, 'customerStart']);
        Route::get('me/support-conversations/{conversationId}/messages', [SupportChatController::class, 'customerMessages']);
        Route::post('me/support-conversations/{conversationId}/messages', [SupportChatController::class, 'customerSend']);
        Route::get('me/service-requests', [ServiceRequestController::class, 'index']);
        Route::get('me/service-requests/{trackingCode}', [ServiceRequestController::class, 'show']);
        Route::get('me/service-requests/{trackingCode}/documents/{documentId}', [ServiceRequestController::class, 'downloadDocument']);
    });
});
