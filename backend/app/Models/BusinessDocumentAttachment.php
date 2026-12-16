<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessDocumentAttachment extends Model
{
    protected $fillable = [
        'business_id', 'document_type', 'document_id', 'disk', 'file_path',
        'original_name', 'mime_type', 'size_bytes', 'description', 'uploaded_by_customer_id',
    ];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'uploaded_by_customer_id');
    }
}
