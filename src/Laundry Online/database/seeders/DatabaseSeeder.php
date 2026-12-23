<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Panggil seeder akun pengguna & master layanan (tidak perlu tulis ulang)
        $this->call([
            UserSeeder::class,
            ServiceSeeder::class,
        ]);

        // Ambil kembali data yang baru dibuat oleh seeder di atas
        $admin = User::where('email', 'admin@amarlaundry.com')->firstOrFail();
        $pelanggan = User::where('email', 'pelanggan@amarlaundry.com')->firstOrFail();
        $express = Service::where('name', 'Express')->firstOrFail();
        $reguler = Service::where('name', 'Reguler')->firstOrFail();

        // 2. Contoh Pesanan 1 (milik Budi Santoso)
        $order1 = Order::firstOrNew(['resi' => 'AMAR-8832']);
        $order1->fill([
            'customer_name' => 'Budi Santoso',
            'whatsapp'      => '081234567890',
            'address'       => 'Jl. Merpati No. 12, Kost Asri, Kamar 04',
            'notes'         => 'Pakaian putih tolong dipisah.',
        ]);
        // Set eksplisit karena user_id & status sudah dihapus dari $fillable
        $order1->user_id = $pelanggan->id;
        $order1->status = 'Sedang Dicuci';
        $order1->save();

        $order1->orderDetail()->updateOrCreate(['order_id' => $order1->id], [
            'service_id' => $express->id,
            'weight'     => 3.5,
            'unit_price' => $express->price_per_kg,
            'subtotal'   => 3.5 * $express->price_per_kg,
        ]);

        $order1->trackingLogs()->firstOrCreate([
            'status'      => 'Sedang Dicuci',
            'description' => 'Pesanan sedang dalam proses pencucian mesin #02.',
        ], [
            'updated_by' => $admin->id,
        ]);

        // 3. Contoh Pesanan 2 (Walk-in / tamu tanpa akun)
        $order2 = Order::firstOrNew(['resi' => 'AMAR-8833']);
        $order2->fill([
            'customer_name' => 'Siti Aminah',
            'whatsapp'      => '089876543210',
            'address'       => 'Jl. Anggrek No. 5, Blok C',
            'notes'         => 'Tolong gunakan pewangi ekstra.',
        ]);
        // Set eksplisit
        $order2->user_id = null;
        $order2->status = 'Menunggu Antar';
        $order2->save();

        $order2->orderDetail()->updateOrCreate(['order_id' => $order2->id], [
            'service_id' => $reguler->id,
            'weight'     => 5.0,
            'unit_price' => $reguler->price_per_kg,
            'subtotal'   => 5.0 * $reguler->price_per_kg,
        ]);

        $order2->trackingLogs()->firstOrCreate([
            'status'      => 'Menunggu Antar',
            'description' => 'Cucian telah rapi dan siap diantarkan oleh kurir.',
        ], [
            'updated_by' => $admin->id,
        ]);
    }
}