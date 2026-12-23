<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@amarlaundry.com'], [
            'name'     => 'Admin Pengelola Amar',
            'whatsapp' => '081200000001',
            'password' => env('SEED_ADMIN_PASSWORD', 'AmarAdmin#2026'),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $pelanggan = User::updateOrCreate(['email' => 'pelanggan@amarlaundry.com'], [
            'name'     => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'password' => env('SEED_CUSTOMER_PASSWORD', 'AmarUser#2026'),
        ]);
        $pelanggan->role = 'pelanggan';
        $pelanggan->save();
    }
}