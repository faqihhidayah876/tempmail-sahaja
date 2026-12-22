<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('TEMPMAIL_ADMIN_SENDER_EMAIL', 'admin@sahaja-ai.my.id')],
            [
                'name' => 'Administrator',
                'password' => Hash::make(env('ADMIN_DEFAULT_PASSWORD', 'password')),
                'is_admin' => true,
            ]
        );
    }
}

