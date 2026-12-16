<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembuatan booking oleh tamu (route #14).
 * Aturan field mengikuti docs/KONTRAK-DATA.md §8.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route sudah dilindungi middleware `auth`; kepemilikan data diatur di controller.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'distinct', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'rooms' => ['required', 'integer', 'min:1', 'max:5'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],

            // "Pesan untuk orang lain" (PRD-Frontend §4.4 langkah 2).
            'book_for_other' => ['nullable', 'boolean'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],

            // Map add-on: [addon_id => quantity]. Nilai 0 diabaikan service.
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer', 'min:0', 'max:20'],

            'voucher_code' => ['nullable', 'string', 'max:50'],
            'payment_scheme' => ['required', 'in:full,dp_50'],
        ];
    }
}
