<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchasePaymentTerm extends Model
{
    protected $table = 'accounting_v2_purchase_payment_terms';

    protected $fillable = ['invoice_id', 'due_date', 'amount', 'description'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'invoice_id');
    }
}
