<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun demo untuk 4 role (gate). Password semua: `password`.
 * Dipakai gate Fase 1: "login sebagai 4 role berhasil".
 * Sumber: docs/TUGAS.md §3 Fase 1, docs/KONTRAK-DATA.md §6.10.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin Demo', 'email' => 'admin@hotel.test', 'role' => User::ROLE_ADMIN],
            ['name' => 'Resepsionis Demo', 'email' => 'resepsionis@hotel.test', 'role' => User::ROLE_RECEPTIONIST],
            ['name' => 'Housekeeping Demo', 'email' => 'housekeeping@hotel.test', 'role' => User::ROLE_HOUSEKEEPING],
            ['name' => 'Tamu Demo', 'email' => 'tamu@hotel.test', 'role' => User::ROLE_GUEST],
        ];

        foreach ($users as $user) {
            // updateOrCreate = idempoten, aman dijalankan ulang (ALUR-KERJA §7.5).
            User::updateOrCreate(
                ['email' => $user['email']],
                $user + [
                    'phone' => '081200000000',
                    'is_active' => true,
                    'password' => 'password',
                ]
            );
        }
    }
}
