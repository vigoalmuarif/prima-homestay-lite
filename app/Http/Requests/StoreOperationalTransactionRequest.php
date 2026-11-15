<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOperationalTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (auth()->check()) {
            return auth()->user()->can('operations.create');
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transaction_type' => ['required', 'string', 'in:income,expense'],
            'category_id' => ['required', 'exists:operational_categories,id'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_type.required' => 'Pilih jenis transaksi kas (Pemasukan atau Pengeluaran).',
            'transaction_type.in' => 'Jenis transaksi tidak valid.',
            'category_id.required' => 'Pilih kategori operasional.',
            'category_id.exists' => 'Kategori operasional yang dipilih tidak valid.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Format tanggal transaksi tidak valid.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.min' => 'Nominal transaksi minimal Rp 1.',
            'description.required' => 'Keterangan transaksi wajib diisi.',
            'description.max' => 'Keterangan transaksi maksimal 1000 karakter.',
            'attachment.file' => 'Bukti transaksi harus berupa berkas file.',
            'attachment.mimes' => 'Bukti transaksi harus berformat JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran berkas bukti transaksi maksimal 5 MB.',
        ];
    }
}
