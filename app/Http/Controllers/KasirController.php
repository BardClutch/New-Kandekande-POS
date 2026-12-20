<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\ProduksiDapur;
use App\Models\DiskonPromo;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Models\Pelanggan;
use App\Services\PusherBroadcaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class KasirController extends Controller
{
    public function index()
    {
        // Tampilkan seluruh produk (produk kustom & stok tersedia di depan, produk batch habis di paling belakang)
        $today = now()->format('Y-m-d');
        $produks = Produk::with(['kategori', 'reseps.bahanBaku', 'diskonPromos' => function ($q) use ($today) {
                $q->aktifHariIni($today)
                    ->orderByDesc('persentase');
            }])
            ->orderByRaw("CASE WHEN tipe_produksi = 'Kustom' OR COALESCE(stok_etalase, 0) > 0 THEN 0 ELSE 1 END ASC")
            ->orderBy('nama_produk', 'asc')
            ->get();
            
        $pelanggans = Pelanggan::orderBy('nama_pelanggan')->get(['id_pelanggan', 'nama_pelanggan', 'no_hp', 'tipe_pelanggan']);
        $activePromos = DiskonPromo::with('produk')
            ->aktifHariIni($today)
            ->where(function ($q) {
                $q->whereNull('id_produk')
                  ->orWhereHas('produk');
            })
            ->orderByRaw('id_produk IS NULL DESC')
            ->orderByDesc('persentase')
            ->get();
        $activeShift = Auth::user() ? Auth::user()->activeShift() : null;
        if ($activeShift) {
            $activeShift->hitungUlangKas();
            $activeShift->load('transaksis');
        }
        $strukSukses = session('cetak_id')
            ? Transaksi::with(['details.produk', 'user', 'pelanggan'])->find(session('cetak_id'))
            : null;

        return view('kasir.index', compact('produks', 'pelanggans', 'activePromos', 'activeShift', 'strukSukses'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis_pesanan' => 'required|in:Offline,Whatsapp',
            'metode_pembayaran' => 'required|in:Tunai,Transfer,QRIS',
            'id_produk' => 'required|array',
            'id_produk.*' => 'exists:produks,id_produk',
            'qty_beli' => 'required|array',
            'qty_beli.*' => 'integer|min:1',
            'nama_pelanggan' => 'nullable|string|max:100',
            'no_hp_pelanggan' => 'nullable|string|max:20',
            'catatan_pesanan' => 'nullable|string|max:255',
            'uang_diterima' => 'nullable|numeric|min:0',
            'id_promo' => 'nullable|array',
            'id_promo.*' => 'integer|exists:diskon_promos,id_promo',
        ]);

        try {
            DB::beginTransaction();

            // Identifikasi atau daftarkan Pelanggan jika diisi
            $pelanggan = null;
            $namaPelanggan = trim((string)$request->input('nama_pelanggan', ''));
            $noHpPelanggan = trim((string)$request->input('no_hp_pelanggan', ''));
            $catatanPesanan = trim((string)$request->input('catatan_pesanan', ''));

            if (!empty($namaPelanggan)) {
                if (!empty($noHpPelanggan)) {
                    $pelanggan = Pelanggan::where('no_hp', $noHpPelanggan)->first();
                }
                if (!$pelanggan) {
                    $pelanggan = Pelanggan::where('nama_pelanggan', $namaPelanggan)->first();
                }
                if (!$pelanggan) {
                    $pelanggan = Pelanggan::create([
                        'nama_pelanggan' => $namaPelanggan,
                        'no_hp' => $noHpPelanggan ?: null,
                        'tipe_pelanggan' => 'Baru',
                    ]);
                } else {
                    if (empty($pelanggan->no_hp) && !empty($noHpPelanggan)) {
                        $pelanggan->update(['no_hp' => $noHpPelanggan]);
                    }
                }
            }

            $activeShift = Auth::user() ? Auth::user()->activeShift() : null;

            // Buat Transaksi Utama dengan total 0 sementara
            $transaksi = Transaksi::create([
                'id_user' => Auth::id() ?? 1,
                'id_shift' => $activeShift ? $activeShift->id_shift : null,
                'id_pelanggan' => $pelanggan ? $pelanggan->id_pelanggan : null,
                'nama_pelanggan' => $pelanggan ? $pelanggan->nama_pelanggan : ($namaPelanggan ?: null),
                'no_hp_pelanggan' => $pelanggan ? $pelanggan->no_hp : ($noHpPelanggan ?: null),
                'catatan_pesanan' => $catatanPesanan ?: null,
                'status_pesanan' => 'Menunggu Dapur',
                'jenis_pesanan' => $request->jenis_pesanan,
                'metode_pembayaran' => $request->metode_pembayaran,
                'total_belanja' => 0,
                'tanggal_waktu' => now(),
            ]);

            $produks_id = $request->id_produk;
            $qtys = $request->qty_beli;

            $today = now()->format('Y-m-d');
            $selectedPromoIds = array_values(array_unique(array_map('intval', $request->input('id_promo', []))));
            $globalPromo = null;
            $validPromosByProduct = collect();

            if (!empty($selectedPromoIds)) {
                $validPromos = DiskonPromo::aktifHariIni($today)
                    ->whereIn('id_promo', $selectedPromoIds)
                    ->orderByDesc('persentase')
                    ->get();

                foreach ($validPromos as $vp) {
                    if ($vp->isSemuaProduk()) {
                        if (!$globalPromo) {
                            $globalPromo = $vp;
                        }
                    } else {
                        if (!$validPromosByProduct->has($vp->id_produk)) {
                            $validPromosByProduct->put($vp->id_produk, $vp);
                        }
                    }
                }
            }

            $total_belanja_calculated = 0;
            $hasKustomOrder = false;

            for ($i = 0; $i < count($produks_id); $i++) {
                $qty = (int) $qtys[$i];
                $produk = Produk::find($produks_id[$i]);

                if (!$produk) throw new \Exception("Produk tidak ditemukan.");

                if ($produk->isKustom()) {
                    $hasKustomOrder = true;
                } else {
                    // Cek stok etalase untuk produk reguler (Batch)
                    if ($produk->stok_etalase < $qty) {
                        throw new \Exception("Stok produk {$produk->nama_produk} tidak mencukupi!");
                    }
                }

                $hargaSatuan = (float) $produk->harga_dasar;
                $chosenPromo = $validPromosByProduct->get($produk->id_produk) ?? $globalPromo;
                $potonganSatuan = $chosenPromo
                    ? round($hargaSatuan * ((float) $chosenPromo->persentase / 100))
                    : 0;
                $potonganSatuan = min($hargaSatuan, max(0, $potonganSatuan));

                $subtotalAkhir = max(0, ($hargaSatuan - $potonganSatuan) * $qty);
                $total_belanja_calculated += $subtotalAkhir;

                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_produk' => $produks_id[$i],
                    'qty_beli' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'potongan_diskon' => $potonganSatuan,
                    'subtotal' => $subtotalAkhir,
                ]);

                // Kurangi stok etalase hanya untuk produk reguler (Batch)
                if (!$produk->isKustom()) {
                    $produk->stok_etalase -= $qty;
                    $produk->save();
                }
            }

            $total_belanja_calculated = round($total_belanja_calculated);
            $isTunai = strcasecmp((string) $request->metode_pembayaran, 'Tunai') === 0;

            if ($isTunai) {
                if (!$request->filled('uang_diterima')) {
                    throw new \Exception('Masukkan nominal uang diterima terlebih dahulu sebelum memproses pembayaran.');
                }
                $uangDiterima = round((float) $request->input('uang_diterima', 0));
                if ($uangDiterima < $total_belanja_calculated) {
                    $kurang = number_format($total_belanja_calculated - $uangDiterima, 0, ',', '.');
                    throw new \Exception("Uang diterima belum cukup (kurang Rp {$kurang}). Pembayaran tidak dapat diproses.");
                }
                $kembalian = max(0, round($uangDiterima - $total_belanja_calculated));
            } else {
                $uangDiterima = $total_belanja_calculated;
                $kembalian = 0;
            }

            // Hanya orderan yang mengandung produk Kustom yang diteruskan ke Dapur
            $transaksi->update([
                'total_belanja' => $total_belanja_calculated,
                'uang_diterima' => $uangDiterima,
                'kembalian' => $kembalian,
                'status_pesanan' => $hasKustomOrder ? 'Menunggu Dapur' : 'Selesai',
            ]);

            // Perbarui akumulasi daya beli pelanggan
            if ($pelanggan) {
                $pelanggan->hitungUlangDayaBeli();
            }

            // Perbarui kas shift kasir jika ada shift aktif
            if ($activeShift) {
                $activeShift->hitungUlangKas();
            }

            DB::commit();

            // Kirim notifikasi WebSocket real-time ke layar Dapur jika ada pesanan kustom
            if ($hasKustomOrder && PusherBroadcaster::isConfigured()) {
                $transaksi->load(['detailTransaksis.produk', 'pelanggan']);
                $payloadDapur = [
                    'id_transaksi' => $transaksi->id_transaksi,
                    'jenis_pesanan' => $transaksi->jenis_pesanan,
                    'status_pesanan' => $transaksi->status_pesanan,
                    'nama_pelanggan' => $transaksi->nama_pelanggan,
                    'no_hp_pelanggan' => $transaksi->no_hp_pelanggan,
                    'catatan_pesanan' => $transaksi->catatan_pesanan,
                    'pelanggan' => $transaksi->pelanggan ? [
                        'nama_pelanggan' => $transaksi->pelanggan->nama_pelanggan,
                        'no_hp' => $transaksi->pelanggan->no_hp,
                    ] : null,
                    'detail_transaksis' => $transaksi->detailTransaksis->map(fn ($d) => [
                        'qty_beli' => (int) $d->qty_beli,
                        'produk' => $d->produk ? [
                            'nama_produk' => $d->produk->nama_produk,
                            'tipe_produksi' => $d->produk->tipe_produksi,
                        ] : null,
                    ])->values()->all(),
                ];

                PusherBroadcaster::trigger(
                    PusherBroadcaster::CHANNEL_DAPUR,
                    'pesanan-kustom-baru',
                    $payloadDapur
                );
            }

            $ringkasanBayar = 'Total Rp ' . number_format($total_belanja_calculated, 0, ',', '.')
                . ' · Uang diterima Rp ' . number_format($uangDiterima, 0, ',', '.')
                . ' · Kembalian Rp ' . number_format($kembalian, 0, ',', '.');

            return redirect()->route('kasir.index')
                ->with('success', 'Transaksi berhasil disimpan!')
                ->with('success_sub', $ringkasanBayar)
                ->with('cetak_id', $transaksi->id_transaksi);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function tambahStokEtalase(Request $request)
    {
        $request->validate([
            'id_produk' => 'required|exists:produks,id_produk',
            'jumlah_batch' => 'required|integer|min:1',
            'catatan_produksi' => 'nullable|string|max:200',
        ]);

        try {
            DB::beginTransaction();

            $produk = Produk::with('reseps.bahanBaku')->findOrFail($request->id_produk);

            if ($produk->isKustom()) {
                throw new \Exception("Produk '{$produk->nama_produk}' dibuat sesuai pesanan kustom dan tidak menggunakan stok etalase.");
            }

            if ($produk->reseps->isEmpty()) {
                throw new \Exception("Produk '{$produk->nama_produk}' belum memiliki komposisi resep bahan baku. Minta Owner mengatur resep terlebih dahulu.");
            }

            $jumlahBatch = max(1, (int) $request->input('jumlah_batch', 1));
            $yieldPerBatch = max(1, (int) ($produk->jumlah_per_batch ?? 1));
            $jumlahMatang = $jumlahBatch * $yieldPerBatch;

            foreach ($produk->reseps as $resep) {
                if (!$resep->bahanBaku) {
                    throw new \Exception("Data bahan baku pada resep '{$produk->nama_produk}' tidak ditemukan.");
                }
                $kebutuhan = $resep->takaran * $jumlahBatch;
                if ($resep->bahanBaku->jumlah_stok < $kebutuhan) {
                    throw new \Exception("Stok {$resep->bahanBaku->nama_bahan} tidak cukup! Butuh {$kebutuhan} {$resep->bahanBaku->satuan}, sisa di gudang {$resep->bahanBaku->jumlah_stok} {$resep->bahanBaku->satuan}.");
                }
            }

            foreach ($produk->reseps as $resep) {
                $bahan = $resep->bahanBaku;
                $bahan->jumlah_stok -= ($resep->takaran * $jumlahBatch);
                $bahan->save();
            }

            $catatanInput = trim((string) $request->input('catatan_produksi', ''));
            $catatanProduksi = $catatanInput !== ''
                ? 'Kasir: ' . $catatanInput
                : 'Diinput dari kasir';

            ProduksiDapur::create([
                'id_user' => Auth::id() ?? 1,
                'id_produk' => $produk->id_produk,
                'jumlah_batch' => $jumlahBatch,
                'jumlah_matang' => $jumlahMatang,
                'catatan_produksi' => $catatanProduksi,
                'tanggal_produksi' => now()->toDateString(),
                'stok_sisa_batch' => $jumlahMatang,
                'status_produksi' => 'Selesai',
            ]);

            $produk->stok_etalase = (int) ($produk->stok_etalase ?? 0) + $jumlahMatang;
            $produk->save();

            DB::commit();

            return redirect()->route('kasir.index')
                ->with('success', "Stok etalase {$produk->nama_produk} ditambah +{$jumlahMatang} pcs ({$jumlahBatch} batch).")
                ->with('success_sub', 'Bahan baku otomatis terpotong sesuai resep dan tercatat di riwayat dapur.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('kasir.index')->with('error', 'Gagal menambah stok etalase: ' . $e->getMessage());
        }
    }

    public function cetak($id_transaksi)
    {
        $transaksi = Transaksi::with(['details.produk', 'user'])->findOrFail($id_transaksi);
        return view('kasir.cetak', compact('transaksi'));
    }
}
