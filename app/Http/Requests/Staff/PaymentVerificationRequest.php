<?php

namespace App\Http\Requests\Staff;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Setujui/tolak pembayaran manual (route #37, PRD-Frontend.md §5.5). */
class PaymentVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST], true);
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ];
    }
}
