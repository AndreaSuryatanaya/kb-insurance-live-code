<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dataCustomer = [
            [
                'category_id' => 1,
                'name' => 'Joko',
                'age' => 23,
                'address' => 'Jakarta',
                'email' => 'joko@gmail.com',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'category_id' => 2,
                'name' => 'Rina',
                'age' => 24,
                'address' => 'Bekasi',
                'email' => 'rina@gmail.com',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'category_id' => 3,
                'name' => 'Budi',
                'age' => 23,
                'address' => 'Bogor',
                'email' => 'budi@gmail.com',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        // DB::connection('sqlite')->table('customers')->insert($dataCustomer);
        DB::table('customers')->insert($dataCustomer);
    }
}
