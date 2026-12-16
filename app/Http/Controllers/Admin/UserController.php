<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD pengguna staf & role (route #44, PRD-Frontend.md §5.7). */
class UserController extends Controller
{
    private const ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_RECEPTIONIST,
        User::ROLE_HOUSEKEEPING,
    ];

    public function index(Request $request): View
    {
        $users = User::query()
            ->whereIn('role', self::ROLES)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when(in_array($request->input('role'), self::ROLES, true), fn ($query) => $query->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => self::ROLES,
            'filters' => $request->only(['q', 'role']),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => User::ROLE_RECEPTIONIST, 'is_active' => true]),
            'roles' => $this->roleLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['password'] = (string) $request->input('password');

        $user = User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna '.$user->name.' berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless(in_array($user->role, self::ROLES, true), 404);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->roleLabels(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, self::ROLES, true), 404);

        $data = $this->validated($request, $user, true);

        // Admin tidak boleh mengunci dirinya sendiri.
        if ($user->id === Auth::id()) {
            $data['role'] = User::ROLE_ADMIN;
            $data['is_active'] = true;
        }

        if ($request->filled('password')) {
            $data['password'] = (string) $request->input('password');
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna '.$user->name.' berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->bookings()->exists()) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat booking. Nonaktifkan akun saja.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /** @return array<string, string> */
    private function roleLabels(): array
    {
        return [
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_RECEPTIONIST => 'Resepsionis',
            User::ROLE_HOUSEKEEPING => 'Housekeeping',
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null, bool $isUpdate = false): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(self::ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        unset($data['password']);

        return $data;
    }
}
