<?php

namespace Database\Factories;

use App\Modules\Users\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AddressFactory extends Factory
{
    protected $model = Address::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipient' => fake()->name(),
            'phone' => '09171234567',
            'street' => fake()->streetAddress(),
            'barangay' => 'San Isidro',
            'city' => 'Lian',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4216',
            'is_default' => false,
        ];
    }
}
