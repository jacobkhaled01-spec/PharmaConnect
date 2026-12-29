<?php

/*
 * عملية مستقلة ترسل طلب حجز واحد عبر نواة التطبيق.
 * تنتظر لحظة بدء مشتركة حتى تتزاحم كل العمليات على السجل نفسه فعلياً.
 * الاستخدام: php reserve_worker.php <stock_id> <start_timestamp> [patient_phone]
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$request = Request::create('/api/v1/reservations', 'POST', [
    'pharmacy_medicine_id' => (int) $argv[1],
    'quantity' => 1,
    'patient_phone' => $argv[3] ?? null,
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$app->instance('request', $request);
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$delay = (float) $argv[2] - microtime(true);
if ($delay > 0) {
    usleep((int) ($delay * 1_000_000));
}

$response = $kernel->handle($request);

echo json_encode([
    'status' => $response->getStatusCode(),
    'message' => json_decode($response->getContent(), true)['message'] ?? null,
], JSON_UNESCAPED_UNICODE);
