<?php

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * التحقق من مفتاح الربط السري للصيدلية (X-Api-Key).
 * المفتاح وحده يحدد الصيدلية، ورقم الصيدلية المرسل في الطلب لا يُعتد به.
 */
class AuthenticatePartnerPharmacy
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-Api-Key', '');
        $pharmacy = $key !== '' ? Pharmacy::findByApiKey($key) : null;

        if (! $pharmacy) {
            return response()->json([
                'success' => false,
                'message' => 'مفتاح الربط البرمجي (X-Api-Key) مفقود أو غير صحيح.',
            ], 401);
        }

        if (! $pharmacy->is_active || ! $pharmacy->is_verified) {
            return response()->json([
                'success' => false,
                'message' => 'الصيدلية غير مفعلة أو لم تُعتمد بعد.',
            ], 403);
        }

        $request->attributes->set('partner_pharmacy', $pharmacy);

        return $next($request);
    }
}
