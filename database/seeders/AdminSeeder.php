<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'Thibault.tsix@example.com']);

        if (! $user->exists) {
            $user->password = 'password';
            $user->email_verified_at = now();
        }

        $user->forceFill([
            'first_name' => 'Thibault',
            'last_name' => 'Tsix',
            'role' => 'admin',
        ])->save();
    }
}
