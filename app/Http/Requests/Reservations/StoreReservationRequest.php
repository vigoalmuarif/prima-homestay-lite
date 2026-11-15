<?php

namespace App\Http\Requests\Reservations;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('reservations.create') ?? true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'primary_guest_id' => ['required', 'exists:guests,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.room_id' => ['required', 'exists:rooms,id'],
            'rooms.*.check_in_date' => ['required', 'date'],
            'rooms.*.check_out_date' => ['required', 'date', 'after:rooms.*.check_in_date'],
            'rooms.*.guest_count' => ['required', 'integer', 'min:1'],
            'rooms.*.notes' => ['nullable', 'string', 'max:500'],
            
            // Optional Vehicle Rental (Homestay-provided from Services master)
            'vehicle_rentals' => ['nullable', 'array'],
            'vehicle_rentals.*.service_id' => ['nullable', 'exists:services,id'],
            'vehicle_rentals.*.vehicle_description' => ['nullable', 'string', 'max:255'],
            'vehicle_rentals.*.vehicle_name_snapshot' => ['nullable', 'string', 'max:255'],
            'vehicle_rentals.*.daily_rate_snapshot' => ['nullable', 'integer', 'min:0'],
            'vehicle_rentals.*.quantity' => ['nullable', 'integer', 'min:1'],
            'vehicle_rentals.*.rental_days' => ['nullable', 'integer', 'min:1'],
            'vehicle_rentals.*.rental_start_at' => ['nullable', 'date'],
            'vehicle_rentals.*.rental_end_at' => ['nullable', 'date'],
            'vehicle_rentals.*.agreed_price' => ['nullable', 'integer', 'min:0'],
            'vehicle_rentals.*.notes' => ['nullable', 'string', 'max:500'],

            // Single Vehicle Rental backward compatibility
            'vehicle_rental' => ['nullable', 'array'],
            'vehicle_rental.service_id' => ['nullable', 'exists:services,id'],
            'vehicle_rental.vehicle_description' => ['nullable', 'string', 'max:255'],
            'vehicle_rental.vehicle_name_snapshot' => ['nullable', 'string', 'max:255'],
            'vehicle_rental.daily_rate_snapshot' => ['nullable', 'integer', 'min:0'],
            'vehicle_rental.quantity' => ['nullable', 'integer', 'min:1'],
            'vehicle_rental.rental_days' => ['nullable', 'integer', 'min:1'],
            'vehicle_rental.rental_start_at' => ['nullable', 'date'],
            'vehicle_rental.rental_end_at' => ['nullable', 'date', 'after:vehicle_rental.rental_start_at'],
            'vehicle_rental.agreed_price' => ['nullable', 'integer', 'min:0'],
            'vehicle_rental.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'primary_guest_id' => 'Tamu Utama',
            'rooms.*.room_id' => 'Kamar',
            'rooms.*.check_in_date' => 'Tanggal Check-in',
            'rooms.*.check_out_date' => 'Tanggal Check-out',
            'rooms.*.guest_count' => 'Jumlah Tamu',
            'vehicle_rental.vehicle_description' => 'Deskripsi Kendaraan',
            'vehicle_rental.rental_start_at' => 'Waktu Mulai Sewa',
            'vehicle_rental.rental_end_at' => 'Waktu Selesai Sewa',
            'vehicle_rental.agreed_price' => 'Harga Sewa Disepakati',
        ];
    }
}

