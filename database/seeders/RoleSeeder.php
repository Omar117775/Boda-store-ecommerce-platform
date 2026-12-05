<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /** Resource => abilities. Kept flat and explicit so the admin UI can reason about it. */
    private const PERMISSIONS = [
        'products' => ['view', 'create', 'update', 'delete'],
        'categories' => ['view', 'create', 'update', 'delete'],
        'inventory' => ['view', 'update'],
        'orders' => ['view', 'update', 'delete'],
        'customers' => ['view', 'update', 'delete'],
        'coupons' => ['view', 'create', 'update', 'delete'],
        'reviews' => ['view', 'update', 'delete'],
        'shipping' => ['view', 'update'],
        'content' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
        'users' => ['view', 'create', 'update', 'delete'],
        'reports' => ['view'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [];

        foreach (self::PERMISSIONS as $resource => $abilities) {
            foreach ($abilities as $ability) {
                $name = "{$resource}.{$ability}";
                Permission::findOrCreate($name, 'web');
                $all[] = $name;
            }
        }

        $admin = Role::findOrCreate(User::ROLE_ADMIN, 'web');
        $admin->syncPermissions($all);

        // Manager: everything operational, but not users or store settings.
        $manager = Role::findOrCreate(User::ROLE_MANAGER, 'web');
        $manager->syncPermissions(array_values(array_filter(
            $all,
            fn (string $p) => ! str_starts_with($p, 'users.') && $p !== 'settings.update',
        )));

        // Staff: fulfilment desk — read the catalogue, work the orders.
        $staff = Role::findOrCreate(User::ROLE_STAFF, 'web');
        $staff->syncPermissions([
            'products.view', 'categories.view', 'inventory.view', 'inventory.update',
            'orders.view', 'orders.update', 'customers.view', 'reviews.view',
        ]);

        Role::findOrCreate(User::ROLE_CUSTOMER, 'web');

        $this->seedAdminUser();
    }

    private function seedAdminUser(): void
    {
        $email = config('boda.admin.email');
        // No built-in default password: a blank setting yields a random one.
        $password = config('boda.admin.password') ?: Str::password(16);

        // An existing account is left exactly as it is: re-seeding must not
        // reset a changed name or re-activate a deactivated administrator.
        if (! User::where('email', $email)->exists()) {
            User::create([
                'name' => 'BODA Administrator',
                'email' => $email,
                'phone' => '01000000000',
                'password' => Hash::make($password),
                'is_active' => true,
                'locale' => 'ar',
                'email_verified_at' => now(),
            ])->syncRoles([User::ROLE_ADMIN]);

            if (! config('boda.admin.password')) {
                $this->command?->warn("Generated admin password (shown once): {$password}");
            }
        }

        $this->command?->info("Admin account ready: {$email}");
    }
}
