<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'sumber_api',
    'external_id',
    'nama_bencana',
    'lokasi',
    'koordinat_lat',
    'koordinat_lng',
    'waktu_kejadian',
    'summary',
    'severity',
    'source_url',
])]
class DisasterEvent extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'koordinat_lat' => 'decimal:8',
            'koordinat_lng' => 'decimal:8',
            'waktu_kejadian' => 'datetime',
        ];
    }
}
