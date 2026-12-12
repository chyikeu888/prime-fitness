<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Member extends Authenticatable
{
    use Notifiable;

    public const REGISTRATION_FEE = 25000;

    protected $table = 'members';

    protected $fillable = [
        'member_code',
        'qr_token',
        'full_name',
        'phone',
        'email',
        'password',
        'category',
        'plan_id',
        'start_date',
        'end_date',
        'status',
        'payment_status',
        'requires_registration_fee',
        'registration_fee_paid_at',
        'last_reminder_at',
        'notes',
        'birth_date',
        'address',
        'gender',
        'height_cm',
        'weight_kg',
        'fitness_level',
        'fitness_goal',
        'archived_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'birth_date' => 'date',
        'last_reminder_at' => 'date',
        'height_cm' => 'float',
        'weight_kg' => 'float',
        'password' => 'hashed',
        'requires_registration_fee' => 'boolean',
        'registration_fee_paid_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_archived', function ($builder) {
            $builder->whereNull($builder->getModel()->qualifyColumn('archived_at'));
        });

        static::creating(function (Member $member) {
            if (empty($member->qr_token)) {
                $member->qr_token = static::generateQrToken();
            }
        });
    }

    public function scopeWithArchived($query)
    {
        return $query->withoutGlobalScope('not_archived');
    }

    public function scopeOnlyArchived($query)
    {
        return $query->withoutGlobalScope('not_archived')->whereNotNull($this->qualifyColumn('archived_at'));
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function shouldPayRegistrationFee(): bool
    {
        return (bool) $this->requires_registration_fee && $this->registration_fee_paid_at === null;
    }

    public function getDashboardMembershipActionLabel(?Carbon $today = null): string
    {
        if ($this->status === 'pending') {
            return 'MULAI MEMBERSHIP';
        }

        if ($this->end_date) {
            $today = ($today ?? now())->copy()->startOfDay();
            $daysDiff = $today->diffInDays($this->end_date->copy()->startOfDay(), false);

            if ($daysDiff >= 0) {
                return 'PERPANJANG MEMBERSHIP';
            }

            return abs($daysDiff) <= 30
                ? 'PERPANJANG MEMBERSHIP'
                : 'MULAI MEMBERSHIP';
        }

        return in_array($this->status, ['active', 'expiring'], true)
            ? 'PERPANJANG MEMBERSHIP'
            : 'MULAI MEMBERSHIP';
    }

    public static function generateQrToken(): string
    {
        do {
            $token = bin2hex(random_bytes(20));
        } while (static::withoutGlobalScope('not_archived')->where('qr_token', $token)->exists());

        return $token;
    }

    public function ensureQrToken(): string
    {
        if (empty($this->qr_token)) {
            $this->qr_token = static::generateQrToken();
            $this->saveQuietly();
        }

        return $this->qr_token;
    }

    public function getQrPayloadAttribute(): string
    {
        $token = $this->ensureQrToken();
        $sig = substr(hash_hmac('sha256', $token, (string) config('app.key')), 0, 16);

        return "PFM1.{$token}.{$sig}";
    }

    public static function verifyQrPayload(string $payload): ?self
    {
        $payload = trim($payload);
        if ($payload === '') {
            return null;
        }

        if (str_starts_with($payload, 'PFM1.')) {
            $parts = explode('.', $payload);
            if (count($parts) !== 3) {
                return null;
            }

            [, $token, $sig] = $parts;
            if ($token === '' || $sig === '') {
                return null;
            }

            $expected = substr(hash_hmac('sha256', $token, (string) config('app.key')), 0, 16);
            if (!hash_equals($expected, $sig)) {
                return null;
            }

            return static::where('qr_token', $token)->first();
        }

        return static::where('qr_token', $payload)->first();
    }

    /**
     * Evaluasi apakah member diizinkan check-in beserta alasan penolakan jika tidak aktif.
     *
     * @return array{allowed: bool, reason_title: ?string, reason_lines: array<int, string>}
     */
    public function evaluateCheckInAccess(): array
    {
        if ($this->status === 'pending') {
            return [
                'allowed'      => false,
                'reason_title' => 'BELUM BERLANGGANAN',
                'reason_lines' => [
                    'Member belum memiliki paket membership yang aktif.',
                    'Silakan selesaikan pembayaran atau aktivasi paket untuk mulai berlatih.',
                ],
            ];
        }

        if ($this->end_date) {
            $daysDiff = now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);
            if ($daysDiff >= 0) {
                return [
                    'allowed'      => true,
                    'reason_title' => null,
                    'reason_lines' => [],
                ];
            }

            return [
                'allowed'      => false,
                'reason_title' => 'MASA AKTIF HABIS',
                'reason_lines' => [
                    'Masa membership Anda telah berakhir.',
                    'Silakan perpanjang masa aktif untuk kembali berlatih.',
                ],
            ];
        }

        if (in_array($this->status, ['active', 'expiring'], true)) {
            return [
                'allowed'      => true,
                'reason_title' => null,
                'reason_lines' => [],
            ];
        }

        if ($this->status === 'expired') {
            return [
                'allowed'      => false,
                'reason_title' => 'MASA AKTIF HABIS',
                'reason_lines' => [
                    'Masa membership Anda telah berakhir.',
                    'Silakan perpanjang masa aktif untuk kembali berlatih.',
                ],
            ];
        }

        return [
            'allowed'      => false,
            'reason_title' => 'BELUM BERLANGGANAN',
            'reason_lines' => [
                'Member belum memiliki paket membership yang aktif.',
                'Silakan selesaikan pembayaran atau aktivasi paket untuk mulai berlatih.',
            ],
        ];
    }

    public function getRoleAttribute(): string
    {
        return 'member';
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function renewalReminders(): HasMany
    {
        return $this->hasMany(RenewalReminder::class);
    }

    public function getDaysRemainingAttribute(): int
    {
        if (!$this->end_date) {
            return 0;
        }

        $remaining = now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);

        return max(0, (int) $remaining);
    }

    public function getProgressPercentAttribute(): int
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }

        $total = $this->start_date->copy()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay());

        if ($total <= 0) {
            return 0;
        }

        $elapsed = max(0, $this->start_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false));

        return min(100, (int) round(($elapsed / $total) * 100));
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category === 'student' ? 'Pelajar' : 'Umum';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active' => 'Aktif',
            'expiring' => 'Hampir Habis',
            'expired' => 'Sudah Habis',
            'pending' => 'Menunggu Pembayaran',
            default => $this->status,
        };
    }

    public function updateMembershipStatus(): void
    {
        if (!$this->end_date) {
            return;
        }

        $days = now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);

        if ($days < 0) {
            $this->status = 'expired';
        } elseif ($days <= 7) {
            $this->status = 'expiring';
        } else {
            $this->status = 'active';
        }

        $this->saveQuietly();
    }

    /**
     * Hitung ringkasan status keanggotaan berdasarkan end_date (startOfDay).
     * Dipakai bersama oleh Dashboard Admin dan Analitik Member agar angkanya selalu sama.
     */
    public static function calculateEndDateStats(?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $members = static::query()->get(['id', 'end_date']);

        $active = 0;
        $expiring7 = 0;
        $expiring3 = 0;
        $activeOver3 = 0;
        $expired = 0;
        $recentExpired = 0;
        $inactive = 0;
        $longExpired = 0;
        $incomplete = 0;

        foreach ($members as $member) {
            if (!$member->end_date) {
                $incomplete++;
                continue;
            }

            $daysDiff = $today->diffInDays($member->end_date->copy()->startOfDay(), false);

            if ($daysDiff >= 0) {
                $active++;
                if ($daysDiff <= 7) {
                    $expiring7++;
                }
                if ($daysDiff <= 3) {
                    $expiring3++;
                } else {
                    $activeOver3++;
                }
            } else {
                $expired++;
                if ($daysDiff >= -5) {
                    $recentExpired++;
                } elseif ($daysDiff >= -20) {
                    $inactive++;
                } else {
                    $longExpired++;
                }
            }
        }

        return [
            'total'          => $members->count(),
            'active'         => $active,
            'expiring_7'     => $expiring7,
            'expiring_3'     => $expiring3,
            'active_over_3'  => $activeOver3,
            'expired'        => $expired,
            'recent_expired' => $recentExpired,
            'inactive'       => $inactive,
            'long_expired'   => $longExpired,
            'incomplete'     => $incomplete,
        ];
    }

    public static function generateMemberCode(): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $maxNumeric = static::withoutGlobalScope('not_archived')
                ->whereRaw("member_code != '' AND member_code NOT GLOB '*[^0-9]*'")
                ->max(DB::raw('CAST(member_code AS INTEGER)'));
        } else {
            $maxNumeric = static::withoutGlobalScope('not_archived')
                ->whereRaw("member_code REGEXP '^[0-9]+$'")
                ->max(DB::raw('CAST(member_code AS UNSIGNED)'));
        }

        $next = (int) ($maxNumeric ?? 0) + 1;

        while (static::withoutGlobalScope('not_archived')->where('member_code', (string) $next)->exists()) {
            $next++;
        }

        return (string) $next;
    }

    public static function createWithSequentialCode(array $attributes): self
    {
        $attempts = 0;

        while (true) {
            $attempts++;

            try {
                return DB::transaction(function () use ($attributes) {
                    if (DB::connection()->getDriverName() !== 'sqlite') {
                        static::withoutGlobalScope('not_archived')
                            ->whereRaw("member_code REGEXP '^[0-9]+$'")
                            ->lockForUpdate()
                            ->max('id');
                    }

                    $attributes['member_code'] = static::generateMemberCode();

                    return static::create($attributes);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempts >= 5) {
                    throw $e;
                }
            }
        }
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->full_name);

        return strtoupper(
            substr($words[0], 0, 1) .
            (isset($words[1]) ? substr($words[1], 0, 1) : '')
        );
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'male' => 'Laki-laki',
            'female' => 'Perempuan',
            default => 'Belum diisi',
        };
    }

    public function getFitnessLevelLabelAttribute(): string
    {
        return match ($this->fitness_level) {
            'beginner' => 'Beginner',
            'intermediate' => 'Intermediate',
            'advanced' => 'Advanced',
            default => 'Belum diisi',
        };
    }

    public function getBmiAttribute(): ?float
    {
        if (
            !$this->height_cm ||
            !$this->weight_kg ||
            $this->height_cm <= 0 ||
            $this->weight_kg <= 0
        ) {
            return null;
        }

        $heightM = $this->height_cm / 100;

        return round($this->weight_kg / ($heightM * $heightM), 1);
    }

    public function getBmiCategoryAttribute(): ?array
    {
        $bmi = $this->bmi;

        if ($bmi === null) {
            return null;
        }

        if ($bmi < 18.5) {
            $key = 'under';
            $label = 'Berat badan kurang';
        } elseif ($bmi < 25) {
            $key = 'normal';
            $label = 'Normal';
        } elseif ($bmi < 30) {
            $key = 'over';
            $label = 'Berat badan berlebih';
        } else {
            $key = 'obesity';
            $label = 'Obesitas';
        }

        $percent = max(4, min(96, round((($bmi - 14) / 24) * 100, 1)));

        return [
            'key' => $key,
            'label' => $label,
            'percent' => $percent,
        ];
    }

    public function getProfileCompletionAttribute(): array
    {
        $items = [
            ['label' => 'Nama lengkap', 'filled' => filled($this->full_name)],
            ['label' => 'Umur / Tanggal lahir', 'filled' => $this->birth_date !== null],
            ['label' => 'Gender', 'filled' => filled($this->gender)],
            ['label' => 'Tinggi badan', 'filled' => $this->height_cm !== null && $this->height_cm > 0],
            ['label' => 'Berat badan', 'filled' => $this->weight_kg !== null && $this->weight_kg > 0],
            ['label' => 'Fitness level', 'filled' => filled($this->fitness_level)],
            ['label' => 'Nomor WhatsApp', 'filled' => filled($this->phone)],
            ['label' => 'Target latihan', 'filled' => filled($this->fitness_goal)],
        ];

        $total = count($items);
        $completed = count(array_filter($items, fn (array $item) => $item['filled']));

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
        ];
    }
}