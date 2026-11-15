<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_number',
        'primary_guest_id',
        'check_in_date',
        'check_out_date',
        'status',
        'notes',
        'checked_in_at',
        'checked_in_by',
        'checked_out_at',
        'checked_out_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'expired_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'check_in_date' => 'datetime',
            'check_out_date' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function primaryGuest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'primary_guest_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ReservationRoom::class);
    }

    public function vehicleRental(): HasOne
    {
        return $this->hasOne(ReservationVehicleRental::class);
    }

    public function vehicleRentals(): HasMany
    {
        return $this->hasMany(ReservationVehicleRental::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function rescheduleLogs(): HasMany
    {
        return $this->hasMany(ReservationRescheduleLog::class)->latest('id');
    }

    public function serviceTransactions(): HasMany
    {
        return $this->hasMany(ServiceTransaction::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function activeInvoice()
    {
        return $this->hasOne(Invoice::class)->ofMany([
            'id' => 'max',
        ], function ($query) {
            $query->where('status', '!=', \App\Enums\InvoiceStatus::VOID);
        });
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Total malam kamar yang disewa di seluruh kamar.
     */
    public function getTotalNightsAttribute(): int
    {
        return $this->rooms->sum(fn ($r) => $r->nights);
    }

    /**
     * Total biaya sewa kamar sebelum ekstra.
     */
    public function getTotalRoomChargeAttribute(): int
    {
        return $this->rooms->sum(fn ($r) => $r->total_charge);
    }
}

