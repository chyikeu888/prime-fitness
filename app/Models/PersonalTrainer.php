<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PersonalTrainer extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'short_name',
        'subtitle',
        'is_certified',
        'specialties',
        'session_packages',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_certified'     => 'boolean',
        'is_active'        => 'boolean',
        'specialties'      => 'array',
        'session_packages' => 'array',
        'sort_order'       => 'integer',
    ];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'personal_trainer_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'personal_trainer_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Default active duration in days based on session count.
     */
    public static function defaultExpiryDaysForSessions(int $sessions): int
    {
        return match ($sessions) {
            6       => 21,
            12      => 42,
            18      => 63,
            default => max(7, (int) round($sessions * 3.5)),
        };
    }

    /**
     * Find a session package for the given session count.
     *
     * @return array{sessions: int, bonus_sessions: int, price: int, expiry_days: int}|null
     */
    public function findSessionPackage(int $sessions): ?array
    {
        foreach (($this->session_packages ?? []) as $pkg) {
            if ((int) ($pkg['sessions'] ?? 0) === $sessions) {
                $pkgSessions = (int) $pkg['sessions'];
                $expiryDays = (int) ($pkg['expiry_days'] ?? 0);

                return [
                    'sessions'       => $pkgSessions,
                    'bonus_sessions' => (int) ($pkg['bonus_sessions'] ?? 0),
                    'price'          => (int) ($pkg['price'] ?? 0),
                    'expiry_days'    => $expiryDays > 0 ? $expiryDays : static::defaultExpiryDaysForSessions($pkgSessions),
                ];
            }
        }

        return null;
    }

    /**
     * Format session package label, e.g. "12x sesi (+1 free sesi)".
     */
    public static function formatSessionLabel(?int $sessions, int $bonusSessions = 0): string
    {
        if (!$sessions) {
            return '';
        }

        return $bonusSessions > 0
            ? "{$sessions}x sesi (+free {$bonusSessions} sesi)"
            : "{$sessions}x sesi";
    }

    /**
     * Parse "none" (or empty) vs "{trainer_id}:{sessions}" selection into validated trainer & package data.
     *
     * @return array{trainer: ?self, trainer_id: ?int, sessions: ?int, bonus_sessions: int, price: int, expiry_days: int}
     */
    public static function parseSelection(?string $selection, string $errorField = 'pt_selection'): array
    {
        $raw = trim((string) $selection);
        if ($raw === '' || $raw === 'none') {
            return [
                'trainer'        => null,
                'trainer_id'     => null,
                'sessions'       => null,
                'bonus_sessions' => 0,
                'price'          => 0,
                'expiry_days'    => 0,
            ];
        }

        if (!preg_match('/^(\d+):(\d+)$/', $raw, $m)) {
            throw ValidationException::withMessages([
                $errorField => 'Pilihan Personal Trainer tidak valid.',
            ]);
        }

        $trainer = static::active()->find((int) $m[1]);
        $pkg = $trainer?->findSessionPackage((int) $m[2]);

        if (!$trainer || !$pkg) {
            throw ValidationException::withMessages([
                $errorField => 'Paket sesi Personal Trainer tidak ditemukan atau sudah tidak aktif.',
            ]);
        }

        return [
            'trainer'        => $trainer,
            'trainer_id'     => $trainer->id,
            'sessions'       => $pkg['sessions'],
            'bonus_sessions' => $pkg['bonus_sessions'],
            'price'          => $pkg['price'],
            'expiry_days'    => $pkg['expiry_days'],
        ];
    }
}
