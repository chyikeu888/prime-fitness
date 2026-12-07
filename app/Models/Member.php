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
        $seq = (int) (static::max('id') ?? 0) + 1;

        do {
            $code = 'PRM-' . $year . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::where('member_code', $code)->exists());

        return $code;
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->full_name);
        return strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    }
}
