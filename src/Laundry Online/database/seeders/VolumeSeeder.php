<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VolumeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            $this->command?->warn('VolumeSeeder dilewati: hanya boleh dijalankan di environment local/testing.');
            return;
        }

        if (Service::count() === 0) {
            $this->call(ServiceSeeder::class);
        }
        if (User::count() === 0) {
            $this->call(UserSeeder::class);
        }

        $services = Service::all();
        $admin = User::where('role', 'admin')->first();

        $names = [
            'Andi Pratama', 'Siti Rahma', 'Budi Santoso', 'Dewi Lestari',
            'Rizky Saputra', 'Putri Amelia', 'Fajar Nugroho', 'Nadia Kusuma',
            'Hendra Wijaya', 'Intan Permata', 'Dimas Aditya', 'Ayu Wulandari',
            'Bagas Setiawan', 'Citra Kirana', 'Eko Prasetyo', 'Fitri Handayani',
            'Gilang Ramadhan', 'Hana Pertiwi', 'Irfan Hakim', 'Joko Susilo',
        ];

        $streets = [
            'Jl. Merpati No. 12', 'Jl. Anggrek No. 5', 'Jl. Melati No. 8',
            'Jl. Mawar No. 21', 'Jl. Kenanga No. 14', 'Jl. Diponegoro No. 33',
            'Jl. Sudirman No. 45', 'Jl. Ahmad Yani No. 19', 'Jl. Cempaka No. 7',
            'Jl. Flamboyan No. 3',
        ];

        $passwordHash = Hash::make('password123');
        $customers = collect();

        foreach ($names as $index => $name) {
            $num = $index + 1;
            $email = "pelanggan.perf{$num}@amarlaundry.test";

            $user = User::firstOrNew(['email' => $email]);
            $user->fill([
                'name' => $name,
                'password' => $passwordHash,
                'whatsapp' => '0812' . str_pad((string) (10000000 + $num), 8, '0', STR_PAD_LEFT),
            ]);
            $user->role = 'pelanggan';
            $user->save();

            $customers->push($user);
        }

        $statuses = ['pending', 'Sedang Dicuci', 'Menunggu Antar', 'Selesai'];

        for ($i = 1; $i <= 500; $i++) {
            $isWalkIn = ($i % 5 === 0);
            $customer = $isWalkIn ? null : $customers->random();
            $service = $services->random();
            $status = $statuses[array_rand($statuses)];
            $weight = round(mt_rand(10, 120) / 10, 1);

            $order = new Order();
            $order->fill([
                'resi' => 'PERF-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT) . '-' . Str::upper(Str::random(3)),
                'customer_name' => $customer?->name ?? $names[array_rand($names)],
                'whatsapp' => $customer?->whatsapp ?? '0856' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'address' => $streets[array_rand($streets)] . ', Kost No. ' . mt_rand(1, 30),
                'notes' => ($i % 3 === 0) ? 'Pisahkan pakaian putih.' : null,
            ]);
            $order->user_id = $customer?->id;
            $order->status = $status;
            $order->created_at = now()->subDays(mt_rand(0, 60));
            $order->save();

            $order->orderDetail()->create([
                'service_id' => $service->id,
                'weight' => $weight,
                'unit_price' => $service->price_per_kg,
                'subtotal' => $weight * $service->price_per_kg,
            ]);

            $order->trackingLogs()->create([
                'status' => $status,
                'description' => "Log status uji performa: {$status}.",
                'updated_by' => $admin?->id,
            ]);
        }

        $this->command?->info('VolumeSeeder selesai: +20 pelanggan dan +500 pesanan uji performa berhasil dibuat.');
    }
}