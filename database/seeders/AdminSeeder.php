<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the default Niskala administrator account idempotently.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrNew([
            'email' => 'admin@niskala.id',
        ]);

        $admin->forceFill([
            'name' => 'Admin Niskala',
            'password' => 'password123',
            'is_admin' => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
