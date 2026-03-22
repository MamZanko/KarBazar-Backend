<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Seed administrator accounts for KarBazar production.
     */
    public function run(): void
    {
        // Ensure the admin role exists
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('business', 'web');
        Role::findOrCreate('client', 'web');

        $admins = [
            [
                'name'     => 'KarBazar Admin',
                'username' => 'admin1',
                'email'    => 'admin1@karbazar.com',
            ],
            [
                'name'     => 'KarBazar Admin 2',
                'username' => 'admin2',
                'email'    => 'admin2@karbazar.com',
            ],
            [
                'name'     => 'KarBazar Admin 3',
                'username' => 'admin3',
                'email'    => 'admin3@karbazar.com',
            ],
            [
                'name'     => 'KarBazar Admin 4',
                'username' => 'admin4',
                'email'    => 'admin4@karbazar.com',
            ],
            [
                'name'     => 'KarBazar Admin 5',
                'username' => 'admin5',
                'email'    => 'admin5@karbazar.com',
            ],
        ];

        foreach ($admins as $admin) {
            $user = User::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name'              => $admin['name'],
                    'username'          => $admin['username'],
                    'password'          => Hash::make('K@rB@z@r2026!Secure'),
                    'role'              => 'admin',
                    'email_verified_at' => now(),
                    'avatar_url'        => 'https://ui-avatars.com/api/?name=' . urlencode($admin['name']) . '&background=2563EB&color=fff&size=400',
                    'theme_preference'  => 'light',
                ]
            );

            // Assign Spatie admin role
            if (!$user->hasRole('admin')) {
                $user->assignRole('admin');
            }
        }

        $this->command->info('✅ 5 administrator accounts created successfully.');
    }
}
