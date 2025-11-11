<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plot extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_id',
        'section_code',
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
        'price'   => 'decimal:2',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function interments()
    {
        return $this->hasMany(Interment::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'vacant');
    }

    public function markReserved(): void
    {
        if ($this->status !== 'occupied') {
            $this->status = 'reserved';
            $this->save();
        }
    }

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

    public function latestApprovedApplication()
    {
        return $this->hasOne(Application::class, 'assigned_plot_id')
            ->where('status', 'approved')
            ->latestOfMany();
    }

    public function latestActiveReservation()
{
    return $this->hasOne(Reservation::class)
        ->whereIn('status', ['reserved', 'confirmed'])
        ->latestOfMany();
}
}
