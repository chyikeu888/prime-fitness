<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipAddon extends Model
{
    public const ADDITIONAL_NEW_CARD_CODE = 'additional_new_card';
    public const DEFAULT_ADDITIONAL_CARD_PRICE = 25000;

    protected $fillable = [
        'code',
        'name',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price'     => 'integer',
        'is_active' => 'boolean',
    ];

    public static function additionalNewCard(): self
    {
        return static::firstOrCreate(
            ['code' => self::ADDITIONAL_NEW_CARD_CODE],
            [
                'name'        => 'Additional New Card',
                'description' => 'Denda jika kartu member yang digunakan untuk perpanjang member hilang',
                'price'       => self::DEFAULT_ADDITIONAL_CARD_PRICE,
                'is_active'   => true,
            ]
        );
    }

    public function getPriceFormattedAttribute(): string
    {
        return 'Rp ' . number_format((int) $this->price, 0, ',', '.');
    }
}
