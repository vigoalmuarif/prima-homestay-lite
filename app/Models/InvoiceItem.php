<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'source_type',
        'source_id',
        'description_snapshot',
        'quantity',
        'unit_price_snapshot',
        'discount_amount',
        'line_total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_snapshot' => 'integer',
            'discount_amount' => 'integer',
            'line_total' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getItemDescriptionAttribute(): string
    {
        return $this->description_snapshot ?? '';
    }

    public function getUnitPriceAttribute(): int
    {
        return (int) ($this->unit_price_snapshot ?? 0);
    }

    public function getSubtotalAttribute(): int
    {
        return (int) ($this->line_total ?? 0);
    }
}
