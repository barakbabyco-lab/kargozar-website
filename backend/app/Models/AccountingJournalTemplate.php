<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingJournalTemplate extends Model
{
    protected $fillable = ['business_id', 'name', 'description', 'lines', 'created_by'];

    protected function casts(): array
    {
        return ['lines' => 'array'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
