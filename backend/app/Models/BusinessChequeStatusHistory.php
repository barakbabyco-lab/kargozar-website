<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessChequeStatusHistory extends Model
{
    protected $fillable = [
        'business_id', 'cheque_id', 'from_status', 'to_status',
        'action', 'changed_by_customer_id', 'note',
    ];

    public function cheque(): BelongsTo
    {
        return $this->belongsTo(BusinessCheque::class, 'cheque_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'changed_by_customer_id');
    }
}
