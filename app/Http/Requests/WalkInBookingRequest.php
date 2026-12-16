<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi booking walk-in oleh resepsionis (route #32, Fase 5).
 * Service-nya sudah dibuat pada Fase 3 (docs/TUGAS.md).
 */
class WalkInBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role, ['admin', 'receptionist'], true);
    }

    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id')->where('room_type_id', $this->integer('room_type_id')),
            ],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'identity_type' => ['nullable', 'in:ktp,passport'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'date_equals:'.now()->toDateString()],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer', 'min:0', 'max:20'],
            'payment_scheme' => ['required', 'in:full,dp_50'],
            'payment_method' => ['required', 'in:va,qris,ewallet,transfer,cash,edc'],
            'check_in_now' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Walk-in tanpa email tetap valid (kolom bookings.customer_email NOT NULL).
        $this->merge([
            'customer_email' => $this->input('customer_email') ?: 'walkin@hotel.local',
        ]);
    }

    public function messages(): array
    {
        return [
            'check_in_date.date_equals' => 'Check-in di tempat (walk-in) hanya untuk hari ini. Pemesanan tanggal mendatang wajib melalui reservasi online.',
        ];
    }

    /** Hanya kamar fisik yang masih available yang boleh dipilih. */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $room = Room::find($this->integer('room_id'));

            if ($room !== null && $room->status !== Room::STATUS_AVAILABLE) {
                $validator->errors()->add('room_id', 'Kamar harus berstatus available.');
            }
        });
    }
}
