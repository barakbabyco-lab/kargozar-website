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
use App\Http\Controllers\Api\V1\Accounting\JournalTemplateController;
use App\Http\Controllers\Api\V1\Accounting\JournalDescriptionController;
use App\Http\Controllers\Api\V1\Accounting\JournalEntryAttachmentController;
use App\Http\Controllers\Api\V1\Accounting\AccountController;
use App\Http\Controllers\Api\V1\Accounting\AccountingDimensionController;
use App\Http\Controllers\Api\V1\Accounting\AccountingPeriodController;
use App\Http\Controllers\Api\V1\Accounting\AccountingCurrencyController;
use App\Http\Controllers\Api\V1\Accounting\FxRevaluationController;
use App\Http\Controllers\Api\V1\Accounting\AccountingAccessController;
use App\Http\Controllers\Api\V1\Accounting\CashAccountController;
use App\Http\Controllers\Api\V1\Accounting\TreasuryController;
use App\Http\Controllers\Api\V1\Accounting\BusinessChequeController;
use App\Http\Controllers\Api\V1\AccountingV2\SalesInvoiceController as AccountingV2SalesInvoiceController;
use App\Http\Controllers\Api\V1\AccountingV2\MasterDataController as AccountingV2MasterDataController;
use App\Http\Controllers\Api\V1\AccountingV2\SalesInvoicePrintController as AccountingV2SalesInvoicePrintController;
use App\Http\Controllers\Api\V1\AccountingV2\PurchaseInvoiceController as AccountingV2PurchaseInvoiceController;
use App\Http\Controllers\Api\V1\AccountingV2\PeriodController as AccountingV2PeriodController;
use App\Http\Controllers\Api\V1\AccountingV2\PurchaseInvoicePrintController as AccountingV2PurchaseInvoicePrintController;
use App\Http\Controllers\Api\V1\AccountingV2\JournalEntryController as AccountingV2JournalEntryController;
use App\Http\Controllers\Api\V1\AccountingV2\AccountController as AccountingV2AccountController;
use App\Http\Controllers\Api\V1\AccountingV2\WarehouseController as AccountingV2WarehouseController;
use App\Http\Controllers\Api\V1\AccountingV2\InventoryController as AccountingV2InventoryController;
use App\Http\Controllers\Api\V1\AccountingV2\InventoryAdjustmentController as AccountingV2InventoryAdjustmentController;
use App\Http\Controllers\Api\V1\AccountingV2\InventoryAdjustmentPrintController as AccountingV2InventoryAdjustmentPrintController;
use App\Http\Controllers\Api\V1\AccountingV2\InventoryTransferController as AccountingV2InventoryTransferController;
use App\Http\Controllers\Api\V1\AccountingV2\InventoryTransferPrintController as AccountingV2InventoryTransferPrintController;
use App\Http\Controllers\Api\V1\AccountingV2\CashAccountController as AccountingV2CashAccountController;
use App\Http\Controllers\Api\V1\AccountingV2\CashTransactionController as AccountingV2CashTransactionController;
use App\Http\Controllers\Api\V1\AccountingV2\ChequeController as AccountingV2ChequeController;
use App\Http\Controllers\Api\V1\AccountingV2\CashTransactionPrintController as AccountingV2CashTransactionPrintController;
use App\Http\Controllers\Api\V1\AccountingV2\ReportsController as AccountingV2ReportsController;
use App\Http\Controllers\Api\V1\AccountingV2\JournalEntryPrintController as AccountingV2JournalEntryPrintController;
use App\Http\Controllers\Api\V1\ServiceCategoryController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\SupportChatController;
use App\Http\Controllers\Api\V1\ZohalVerificationController;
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
            Route::prefix('identity-verification/zohal')->middleware('throttle:20,1')->group(function (): void {
            Route::post('postal-code', [ZohalVerificationController::class, 'postalCode']);
            Route::post('mobile', [ZohalVerificationController::class, 'mobile']);
            Route::post('bank-card', [ZohalVerificationController::class, 'bankCard']);
            Route::post('identity', [ZohalVerificationController::class, 'identity']);
            Route::post('company', [ZohalVerificationController::class, 'company']);
            Route::post('national-id-bank-card', [ZohalVerificationController::class, 'nationalIdBankCard']);
            Route::post('bank-credit', [ZohalVerificationController::class, 'bankCredit']);
            Route::post('video/media', [ZohalVerificationController::class, 'uploadVideoMedia']);
            Route::post('video/liveness', [ZohalVerificationController::class, 'startVideoIdentity']);
            Route::get('video/result/{sessionId}', [ZohalVerificationController::class, 'videoIdentityResult']);
        });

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

    Route::middleware(['auth:sanctum', 'customer.username'])->group(function (): void {
        Route::get('businesses', [BusinessWorkspaceController::class, 'index']);
        Route::post('businesses', [BusinessWorkspaceController::class, 'store']);
        Route::get('businesses/{business}', [BusinessWorkspaceController::class, 'show'])
            ->middleware('business.context');
        Route::patch('businesses/{business}', [BusinessWorkspaceController::class, 'update'])
            ->middleware('business.context');
        Route::post('businesses/{business}/branding/{asset}', [BusinessWorkspaceController::class, 'uploadBrandingAsset'])
            ->middleware('business.context');

        Route::prefix('accounting-v2')->middleware('business.context')->group(function (): void {
            Route::get('inventory-transfers', [AccountingV2InventoryTransferController::class, 'index']);
            Route::post('inventory-transfers', [AccountingV2InventoryTransferController::class, 'store']);
            Route::delete('inventory-transfers/{transfer}', [AccountingV2InventoryTransferController::class, 'destroy']);
            Route::get('inventory-transfers/{transfer}', [AccountingV2InventoryTransferController::class, 'show']);
            Route::get('inventory-transfers/{transfer}/print', [AccountingV2InventoryTransferPrintController::class, 'show']);
            Route::post('inventory-transfers/{transfer}/issue', [AccountingV2InventoryTransferController::class, 'issue']);
            Route::post('inventory-transfers/{transfer}/reverse', [AccountingV2InventoryTransferController::class, 'reverse']);
            Route::get('inventory-adjustments', [AccountingV2InventoryAdjustmentController::class, 'index']);
            Route::get('inventory-adjustments/{adjustment}/print', [AccountingV2InventoryAdjustmentPrintController::class, 'show']);
            Route::post('inventory-adjustments', [AccountingV2InventoryAdjustmentController::class, 'store']);
            Route::get('inventory-adjustments/{adjustment}', [AccountingV2InventoryAdjustmentController::class, 'show']);
            Route::post('inventory-adjustments/{adjustment}/issue', [AccountingV2InventoryAdjustmentController::class, 'issue']);
            Route::post('inventory-adjustments/{adjustment}/reverse', [AccountingV2InventoryAdjustmentController::class, 'reverse']);
            Route::get('periods', [AccountingV2PeriodController::class, 'index']);
            Route::post('periods', [AccountingV2PeriodController::class, 'store']);
            Route::post('periods/{period}/close', [AccountingV2PeriodController::class, 'close']);
            Route::post('periods/{period}/reopen', [AccountingV2PeriodController::class, 'reopen']);
            Route::get('reports/tax-summary', [AccountingV2ReportsController::class, 'taxSummary']);
            Route::get('reports/trial-balance', [AccountingV2ReportsController::class, 'trialBalance']);
            Route::get('reports/income-statement', [AccountingV2ReportsController::class, 'incomeStatement']);
            Route::get('reports/balance-sheet', [AccountingV2ReportsController::class, 'balanceSheet']);
            Route::get('reports/accounts/{account}/ledger', [AccountingV2ReportsController::class, 'accountLedger']);
            Route::get('reports/party-balances', [AccountingV2ReportsController::class, 'partyBalances']);
            Route::get('reports/parties/{party}/ledger', [AccountingV2ReportsController::class, 'partyLedger']);
            Route::get('cash-accounts', [AccountingV2CashAccountController::class, 'index']);
            Route::post('cash-accounts', [AccountingV2CashAccountController::class, 'store']);
            Route::get('cheques', [AccountingV2ChequeController::class, 'index']);
            Route::post('cheques', [AccountingV2ChequeController::class, 'store']);
            Route::get('cheques/{cheque}', [AccountingV2ChequeController::class, 'show']);
            Route::post('cheques/{cheque}/settle', [AccountingV2ChequeController::class, 'settle']);
            Route::post('cheques/{cheque}/bounce', [AccountingV2ChequeController::class, 'bounce']);
            Route::get('cash-transactions', [AccountingV2CashTransactionController::class, 'index']);
            Route::get('cash-transactions/{transaction}/print', [AccountingV2CashTransactionPrintController::class, 'show']);
            Route::post('cash-transactions', [AccountingV2CashTransactionController::class, 'store']);
            Route::post('cash-transactions/{transaction}/reverse', [AccountingV2CashTransactionController::class, 'reverse']);
            Route::get('inventory/balances', [AccountingV2InventoryController::class, 'balances']);
            Route::get('inventory/movements', [AccountingV2InventoryController::class, 'movements']);
            Route::get('warehouses', [AccountingV2WarehouseController::class, 'index']);
            Route::post('warehouses', [AccountingV2WarehouseController::class, 'store']);
            Route::get('accounts', [AccountingV2AccountController::class, 'index']);
            Route::post('accounts', [AccountingV2AccountController::class, 'store']);
            Route::patch('accounts/{account}', [AccountingV2AccountController::class, 'update']);
            Route::get('journal-entries', [AccountingV2JournalEntryController::class, 'index']);
            Route::post('journal-entries', [AccountingV2JournalEntryController::class, 'store']);
            Route::post('journal-entries/{entry}/reverse', [AccountingV2JournalEntryController::class, 'reverse']);
            Route::get('journal-entries/{entry}', [AccountingV2JournalEntryController::class, 'show']);
            Route::get('journal-entries/{entry}/print', [AccountingV2JournalEntryPrintController::class, 'show']);
            Route::get('parties', [AccountingV2MasterDataController::class, 'parties']);
            Route::post('parties', [AccountingV2MasterDataController::class, 'storeParty']);
            Route::patch('parties/{party}', [AccountingV2MasterDataController::class, 'updateParty']);
            Route::get('items', [AccountingV2MasterDataController::class, 'items']);
            Route::post('items', [AccountingV2MasterDataController::class, 'storeItem']);
            Route::patch('items/{item}', [AccountingV2MasterDataController::class, 'updateItem']);
            Route::get('sales-invoices', [AccountingV2SalesInvoiceController::class, 'index']);
            Route::post('sales-invoices', [AccountingV2SalesInvoiceController::class, 'store']);
            Route::patch('sales-invoices/{invoice}', [AccountingV2SalesInvoiceController::class, 'update']);
            Route::delete('sales-invoices/{invoice}', [AccountingV2SalesInvoiceController::class, 'destroy']);
            Route::post('sales-invoices/{invoice}/issue', [AccountingV2SalesInvoiceController::class, 'issue']);
            Route::post('sales-invoices/{invoice}/reverse', [AccountingV2SalesInvoiceController::class, 'reverse']);
            Route::get('sales-invoices/{invoice}', [AccountingV2SalesInvoiceController::class, 'show']);
            Route::get('sales-invoices/{invoice}/print', [AccountingV2SalesInvoicePrintController::class, 'show']);
            Route::get('purchase-invoices', [AccountingV2PurchaseInvoiceController::class, 'index']);
            Route::post('purchase-invoices', [AccountingV2PurchaseInvoiceController::class, 'store']);
            Route::patch('purchase-invoices/{invoice}', [AccountingV2PurchaseInvoiceController::class, 'update']);
            Route::delete('purchase-invoices/{invoice}', [AccountingV2PurchaseInvoiceController::class, 'destroy']);
            Route::post('purchase-invoices/{invoice}/issue', [AccountingV2PurchaseInvoiceController::class, 'issue']);
            Route::post('purchase-invoices/{invoice}/reverse', [AccountingV2PurchaseInvoiceController::class, 'reverse']);
            Route::get('purchase-invoices/{invoice}', [AccountingV2PurchaseInvoiceController::class, 'show']);
            Route::get('purchase-invoices/{invoice}/print', [AccountingV2PurchaseInvoicePrintController::class, 'show']);
        });

        Route::prefix('accounting')->middleware('business.context')->group(function (): void {
            Route::get('access/memberships', [AccountingAccessController::class, 'index']);
            Route::put('access/memberships/{membership}', [AccountingAccessController::class, 'update']);
            Route::get('currencies', [AccountingCurrencyController::class, 'index']);
            Route::post('currencies', [AccountingCurrencyController::class, 'store']);
            Route::get('exchange-rates', [AccountingCurrencyController::class, 'rates']);
            Route::post('exchange-rates', [AccountingCurrencyController::class, 'storeRate']);
            Route::post('fx-revaluation/preview', [FxRevaluationController::class, 'preview']);
            Route::get('fx-revaluations', [FxRevaluationController::class, 'index']);
            Route::post('fx-revaluations', [FxRevaluationController::class, 'post']);
            Route::post('fx-revaluations/{run}/reverse', [FxRevaluationController::class, 'reverse']);
            Route::get('periods', [AccountingPeriodController::class, 'index']);
            Route::post('periods', [AccountingPeriodController::class, 'store']);
            Route::post('periods/{period}/close', [AccountingPeriodController::class, 'close']);
            Route::post('periods/{period}/reopen', [AccountingPeriodController::class, 'reopen']);
            Route::get('parties/hierarchy-report', [PartyController::class, 'hierarchyReport']);
            Route::get('parties/lookup', [PartyController::class, 'lookup']);
            Route::get('parties/export.xlsx', [PartyController::class, 'exportXlsx']);
            Route::apiResource('parties', PartyController::class);
            Route::get('items/lookup', [ItemController::class, 'lookup']);
            Route::get('items/export.xlsx', [ItemController::class, 'exportXlsx']);
            Route::apiResource('items', ItemController::class);
            Route::get('warehouses/lookup', [WarehouseController::class, 'lookup']);
            Route::get('warehouses/export.xlsx', [WarehouseController::class, 'exportXlsx']);
            Route::apiResource('warehouses', WarehouseController::class);
            Route::get('cost-centers', [AccountingDimensionController::class, 'costCenters']);
            Route::post('cost-centers', [AccountingDimensionController::class, 'storeCostCenter']);
            Route::patch('cost-centers/{id}', [AccountingDimensionController::class, 'updateCostCenter']);
            Route::delete('cost-centers/{id}', [AccountingDimensionController::class, 'deleteCostCenter']);
            Route::get('projects', [AccountingDimensionController::class, 'projects']);
            Route::get('reports/cost-centers/export.xlsx', [AccountingDimensionController::class, 'exportCostCenterReportXlsx']);
            Route::get('reports/projects/export.xlsx', [AccountingDimensionController::class, 'exportProjectReportXlsx']);
            Route::get('reports/cost-centers', [AccountingDimensionController::class, 'costCenterReport']);
            Route::get('reports/projects', [AccountingDimensionController::class, 'projectReport']);
            Route::post('projects', [AccountingDimensionController::class, 'storeProject']);
            Route::patch('projects/{id}', [AccountingDimensionController::class, 'updateProject']);
            Route::delete('projects/{id}', [AccountingDimensionController::class, 'deleteProject']);
            Route::get('accounts', [AccountController::class, 'index']);
            Route::post('accounts', [AccountController::class, 'store']);
            Route::patch('accounts/{account}', [AccountController::class, 'update']);
            Route::delete('accounts/{account}', [AccountController::class, 'destroy']);
            Route::get('general-ledger', [JournalEntryController::class, 'generalLedger']);
            Route::get('party-ledger', [JournalEntryController::class, 'partyLedger']);
            Route::get('journal-templates', [JournalTemplateController::class, 'index']);
            Route::post('journal-templates', [JournalTemplateController::class, 'store']);
            Route::delete('journal-templates/{template}', [JournalTemplateController::class, 'destroy']);
            Route::get('journal-descriptions', [JournalDescriptionController::class, 'index']);
            Route::post('journal-descriptions', [JournalDescriptionController::class, 'store']);
            Route::delete('journal-descriptions/{description}', [JournalDescriptionController::class, 'destroy']);
            Route::get('reports/account-matrix', [JournalEntryController::class, 'accountMatrix']);
            Route::get('reports/journal-summary', [JournalEntryController::class, 'journalSummary']);
            Route::get('journal-entries/export.xlsx', [JournalEntryController::class, 'exportJournalEntriesXlsx']);
            Route::get('journal-entries', [JournalEntryController::class, 'index']);
            Route::post('journal-entries', [JournalEntryController::class, 'store']);
            Route::get('general-ledger/export.xlsx', [JournalEntryController::class, 'exportGeneralLedgerXlsx']);
            Route::get('party-ledger/export.xlsx', [JournalEntryController::class, 'exportPartyLedgerXlsx']);
            Route::get('party-balances/export.xlsx', [JournalEntryController::class, 'exportPartyBalancesXlsx']);
            Route::get('account-reconciliation/export.xlsx', [JournalEntryController::class, 'exportReconciliationXlsx']);
            Route::get('trial-balance/export.xlsx', [JournalEntryController::class, 'exportTrialBalanceXlsx']);
            Route::get('trial-balance', [JournalEntryController::class, 'trialBalance']);
            Route::get('party-balances', [JournalEntryController::class, 'partyBalances']);
            Route::get('account-reconciliation', [JournalEntryController::class, 'reconciliation']);
            Route::get('journal-entries/{entry}/attachments', [JournalEntryAttachmentController::class, 'index']);
            Route::post('journal-entries/{entry}/attachments', [JournalEntryAttachmentController::class, 'store']);
            Route::get('journal-entry-attachments/{attachment}/download', [JournalEntryAttachmentController::class, 'download']);
            Route::delete('journal-entry-attachments/{attachment}', [JournalEntryAttachmentController::class, 'destroy']);
            Route::get('journal-entries/{entry}', [JournalEntryController::class, 'show']);
            Route::get('items/{item}/inventory-card', [InventoryDocumentController::class, 'card']);
            Route::get('inventory-balances/export.xlsx', [InventoryDocumentController::class, 'exportBalances']);
            Route::get('inventory-balances', [InventoryDocumentController::class, 'balances']);
            Route::get('cash-accounts/export.xlsx', [CashAccountController::class, 'exportIndex']);
            Route::get('cash-accounts', [CashAccountController::class, 'index']);
            Route::post('cash-accounts', [CashAccountController::class, 'store']);
            Route::get('treasury-open-invoices', [TreasuryController::class, 'openInvoices']);
            // Cheques remain pending until their linked treasury document is posted.
            Route::get('cheques/export.xlsx', [BusinessChequeController::class, 'exportIndex']);
            Route::get('cheques', [BusinessChequeController::class, 'index']);
            Route::post('cheques', [BusinessChequeController::class, 'store']);
            Route::post('cheques/{cheque}/transition', [BusinessChequeController::class, 'transition']);
            Route::get('treasury-documents/export.xlsx', [TreasuryController::class, 'exportIndex']);
            Route::get('treasury-documents', [TreasuryController::class, 'index']);
            Route::post('treasury-documents', [TreasuryController::class, 'store']);
            Route::get('treasury-documents/{document}', [TreasuryController::class, 'show']);
            Route::post('treasury-documents/{document}/post', [TreasuryController::class, 'post']);
            Route::get('inventory-documents/export.xlsx', [InventoryDocumentController::class, 'exportIndex']);
            Route::get('inventory-documents', [InventoryDocumentController::class, 'index']);
            Route::post('inventory-documents', [InventoryDocumentController::class, 'store']);
            Route::get('inventory-documents/{document}', [InventoryDocumentController::class, 'show']);
            Route::post('inventory-documents/{document}/post', [InventoryDocumentController::class, 'post']);
            Route::delete('inventory-documents/{document}', [InventoryDocumentController::class, 'destroy']);
            Route::get('{kind}-invoices/export.xlsx', [InvoiceController::class, 'exportIndex'])->whereIn('kind', ['sales', 'purchase']);
            Route::get('{kind}-invoices', [InvoiceController::class, 'index'])->whereIn('kind', ['sales', 'purchase']);
            Route::post('{kind}-invoices', [InvoiceController::class, 'store'])->whereIn('kind', ['sales', 'purchase']);
            Route::get('{kind}-invoices/{invoice}', [InvoiceController::class, 'show'])->whereIn('kind', ['sales', 'purchase']);
            Route::patch('{kind}-invoices/{invoice}', [InvoiceController::class, 'update'])->whereIn('kind', ['sales', 'purchase']);
            Route::post('{kind}-invoices/{invoice}/post', [InvoiceController::class, 'post'])->whereIn('kind', ['sales', 'purchase']);
            Route::post('{kind}-invoices/{invoice}/reverse', [InvoiceController::class, 'reverse'])->whereIn('kind', ['sales', 'purchase']);
            Route::delete('{kind}-invoices/{invoice}', [InvoiceController::class, 'destroy'])->whereIn('kind', ['sales', 'purchase']);
        });

        Route::post('auth/logout', LogoutController::class);
        Route::get('me', [CustomerAccountController::class, 'show']);
        Route::post('me/username', [CustomerAccountController::class, 'updateUsername']);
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
