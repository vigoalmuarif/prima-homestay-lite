<?php

namespace App\Http\Requests\Reservations;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_in_date' => ['required', 'string'],
            'check_out_date' => ['required', 'string'],
            'reschedule_reason' => ['required', 'string', 'min:3', 'max:500'],
            'rooms' => ['nullable', 'array'],
            'rooms.*.room_id' => ['required_with:rooms', 'integer', 'exists:rooms,id'],
            'rooms.*.guest_count' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'check_in_date.required' => 'Tanggal & jam check-in baru wajib diisi.',
            'check_out_date.required' => 'Tanggal & jam check-out baru wajib diisi.',
            'reschedule_reason.required' => 'Alasan penjadwalan ulang wajib diisi.',
            'reschedule_reason.min' => 'Alasan penjadwalan ulang minimal 3 karakter.',
            'rooms.*.room_id.exists' => 'Kamar yang dipilih tidak valid dalam sistem.',
        ];
    }
}
