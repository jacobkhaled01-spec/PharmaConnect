<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndReservationRulesTest extends TestCase
{
    use RefreshDatabase;

    private Pharmacy $shifa;

    private Pharmacy $amal;

    private PharmacyMedicine $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        [$this->shifa, $this->amal] = Pharmacy::orderBy('id')->get()->all();
        $this->stock = PharmacyMedicine::where('pharmacy_id', $this->shifa->id)->first();
    }

    private function reserve(int $quantity = 2, array $headers = [], array $extra = []): array
    {
        $data = $this->postJson('/api/v1/reservations', [
            'pharmacy_medicine_id' => $this->stock->id,
            'quantity' => $quantity,
        ] + $extra, $headers)->assertCreated()->json('data');
        $this->app['auth']->forgetGuards();

        return $data;
    }

    private function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    // ---- 1. كلمة المرور ----

    public function test_password_cannot_be_changed_by_knowing_the_email(): void
    {
        foreach (['/api/v1/auth/profile/update', '/api/v1/auth/profile'] as $path) {
            $this->putJson($path, ['email' => 'admin@pharmaconnect.ye', 'password' => 'hacked123'])
                ->assertUnauthorized();
        }

        $this->assertTrue(Hash::check('password123', User::where('role', 'admin')->first()->password));
    }

    public function test_email_in_body_never_selects_another_account(): void
    {
        $patient = User::where('role', 'patient')->first();

        $this->putJson('/api/v1/auth/profile/update', [
            'email' => 'admin@pharmaconnect.ye', 'name' => 'اسم جديد',
        ], $this->bearer($patient))->assertOk()->assertJsonPath('data.user.id', $patient->id);

        $this->assertSame('مشرف النظام المركزي', User::where('role', 'admin')->first()->name);
    }

    public function test_changing_password_requires_the_current_one(): void
    {
        $patient = User::where('role', 'patient')->first();
        $headers = $this->bearer($patient);

        $this->putJson('/api/v1/auth/profile', ['password' => 'newpass123'], $headers)->assertUnprocessable();
        $this->putJson('/api/v1/auth/profile', ['password' => 'newpass123', 'current_password' => 'wrong'], $headers)->assertUnprocessable();
        $this->putJson('/api/v1/auth/profile', ['password' => 'newpass123', 'current_password' => 'password123'], $headers)->assertOk();

        $this->assertTrue(Hash::check('newpass123', $patient->fresh()->password));
    }

    public function test_duplicate_phone_is_rejected_cleanly(): void
    {
        $patient = User::where('role', 'patient')->first();

        $this->putJson('/api/v1/auth/profile/update', ['phone' => '+967771111111'], $this->bearer($patient))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    // ---- 2. مفتاح الربط ----

    public function test_partner_api_rejects_pharmacy_id_without_key(): void
    {
        $body = ['pharmacy_id' => $this->shifa->id, 'medicine_id' => $this->stock->medicine_id, 'available_quantity' => 0];
        $id = ['X-Pharmacy-Id' => (string) $this->shifa->id];

        $this->postJson('/api/v1/partner/inventory/update-item', $body, $id)->assertUnauthorized();
        $this->postJson('/api/v1/partner/inventory/update-item', $body, $id + ['X-Api-Key' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/v1/partner/inventory/sync', $body, $id)->assertUnauthorized();
        $this->getJson('/api/v1/partner/reservations', $id)->assertUnauthorized();
        $this->postJson('/api/v1/partner/reservations/1/fulfill', [], $id)->assertUnauthorized();

        $this->assertSame(15, $this->stock->fresh()->available_quantity);
    }

    public function test_partner_key_only_affects_its_own_pharmacy(): void
    {
        $key = $this->amal->regenerateApiKey();

        // محاولة تعديل مخزون الشفاء بمفتاح الأمل
        $this->postJson('/api/v1/partner/inventory/update-item', [
            'pharmacy_id' => $this->shifa->id, 'medicine_id' => $this->stock->medicine_id, 'available_quantity' => 1,
        ], ['X-Api-Key' => $key, 'X-Pharmacy-Id' => (string) $this->shifa->id])->assertOk();

        $this->assertSame(15, $this->stock->fresh()->available_quantity);
        $this->assertSame(1, PharmacyMedicine::where('pharmacy_id', $this->amal->id)
            ->where('medicine_id', $this->stock->medicine_id)->value('available_quantity'));

        $reservation = $this->reserve();
        $this->postJson("/api/v1/partner/reservations/{$reservation['id']}/fulfill", [], ['X-Api-Key' => $key])->assertNotFound();
    }

    public function test_pharmacist_generates_key_once_and_regenerating_revokes_the_old_one(): void
    {
        $this->actingAs($this->shifa->user);
        $first = $this->post('/pharmacy/api-key')->assertRedirect()->getSession()->get('api_key');
        $this->get('/pharmacy/inventory')->assertSee($first);
        $this->get('/pharmacy/inventory')->assertDontSee($first);
        $this->assertDatabaseMissing('pharmacies', ['api_key_hash' => $first]);

        $this->getJson('/api/v1/partner/reservations', ['X-Api-Key' => $first])->assertOk();
        $this->post('/pharmacy/api-key');
        $this->getJson('/api/v1/partner/reservations', ['X-Api-Key' => $first])->assertUnauthorized();
    }

    public function test_partner_cannot_fulfill_a_cancelled_reservation(): void
    {
        $key = $this->shifa->regenerateApiKey();
        $reservation = $this->reserve();
        $this->postJson("/api/v1/reservations/{$reservation['id']}/cancel", ['reservation_code' => $reservation['reservation_code']])->assertOk();

        $this->postJson("/api/v1/partner/reservations/{$reservation['id']}/fulfill", [], ['X-Api-Key' => $key])->assertStatus(400);
        $this->assertSame('cancelled', Reservation::find($reservation['id'])->status);
    }

    // ---- 3. عزل الحجوزات في البوابة ----

    public function test_pharmacist_sees_only_own_reservations(): void
    {
        $code = $this->reserve()['reservation_code'];

        $this->actingAs($this->amal->user);
        foreach (['', '?pharmacy_id=all', "?pharmacy_id={$this->shifa->id}"] as $query) {
            $this->get('/pharmacy/reservations'.$query)->assertOk()->assertDontSee($code)->assertDontSee($this->shifa->name);
        }

        $this->actingAs($this->shifa->user)->get('/pharmacy/reservations')->assertSee($code);
        $this->actingAs(User::where('role', 'admin')->first())->get('/pharmacy/reservations?pharmacy_id=all')->assertSee($code);
    }

    public function test_pharmacist_cannot_confirm_another_pharmacys_reservation(): void
    {
        $id = $this->reserve()['id'];

        $this->actingAs($this->amal->user)->post("/pharmacy/reservations/{$id}/confirm")->assertSessionHasErrors();
        $this->assertSame('pending', Reservation::find($id)->status);
    }

    public function test_account_without_pharmacy_cannot_use_the_portal(): void
    {
        $patient = User::where('role', 'patient')->first();
        $id = $this->reserve()['id'];

        $this->actingAs($patient);
        $this->get('/pharmacy/reservations')->assertForbidden();
        $this->get('/pharmacy/inventory')->assertForbidden();
        $this->post("/pharmacy/reservations/{$id}/confirm")->assertForbidden();
        $this->post('/pharmacy/api-key')->assertForbidden();
    }

    public function test_guest_cannot_discover_reservations_by_phone_or_id(): void
    {
        $reservation = $this->reserve(1, [], ['patient_name' => 'زائر', 'patient_phone' => '777888999']);

        $this->getJson('/api/v1/reservations/my?phone=777888999')->assertOk()->assertJsonPath('count', 0);
        $this->getJson("/api/v1/reservations/{$reservation['id']}")->assertNotFound();
        $this->getJson("/api/v1/reservations/{$reservation['reservation_code']}")->assertOk();
        $this->getJson("/api/v1/reservations/my?codes={$reservation['reservation_code']}")->assertJsonPath('count', 1);
    }

    // ---- 4. انتهاء المهلة ----

    public function test_expired_reservation_is_released_without_a_scheduler(): void
    {
        $this->stock->update(['available_quantity' => 10]);
        $reservation = $this->reserve(10);
        $this->assertSame('out_of_stock', $this->stock->fresh()->status);

        $this->travel(31)->minutes();
        $this->getJson('/api/v1/medicines/search?q=Panadol')->assertOk()->assertJsonPath('count', 2);

        $this->assertSame('expired', Reservation::find($reservation['id'])->status);
        $this->assertSame(10, $this->stock->fresh()->available_quantity);
        $this->assertSame('available', $this->stock->fresh()->status);

        // لا تُعاد الكمية مرتين
        $this->artisan('reservations:expire')->assertSuccessful();
        $this->assertSame(10, $this->stock->fresh()->available_quantity);
    }

    public function test_scheduled_command_expires_only_overdue_reservations(): void
    {
        $old = $this->reserve(2);
        $this->travel(20)->minutes();
        $new = $this->reserve(3);
        $this->travel(11)->minutes();

        $this->artisan('reservations:expire')->assertSuccessful();

        $this->assertSame('expired', Reservation::find($old['id'])->status);
        $this->assertSame('pending', Reservation::find($new['id'])->status);
        $this->assertSame(12, $this->stock->fresh()->available_quantity);
    }

    public function test_expired_reservation_cannot_be_confirmed_or_cancelled(): void
    {
        $reservation = $this->reserve();
        $this->travel(31)->minutes();

        $this->actingAs($this->shifa->user)->post("/pharmacy/reservations/{$reservation['id']}/confirm")->assertSessionHasErrors();
        $this->postJson("/api/v1/reservations/{$reservation['id']}/cancel", ['reservation_code' => $reservation['reservation_code']])->assertUnprocessable();
        $this->assertSame(15, $this->stock->fresh()->available_quantity);
    }

    // ---- 5. الإلغاء ----

    public function test_owner_can_cancel_and_stock_returns_once(): void
    {
        $headers = $this->bearer(User::where('role', 'patient')->first());
        $reservation = $this->reserve(2, $headers);
        $this->assertSame(13, $this->stock->fresh()->available_quantity);

        $this->postJson("/api/v1/reservations/{$reservation['id']}/cancel", [], $headers)
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/v1/reservations/{$reservation['id']}/cancel", [], $headers)->assertUnprocessable();

        $this->assertSame(15, $this->stock->fresh()->available_quantity);
    }

    public function test_strangers_cannot_cancel_a_reservation(): void
    {
        // المريض الأول تحديداً، لأن الكود السابق كان يعتبر كل زائر هو المريض الأول
        $reservation = $this->reserve(2, $this->bearer(User::where('role', 'patient')->first()));
        $url = "/api/v1/reservations/{$reservation['id']}/cancel";

        $this->postJson($url)->assertUnauthorized();
        $this->postJson($url, ['reservation_code' => 'RES-WRONG1'])->assertUnprocessable();
        $this->postJson($url, [], $this->bearer(User::factory()->create(['role' => 'patient'])))->assertUnprocessable();

        $this->assertSame('pending', Reservation::find($reservation['id'])->status);
    }

    // ---- 7. المسافة ----

    public function test_distance_is_null_without_location_and_sorted_with_it(): void
    {
        $this->getJson('/api/v1/medicines/search?q=Panadol')->assertJsonPath('data.0.distance_km', null);

        // موقع قريب من صيدلية الأمل
        $data = $this->getJson('/api/v1/medicines/search?q=Panadol&lat=15.3620&lng=44.1790')->json('data');
        $this->assertSame([$this->amal->id, $this->shifa->id], array_column(array_column($data, 'pharmacy'), 'id'));
        $this->assertGreaterThan($data[0]['distance_km'], $data[1]['distance_km']);
    }

    // ---- 8. تسجيل صيدلية ----

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'د. اختبار', 'email' => 'new@pharmacy.test', 'phone' => '770999888',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234',
            'pharmacy_name' => 'صيدلية جديدة', 'license_number' => 'LIC-NEW-1',
            'address' => 'شارع الاختبار', 'latitude' => '15.35', 'longitude' => '44.2',
            'role' => 'admin', 'is_verified' => 1,
        ];
    }

    public function test_new_pharmacy_is_hidden_until_admin_verifies_it(): void
    {
        $this->get('/register')->assertOk()->assertSee('رقم الترخيص');
        $this->post('/register', $this->registration())->assertRedirect('/pharmacy/inventory');

        $pharmacy = Pharmacy::where('license_number', 'LIC-NEW-1')->firstOrFail();
        $this->assertFalse($pharmacy->is_verified);
        $this->assertSame('pharmacy', $pharmacy->user->role);
        $this->get('/pharmacy/inventory')->assertOk()->assertSee('قيد المراجعة');

        $medicine = Medicine::where('trade_name', 'Panadol Extra')->first();
        $this->post('/pharmacy/inventory/add', ['medicine_id' => $medicine->id, 'available_quantity' => 9, 'price' => 1000]);
        $stock = $pharmacy->pharmacyMedicines()->firstOrFail();

        $this->getJson('/api/v1/medicines/search?q=Panadol')->assertJsonPath('count', 2);
        $this->postJson('/api/v1/reservations', ['pharmacy_medicine_id' => $stock->id])->assertUnprocessable();

        $this->actingAs(User::where('role', 'admin')->first())->post("/admin/pharmacies/{$pharmacy->id}/toggle-verify");
        $this->getJson('/api/v1/medicines/search?q=Panadol')->assertJsonPath('count', 3);
    }

    public function test_registration_rejects_duplicates_and_creates_nothing(): void
    {
        $this->post('/register', $this->registration(['license_number' => 'PHARM-YE-2024-001']))->assertSessionHasErrors('license_number');
        $this->post('/register', $this->registration(['latitude' => '200']))->assertSessionHasErrors('latitude');
        $this->assertDatabaseMissing('users', ['email' => 'new@pharmacy.test']);
    }
}
