<?php

namespace App\Http\Controllers;

use App\Models\DiskonPromo;
use App\Models\Produk;
use Illuminate\Http\Request;

class DiskonPromoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $promos = DiskonPromo::with('produk')
            ->orderByDesc('berlaku_selamanya')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_promo')
            ->get();
        $produks = Produk::orderBy('nama_produk')->get();
        return view('diskon.index', compact('promos', 'produks'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $isSemuaProduk = $request->input('id_produk') === 'semua';
        $isSelamanya = $request->input('tipe_periode') === 'selamanya' || $request->boolean('berlaku_selamanya');

        $rules = [
            'id_produk' => $isSemuaProduk ? 'required|in:semua' : 'required|exists:produks,id_produk',
            'nama_promo' => 'required|string|max:50',
            'persentase' => 'required|numeric|min:0.01|max:100',
        ];

        if (!$isSelamanya) {
            $rules['tgl_mulai'] = 'required|date';
            $rules['tgl_akhir'] = 'required|date|after_or_equal:tgl_mulai';
        }

        $validated = $request->validate($rules);

        DiskonPromo::create([
            'id_produk' => $isSemuaProduk ? null : (int) $validated['id_produk'],
            'nama_promo' => $validated['nama_promo'],
            'persentase' => $validated['persentase'],
            'berlaku_selamanya' => $isSelamanya,
            'tgl_mulai' => $isSelamanya ? now()->format('Y-m-d') : $validated['tgl_mulai'],
            'tgl_akhir' => $isSelamanya ? null : $validated['tgl_akhir'],
        ]);

        return redirect()->route('diskon.index')->with('success', 'Promo berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DiskonPromo $diskon)
    {
        $isSemuaProduk = $request->input('id_produk') === 'semua';
        $isSelamanya = $request->input('tipe_periode') === 'selamanya' || $request->boolean('berlaku_selamanya');

        $rules = [
            'id_produk' => $isSemuaProduk ? 'required|in:semua' : 'required|exists:produks,id_produk',
            'nama_promo' => 'required|string|max:50',
            'persentase' => 'required|numeric|min:0.01|max:100',
        ];

        if (!$isSelamanya) {
            $rules['tgl_mulai'] = 'required|date';
            $rules['tgl_akhir'] = 'required|date|after_or_equal:tgl_mulai';
        }

        $validated = $request->validate($rules);

        $diskon->update([
            'id_produk' => $isSemuaProduk ? null : (int) $validated['id_produk'],
            'nama_promo' => $validated['nama_promo'],
            'persentase' => $validated['persentase'],
            'berlaku_selamanya' => $isSelamanya,
            'tgl_mulai' => $isSelamanya ? ($diskon->tgl_mulai ?? now()->format('Y-m-d')) : $validated['tgl_mulai'],
            'tgl_akhir' => $isSelamanya ? null : $validated['tgl_akhir'],
        ]);

        return redirect()->route('diskon.index')->with('success', 'Promo berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DiskonPromo $diskon)
    {
        $diskon->delete();
        return redirect()->route('diskon.index')->with('success', 'Promo berhasil dihapus.');
    }
}
