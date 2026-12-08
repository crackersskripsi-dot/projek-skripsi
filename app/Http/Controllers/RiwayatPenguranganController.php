<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\RiwayatPengurangan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * RiwayatPenguranganController
 * Menangani transaksi pengambilan suku cadang dan pemotongan stok secara atomik.
 */
class RiwayatPenguranganController extends Controller
{
    /**
     * Menampilkan daftar riwayat pengambilan suku cadang.
     * - Administrator: melihat log seluruh transaksi mekanik.
     * - User/Staff: hanya melihat catatan riwayat yang dibuat oleh akunnya sendiri.
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $query = RiwayatPengurangan::with(['barang.rack', 'user']);

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $riwayats = $query->latest('tanggal_ambil')->get();
        $totalItemDiambil = $riwayats->sum('jumlah');

        return view('Pengurangan.index', compact('riwayats', 'totalItemDiambil'));
    }

    /**
     * Menampilkan formulir pengambilan suku cadang.
     */
    public function create(string $id_barang)
    {
        $barang = Barang::with('rack')->findOrFail($id_barang);

        // Validasi ketersediaan stok
        if ($barang->stock <= 0) {
            return redirect()->route('barang.index')
                ->with('error', "Stok barang '{$barang->nama_barang}' saat ini habis (0 unit), tidak dapat melakukan pengambilan.");
        }

        return view('Pengurangan.create', compact('barang'));
    }

    /**
     * Memproses pengambilan barang dan memotong stok gudang dengan Database Transaction.
     */
    public function store(Request $request, string $id_barang)
    {
        $validatedData = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'nama_mekanik' => ['required', 'string', 'max:255'],
            'shift' => ['required', 'string', Rule::in(RiwayatPengurangan::SHIFTS)],
            'keperluan' => ['required', 'string', 'max:500'],
            'waktu_otomatis' => ['nullable', 'boolean'],
            // Jika waktu otomatis, jam dari browser diabaikan dan server memakai now() saat disimpan
            'tanggal_ambil' => ['exclude_if:waktu_otomatis,1', 'nullable', 'date', 'before_or_equal:now'],
        ], [
            'jumlah.required' => 'Jumlah barang yang diambil wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa bilangan bulat positif.',
            'jumlah.min' => 'Jumlah pengambilan minimal 1 unit.',
            'nama_mekanik.required' => 'Nama teknisi / mekanik pengambil wajib diisi.',
            'shift.required' => 'Shift kerja wajib dipilih.',
            'shift.in' => 'Pilihan shift kerja tidak valid.',
            'keperluan.required' => 'Note / keterangan keperluan wajib diisi.',
            'tanggal_ambil.before_or_equal' => 'Waktu pengambilan tidak boleh melebihi waktu sekarang.',
        ]);

        // DB Transaction: cek stok (dengan row lock), kurangi stok, dan catat riwayat secara atomik
        try {
            $barang = DB::transaction(function () use ($id_barang, $validatedData, $request) {
                $barang = Barang::lockForUpdate()->findOrFail($id_barang);

                if ($validatedData['jumlah'] > $barang->stock) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Jumlah yang diambil ({$validatedData['jumlah']} unit) melebihi stok yang tersedia di rak ({$barang->stock} unit).",
                    ]);
                }

                $barang->decrement('stock', $validatedData['jumlah']);

                RiwayatPengurangan::create([
                    'id_barang' => $barang->id_barang,
                    'user_id' => $request->user()->id,
                    'nama_mekanik' => $validatedData['nama_mekanik'],
                    'shift' => $validatedData['shift'],
                    'jumlah' => $validatedData['jumlah'],
                    'keperluan' => $validatedData['keperluan'],
                    'tanggal_ambil' => $validatedData['tanggal_ambil'] ?? now(),
                ]);

                return $barang;
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('pengurangan.index')
            ->with('success', "Pengambilan {$validatedData['jumlah']} unit '{$barang->nama_barang}' berhasil dicatat. Sisa stok di rak: {$barang->stock} unit.");
    }
}
