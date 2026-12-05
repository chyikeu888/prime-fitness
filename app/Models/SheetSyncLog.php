<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SheetSyncLog extends Model
{
    protected $fillable = [
        'direction',
        'action',
        'status',
        'processed_count',
        'created_count',
        'updated_count',
        'deleted_count',
        'message',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
        'processed_count' => 'integer',
        'created_count' => 'integer',
        'updated_count' => 'integer',
        'deleted_count' => 'integer',
    ];
}
