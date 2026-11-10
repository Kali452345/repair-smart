<?php

namespace Database\Factories;

use App\Enums\DeviceLockState;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Tests should normally use forCustomer() so the shop and customer match.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'customer_id' => Customer::factory(),
            'device_type' => 'phone',
            'make' => Str::limit(fake()->company(), 40, ''),
            'model' => Str::limit(fake()->bothify('Model ###'), 40, ''),
            'lock_state' => DeviceLockState::Unknown,
        ];
    }

    public function forCustomer(Customer $customer): static
    {
        return $this->state(fn (array $attributes) => [
            'shop_id' => $customer->shop_id,
            'customer_id' => $customer->id,
        ]);
    }
}
