<?php

namespace App\Services\AccountingV2;

use Illuminate\Http\Request;

class AccessService
{
    public function canOverrideItemPricing(Request $request): bool
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership) {
            return false;
        }

        if (in_array($membership->role, ['owner', 'admin'], true)) {
            return true;
        }

        $permissions = $membership->permissions ?? [];
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true) ?: [];
        }

        return data_get($permissions, 'accounting_v2.price_override') === true;
    }
}
