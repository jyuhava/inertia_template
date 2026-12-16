<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Akun dengan password default tidak boleh dibuat di production.
        if (app()->isProduction()) {
            $this->command->error('AdminSeeder membuat akun berpassword default dan diblokir di production. Buat admin lewat UI/CLI dengan password kuat.');

            return;
        }

        // Create admin user
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@siakad.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Create additional admin if needed
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@siakad.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->command->info('Admin users created successfully!');
        $this->command->info('Email: admin@siakad.com | Password: password');
        $this->command->info('Email: superadmin@siakad.com | Password: password');
    }
}
