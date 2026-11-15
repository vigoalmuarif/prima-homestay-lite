<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTransactionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_transaction_id',
        'service_id',
        'service_name_snapshot',
        'unit_price_snapshot',
        'cost_price_snapshot',
        'quantity',
        'line_total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_snapshot' => 'integer',
            'cost_price_snapshot' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(ServiceTransaction::class, 'service_transaction_id');
    }

    public function serviceTransaction(): BelongsTo
    {
        return $this->belongsTo(ServiceTransaction::class, 'service_transaction_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
