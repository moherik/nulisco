<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Default article categories.
     *
     * @var list<array{slug: string, name: string}>
     */
    protected array $categories = [
        ['slug' => 'teknologi', 'name' => 'Teknologi'],
        ['slug' => 'pemrograman', 'name' => 'Pemrograman'],
        ['slug' => 'pendidikan', 'name' => 'Pendidikan'],
        ['slug' => 'bisnis', 'name' => 'Bisnis'],
        ['slug' => 'desain', 'name' => 'Desain'],
        ['slug' => 'kesehatan', 'name' => 'Kesehatan'],
        ['slug' => 'gaya-hidup', 'name' => 'Gaya Hidup'],
        ['slug' => 'hiburan', 'name' => 'Hiburan'],
        ['slug' => 'olahraga', 'name' => 'Olahraga'],
        ['slug' => 'lainnya', 'name' => 'Lainnya'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']],
            );
        }
    }
}
