<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => Plan::DAY_PASS_SLUG,
                'name' => 'Day Pass',
                'description' => '24 hours of full access. Learn anything, at any hour that suits you.',
                'duration_hours' => 24,
                'is_highlighted' => false,
                'sort_order' => 1,
                'amount_minor' => 150000,
            ],
            [
                'slug' => Plan::WEEK_PASS_SLUG,
                'name' => 'Week Pass',
                'description' => '7 days of full access. Build the habit and finish a Build.',
                'duration_hours' => 168,
                'is_highlighted' => true,
                'sort_order' => 2,
                'amount_minor' => 1050000,
            ],
            [
                'slug' => Plan::FLEX_PASS_SLUG,
                'name' => 'Flex Pass',
                'description' => 'Choose your own hours in 24-hour blocks. Learn at the pace that fits your week.',
                'duration_hours' => 24,
                'is_highlighted' => false,
                'sort_order' => 3,
                'amount_minor' => 150000,
            ],
        ];

        foreach ($plans as $data) {
            $amountMinor = $data['amount_minor'];
            unset($data['amount_minor']);

            $plan = Plan::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [...$data, 'is_active' => true],
            );

            PlanPrice::query()->updateOrCreate(
                ['plan_id' => $plan->id, 'currency' => Currency::Ngn->value],
                ['amount_minor' => $amountMinor],
            );
        }
    }
}
