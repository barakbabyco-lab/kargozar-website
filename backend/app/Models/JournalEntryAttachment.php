<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntryAttachment extends Model
{
    protected $fillable = [
        'business_id', 'journal_entry_id', 'path', 'original_name',
        'mime_type', 'size', 'uploaded_by',
    ];

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
