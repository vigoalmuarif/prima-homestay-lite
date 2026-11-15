<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Define Granular Permissions
        $permissions = [
            // Dashboard
            'dashboard.view',

            // Master Data
            'master.room-types.view',
            'master.room-types.manage',
            'master.rooms.view',
            'master.rooms.manage',
            'master.rooms.update-status',
            'master.guests.view',
            'master.guests.manage',
            'master.services.view',
            'master.services.manage',
            'master.operations.view',
            'master.operations.manage',
            'master.payment-methods.view',
            'master.payment-methods.manage',
            'users.manage',

            // Reservations
            'reservations.view',
            'reservations.create',
            'reservations.update',
            'reservations.cancel',
            'reservations.check-in',
            'reservations.check-out',

            // Services & Stock
            'services.usage.create',
            'services.stock.adjust',

            // Meals
            'meals.view',
            'meals.usage.create',

            // Billing & Payments
            'billing.view',
            'billing.invoice.create',
            'billing.payment.create',
            'billing.payment.void',
            'billing.invoice.void',

            // General Operations (Kas Operasional)
            'operations.view',
            'operations.create',
            'operations.void',

            // Reports
            'reports.view',
            'reports.financial',
            'reports.export',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        // 2. Define Roles and Assign Permissions
        // Role: Owner / Admin (Full Access to everything)
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        // Role: Front Desk (Daily Operations, Guest Service, Check-in/out, Billing, and Cash Operations)
        $frontDeskRole = Role::firstOrCreate(['name' => 'Front Desk', 'guard_name' => 'web']);
        $frontDeskRole->syncPermissions([
            // Dashboard
            'dashboard.view',

            // Tamu & Booking
            'master.guests.view',
            'master.guests.manage',
            'reservations.view',
            'reservations.create',
            'reservations.update',
            'reservations.cancel',
            'reservations.check-in',
            'reservations.check-out',

            // Kamar (View & Update status kamar Bersih/Kotor/Maintenance)
            'master.rooms.view',
            'master.rooms.update-status',
            'master.room-types.view',

            // Layanan & Jatah Makan
            'master.services.view',
            'services.usage.create',
            'meals.view',
            'meals.usage.create',

            // Tagihan & Pembayaran Tamu (Front Desk mencatat, Admin yang berhak Void)
            'billing.view',
            'billing.invoice.create',
            'billing.payment.create',

            // Kas Operasional (Front Desk berhak mencatat kas operasional harian)
            'operations.view',
            'operations.create',

            // Laporan Operasional
            'reports.view',
            'reports.export',
        ]);

        // 3. Seed Default Admin User
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@primahomestay.com'],
            [
                'name' => 'Administrator Prima Homestay',
                'password' => Hash::make('password123'),
            ]
        );
        $adminUser->assignRole($adminRole);

        // Seed Front Desk User
        $frontDeskUser = User::firstOrCreate(
            ['email' => 'frontdesk@primahomestay.com'],
            [
                'name' => 'Front Desk Staff',
                'password' => Hash::make('password123'),
            ]
        );
        $frontDeskUser->assignRole($frontDeskRole);
    }
}

