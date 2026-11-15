<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'guest_count',
        'room_type_name_snapshot',
        'room_price_snapshot',
        'meal_allowance_per_person_snapshot',
        'max_occupants_snapshot',
        'early_checkin_surcharge',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'datetime',
            'check_out_date' => 'datetime',
            'guest_count' => 'integer',
            'room_price_snapshot' => 'integer',
            'meal_allowance_per_person_snapshot' => 'integer',
            'max_occupants_snapshot' => 'integer',
            'early_checkin_surcharge' => 'integer',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Jumlah malam menginap kamar ini.
     */
    public function getNightsAttribute(): int
    {
        $in = Carbon::parse($this->check_in_date)->startOfDay();
        $out = Carbon::parse($this->check_out_date)->startOfDay();
        $diff = $in->diffInDays($out);

        return $diff > 0 ? (int) $diff : 1;
    }

    /**
     * Total biaya sewa kamar (harga malam x jumlah malam + surcharge).
     */
    public function getTotalChargeAttribute(): int
    {
        return ($this->room_price_snapshot * $this->nights) + $this->early_checkin_surcharge;
    }

    /**
     * Total pagu makan per hari untuk kamar ini (ADR 0002: pagu per orang * jumlah tamu).
     */
    public function getDailyMealAllowanceAttribute(): int
    {
        return $this->meal_allowance_per_person_snapshot * $this->guest_count;
    }
}

