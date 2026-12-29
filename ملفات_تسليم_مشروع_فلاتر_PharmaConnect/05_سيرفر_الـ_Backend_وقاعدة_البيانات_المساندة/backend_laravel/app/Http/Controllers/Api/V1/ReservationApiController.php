<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class ReservationApiController extends Controller
{
    public function __construct(
        protected ReservationService $reservationService
    ) {}

    /**
     * استخراج هوية المستخدم المصادق سواء عبر Sanctum Middleware أو Bearer Token الممرر
     */
    protected function resolveUser(Request $request): ?User
    {
        if ($user = $request->user()) {
            return $user;
        }

        if ($user = auth('sanctum')->user()) {
            return $user;
        }

        if ($bearerToken = $request->bearerToken()) {
            $accessToken = PersonalAccessToken::findToken($bearerToken);
            if ($accessToken && $accessToken->tokenable instanceof User) {
                return $accessToken->tokenable;
            }
        }

        return null;
    }

    /**
     * إنشاء حجز مؤقت للدواء محمي بالتزامن وقفل الصفوف
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pharmacy_medicine_id' => 'required|exists:pharmacy_medicines,id',
            'quantity' => 'nullable|integer|min:1|max:10',
            'ttl_minutes' => 'nullable|integer|min:10|max:60',
            'patient_name' => 'nullable|string|max:100',
            'patient_phone' => 'nullable|string|max:30',
        ]);

        $user = $this->resolveUser($request);
        if (! $user) {
            $patientName = ! empty($validated['patient_name']) ? trim($validated['patient_name']) : 'مريض زائر';
            $patientPhone = ! empty($validated['patient_phone']) ? trim($validated['patient_phone']) : null;

            if ($patientPhone) {
                $cleanPhone = preg_replace('/[^0-9]/', '', $patientPhone);
                $user = User::where('phone', $patientPhone)
                    ->orWhere('phone', $cleanPhone)
                    ->first();
            }

            if (! $user) {
                // معرف عشوائي لا يتكرر بين الطلبات المتزامنة، بخلاف uniqid المعتمد على الوقت
                $guest = [
                    'name' => $patientName,
                    'email' => 'guest_'.Str::uuid()->getHex().'@pharmaconnect.ye',
                    'role' => 'patient',
                    'password' => bcrypt(Str::random(40)),
                ];

                // طلبان متزامنان بالرقم نفسه ينتهيان إلى حساب واحد
                $user = $patientPhone
                    ? User::createOrFirst(['phone' => $patientPhone], $guest)
                    : User::create($guest);
            }
        }
        $userId = $user->id;
        $pharmacyMedicineId = (int) $validated['pharmacy_medicine_id'];
        $quantity = (int) ($validated['quantity'] ?? 1);
        $ttlMinutes = (int) ($validated['ttl_minutes'] ?? 30);

        try {
            $reservation = $this->reservationService->createReservation(
                $userId,
                $pharmacyMedicineId,
                $quantity,
                $ttlMinutes
            );

            return response()->json([
                'success' => true,
                'message' => 'تم الحجز المؤقت بنجاح. يرجى التوجه للصيدلية قبل انتهاء المهلة الزمنية.',
                'data' => new ReservationResource($reservation),
            ], 201);
        } catch (QueryException $e) {
            // لا تُكشف تفاصيل قاعدة البيانات للعميل
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'الخادم مشغول حالياً، يرجى المحاولة بعد لحظات.',
            ], 503);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * استعراض قائمة حجوزات المريض الحالية والسابقة
     */
    public function myReservations(Request $request): JsonResponse
    {
        // 1. الأولوية المطلقة للمستخدم المصادق (سواء عبر جلسة Sanctum أو Bearer Token)
        $user = $this->resolveUser($request);
        if ($user) {
            $codes = $request->query('codes');
            if ($codes) {
                $codeList = array_filter(array_map('trim', explode(',', $codes)));
                if (! empty($codeList)) {
                    Reservation::whereIn('reservation_code', $codeList)
                        ->where(function ($q) {
                            $q->whereNull('user_id')
                                ->orWhere('user_id', 0)
                                ->orWhereHas('user', function ($uq) {
                                    $uq->where('email', 'like', 'guest_%');
                                });
                        })
                        ->update(['user_id' => $user->id]);
                }
            }

            $reservations = $this->reservationService->getUserReservations($user->id);

            return response()->json([
                'success' => true,
                'count' => $reservations->count(),
                'data' => ReservationResource::collection($reservations),
            ]);
        }

        // 2. الزائر: لا يرى إلا الحجوزات التي يملك رموزها. لا يُقبل البحث برقم الهاتف
        // لأنه معلومة غير سرية تكشف حجوزات الآخرين ورموزها.
        $codeList = array_filter(array_map('trim', explode(',', (string) $request->query('codes', ''))));

        $reservations = empty($codeList)
            ? collect()
            : Reservation::with(['pharmacy', 'reservationItems.pharmacyMedicine.medicine'])
                ->whereIn('reservation_code', $codeList)
                ->latest()
                ->get();

        return response()->json([
            'success' => true,
            'count' => $reservations->count(),
            'data' => ReservationResource::collection($reservations),
        ]);
    }

    /**
     * إلغاء الحجز من قِبل صاحبه: المستخدم المسجل، أو الزائر الذي يرسل رمز الحجز
     */
    public function cancel(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate(['reservation_code' => 'nullable|string|max:50']);
        $code = $validated['reservation_code'] ?? null;
        $user = $this->resolveUser($request);

        if (! $user && ! $code) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تسجيل الدخول أو إرسال رمز الحجز لإلغائه.',
            ], 401);
        }

        try {
            $reservation = $this->reservationService->cancelReservation($id, $user?->id, $code);

            return response()->json([
                'success' => true,
                'message' => 'تم إلغاء الحجز وإعادة الكمية لمخزون الصيدلية.',
                'data' => new ReservationResource($reservation),
            ]);
        } catch (QueryException $e) {
            // لا تُكشف تفاصيل قاعدة البيانات للعميل
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'الخادم مشغول حالياً، يرجى المحاولة بعد لحظات.',
            ], 503);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * استعلام تفصيلي عن حالة حجز معين برمزه، أو بمعرفه الرقمي لصاحبه المسجل فقط
     */
    public function show(string $codeOrId, Request $request): JsonResponse
    {
        // المعرف الرقمي متسلسل ويسهل تخمينه، فلا يكفي وحده لكشف الحجز ورمزه
        $user = ctype_digit($codeOrId) ? $this->resolveUser($request) : null;

        $reservation = Reservation::with(['pharmacy', 'reservationItems.pharmacyMedicine.medicine'])
            ->where(function ($q) use ($codeOrId, $user) {
                $q->where('reservation_code', $codeOrId);
                if ($user) {
                    $q->orWhere(fn ($own) => $own->where('id', (int) $codeOrId)->where('user_id', $user->id));
                }
            })
            ->first();

        if (! $reservation) {
            return response()->json([
                'success' => false,
                'message' => 'الحجز غير موجود.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ReservationResource($reservation),
        ]);
    }
}
