<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('inventario.admin_email');
        $password = config('inventario.admin_password');

        if (! $password) {
            $this->command?->warn('ADMIN_PASSWORD no está definido. No se creó el administrador.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'nombre' => 'Administrador General de TI',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );
    }
}
