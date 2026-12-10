<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tenant> */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $en = fake('en_US')->unique()->company().' Factory';

        return [
            'slug' => Str::slug($en).'-'.Str::lower(Str::random(4)),
            'name_ar' => 'مصنع '.fake('ar_SA')->lastName(),
            'name_en' => $en,
            'industry' => fake()->randomElement(config('erp.industries')),
            'email' => fake()->safeEmail(),
            'country' => 'SY',
            'status' => Tenant::STATUS_ACTIVE,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => Tenant::STATUS_SUSPENDED, 'suspended_at' => now()]);
    }
}
