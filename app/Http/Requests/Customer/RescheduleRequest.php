<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Tanggal baru reschedule (route #21).
 * Aturan bisnis (maks 1x, H-3, kuota) divalidasi BookingService.
 */
class RescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'new_check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'new_check_out_date' => ['required', 'date_format:Y-m-d', 'after:new_check_in_date'],
            'new_room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ];
    }
}
