<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@kangmasazy.com'],
            [
                'name' => 'Kangmas Azy',
                'password' => Hash::make('password123'),
            ]
        );

        $defaultCategories = [
            ['name' => 'Pribadi', 'color' => '#6366f1'],
            ['name' => 'Kerja', 'color' => '#0ea5e9'],
            ['name' => 'Belajar', 'color' => '#10b981'],
            ['name' => 'Kesehatan', 'color' => '#f59e0b'],
            ['name' => 'Ibadah', 'color' => '#8b5cf6'],
        ];

        foreach ($defaultCategories as $cat) {
            Category::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color']]
            );
        }

        $defaultSettings = [
            'wa_enabled' => '0',
            'wa_morning_time' => '07:00',
            'wa_habit_evening_time' => '20:00',
            'google_calendar_id' => 'primary',
        ];

        foreach ($defaultSettings as $key => $value) {
            if (AppSetting::query()->where('key', $key)->doesntExist()) {
                AppSetting::setValue($key, $value);
            }
        }
    }
}
