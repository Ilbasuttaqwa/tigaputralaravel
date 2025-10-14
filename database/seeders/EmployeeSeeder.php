<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan ada kandang terlebih dahulu
        $kandangA = \App\Models\Kandang::where('nama_kandang', 'Kandang A')->first();
        $kandangB = \App\Models\Kandang::where('nama_kandang', 'Kandang B')->first();
        
        if ($kandangA && $kandangB) {
            Employee::create([
                'nama' => 'Ahmad Karyawan',
                'gaji' => 3000000,
                'role' => 'karyawan',
                'kandang_id' => $kandangA->id,
                'lokasi_kerja' => 'Kandang A, Srengat'
            ]);
            
            Employee::create([
                'nama' => 'Budi Santoso',
                'gaji' => 3500000,
                'role' => 'karyawan',
                'kandang_id' => $kandangA->id,
                'lokasi_kerja' => 'Kandang A, Srengat'
            ]);
            
            Employee::create([
                'nama' => 'Siti Karyawan',
                'gaji' => 3200000,
                'role' => 'karyawan',
                'kandang_id' => $kandangB->id,
                'lokasi_kerja' => 'Kandang B, Srengat'
            ]);
        }
    }
}
