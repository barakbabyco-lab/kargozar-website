<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerDocument extends Model
{
    protected $fillable = [
        'customer_id', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'document_type',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
