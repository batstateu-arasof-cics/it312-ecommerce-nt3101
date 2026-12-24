<?php

namespace Tests\Feature\Users;

use App\Models\User;
use App\Modules\Users\Models\Address;
use App\Modules\Users\Services\UserService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UsersFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createAddress(User $user, bool $default = false): Address
    {
        return Address::create([
            'user_id' => $user->id,
            'recipient' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'street' => '123 Rizal Street',
            'barangay' => 'San Isidro',
            'city' => 'Lian',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4216',
            'is_default' => $default,
        ]);
    }

    public function test_customer_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'testcustomer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $this->post(route('login'), [
            'email' => 'testcustomer@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_can_register(): void
    {
        $this->post(route('register'), [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertDatabaseHas('users', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_customer_can_add_address(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), [
            'recipient' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'street' => '123 Rizal Street',
            'barangay' => 'San Isidro',
            'city' => 'Lian',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4216',
        ])->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'recipient' => 'Juan Dela Cruz',
            'is_default' => true,
        ]);
    }

    public function test_customer_can_set_default_address(): void
    {
        $user = User::factory()->create();

        $first = $this->createAddress($user, true);
        $second = $this->createAddress($user);

        $this->actingAs($user)
            ->patch(route('account.addresses.default', $second))
            ->assertRedirect();

        $this->assertDatabaseHas('addresses', [
            'id' => $first->id,
            'is_default' => false,
        ]);

        $this->assertDatabaseHas('addresses', [
            'id' => $second->id,
            'is_default' => true,
        ]);
    }

    public function test_user_cannot_edit_another_users_address(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $address = $this->createAddress($owner);

        $this->actingAs($otherUser)
            ->put(route('account.addresses.update', $address), [
                'recipient' => 'Unauthorized Edit',
                'phone' => '09171234567',
                'street' => '123 Rizal Street',
                'city' => 'Lian',
                'province' => 'Batangas',
            ])
            ->assertForbidden();
    }

    public function test_user_service_returns_default_address(): void
    {
        $user = User::factory()->create();

        $this->createAddress($user);
        $defaultAddress = $this->createAddress($user, true);

        $result = (new UserService())->getDefaultAddress($user->id);

        $this->assertEquals($defaultAddress->id, $result->id);
    }

    // MUST 1: Forgot password request

    public function test_customer_can_request_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'resetcustomer@example.com',
        ]);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status');

        Notification::assertSentTo(
            $user,
            ResetPassword::class
        );
    }

    // MUST 1: Reset password using token

    public function test_customer_can_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'resetcustomer@example.com',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $token = null;

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use (&$token) {
                $token = $notification->token;
                return true;
            }
        );

        $this->assertNotNull($token);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(
            Hash::check('newpassword123', $user->fresh()->password)
        );
    }

    // MUST 2: Update profile information

    public function test_customer_can_update_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'oldemail@example.com',
        ]);

        $this->actingAs($user)
            ->put(route('account.update'), [
                'name' => 'Updated Customer',
                'email' => 'updated@example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Customer',
            'email' => 'updated@example.com',
        ]);
    }

    // MUST 2: Change account password

    public function test_customer_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($user)
            ->put(route('account.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Hash::check('newpassword123', $user->fresh()->password)
        );
    }
}
