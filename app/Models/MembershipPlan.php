<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    protected $fillable = [
        'name',
        'duration_months',
        'student_price',
        'general_price',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'student_price' => 'integer',
        'general_price' => 'integer',
        'duration_months' => 'integer',
    ];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'plan_id');
    }

    public function getStudentPriceFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->student_price, 0, ',', '.');
    }

    public function getGeneralPriceFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->general_price, 0, ',', '.');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
