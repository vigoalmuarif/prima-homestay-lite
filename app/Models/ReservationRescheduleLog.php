<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationRescheduleLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'old_check_in_date',
        'old_check_out_date',
        'new_check_in_date',
        'new_check_out_date',
        'old_rooms_summary',
        'new_rooms_summary',
        'old_vehicle_summary',
        'new_vehicle_summary',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'old_check_in_date' => 'datetime',
            'old_check_out_date' => 'datetime',
            'new_check_in_date' => 'datetime',
            'new_check_out_date' => 'datetime',
            'old_rooms_summary' => 'array',
            'new_rooms_summary' => 'array',
            'old_vehicle_summary' => 'array',
            'new_vehicle_summary' => 'array',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
