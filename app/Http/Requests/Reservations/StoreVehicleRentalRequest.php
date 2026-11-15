<?php

namespace App\Http\Requests\Reservations;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! auth()->check()) {
            return true;
        }

        return $this->user()?->can('reservations.update')
            || $this->user()?->can('reservations.create')
            || $this->user()?->can('services.usage.create');
    }

    public function rules(): array
    {
        return [
            'service_id' => ['required', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'rental_start_at' => ['required', 'date'],
            'rental_end_at' => ['required', 'date', 'after_or_equal:rental_start_at'],
            'billing_type' => ['required', 'string', 'in:charge_to_room,paid_direct'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Silakan pilih unit kendaraan yang disewa.',
            'service_id.exists' => 'Kendaraan yang dipilih tidak valid dalam sistem.',
            'quantity.required' => 'Jumlah unit kendaraan wajib diisi.',
            'quantity.min' => 'Jumlah unit minimal 1.',
            'rental_start_at.required' => 'Tanggal & jam mulai sewa wajib diisi.',
            'rental_end_at.required' => 'Tanggal & jam selesai sewa wajib diisi.',
            'rental_end_at.after_or_equal' => 'Waktu selesai sewa tidak boleh sebelum waktu mulai sewa.',
        ];
    }
}
