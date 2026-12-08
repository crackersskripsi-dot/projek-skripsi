<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Rack;
use App\Models\RiwayatPengurangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengambilanBarangTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        /** @var User */
        return User::factory()->create(['role' => 'user']);
    }

    private function barang(int $stock): Barang
    {
        $rack = Rack::create(['nama_rack' => 'RAK-T1', 'lokasi' => 'Zona T']);

        return Barang::create([
            'nama_barang' => 'Bearing 6205',
            'id_rack' => $rack->id_rack,
            'kategori' => 'PCS',
            'stock' => $stock,
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'jumlah' => 3,
            'nama_mekanik' => 'Budi',
            'shift' => 'Shift 1',
            'keperluan' => 'Ganti bearing roll mill',
        ], $override);
    }

    public function test_pengambilan_mengurangi_stok_dan_mencatat_riwayat(): void
    {
        $user = $this->staff();
        $barang = $this->barang(10);

        $this->actingAs($user)
            ->post(route('pengurangan.store', $barang->id_barang), $this->payload())
            ->assertRedirect(route('pengurangan.index'));

        $this->assertSame(7, $barang->fresh()->stock);
        $this->assertDatabaseHas('riwayat_pengurangan', [
            'id_barang' => $barang->id_barang,
            'user_id' => $user->id,
            'jumlah' => 3,
            'shift' => 'Shift 1',
        ]);
    }

    public function test_pengambilan_melebihi_stok_ditolak(): void
    {
        $user = $this->staff();
        $barang = $this->barang(2);

        $this->actingAs($user)
            ->post(route('pengurangan.store', $barang->id_barang), $this->payload(['jumlah' => 5]))
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(2, $barang->fresh()->stock);
        $this->assertDatabaseCount('riwayat_pengurangan', 0);
    }

    public function test_waktu_pengambilan_di_masa_depan_ditolak(): void
    {
        $user = $this->staff();
        $barang = $this->barang(10);

        $this->actingAs($user)
            ->post(route('pengurangan.store', $barang->id_barang), $this->payload([
                'tanggal_ambil' => now()->addDay()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors('tanggal_ambil');

        $this->assertSame(10, $barang->fresh()->stock);
    }

    public function test_waktu_otomatis_memakai_jam_server_saat_disimpan(): void
    {
        $this->travelTo(now()->setTime(14, 25, 37));
        $user = $this->staff();
        $barang = $this->barang(10);

        // Jam dari browser (yang mungkin sudah ketinggalan) diabaikan saat waktu_otomatis=1
        $this->actingAs($user)
            ->post(route('pengurangan.store', $barang->id_barang), $this->payload([
                'waktu_otomatis' => '1',
                'tanggal_ambil' => now()->subMinutes(20)->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('pengurangan.index'));

        $this->assertSame(
            now()->format('Y-m-d H:i:s'),
            RiwayatPengurangan::first()->tanggal_ambil->format('Y-m-d H:i:s'),
        );
    }

    public function test_waktu_manual_tetap_dipakai(): void
    {
        $user = $this->staff();
        $barang = $this->barang(10);
        $kemarin = now()->subDay()->setTime(9, 15);

        $this->actingAs($user)
            ->post(route('pengurangan.store', $barang->id_barang), $this->payload([
                'waktu_otomatis' => '0',
                'tanggal_ambil' => $kemarin->format('Y-m-d\TH:i'),
            ]));

        $this->assertSame(
            $kemarin->format('Y-m-d H:i'),
            RiwayatPengurangan::first()->tanggal_ambil->format('Y-m-d H:i'),
        );
    }

    public function test_shift_group_mengelompokkan_label_lama(): void
    {
        $this->assertSame('shift-2', (new RiwayatPengurangan(['shift' => 'Regu 2']))->shift_group);
        $this->assertSame('shift-1', (new RiwayatPengurangan(['shift' => 'Shift 1 (Pagi)']))->shift_group);
        $this->assertSame('non-shift', (new RiwayatPengurangan(['shift' => null]))->shift_group);
    }

    public function test_staff_tidak_bisa_menghapus_barang(): void
    {
        $user = $this->staff();
        $barang = $this->barang(5);

        $this->actingAs($user)
            ->delete(route('barang.destroy', $barang->id_barang))
            ->assertRedirect(route('barang.index'));

        $this->assertNotNull($barang->fresh());
    }
}
