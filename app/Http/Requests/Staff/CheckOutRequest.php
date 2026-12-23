<?php

namespace App\Http\Requests\Staff;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi form check-out beserta biaya tambahan (route #35, PRD-Frontend.md §5.4). */
class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST], true);
    }

    public function rules(): array
    {
        return [
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'payment_method' => ['required', 'in:va,qris,ewallet,transfer,cash,edc'],
            'extra_charges' => ['nullable', 'array'],
            'extra_charges.*.description' => ['nullable', 'string', 'max:150'],
            'extra_charges.*.amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
