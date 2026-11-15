<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationVehicleRental extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'service_id',
        'vehicle_name_snapshot',
        'daily_rate_snapshot',
        'quantity',
        'rental_days',
        'rental_start_at',
        'rental_end_at',
        'agreed_price',
        'status',
        'billing_type',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rental_start_at' => 'datetime',
            'rental_end_at' => 'datetime',
            'daily_rate_snapshot' => 'integer',
            'quantity' => 'integer',
            'rental_days' => 'integer',
            'agreed_price' => 'integer',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

