<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dataCategories = [
            [
                'name' => 'Regular',
                'description' => 'Regular customer membership',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Silver',
                'description' => 'Silver customer membership',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Gold',
                'description' => 'Gold customer membership',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        DB::table('categories')->insert($dataCategories);
    }
}
