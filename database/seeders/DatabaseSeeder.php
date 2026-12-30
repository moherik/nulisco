<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory()->admin()->create([
            'name' => 'Admin Nulisco',
            'username' => 'admin_nulisco', // 'admin' ada di reserved_usernames
            'email' => 'admin@nulisco.test',
            'password' => 'admin12345', // atau Hash::make(...) dipakai otomatis oleh cast hashed
        ]);
    }
}
