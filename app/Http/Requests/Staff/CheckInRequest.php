<?php

namespace App\Http\Requests\Staff;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi form check-in (route #34, PRD-Frontend.md §5.4). */
class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST], true);
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'identity_type' => ['nullable', 'in:ktp,passport'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'settle_remaining' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:cash,edc,transfer'],
        ];
    }
}
