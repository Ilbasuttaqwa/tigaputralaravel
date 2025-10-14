<?php

namespace Database\Seeders;

use App\Models\Mandor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MandorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Mandor::create([
            'nama' => 'Sutrisno Mandor',
            'gaji' => 4000000
        ]);
        
        Mandor::create([
            'nama' => 'Bambang Mandor',
            'gaji' => 4200000
        ]);
    }
}