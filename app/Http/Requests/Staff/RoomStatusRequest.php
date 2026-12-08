<?php

namespace App\Http\Requests\Staff;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Perubahan status kamar oleh housekeeping (route #39, PRD-Frontend.md §5.6). */
class RoomStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [User::ROLE_ADMIN, User::ROLE_HOUSEKEEPING], true);
    }

    public function rules(): array
    {
        return [
            // `occupied` sengaja tidak diizinkan: itu hasil check-in resepsionis.
            'status' => ['required', 'in:cleaning,available,maintenance'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
