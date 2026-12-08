<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A ready-made account for reviewers, so they can try checkout and order
 * history without registering. The credentials are public on purpose:
 * this is a demo shop with fake keys and no real payments.
 */
class DemoUserSeeder extends Seeder
{
    public const EMAIL = 'demo@pikada.test';   // ".test" is a reserved domain: it can't receive real mail

    public const PASSWORD = 'demo12345';

    public function run(): void
    {
        // firstOrCreate = "get it if it exists, otherwise create it", so this is
        // safe to run on every server start. Django: User.objects.get_or_create(...)
        // The password is hashed automatically by the User model's 'hashed' cast.
        User::firstOrCreate(
            ['email' => self::EMAIL],
            ['name' => 'Demo Buyer', 'password' => self::PASSWORD],
        );
    }
}
