<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\RestockBahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BahanBakuController extends Controller
{
    public function index()
    {
        $bahanbaku = BahanBaku::all();
        return view('bahanbaku.index', compact('bahanbaku'));
    }

    public function create()
    {
        $daftarBahan = BahanBaku::orderBy('nama_bahan')->get();
        return view('bahanbaku.create', compact('daftarBahan'));
    }

    public function store(Request $request)
    {
        if ($request->has('items') && is_array($request->items)) {
            $request->validate([
                'supplier' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'items.*.nama_bahan' => 'required|string|max:100',
                'items.*.jumlah_stok' => 'required|numeric|min:0',
                'items.*.stok_minimum' => 'nullable|numeric|min:0',
                'items.*.satuan' => 'required|string|max:20',
                'items.*.harga_beli_satuan' => 'nullable|numeric|min:0',
            ], [
                'items.*.nama_bahan.required' => 'Nama bahan baku wajib diisi pada setiap item.',
                'items.*.jumlah_stok.required' => 'Jumlah stok masuk wajib diisi pada setiap item.',
                'items.*.satuan.required' => 'Satuan wajib diisi pada setiap item.',
            ]);

            $jumlahTersimpan = 0;

            DB::transaction(function () use ($request, &$jumlahTersimpan) {
                $waktuNota = now();
                $supplier = $request->filled('supplier') ? trim($request->input('supplier')) : 'Stok awal masuk';

                foreach ($request->items as $item) {
                    $namaBahan = trim($item['nama_bahan'] ?? '');
                    if ($namaBahan === '') {
                        continue;
                    }

                    $jumlahStok = round((float) ($item['jumlah_stok'] ?? 0), 2);
                    $hargaSatuan = round((float) ($item['harga_beli_satuan'] ?? 0), 2);
                    $stokMinimum = isset($item['stok_minimum']) && $item['stok_minimum'] !== ''
                        ? round((float) $item['stok_minimum'], 2)
                        : 5;
                    $satuan = trim($item['satuan'] ?? 'pcs');

                    $existing = BahanBaku::whereRaw('LOWER(nama_bahan) = ?', [strtolower($namaBahan)])->first();

                    if ($existing) {
                        $existing->jumlah_stok = round((float) $existing->jumlah_stok + $jumlahStok, 2);
                        if ($hargaSatuan > 0) {
                            $existing->harga_beli_satuan = $hargaSatuan;
                        }
                        if ($satuan !== '') {
                            $existing->satuan = $satuan;
                        }
                        $existing->save();
                        $bahan = $existing;
                    } else {
                        $bahan = BahanBaku::create([
                            'nama_bahan' => $namaBahan,
                            'jumlah_stok' => $jumlahStok,
                            'stok_minimum' => $stokMinimum,
                            'satuan' => $satuan,
                            'harga_beli_satuan' => $hargaSatuan,
                        ]);
                    }

                    if ($jumlahStok > 0) {
                        RestockBahan::create([
                            'id_bahan' => $bahan->id_bahan,
                            'id_user' => Auth::id(),
                            'jumlah_tambah' => $jumlahStok,
                            'harga_beli' => $hargaSatuan > 0 ? round($jumlahStok * $hargaSatuan) : null,
                            'supplier' => $supplier,
                            'tanggal_waktu' => $waktuNota,
                        ]);
                    }

                    $jumlahTersimpan++;
                }
            });

            return redirect()->route('bahanbaku.index')->with('success', "Berhasil mencatat {$jumlahTersimpan} item bahan baku pada nota masuk gudang.");
        }

        $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'jumlah_stok' => 'required|numeric|min:0',
            'stok_minimum' => 'nullable|numeric|min:0',
            'satuan' => 'required|string|max:20',
            'harga_beli_satuan' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $jumlahStok = round((float) $request->input('jumlah_stok', 0), 2);
            $hargaSatuan = round((float) $request->input('harga_beli_satuan', 0), 2);

            $bahan = BahanBaku::create([
                'nama_bahan' => $request->input('nama_bahan'),
                'jumlah_stok' => $jumlahStok,
                'stok_minimum' => $request->input('stok_minimum', 5),
                'satuan' => $request->input('satuan'),
                'harga_beli_satuan' => $hargaSatuan,
            ]);

            if ($jumlahStok > 0) {
                RestockBahan::create([
                    'id_bahan' => $bahan->id_bahan,
                    'id_user' => Auth::id(),
                    'jumlah_tambah' => $jumlahStok,
                    'harga_beli' => $hargaSatuan > 0 ? round($jumlahStok * $hargaSatuan) : null,
                    'supplier' => 'Stok awal masuk',
                    'tanggal_waktu' => now(),
                ]);
            }
        });

        return redirect()->route('bahanbaku.index')->with('success', 'Bahan baku berhasil dicatat ke gudang.');
    }

    public function edit(BahanBaku $bahanbaku)
    {
        return view('bahanbaku.edit', compact('bahanbaku'));
    }

    public function update(Request $request, BahanBaku $bahanbaku)
    {
        $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'jumlah_stok' => 'required|numeric|min:0',
            'stok_minimum' => 'nullable|numeric|min:0',
            'satuan' => 'required|string|max:20',
            'harga_beli_satuan' => 'nullable|numeric|min:0',
        ]);

        $data = $request->only([
            'nama_bahan',
            'jumlah_stok',
            'stok_minimum',
            'satuan',
            'harga_beli_satuan',
        ]);
        $data['stok_minimum'] = $request->input('stok_minimum', 5);
        $data['harga_beli_satuan'] = $request->input('harga_beli_satuan', 0);

        $bahanbaku->update($data);
        
        return redirect()->route('bahanbaku.index')->with('success', 'Data Bahan Baku diperbarui!');
    }

    public function destroy(BahanBaku $bahanbaku)
    {
        $bahanbaku->delete();
        return redirect()->route('bahanbaku.index')->with('success', 'Bahan dihapus dari logistik.');
    }
}
