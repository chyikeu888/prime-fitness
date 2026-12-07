<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use Notifiable;

    protected $table = 'members';

    protected $fillable = [
        'member_code',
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
        'last_reminder_at',
        'notes',
        'birth_date',
        'address',
        'gender',
        'height_cm',
        'weight_kg',
        'fitness_level',
        'fitness_goal',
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
    ];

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
        if (!$this->end_date) return 0;
        $remaining = now()->diffInDays($this->end_date, false);
        return max(0, (int) $remaining);
    }

    public function getProgressPercentAttribute(): int
    {
        if (!$this->start_date || !$this->end_date) return 0;
        $total = $this->start_date->diffInDays($this->end_date);
        if ($total <= 0) return 0;
        $elapsed = $this->start_date->diffInDays(now());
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
        if (!$this->end_date) return;
        $days = $this->days_remaining;
        if ($days <= 0) {
            $this->status = 'expired';
        } elseif ($days <= 7) {
            $this->status = 'expiring';
        } else {
            $this->status = 'active';
        }
        $this->saveQuietly();
    }

    public static function generateMemberCode(): string
    {
        $year = now()->year;
        $last = static::whereYear('created_at', $year)->max('id') ?? 0;
        return 'PRM-' . $year . '-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->full_name)) ?: ['M'];
        return strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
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
        if (!$this->height_cm || !$this->weight_kg || $this->height_cm <= 0 || $this->weight_kg <= 0) {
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

        // Map BMI 14..38 onto 4%..96% along the 4-zone scale bar
        $percent = max(4, min(96, round((($bmi - 14) / 24) * 100, 1)));

        if ($bmi < 18.5) {
            return ['label' => 'Underweight', 'key' => 'under', 'percent' => $percent];
        }
        if ($bmi < 25) {
            return ['label' => 'Normal', 'key' => 'normal', 'percent' => $percent];
        }
        if ($bmi < 30) {
            return ['label' => 'Overweight', 'key' => 'over', 'percent' => $percent];
        }

        return ['label' => 'Obesity', 'key' => 'obesity', 'percent' => $percent];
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
