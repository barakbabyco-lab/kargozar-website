<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\BusinessMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveBusinessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $businessId = $request->route('business') ?? $request->header('X-Business-Id');

        if (! is_numeric($businessId) || ! $request->user()) {
            return response()->json([
                'error' => [
                    'code' => 'BUSINESS_CONTEXT_REQUIRED',
                    'message' => 'ابتدا کسب‌وکار فعال را انتخاب کنید.',
                ],
            ], 422);
        }

        $membership = BusinessMembership::query()
            ->with('business')
            ->where('business_id', (int) $businessId)
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->where('status', 'active')
            ->first();

        if (! $membership || ! $membership->business || $membership->business->status !== 'active') {
            return response()->json([
                'error' => [
                    'code' => 'BUSINESS_NOT_FOUND',
                    'message' => 'به این فضای کسب‌وکار دسترسی ندارید.',
                ],
            ], 404);
        }

        $business = $membership->business;
        $request->attributes->set('current_business', $business);
        $request->attributes->set('business_membership', $membership);
        app()->instance(Business::class, $business);

        return $next($request);
    }
}
