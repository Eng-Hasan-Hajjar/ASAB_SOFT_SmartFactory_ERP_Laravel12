<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        return [
            'key' => 'role_'.fake()->unique()->lexify('??????'),
            'name_ar' => 'دور '.fake()->word(),
            'name_en' => ucfirst(fake()->word()).' role',
            'is_system' => false,
        ];
    }
}
