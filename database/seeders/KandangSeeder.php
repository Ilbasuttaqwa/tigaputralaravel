<?php

namespace Database\Seeders;

use App\Models\Kandang;
use App\Models\Lokasi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KandangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $srengat = \App\Models\Lokasi::where('nama_lokasi', 'Srengat')->first();
        $wates = \App\Models\Lokasi::where('nama_lokasi', 'Wates')->first();

        if ($srengat) {
            Kandang::create([
                'nama_kandang' => 'Kandang A',
                'lokasi_id' => $srengat->id,
                'deskripsi' => 'Kandang untuk ternak sapi'
            ]);
            Kandang::create([
                'nama_kandang' => 'Kandang B',
                'lokasi_id' => $srengat->id,
                'deskripsi' => 'Kandang untuk ternak kambing'
            ]);
        }
        if ($wates) {
            Kandang::create([
                'nama_kandang' => 'Kandang C',
                'lokasi_id' => $wates->id,
                'deskripsi' => 'Kandang untuk ternak ayam'
            ]);
        }
    }
}