<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model RiwayatPengurangan
 * Merepresentasikan tabel log transaksi pengurangan / pengambilan spare part.
 */
class RiwayatPengurangan extends Model
{
    protected $table = 'riwayat_pengurangan';

    protected $primaryKey = 'id_pengurangan';

    protected $fillable = [
        'id_barang',
        'user_id',
        'nama_mekanik',
        'shift',
        'jumlah',
        'keperluan',
        'tanggal_ambil',
    ];

    /**
     * Pilihan shift kerja yang valid pada form pengambilan.
     */
    public const SHIFTS = ['Shift 1', 'Shift 2', 'Shift 3', 'Non-Shift'];

    /**
     * Type casting atribut model.
     */
    protected function casts(): array
    {
        return [
            'tanggal_ambil' => 'datetime',
        ];
    }

    /**
     * Kelompok shift untuk filter tabel: 'shift-1', 'shift-2', 'shift-3', atau 'non-shift'.
     * Data lama berlabel "Regu N" ikut dikelompokkan ke shift N.
     */
    public function getShiftGroupAttribute(): string
    {
        $shift = strtolower($this->shift ?? '');

        foreach ([1, 2, 3] as $n) {
            if (str_contains($shift, "shift {$n}") || str_contains($shift, "regu {$n}")) {
                return "shift-{$n}";
            }
        }

        return 'non-shift';
    }

    /**
     * Relasi ke barang yang diambil (Many-to-One / BelongsTo).
     */
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    /**
     * Relasi ke user / akun yang mencatat pengambilan (Many-to-One / BelongsTo).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
