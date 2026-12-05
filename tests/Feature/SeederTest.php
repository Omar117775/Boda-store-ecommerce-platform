<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use Database\Seeders\GovernorateSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_again_keeps_changes_made_in_the_admin(): void
    {
        $seeders = [RoleSeeder::class, SettingSeeder::class, GovernorateSeeder::class, ShippingSeeder::class];
        $this->seed($seeders);

        Setting::set('store.phone', '01555555555');
        ShippingMethod::where('code', 'standard')->update(['base_cost' => 99]);
        $admin = User::role('admin')->firstOrFail();
        $admin->update(['is_active' => false]);

        $this->seed($seeders);

        $this->assertSame('01555555555', Setting::get('store.phone'));
        $this->assertEquals(99, ShippingMethod::where('code', 'standard')->value('base_cost'));
        $this->assertFalse($admin->refresh()->is_active);
        $this->assertSame(1, User::role('admin')->count());
    }
}
