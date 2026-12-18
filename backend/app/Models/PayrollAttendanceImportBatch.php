<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollAttendanceImportBatch extends Model
{
    protected $fillable = [
        'business_id', 'content_hash', 'source_name', 'status', 'row_count',
        'valid_count', 'invalid_count', 'rows', 'created_by_customer_id', 'committed_at',
    ];

    protected function casts(): array
    {
        return ['rows' => 'array', 'committed_at' => 'datetime'];
    }
}