<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'thibault.six@example.com']);

        if (! $user->exists) {
            $user->password = 'Password1';
            $user->email_verified_at = now();
        }

        $user->forceFill([
            'first_name' => 'Thibault',
            'last_name' => 'Six',
            'role' => 'admin',
        ])->save();
    }
}
