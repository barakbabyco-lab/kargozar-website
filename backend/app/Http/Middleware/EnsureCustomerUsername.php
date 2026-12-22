<?php

namespace App\\Http\\Middleware;

use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class EnsureCustomerUsername
{
    public function handle(Request $request, Closure $next): Response
    {
        // These endpoints are the only customer-authenticated paths available
        // before the mandatory username setup is completed.
        if ($request->is('api/v1/me') || $request->is('api/v1/me/username') || $request->is('api/v1/auth/logout')) {
            return $next($request);
        }

        $customer = $request->user();
        if ($customer && blank($customer->username)) {
            return response()->json([
                'error' => [
                    'code' => 'USERNAME_REQUIRED',
                    'message' => 'برای ادامه، ابتدا نام کاربری خود را ثبت کنید.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
