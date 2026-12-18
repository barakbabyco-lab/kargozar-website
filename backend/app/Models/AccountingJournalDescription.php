<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingJournalDescription extends Model
{
    protected $fillable = ['business_id', 'name', 'description', 'created_by'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
