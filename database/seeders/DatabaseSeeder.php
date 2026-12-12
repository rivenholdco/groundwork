<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->where('is_demo', true)->doesntExist()) {
            (new User)->forceFill(['name' => 'Demo Student', 'is_demo' => true])->save();
        }
    }
}
