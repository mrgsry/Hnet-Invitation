<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Khitanan', 'slug' => 'khitanan', 'description' => 'Undangan Walimatul Khitan / Tasyakuran Sunatan'],
            ['name' => 'Pernikahan', 'slug' => 'pernikahan', 'description' => 'Undangan Walimatul Aros'],
            ['name' => 'Aqiqah', 'slug' => 'aqiqah', 'description' => 'Undangan Tasyakuran Aqiqah'],
            ['name' => 'Ulang Tahun', 'slug' => 'ulang-tahun', 'description' => 'Undangan Ulang Tahun'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
