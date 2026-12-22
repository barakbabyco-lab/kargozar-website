<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['mobile', 'username', 'full_name', 'status', 'first_name', 'last_name', 'father_name', 'birth_date', 'place_of_issue', 'identity_number', 'national_code', 'email', 'postal_address', 'postal_code', 'secondary_phone_1', 'secondary_phone_2'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return [
            'mobile_verified_at' => 'datetime',
        ];
    }

    public function businessMemberships(): HasMany
    {
        return $this->hasMany(BusinessMembership::class);
    }

    public function serviceRequests()
    {
        return $this->hasMany(ServiceRequest::class);
    }
}
