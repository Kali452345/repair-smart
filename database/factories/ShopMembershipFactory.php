<?php

namespace Database\Factories;

use App\Enums\MembershipRole;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopMembership>
 */
class ShopMembershipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'user_id' => User::factory(),
            'role' => MembershipRole::FrontDesk,
            'enabled' => true,
        ];
    }

    public function owner(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => MembershipRole::Owner,
        ]);
    }
}
