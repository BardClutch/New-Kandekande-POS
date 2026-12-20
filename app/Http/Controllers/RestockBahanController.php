<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BahanBaku;
use App\Models\RestockBahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RestockBahanController extends Controller
{
    public function index()
    {
        // Mengambil data restock terbaru beserta relasi bahan baku dan user yang mencatat
        $restocks = RestockBahan::with(['bahanBaku', 'user'])->orderBy('tanggal_waktu', 'desc')->get();
        // Mengambil daftar bahan baku untuk pilihan di modal
        $bahanBakus = BahanBaku::orderBy('nama_bahan')->get();

        return view('restock.index', compact('restocks', 'bahanBakus'));
    }

    public function store(Request $request)
    {
        if ($request->has('items') && is_array($request->items)) {
            $request->validate([
                'supplier' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'items.*.id_bahan' => 'required',
                'items.*.nama_bahan_baru' => 'nullable|string|max:100',
                'items.*.satuan_baru' => 'nullable|string|max:20',
                'items.*.jumlah_tambah' => 'required|numeric|min:0.01',
                'items.*.harga_beli' => 'nullable|numeric|min:0',
            ], [
                'items.*.id_bahan.required' => 'Pilih bahan baku atau pilih tambah bahan baru untuk setiap item.',
                'items.*.jumlah_tambah.required' => 'Masukkan jumlah tambahan untuk setiap item.',
                'items.*.jumlah_tambah.min' => 'Jumlah tambahan harus lebih dari 0.',
            ]);

            try {
                DB::beginTransaction();

                $waktuNota = now();
                $supplier = $request->filled('supplier') ? trim($request->supplier) : null;
                $jumlahItem = 0;

                foreach ($request->items as $item) {
                    $jumlahTambah = round((float) ($item['jumlah_tambah'] ?? 0), 2);
                    if (empty($item['id_bahan']) || $jumlahTambah <= 0) {
                        continue;
                    }

                    $hargaBeli = isset($item['harga_beli']) && $item['harga_beli'] !== '' && $item['harga_beli'] !== null
                        ? round((float) $item['harga_beli'], 2)
                        : null;

                    if ($item['id_bahan'] === '__baru__') {
                        $namaBaru = trim($item['nama_bahan_baru'] ?? '');
                        $satuanBaru = trim($item['satuan_baru'] ?? 'kg');
                        if ($namaBaru === '') {
                            throw new \Exception('Nama bahan baku baru wajib diisi.');
                        }

                        $bahanBaku = BahanBaku::whereRaw('LOWER(nama_bahan) = ?', [strtolower($namaBaru)])->first();
                        if ($bahanBaku) {
                            $bahanBaku->jumlah_stok = round((float) $bahanBaku->jumlah_stok + $jumlahTambah, 2);
                            if ($hargaBeli !== null && $hargaBeli > 0) {
                                $bahanBaku->harga_beli_satuan = round($hargaBeli / $jumlahTambah, 2);
                            }
                            $bahanBaku->save();
                        } else {
                            $bahanBaku = BahanBaku::create([
                                'nama_bahan' => $namaBaru,
                                'jumlah_stok' => $jumlahTambah,
                                'stok_minimum' => 5,
                                'satuan' => $satuanBaru !== '' ? $satuanBaru : 'kg',
                                'harga_beli_satuan' => ($hargaBeli !== null && $hargaBeli > 0) ? round($hargaBeli / $jumlahTambah, 2) : 0,
                            ]);
                        }
                    } else {
                        $bahanBaku = BahanBaku::findOrFail($item['id_bahan']);
                        $bahanBaku->jumlah_stok = round((float) $bahanBaku->jumlah_stok + $jumlahTambah, 2);
                        if ($hargaBeli !== null && $hargaBeli > 0 && $jumlahTambah > 0) {
                            $bahanBaku->harga_beli_satuan = round($hargaBeli / $jumlahTambah, 2);
                        }
                        $bahanBaku->save();
                    }

                    RestockBahan::create([
                        'id_bahan' => $bahanBaku->id_bahan,
                        'id_user' => Auth::id(),
                        'jumlah_tambah' => $jumlahTambah,
                        'harga_beli' => $hargaBeli,
                        'supplier' => $supplier,
                        'tanggal_waktu' => $waktuNota,
                    ]);

                    $jumlahItem++;
                }

                DB::commit();

                return redirect()->route('restock.index')->with('success', "Nota restock ({$jumlahItem} item bahan baku) berhasil dicatat dan stok gudang telah diperbarui.");
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->route('restock.index')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
            }
        }

        $request->validate([
            'id_bahan' => 'required|exists:bahan_bakus,id_bahan',
            'jumlah_tambah' => 'required|numeric|min:0.1',
            'harga_beli' => 'nullable|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            // 1. Simpan record restock
            $restock = RestockBahan::create([
                'id_bahan' => $request->id_bahan,
                'id_user' => Auth::id(),
                'jumlah_tambah' => $request->jumlah_tambah,
                'harga_beli' => $request->harga_beli,
                'supplier' => $request->supplier,
                'tanggal_waktu' => now(),
            ]);

            // 2. Tambah stok bahan baku dan update harga beli satuan
            $bahanBaku = BahanBaku::findOrFail($request->id_bahan);
            $bahanBaku->jumlah_stok += $request->jumlah_tambah;
            if ($request->filled('harga_beli') && $request->jumlah_tambah > 0) {
                $bahanBaku->harga_beli_satuan = round($request->harga_beli / $request->jumlah_tambah, 2);
            }
            $bahanBaku->save();

            DB::commit();

            return redirect()->route('restock.index')->with('success', 'Riwayat restock berhasil ditambahkan dan stok bahan baku telah diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('restock.index')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
