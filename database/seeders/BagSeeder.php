<?php

namespace Database\Seeders;

use App\Models\Bag;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        Bag::truncate(); // wipe table for fresh seed

        Bag::insert([
            [
                'name'      => '1000kg Bulk Bag',
                'weight_kg' => 1000,
                'price'     => 25.00,
            ],
            [
                'name'      => '600kg Midi Bag',
                'weight_kg' => 600,
                'price'     => 17.50,
            ],
            [
                'name'      => '25kg Small Bag',
                'weight_kg' => 25,
                'price'     => 4.99,
            ],
        ]);
    }
}
