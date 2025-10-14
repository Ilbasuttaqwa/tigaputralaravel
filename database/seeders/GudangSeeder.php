<?php

namespace Database\Seeders;

use App\Models\Gudang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GudangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Gudang::create([
            'nama' => 'Hakim Gudang',
            'gaji' => 2500000
        ]);
        
        Gudang::create([
            'nama' => 'Sari Gudang',
            'gaji' => 2800000
        ]);
        
        Gudang::create([
            'nama' => 'Rudi Gudang',
            'gaji' => 2600000
        ]);
    }
}