<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PharmacyRegistrationController extends Controller
{
    /**
     * عرض شاشة تسجيل صيدلية جديدة
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * إنشاء حساب الصيدلي وصيدليته بحالة "قيد المراجعة" إلى أن يعتمدها المشرف
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
            'pharmacy_name' => 'required|string|max:255',
            'license_number' => 'required|string|max:100|unique:pharmacies,license_number',
            'address' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ], [
            'required' => 'يرجى تعبئة حقل :attribute.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'البريد الإلكتروني هذا مسجل مسبقاً في النظام.',
            'phone.unique' => 'رقم الهاتف هذا مسجل مسبقاً في النظام.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف أو أرقام.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'license_number.unique' => 'رقم الترخيص هذا مسجل لصيدلية أخرى.',
            'latitude.*' => 'خط العرض غير صحيح، ويجب أن يكون بين -90 و90.',
            'longitude.*' => 'خط الطول غير صحيح، ويجب أن يكون بين -180 و180.',
        ], [
            'name' => 'اسم الصيدلي المسؤول',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الهاتف',
            'password' => 'كلمة المرور',
            'pharmacy_name' => 'اسم الصيدلية',
            'license_number' => 'رقم الترخيص',
            'address' => 'العنوان',
            'latitude' => 'خط العرض',
            'longitude' => 'خط الطول',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'role' => 'pharmacy',
                'password' => Hash::make($validated['password']),
            ]);

            $user->pharmacy()->create([
                'name' => $validated['pharmacy_name'],
                'license_number' => $validated['license_number'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'is_active' => true,
                'is_verified' => false,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pharmacy.inventory')
            ->with('success', 'تم استلام طلب تسجيل الصيدلية. يمكنك تجهيز المخزون الآن، وستظهر للمرضى بعد اعتماد المشرف للترخيص.');
    }
}
