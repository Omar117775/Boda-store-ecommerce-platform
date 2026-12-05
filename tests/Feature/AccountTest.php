<?php

namespace Tests\Feature;

use App\Livewire\Account\Addresses;
use App\Livewire\Account\Profile;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_register_login_and_logout(): void
    {
        Role::findOrCreate(User::ROLE_CUSTOMER, 'web');

        $this->post('/register', [
            'name' => 'Mona Hassan', 'email' => 'Mona@Example.com', 'phone' => '+201012345678',
            'password' => 'secret-password', 'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('account.index'));

        $user = User::firstWhere('email', 'mona@example.com');
        $this->assertSame('01012345678', $user->phone);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_accounts_cannot_sign_in(): void
    {
        $user = $this->user('customer', ['password' => 'secret-password', 'is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_account_pages_require_login_and_render(): void
    {
        $this->get('/account')->assertRedirect(route('login'));

        $user = $this->user('customer');

        foreach (['/account', '/account/orders', '/account/addresses', '/account/profile'] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }

    public function test_addresses_can_be_managed_only_by_their_owner(): void
    {
        [$governorate] = $this->shipping();
        $owner = $this->user('customer');

        Livewire::actingAs($owner)->test(Addresses::class)
            ->call('create')
            ->set('governorateId', $governorate->id)
            ->set('city', 'Maadi')
            ->set('streetAddress', '12 Road 9')
            ->call('save')
            ->assertHasNoErrors();

        $address = Address::firstOrFail();
        $this->assertTrue($address->is_default);

        Livewire::actingAs($this->user('customer'))->test(Addresses::class)->call('delete', $address->id);
        $this->assertDatabaseHas('addresses', ['id' => $address->id]);

        Livewire::actingAs($owner)->test(Addresses::class)->call('delete', $address->id);
        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_profile_and_password_can_be_changed(): void
    {
        $user = $this->user('customer', ['password' => 'old-password']);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('name', 'New Name')->call('saveProfile')->assertHasNoErrors();
        $this->assertSame('New Name', $user->refresh()->name);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('currentPassword', 'nope')
            ->set('newPassword', 'new-password-1')
            ->set('newPasswordConfirmation', 'new-password-1')
            ->call('updatePassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'old-password')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-password-1', $user->refresh()->password));
    }

    public function test_signing_out_keeps_the_chosen_language(): void
    {
        $user = $this->user('customer');

        $this->actingAs($user)->get('/?lang=en');
        $this->actingAs($user)->post('/logout');

        $this->get('/')->assertSee('dir="ltr"', false);
    }
}

