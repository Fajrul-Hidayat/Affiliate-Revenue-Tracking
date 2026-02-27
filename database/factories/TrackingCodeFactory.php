<?php

namespace Database\Factories;

use App\Models\AffiliateAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TrackingCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'affiliate_account_id' => AffiliateAccount::factory(),
            'code'                 => Str::random(10),
            'description'          => $this->faker->sentence(),
            'is_active'            => true,
        ];
    }
}
