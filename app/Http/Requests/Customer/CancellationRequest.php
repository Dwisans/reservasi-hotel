<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/** Alasan pembatalan (route #22, KONTRAK-DATA §8). */
class CancellationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            'refund_bank' => ['nullable', 'string', 'max:60'],
            'refund_account_number' => ['nullable', 'string', 'max:60'],
            'refund_account_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
