<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $primaryKey = 'equipment_id';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'category',
        'serial_number',
        'size',
        'qr_token',
        'status',
        'usage_count',
        'max_usage_limit',
        'geographical_area',
        'proof_path',
        'proof_name',
        'group_size',
        'group_items',
    ];

    protected function casts(): array
    {
        return [
            'group_size' => 'integer',
            'group_items' => 'array',
        ];
    }
}
