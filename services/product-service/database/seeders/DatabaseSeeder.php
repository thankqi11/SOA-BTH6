<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        DB::table('products')->insertOrIgnore([
            ['id' => 1, 'name' => 'Paracetamol 500 mg', 'description' => 'Viên', 'price' => '1500.00', 'cost' => '900.00', 'quantity' => 100],
            ['id' => 2, 'name' => 'Vitamin C 500 mg', 'description' => 'Viên', 'price' => '2500.00', 'cost' => '1600.00', 'quantity' => 50],
            ['id' => 3, 'name' => 'Natri clorid 0,9%', 'description' => 'Chai', 'price' => '8500.00', 'cost' => '6100.00', 'quantity' => 0],
            ['id' => 4, 'name' => 'Nước muối sinh lý 10 ml', 'description' => 'Lọ', 'price' => '4500.00', 'cost' => '2800.00', 'quantity' => 32],
            ['id' => 5, 'name' => 'Băng gạc y tế', 'description' => 'Gói', 'price' => '12000.00', 'cost' => '7500.00', 'quantity' => 24],
            ['id' => 6, 'name' => 'Khẩu trang y tế', 'description' => 'Hộp', 'price' => '35000.00', 'cost' => '22000.00', 'quantity' => 16],
        ]);
    }
}
