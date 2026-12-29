<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Pharmacy extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'license_number',
        'phone',
        'address',
        'latitude',
        'longitude',
        'is_active',
        'is_verified',
    ];

    protected $hidden = [
        'api_key_hash',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * توليد مفتاح ربط جديد وإبطال السابق. يُحفظ التجزئة فقط، فلا يمكن عرض المفتاح مرة أخرى.
     */
    public function regenerateApiKey(): string
    {
        $key = 'pck_'.Str::random(48);
        $this->forceFill(['api_key_hash' => hash('sha256', $key)])->save();

        return $key;
    }

    public static function findByApiKey(string $key): ?self
    {
        return static::where('api_key_hash', hash('sha256', $key))->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pharmacyMedicines(): HasMany
    {
        return $this->hasMany(PharmacyMedicine::class);
    }

    public function medicines(): BelongsToMany
    {
        return $this->belongsToMany(Medicine::class, 'pharmacy_medicines')
            ->withPivot(['id', 'available_quantity', 'price', 'status'])
            ->withTimestamps();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
