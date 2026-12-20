<?php

namespace App\Http\Controllers;

use App\Models\Resep;
use App\Models\Produk;
use App\Models\BahanBaku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResepController extends Controller
{
    public function index()
    {
        $reseps = Resep::with(['produk', 'bahanBaku'])->get();
        $produks = Produk::with(['reseps.bahanBaku', 'kategori'])->get();
        return view('resep.index', compact('reseps', 'produks'));
    }

    public function updateBatchSetting(Request $request, Produk $produk)
    {
        $request->validate([
            'tipe_produksi' => 'required|in:Batch,Kustom',
            'jumlah_per_batch' => 'nullable|integer|min:1',
        ]);

        $produk->tipe_produksi = $request->tipe_produksi;
        $produk->jumlah_per_batch = $request->tipe_produksi === 'Batch' 
            ? max(1, (int)$request->input('jumlah_per_batch', 1)) 
            : 1;
        $produk->save();

        return redirect()->route('resep.index')->with('success', "Pengaturan batch/resep untuk '{$produk->nama_produk}' berhasil diperbarui!");
    }

    public function create()
    {
        $produks = Produk::with('reseps.bahanBaku')->get();
        $bahans = BahanBaku::orderBy('nama_bahan')->get();
        return view('resep.create', compact('produks', 'bahans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_produk' => 'required|exists:produks,id_produk',
        ]);

        // Jika input berupa multi-bahan (array)
        if ($request->has('bahans') && is_array($request->bahans)) {
            $request->validate([
                'bahans' => 'required|array|min:1',
                'bahans.*.id_bahan' => 'required',
                'bahans.*.nama_bahan_baru' => 'nullable|string|max:100',
                'bahans.*.satuan_baru' => 'nullable|string|max:20',
                'bahans.*.takaran' => 'required|numeric|min:0.0001',
            ], [
                'bahans.*.id_bahan.required' => 'Pilih bahan baku untuk setiap baris.',
                'bahans.*.takaran.required' => 'Masukkan takaran untuk setiap bahan baku.',
                'bahans.*.takaran.min' => 'Takaran bahan harus lebih dari 0.',
            ]);

            try {
                DB::beginTransaction();
                $savedCount = 0;
                $submittedBahanIds = [];

                foreach ($request->bahans as $item) {
                    if (!empty($item['id_bahan']) && isset($item['takaran'])) {
                        if ($item['id_bahan'] === '__baru__') {
                            $namaBaru = trim($item['nama_bahan_baru'] ?? '');
                            $satuanBaru = trim($item['satuan_baru'] ?? 'kg');
                            if ($namaBaru === '') {
                                throw new \Exception('Nama bahan baku baru wajib diisi.');
                            }
                            $bahanModel = BahanBaku::whereRaw('LOWER(nama_bahan) = ?', [strtolower($namaBaru)])->first();
                            if (!$bahanModel) {
                                $bahanModel = BahanBaku::create([
                                    'nama_bahan' => $namaBaru,
                                    'jumlah_stok' => 0,
                                    'stok_minimum' => 5,
                                    'satuan' => $satuanBaru !== '' ? $satuanBaru : 'kg',
                                    'harga_beli_satuan' => 0,
                                ]);
                            }
                            $idBahan = (int) $bahanModel->id_bahan;
                        } else {
                            $idBahan = (int) $item['id_bahan'];
                        }

                        $submittedBahanIds[] = $idBahan;

                        Resep::updateOrCreate(
                            [
                                'id_produk' => $request->id_produk,
                                'id_bahan' => $idBahan,
                            ],
                            [
                                'takaran' => $item['takaran'],
                            ]
                        );
                        $savedCount++;
                    }
                }

                // Jika mode sinkronisasi komposisi aktif, hapus bahan lama yang diganti/dihapus dari daftar
                if ($request->boolean('sync_resep') && !empty($submittedBahanIds)) {
                    Resep::where('id_produk', $request->id_produk)
                        ->whereNotIn('id_bahan', array_unique($submittedBahanIds))
                        ->delete();
                }

                DB::commit();

                $produk = Produk::find($request->id_produk);
                return redirect()->route('resep.index')->with('success', "Berhasil memperbarui {$savedCount} komposisi bahan baku untuk '{$produk->nama_produk}'!");
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan komposisi resep: ' . $e->getMessage());
            }
        }

        // Fallback untuk single-bahan
        $request->validate([
            'id_bahan' => 'required|exists:bahan_bakus,id_bahan',
            'takaran' => 'required|numeric|min:0'
        ]);

        Resep::updateOrCreate(
            [
                'id_produk' => $request->id_produk,
                'id_bahan' => $request->id_bahan,
            ],
            [
                'takaran' => $request->takaran,
            ]
        );

        return redirect()->route('resep.index')->with('success', 'Komposisi resep berhasil ditambahkan!');
    }

    public function edit(Resep $resep)
    {
        $produks = Produk::all();
        $bahans = BahanBaku::orderBy('nama_bahan')->get();
        return view('resep.edit', compact('resep', 'produks', 'bahans'));
    }

    public function update(Request $request, Resep $resep)
    {
        $request->validate([
            'id_produk' => 'required|exists:produks,id_produk',
            'id_bahan' => 'required|exists:bahan_bakus,id_bahan',
            'takaran' => 'required|numeric|min:0.0001'
        ]);

        DB::transaction(function () use ($request, $resep) {
            // Cek apabila bahan baru yang dipilih sudah ada di baris resep lain untuk produk yang sama
            $duplikat = Resep::where('id_produk', $request->id_produk)
                ->where('id_bahan', $request->id_bahan)
                ->where('id_resep', '!=', $resep->id_resep)
                ->first();

            if ($duplikat) {
                $duplikat->delete();
            }

            $resep->update([
                'id_produk' => $request->id_produk,
                'id_bahan' => $request->id_bahan,
                'takaran' => $request->takaran,
            ]);
        });

        return redirect()->route('resep.index')->with('success', 'Bahan dan takaran komposisi resep berhasil diperbarui!');
    }

    public function destroy(Resep $resep)
    {
        $resep->delete();
        return redirect()->route('resep.index')->with('success', 'Komposisi resep berhasil dihapus.');
    }
}
