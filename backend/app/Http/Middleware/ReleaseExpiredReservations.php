<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\ReservationRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * إنهاء الحجوزات المتأخرة قبل معالجة الطلب، حتى يبقى المخزون والحالة صحيحين
 * وإن لم يكن مجدول المهام يعمل (التشغيل المحلي، أو خمول الخادم السحابي المجاني).
 */
class ReleaseExpiredReservations
{
    public function __construct(
        protected ReservationRepositoryInterface $reservations
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        rescue(fn () => $this->reservations->expirePendingReservations());

        return $next($request);
    }
}
