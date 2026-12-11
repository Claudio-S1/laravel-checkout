<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /** @var Product $tshirt */
        $tshirt = Product::create([
            'name' => 'Maglietta basic',
            'description' => 'Maglietta in cotone'
        ]);

        $tshirt->variants()->createMany([
            ['sku' => 'TSH-M-RED',  'size' => 'M', 'color' => 'rosso', 'price_cents' => 1990, 'stock' => 10],
            ['sku' => 'TSH-L-RED',  'size' => 'L', 'color' => 'rosso', 'price_cents' => 1990, 'stock' => 5],
            ['sku' => 'TSH-M-BLUE', 'size' => 'M', 'color' => 'blu',   'price_cents' => 1990, 'stock' => 0],
        ]);

        /** @var Product $mug */
        $mug = Product::create([
            'name' => 'Tazza',
            'description' => 'Tazza in ceramica',
        ]);

        $mug->variants()->create([
            'sku' => 'MUG-WHITE', 'color' => 'bianco', 'price_cents' => 890, 'stock' => 3,
        ]);
    }
}
