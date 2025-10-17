<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plot extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_id',
        'lot_number',
        'status',            // 'vacant','reserved','occupied'
        'block_level',
        'description',
        'price',
        'occupant_name',
        'occupant_contact',
        'geojson',
    ];

    protected $casts = [
       
    'geojson' => 'array',
    'price'   => 'decimal:2', // optional: ensures precise 2dp serialization
];
 

    /**
     * Relationship: belongs to a section
     * Required for the /api/plots endpoint and admin map
     */
    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * Relationship: has many reservations
     */
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Scope: Only plots that are currently vacant
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'vacant');
    }

    /**
     * Helper: Mark the plot as reserved (used when creating a reservation)
     */
    public function markReserved(): void
    {
        if ($this->status !== 'occupied') {
            $this->status = 'reserved';
            $this->save();
        }
    }

    /**
     * Helper: Release the plot if it has no active reservations
     */
    public function releaseIfNoActiveReservations(): void
    {
        $hasActive = $this->reservations()
            ->whereIn('status', ['reserved', 'confirmed'])
            ->exists();

        if (!$hasActive && $this->status === 'reserved') {
            $this->status = 'vacant';
            $this->save();
        }
    }

    public function interments() {
    return $this->hasMany(\App\Models\Interment::class);
}
}
