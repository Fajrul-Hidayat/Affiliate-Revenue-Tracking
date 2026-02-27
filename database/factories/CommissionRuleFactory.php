<?php

namespace Database\Factories;

use App\Models\AffiliateAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommissionRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'affiliate_account_id' => AffiliateAccount::factory(),
            'payee_user_id'        => User::factory(),
            'payee_role'           => $this->faker->randomElement(['affiliate', 'referrer', 'manager', 'admin']),
            'type'                 => $this->faker->randomElement(['percentage', 'fixed']),
            'amount'               => $this->faker->randomFloat(4, 1, 50),
            'priority'             => $this->faker->numberBetween(1, 100),
        ];
    }
}
