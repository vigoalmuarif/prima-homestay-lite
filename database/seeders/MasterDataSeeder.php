<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\OperationalCategory;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Room Types (Rupiah integer, meal allowance per person per day)
        $standard = RoomType::firstOrCreate(
            ['name' => 'Standard Room'],
            [
                'description' => 'Kamar standar ber-AC, queen bed, kamar mandi dalam.',
                'base_price' => 250000,
                'meal_allowance' => 15000, // Rp 15.000 / orang / hari
                'max_occupants' => 2,
                'is_active' => true,
            ]
        );

        $deluxe = RoomType::firstOrCreate(
            ['name' => 'Deluxe Family Room'],
            [
                'description' => 'Kamar luas untuk keluarga, 2 king bed, kulkas, smart TV.',
                'base_price' => 450000,
                'meal_allowance' => 20000, // Rp 20.000 / orang / hari
                'max_occupants' => 4,
                'is_active' => true,
            ]
        );

        // 2. Rooms
        $rooms = [
            ['room_number' => '101', 'room_type_id' => $standard->id, 'floor' => '1', 'operational_status' => 'clean'],
            ['room_number' => '102', 'room_type_id' => $standard->id, 'floor' => '1', 'operational_status' => 'clean'],
            ['room_number' => '103', 'room_type_id' => $standard->id, 'floor' => '1', 'operational_status' => 'clean'],
            ['room_number' => '201', 'room_type_id' => $deluxe->id, 'floor' => '2', 'operational_status' => 'clean'],
            ['room_number' => '202', 'room_type_id' => $deluxe->id, 'floor' => '2', 'operational_status' => 'clean'],
        ];

        foreach ($rooms as $room) {
            Room::firstOrCreate(['room_number' => $room['room_number']], $room);
        }

        // 3. Payment Methods
        $paymentMethods = ['Cash / Tunai', 'Transfer BCA', 'Transfer Mandiri', 'QRIS'];
        foreach ($paymentMethods as $pm) {
            PaymentMethod::firstOrCreate(['name' => $pm], ['is_active' => true]);
        }

        // 4. Service Categories & Services
        $catFood = ServiceCategory::firstOrCreate(['name' => 'Food & Beverage'], ['is_active' => true]);
        $catLaundry = ServiceCategory::firstOrCreate(['name' => 'Laundry & Kebersihan'], ['is_active' => true]);
        $catVehicle = ServiceCategory::firstOrCreate(['name' => 'Sewa Kendaraan'], ['is_active' => true]);
        $catOther = ServiceCategory::firstOrCreate(['name' => 'Layanan Lainnya'], ['is_active' => true]);

        Service::firstOrCreate(
            ['name' => 'Sewa Motor Matic (Honda Beat / Vario)'],
            [
                'category_id' => $catVehicle->id,
                'item_type' => 'service',
                'price' => 75000,
                'cost_price' => null,
                'manage_stock' => true,
                'stock' => 4,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Sewa Mobil Manual (Toyota Avanza)'],
            [
                'category_id' => $catVehicle->id,
                'item_type' => 'service',
                'price' => 300000,
                'cost_price' => null,
                'manage_stock' => true,
                'stock' => 2,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Sewa Mobil Matic (Toyota Innova)'],
            [
                'category_id' => $catVehicle->id,
                'item_type' => 'service',
                'price' => 450000,
                'cost_price' => null,
                'manage_stock' => true,
                'stock' => 1,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Nasi Goreng Spesial'],
            [
                'category_id' => $catFood->id,
                'item_type' => 'product',
                'price' => 25000,
                'cost_price' => 15000,
                'manage_stock' => false,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Air Mineral Botol 600ml'],
            [
                'category_id' => $catFood->id,
                'item_type' => 'product',
                'price' => 5000,
                'cost_price' => 2500,
                'manage_stock' => true,
                'stock' => 50,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Cuci Kering Regular (kg)'],
            [
                'category_id' => $catLaundry->id,
                'item_type' => 'service',
                'price' => 10000,
                'cost_price' => 4000,
                'manage_stock' => false,
                'is_active' => true,
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Extra Bed'],
            [
                'category_id' => $catOther->id,
                'item_type' => 'service',
                'price' => 75000,
                'cost_price' => null,
                'manage_stock' => false,
                'is_active' => true,
            ]
        );

        // 5. Operational Categories
        $opCategories = [
            ['name' => 'Listrik & Utilitas', 'transaction_type' => 'expense'],
            ['name' => 'Belanja Perlengkapan Homestay', 'transaction_type' => 'expense'],
            ['name' => 'Pemeliharaan Gedung & AC', 'transaction_type' => 'expense'],
            ['name' => 'Pendapatan Non-Tamu / Sewa Aula', 'transaction_type' => 'income'],
        ];

        foreach ($opCategories as $op) {
            OperationalCategory::firstOrCreate(['name' => $op['name']], $op);
        }

        // 6. Sample Guest
        Guest::firstOrCreate(
            ['phone' => '081234567890'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'identity_type' => 'KTP',
                'identity_number' => '3201012345670001',
                'address' => 'Jl. Merdeka No. 45, Jakarta Selatan',
                'notes' => 'Tamu reguler',
            ]
        );
    }
}

