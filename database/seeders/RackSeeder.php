<?php

namespace Database\Seeders;

use App\Models\Rack;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RackSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed data titik rak penyimpanan gudang mekanik PT Garuda Yamato Steel.
     */
    public function run(): void
    {
        $racks = [
            [
                'nama_rack' => 'RAK-A1 (Bearing & Pillow Block)',
                'lokasi' => ' A ',
            ],
            [
                'nama_rack' => 'RAK-A2 (Oil Seal, O-Ring & Gasket)',
                'lokasi' => ' A  ',
            ],
            [
                'nama_rack' => 'RAK-B1 (V-Belt, Chain & Sprocket)',
                'lokasi' => ' B ',
            ],
            [
                'nama_rack' => 'RAK-B2 (Coupling & Gearbox Part)',
                'lokasi' => ' B ',
            ],
            [
                'nama_rack' => 'RAK-C1 (Hydraulic Valve & Hose)',
                'lokasi' => ' C ',
            ],
            [
                'nama_rack' => 'RAK-C2 (Pneumatic Cylinder & Fitting)',
                'lokasi' => ' C ',
            ],
            [
                'nama_rack' => 'RAK-D1 (Bolt, Nut & Heavy Fastener)',
                'lokasi' => ' D ',
            ],
            [
                'nama_rack' => 'RAK-D2 (Filter, Oli & Greasing)',
                'lokasi' => ' D ',
            ],
            [
                'nama_rack' => 'RAK-E1 (Roll Mill & Cooling Bed Spare)',
                'lokasi' => ' E ',
            ],
        ];

        foreach ($racks as $rack) {
            Rack::updateOrCreate(
                ['nama_rack' => $rack['nama_rack']],
                ['lokasi' => $rack['lokasi']]
            );
        }
    }
}
