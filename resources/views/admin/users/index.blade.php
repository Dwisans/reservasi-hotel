@extends('admin.layouts.app')

@section('title', 'Pengguna & Role — The Manuk')

@section('content')
    @php
        $roleLabels = [
            'admin' => 'Admin',
            'receptionist' => 'Resepsionis',
            'housekeeping' => 'Housekeeping',
        ];
        $roleBadges = [
            'admin' => 'badge-soft-danger',
            'receptionist' => 'badge-soft-primary',
            'housekeeping' => 'badge-soft-info',
        ];
        $avatarColors = [
            'admin' => 'avatar-soft-danger',
            'receptionist' => 'avatar-soft-primary',
            'housekeeping' => 'avatar-soft-info',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Pengguna &amp; Role</h1>
                    <p class="mb-0">Kelola akun staf panel operasional: admin, resepsionis, dan housekeeping.</p>
                </div>
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="user-plus" style="width:14px;height:14px;"></i></span>
                    Tambah Pengguna
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Pengguna</h6>
                    <form action="{{ route('admin.users.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari nama atau email">
                        <select name="role" class="form-select form-select-sm w-auto flex-grow-1">
                            <option value="">Semua role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>
                                    {{ $roleLabels[$role] ?? $role }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-light btn-sm">Filter</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Kontak</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td>
                                            <div class="media align-items-center">
                                                <div class="media-head me-2">
                                                    <div class="avatar avatar-xs {{ $avatarColors[$user->role] ?? 'avatar-soft-secondary' }} avatar-rounded">
                                                        <span class="initial-wrap">{{ strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                                                    </div>
                                                </div>
                                                <div class="media-body">
                                                    <div class="fw-medium text-dark">
                                                        {{ $user->name }}
                                                        @if ($user->id === auth()->id())
                                                            <span class="badge badge-soft-secondary ms-1">Anda</span>
                                                        @endif
                                                    </div>
                                                    <div class="fs-8 text-muted">{{ $user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fs-7">{{ $user->phone ?: '—' }}</td>
                                        <td>
                                            <span class="badge {{ $roleBadges[$user->role] ?? 'badge-soft-secondary' }}">
                                                {{ $roleLabels[$user->role] ?? $user->role }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($user->is_active)
                                                <span class="badge badge-soft-success">Aktif</span>
                                            @else
                                                <span class="badge badge-soft-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.users.edit', $user) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                @if ($user->id !== auth()->id())
                                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                                        class="d-inline"
                                                        data-confirm-title="Hapus Akun Pengguna?"
                                                        data-confirm="Pengguna {{ $user->name }} tidak akan bisa masuk ke panel lagi. Lanjutkan?"
                                                        data-confirm-btn="Ya, Hapus">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover del-button"
                                                            data-bs-toggle="tooltip" data-bs-placement="top" title="Hapus" aria-label="Hapus">
                                                            <span class="icon"><span class="feather-icon"><i data-feather="trash-2"></i></span></span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">Tidak ada pengguna pada filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($users->hasPages())
                    <div class="card-footer">
                        {{ $users->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
