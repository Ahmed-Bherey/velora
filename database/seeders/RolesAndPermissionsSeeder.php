<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Restaurants
            'restaurant.create',
            'restaurant.update',
            'restaurant.delete',
            'restaurant.view-all',

            // Branches
            'branch.create',
            'branch.update',
            'branch.delete',

            // Halls
            'hall.create',
            'hall.update',
            'hall.delete',

            // Tables
            'table.create',
            'table.update',
            'table.delete',
            'table.update-layout',
            'table.update-status',

            // Reservations
            'reservation.create',
            'reservation.view-own',
            'reservation.view-all',
            'reservation.confirm',
            'reservation.cancel-own',
            'reservation.cancel-any',
            'reservation.check-in',

            // Reviews
            'review.create',
            'review.update-own',
            'review.delete-own',
            'review.delete-any',

            // Dashboard
            'dashboard.view',
            'admin.dashboard',
            'admin.stats',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'sanctum']);
        }

        // Super Admin — all permissions
        $superAdmin = Role::firstOrCreate(['name' => UserRole::SUPER_ADMIN->value, 'guard_name' => 'sanctum']);
        $superAdmin->givePermissionTo(Permission::all());

        // Restaurant Owner
        $owner = Role::firstOrCreate(['name' => UserRole::RESTAURANT_OWNER->value, 'guard_name' => 'sanctum']);
        $owner->givePermissionTo([
            'restaurant.create', 'restaurant.update', 'restaurant.delete', 'restaurant.view-all',
            'branch.create', 'branch.update', 'branch.delete',
            'hall.create', 'hall.update', 'hall.delete',
            'table.create', 'table.update', 'table.delete', 'table.update-layout', 'table.update-status',
            'reservation.view-all', 'reservation.confirm', 'reservation.cancel-any', 'reservation.check-in',
            'dashboard.view',
        ]);

        // Restaurant Manager
        $manager = Role::firstOrCreate(['name' => UserRole::RESTAURANT_MANAGER->value, 'guard_name' => 'sanctum']);
        $manager->givePermissionTo([
            'branch.update',
            'hall.create', 'hall.update',
            'table.create', 'table.update', 'table.update-layout', 'table.update-status',
            'reservation.view-all', 'reservation.confirm', 'reservation.cancel-any', 'reservation.check-in',
            'dashboard.view',
        ]);

        // Customer
        $customer = Role::firstOrCreate(['name' => UserRole::CUSTOMER->value, 'guard_name' => 'sanctum']);
        $customer->givePermissionTo([
            'reservation.create', 'reservation.view-own', 'reservation.cancel-own',
            'review.create', 'review.update-own', 'review.delete-own',
        ]);
    }
}
