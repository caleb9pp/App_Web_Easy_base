<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            [
                'name' => 'Super Administrador',
                'description' => 'Gestiona todas las sucursales y sus cuentas administradoras.',
            ]
        );

        User::updateOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'superadmin@easybase.edu')],
            [
                'sucursal_id' => null,
                'role_id' => $role->id,
                'name' => env('SUPERADMIN_NAME', 'Super Admin EasyBase'),
                'password' => env('SUPERADMIN_PASSWORD', 'CambiarEstaClave123!'),
                'status' => 'Activo',
                'email_verified_at' => now(),
            ]
        );
    }
}
