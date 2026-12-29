<?php

use App\Repositories\Contracts\ReservationRepositoryInterface;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// إلغاء الحجوزات المنتهية وإعادة كمياتها للمخزون (REQ-RES-05)
Artisan::command('reservations:expire', function (ReservationRepositoryInterface $reservations) {
    $this->info("تم إنهاء {$reservations->expirePendingReservations()} حجز منتهي المهلة.");
})->purpose('Expire overdue reservations and restore their stock');

Schedule::command('reservations:expire')->everyMinute()->withoutOverlapping();
