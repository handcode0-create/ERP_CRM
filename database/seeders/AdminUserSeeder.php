<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. S'assurer que le rôle Super Admin existe
        $role = Role::firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => 'web'
        ]);

        // 2. Créer l'utilisateur s'il n'existe pas
        $user = User::firstOrCreate(
            ['email' => 'admin@lasource.ci'],
            [
                'name' => 'Administrateur Système',
                'password' => Hash::make('Admin@2026'),
                'phone' => '+22500000000',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 3. Assigner le rôle s'il ne l'a pas déjà
        $roleExists = DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->where('model_id', $user->id)
            ->where('model_type', User::class)
            ->exists();

        if (!$roleExists) {
            DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => User::class,
                'model_id' => $user->id,
            ]);
        }
        
        $this->command->info('Administrateur généré : admin@lasource.ci / Admin@2026');
    }
}