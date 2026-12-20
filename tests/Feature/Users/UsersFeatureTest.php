<?php

namespace Tests\Feature\Users;

use App\Models\User;
use App\Modules\Users\Models\Address;
use App\Modules\Users\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersFeatureTest extends TestCase
{
    use RefreshDatabase;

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

        $first = Address::factory()->create([
            'user_id' => $user->id,
            'is_default' => true,
        ]);

        $second = Address::factory()->create([
            'user_id' => $user->id,
            'is_default' => false,
        ]);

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

        $address = Address::factory()->create([
            'user_id' => $owner->id,
        ]);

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

        Address::factory()->create([
            'user_id' => $user->id,
            'is_default' => false,
        ]);

        $defaultAddress = Address::factory()->create([
            'user_id' => $user->id,
            'is_default' => true,
        ]);

        $result = (new UserService())->getDefaultAddress($user->id);

        $this->assertEquals($defaultAddress->id, $result->id);
    }
}
