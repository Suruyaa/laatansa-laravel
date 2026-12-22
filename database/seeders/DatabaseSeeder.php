<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $initialAccounts = [
            [
                'name' => 'Administrator Sistem',
                'username' => 'admin',
                'password_env' => 'SEED_ADMIN_PASSWORD',
                'role' => 'admin',
                'product_type' => null,
            ],
            [
                'name' => 'Siti Rahma (Tim Online)',
                'username' => 'online1',
                'password_env' => 'SEED_ONLINE_PASSWORD',
                'role' => 'online',
                'product_type' => null,
            ],
            [
                'name' => 'Budi Santoso (Op. Spanduk)',
                'username' => 'op_spanduk',
                'password_env' => 'SEED_OP_SPANDUK_PASSWORD',
                'role' => 'operator',
                'product_type' => 'spanduk',
            ],
            [
                'name' => 'Agus Prayogo (Op. Stiker)',
                'username' => 'op_stiker',
                'password_env' => 'SEED_OP_STIKER_PASSWORD',
                'role' => 'operator',
                'product_type' => 'stiker',
            ],
            [
                'name' => 'Dewi Lestari (Op. A3+)',
                'username' => 'op_a3',
                'password_env' => 'SEED_OP_A3_PASSWORD',
                'role' => 'operator',
                'product_type' => 'a3',
            ],
            [
                'name' => 'Rizky Ramadhan (Quality Control)',
                'username' => 'qc1',
                'password_env' => 'SEED_QC_PASSWORD',
                'role' => 'qc',
                'product_type' => null,
            ],
        ];

        if (User::query()->where('username', 'admin')->first()) {
            return;
        }

        $seedPasswords = config('laatansa.seed_passwords', []);

        foreach ($initialAccounts as $acc) {
            if (User::query()->where('username', $acc['username'])->first()) {
                continue;
            }

            $password = trim((string) ($seedPasswords[$acc['username']] ?? ''));
            if ($password === '') {
                continue;
            }

            $user = new User();
            $user->name = $acc['name'];
            $user->username = $acc['username'];
            $user->role = $acc['role'];
            $user->product_type = $acc['product_type'];
            $user->is_active = true;
            $user->is_deleted = false;
            $user->setPassword($password);
            $user->save();
        }
    }
}
