<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerDocument extends Model
{
    protected $fillable = [
        'customer_id',
        'title',
        'category',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
