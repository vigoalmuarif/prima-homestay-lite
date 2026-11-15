<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'billing_type' => ['nullable', 'string', 'in:charge_to_room,paid_direct'],
            'transaction_date' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Pilih minimal satu layanan atau produk.',
            'items.min' => 'Pilih minimal satu layanan atau produk.',
            'items.*.service_id.required' => 'Layanan atau produk wajib dipilih.',
            'items.*.service_id.exists' => 'Layanan yang dipilih tidak valid.',
            'items.*.quantity.required' => 'Jumlah pesanan wajib diisi.',
            'items.*.quantity.min' => 'Jumlah pesanan minimal 1 unit.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            if (is_array($items)) {
                $serviceIds = array_filter(array_column($items, 'service_id'));
                if (count($serviceIds) !== count(array_unique($serviceIds))) {
                    $validator->errors()->add('items', 'Terdapat produk atau layanan yang dipilih lebih dari satu kali (duplikat). Gabungkan jumlah pesanan pada satu baris.');
                }
            }
        });
    }
}
