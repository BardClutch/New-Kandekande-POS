<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\Produk;
use App\Models\ProduksiDapur;
use App\Models\RestockBahan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::today()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::today()->endOfDay();

        $transaksis = Transaksi::with(['user', 'detailTransaksis.produk.reseps.bahanBaku'])
            ->whereBetween('tanggal_waktu', [$startDate, $endDate])
            ->orderBy('tanggal_waktu', 'desc')
            ->get();

        $totalPendapatan = $transaksis->sum('total_belanja');
        $totalTransaksi = $transaksis->count();

        // Hitung Total HPP Terjual dan Breakdown per Produk
        $totalHpp = 0;
        $laporanProduk = [];

        foreach ($transaksis as $trx) {
            foreach ($trx->detailTransaksis as $detail) {
                $prod = $detail->produk;
                $qty = $detail->qty_beli;
                $subtotal = $detail->subtotal;
                $hppSatuan = $prod ? $prod->hitungHpp() : 0;
                $hppTotal = $hppSatuan * $qty;
                $labaItem = $subtotal - $hppTotal;

                $totalHpp += $hppTotal;

                $prodId = $detail->id_produk;
                if (!isset($laporanProduk[$prodId])) {
                    $laporanProduk[$prodId] = [
                        'nama_produk' => $prod ? $prod->nama_produk : 'Produk #' . $prodId,
                        'tipe_produksi' => $prod ? $prod->tipe_produksi : 'Batch',
                        'harga_jual_rata' => $detail->harga_satuan,
                        'hpp_satuan' => $hppSatuan,
                        'qty_terjual' => 0,
                        'total_omset' => 0,
                        'total_hpp' => 0,
                        'total_laba' => 0,
                    ];
                }

                $laporanProduk[$prodId]['qty_terjual'] += $qty;
                $laporanProduk[$prodId]['total_omset'] += $subtotal;
                $laporanProduk[$prodId]['total_hpp'] += $hppTotal;
                $laporanProduk[$prodId]['total_laba'] += $labaItem;
            }
        }

        $labaKotor = $totalPendapatan - $totalHpp;
        $marginPersen = $totalPendapatan > 0 ? round(($labaKotor / $totalPendapatan) * 100, 1) : 0;

        // Urutkan laporan produk dari omset tertinggi
        usort($laporanProduk, fn ($a, $b) => $b['total_omset'] <=> $a['total_omset']);

        // Stock opname roti jadi & bahan baku (khusus Owner)
        $opnameRoti = [];
        $produkKustomRingkasan = [];
        $ringkasanOpnameRoti = [
            'total_stok_awal' => 0,
            'total_jadi' => 0,
            'total_terjual' => 0,
            'total_sisa_seharusnya' => 0,
            'total_sisa_fisik' => 0,
            'jumlah_tidak_sesuai' => 0,
        ];
        $opnameBahan = [];
        $ringkasanOpnameBahan = [
            'total_jenis' => 0,
            'jenis_masuk' => 0,
            'jenis_dipakai' => 0,
            'jumlah_tidak_sesuai' => 0,
        ];

        $user = Auth::user();
        if ($user && $user->isOwner()) {
            [$opnameRoti, $produkKustomRingkasan, $ringkasanOpnameRoti] = $this->hitungOpnameRoti($startDate, $endDate);
            [$opnameBahan, $ringkasanOpnameBahan] = $this->hitungOpnameBahan($startDate, $endDate);
        }

        $isPeriodeSaatIni = $endDate->copy()->startOfDay()->gte(Carbon::today());
        $allowedTabs = $user && $user->isOwner()
            ? ['produk', 'opname_roti', 'opname_bahan', 'transaksi']
            : ['transaksi'];
        $requestedTab = (string) $request->query('tab', '');
        $initialTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : ($user && $user->isOwner() ? 'produk' : 'transaksi');

        return view('laporan.index', compact(
            'transaksis',
            'totalPendapatan',
            'totalTransaksi',
            'totalHpp',
            'labaKotor',
            'marginPersen',
            'laporanProduk',
            'opnameRoti',
            'produkKustomRingkasan',
            'ringkasanOpnameRoti',
            'opnameBahan',
            'ringkasanOpnameBahan',
            'isPeriodeSaatIni',
            'initialTab',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Hitung rekonsiliasi stock opname roti jadi (roti jadi, terjual, sisa seharusnya, vs sisa etalase)
     */
    private function hitungOpnameRoti(Carbon $startDate, Carbon $endDate): array
    {
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $produks = Produk::with('kategori')->orderBy('nama_produk')->get();

        $prodMap = [];
        $produksiRows = ProduksiDapur::where('status_produksi', 'Selesai')
            ->get(['id_produk', 'jumlah_matang', 'tanggal_produksi']);

        foreach ($produksiRows as $row) {
            $pid = (int) $row->id_produk;
            $qty = (int) $row->jumlah_matang;
            $tgl = $row->tanggal_produksi ? Carbon::parse($row->tanggal_produksi)->toDateString() : $startDateStr;

            if (!isset($prodMap[$pid])) {
                $prodMap[$pid] = ['sebelum' => 0, 'periode' => 0, 'sesudah' => 0];
            }

            if ($tgl < $startDateStr) {
                $prodMap[$pid]['sebelum'] += $qty;
            } elseif ($tgl <= $endDateStr) {
                $prodMap[$pid]['periode'] += $qty;
            } else {
                $prodMap[$pid]['sesudah'] += $qty;
            }
        }

        $jualMap = [];
        $penjualanRows = DetailTransaksi::join('transaksis', 'detail_transaksis.id_transaksi', '=', 'transaksis.id_transaksi')
            ->get(['detail_transaksis.id_produk', 'detail_transaksis.qty_beli', 'transaksis.tanggal_waktu']);

        foreach ($penjualanRows as $row) {
            $pid = (int) $row->id_produk;
            $qty = (int) $row->qty_beli;
            $waktu = Carbon::parse($row->tanggal_waktu);

            if (!isset($jualMap[$pid])) {
                $jualMap[$pid] = ['sebelum' => 0, 'periode' => 0, 'sesudah' => 0];
            }

            if ($waktu->lt($startDate)) {
                $jualMap[$pid]['sebelum'] += $qty;
            } elseif ($waktu->lte($endDate)) {
                $jualMap[$pid]['periode'] += $qty;
            } else {
                $jualMap[$pid]['sesudah'] += $qty;
            }
        }

        $opnameRoti = [];
        $produkKustomRingkasan = [];
        $catatanMap = $this->bacaCatatanOpname();
        $ringkasan = [
            'total_stok_awal' => 0,
            'total_jadi' => 0,
            'total_terjual' => 0,
            'total_sisa_seharusnya' => 0,
            'total_sisa_fisik' => 0,
            'jumlah_tidak_sesuai' => 0,
        ];

        foreach ($produks as $produk) {
            $pid = (int) $produk->id_produk;
            $pBucket = $prodMap[$pid] ?? ['sebelum' => 0, 'periode' => 0, 'sesudah' => 0];
            $jBucket = $jualMap[$pid] ?? ['sebelum' => 0, 'periode' => 0, 'sesudah' => 0];

            if ($produk->isKustom()) {
                if ($pBucket['periode'] > 0 || $jBucket['periode'] > 0) {
                    $produkKustomRingkasan[] = [
                        'nama_produk' => $produk->nama_produk,
                        'kategori' => $produk->kategori->nama_kategori ?? '-',
                        'roti_jadi' => $pBucket['periode'],
                        'roti_terjual' => $jBucket['periode'],
                    ];
                }
                continue;
            }

            $prodAll = $pBucket['sebelum'] + $pBucket['periode'] + $pBucket['sesudah'];
            $jualAll = $jBucket['sebelum'] + $jBucket['periode'] + $jBucket['sesudah'];
            $stokEtalaseSekarang = (int) ($produk->stok_etalase ?? 0);
            $netRecorded = $prodAll - $jualAll;

            // Jika produk lama sudah punya stok etalase sebelum pencatatan produksi dapur ada, catat sekali sebagai stok awal
            $hasStokAwalProd = ProduksiDapur::where('id_produk', $pid)
                ->where('catatan_produksi', 'like', 'Stok awal%')
                ->exists();

            if (!$hasStokAwalProd && $stokEtalaseSekarang > $netRecorded) {
                $selisihBaseline = $stokEtalaseSekarang - $netRecorded;
                $tglBaseline = ($produk->created_at && $produk->created_at->lt($startDate))
                    ? $produk->created_at->toDateString()
                    : $startDate->copy()->subDay()->toDateString();

                ProduksiDapur::create([
                    'id_user' => Auth::id() ?? 1,
                    'id_produk' => $pid,
                    'jumlah_batch' => null,
                    'jumlah_matang' => $selisihBaseline,
                    'tanggal_produksi' => $tglBaseline,
                    'stok_sisa_batch' => $selisihBaseline,
                    'catatan_produksi' => 'Stok awal pendataan etalase',
                    'status_produksi' => 'Selesai',
                ]);

                $pBucket['sebelum'] += $selisihBaseline;
            }

            $stokAwal = max(0, $pBucket['sebelum'] - $jBucket['sebelum']);
            $rotiJadi = $pBucket['periode'];
            $rotiTerjual = $jBucket['periode'];

            $sisaSeharusnya = max(0, $stokAwal + $rotiJadi - $rotiTerjual);
            $sisaFisik = max(0, $stokEtalaseSekarang - $pBucket['sesudah'] + $jBucket['sesudah']);
            $selisih = $sisaFisik - $sisaSeharusnya;
            $sesuai = ($selisih === 0);

            $opnameRoti[] = [
                'id_produk' => $pid,
                'nama_produk' => $produk->nama_produk,
                'kategori' => $produk->kategori->nama_kategori ?? '-',
                'stok_awal' => $stokAwal,
                'roti_jadi' => $rotiJadi,
                'roti_terjual' => $rotiTerjual,
                'sisa_seharusnya' => $sisaSeharusnya,
                'sisa_fisik' => $sisaFisik,
                'selisih' => $selisih,
                'sesuai' => $sesuai,
                'keterangan' => (string) ($catatanMap['produk_' . $pid] ?? ''),
            ];

            $ringkasan['total_stok_awal'] += $stokAwal;
            $ringkasan['total_jadi'] += $rotiJadi;
            $ringkasan['total_terjual'] += $rotiTerjual;
            $ringkasan['total_sisa_seharusnya'] += $sisaSeharusnya;
            $ringkasan['total_sisa_fisik'] += $sisaFisik;
            if (!$sesuai) {
                $ringkasan['jumlah_tidak_sesuai']++;
            }
        }

        return [$opnameRoti, $produkKustomRingkasan, $ringkasan];
    }

    /**
     * Hitung rekonsiliasi stock opname bahan baku (masuk, dipakai, sisa seharusnya, vs sisa gudang)
     */
    private function hitungOpnameBahan(Carbon $startDate, Carbon $endDate): array
    {
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $bahanBakus = BahanBaku::orderBy('nama_bahan')->get();

        $masukMap = [];
        $restockRows = RestockBahan::get(['id_bahan', 'jumlah_tambah', 'tanggal_waktu']);
        foreach ($restockRows as $r) {
            $bid = (int) $r->id_bahan;
            $qty = (float) $r->jumlah_tambah;
            $waktu = $r->tanggal_waktu ? Carbon::parse($r->tanggal_waktu) : $startDate;

            if (!isset($masukMap[$bid])) {
                $masukMap[$bid] = ['sebelum' => 0.0, 'periode' => 0.0, 'sesudah' => 0.0];
            }

            if ($waktu->lt($startDate)) {
                $masukMap[$bid]['sebelum'] += $qty;
            } elseif ($waktu->lte($endDate)) {
                $masukMap[$bid]['periode'] += $qty;
            } else {
                $masukMap[$bid]['sesudah'] += $qty;
            }
        }

        $pakaiMap = [];
        $produksiDapurRows = ProduksiDapur::with('produk.reseps')->get();
        foreach ($produksiDapurRows as $pd) {
            $produk = $pd->produk;
            if (!$produk) {
                continue;
            }

            $multiplier = ($pd->jumlah_batch && $produk->isBatch())
                ? (float) $pd->jumlah_batch
                : (float) $pd->jumlah_matang;
            $tgl = $pd->tanggal_produksi ? Carbon::parse($pd->tanggal_produksi)->toDateString() : $startDateStr;

            foreach ($produk->reseps as $resep) {
                $bid = (int) $resep->id_bahan;
                $pakaiQty = (float) $resep->takaran * $multiplier;

                if (!isset($pakaiMap[$bid])) {
                    $pakaiMap[$bid] = ['sebelum' => 0.0, 'periode' => 0.0, 'sesudah' => 0.0];
                }

                if ($tgl < $startDateStr) {
                    $pakaiMap[$bid]['sebelum'] += $pakaiQty;
                } elseif ($tgl <= $endDateStr) {
                    $pakaiMap[$bid]['periode'] += $pakaiQty;
                } else {
                    $pakaiMap[$bid]['sesudah'] += $pakaiQty;
                }
            }
        }

        $opnameBahan = [];
        $catatanMap = $this->bacaCatatanOpname();
        $ringkasan = [
            'total_jenis' => 0,
            'jenis_masuk' => 0,
            'jenis_dipakai' => 0,
            'jumlah_tidak_sesuai' => 0,
        ];

        foreach ($bahanBakus as $bahan) {
            $bid = (int) $bahan->id_bahan;
            $mBucket = $masukMap[$bid] ?? ['sebelum' => 0.0, 'periode' => 0.0, 'sesudah' => 0.0];
            $uBucket = $pakaiMap[$bid] ?? ['sebelum' => 0.0, 'periode' => 0.0, 'sesudah' => 0.0];

            $masukAll = round($mBucket['sebelum'] + $mBucket['periode'] + $mBucket['sesudah'], 2);
            $pakaiAll = round($uBucket['sebelum'] + $uBucket['periode'] + $uBucket['sesudah'], 2);
            $stokSekarang = round((float) $bahan->jumlah_stok, 2);
            $netRecorded = round($masukAll - $pakaiAll, 2);

            // Jika bahan baku lama sudah punya saldo stok sebelum fitur riwayat restock ada, catat sekali sebagai stok awal
            $hasStokAwalBahan = RestockBahan::where('id_bahan', $bid)
                ->where('supplier', 'like', 'Stok awal%')
                ->exists();

            if (!$hasStokAwalBahan && $stokSekarang > $netRecorded) {
                $selisihBaseline = round($stokSekarang - $netRecorded, 2);
                $tglBaseline = ($bahan->created_at && $bahan->created_at->lt($startDate))
                    ? $bahan->created_at
                    : $startDate->copy()->subDay();

                RestockBahan::create([
                    'id_bahan' => $bid,
                    'id_user' => Auth::id(),
                    'jumlah_tambah' => $selisihBaseline,
                    'harga_beli' => null,
                    'supplier' => 'Stok awal pendataan gudang',
                    'tanggal_waktu' => $tglBaseline,
                ]);

                $mBucket['sebelum'] = round($mBucket['sebelum'] + $selisihBaseline, 2);
            }

            $stokAwal = round(max(0, $mBucket['sebelum'] - $uBucket['sebelum']), 2);
            $bahanMasuk = round($mBucket['periode'], 2);
            $bahanDipakai = round($uBucket['periode'], 2);

            $sisaSeharusnya = round(max(0, $stokAwal + $bahanMasuk - $bahanDipakai), 2);
            $sisaFisik = round(max(0, $stokSekarang - $mBucket['sesudah'] + $uBucket['sesudah']), 2);
            $selisih = round($sisaFisik - $sisaSeharusnya, 2);
            if (abs($selisih) < 0.005) {
                $selisih = 0.0;
            }
            $sesuai = ($selisih == 0.0);

            $opnameBahan[] = [
                'id_bahan' => $bid,
                'nama_bahan' => $bahan->nama_bahan,
                'satuan' => $bahan->satuan,
                'stok_awal' => $stokAwal,
                'bahan_masuk' => $bahanMasuk,
                'bahan_dipakai' => $bahanDipakai,
                'sisa_seharusnya' => $sisaSeharusnya,
                'sisa_fisik' => $sisaFisik,
                'selisih' => $selisih,
                'sesuai' => $sesuai,
                'keterangan' => (string) ($catatanMap['bahan_' . $bid] ?? ''),
            ];

            $ringkasan['total_jenis']++;
            if ($bahanMasuk > 0) {
                $ringkasan['jenis_masuk']++;
            }
            if ($bahanDipakai > 0) {
                $ringkasan['jenis_dipakai']++;
            }
            if (!$sesuai) {
                $ringkasan['jumlah_tidak_sesuai']++;
            }
        }

        return [$opnameBahan, $ringkasan];
    }

    /**
     * Baca dan simpan catatan/alasan selisih stock opname
     */
    private function bacaCatatanOpname(): array
    {
        $path = storage_path('app/opname_catatan.json');
        if (!file_exists($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function simpanCatatanOpname(array $data): void
    {
        $path = storage_path('app/opname_catatan.json');
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Simpan hasil cek fisik stock opname roti jadi ke stok etalase
     */
    public function simpanOpnameProduk(Request $request)
    {
        abort_unless(Auth::user()?->isOwner(), 403, 'Hanya Owner yang dapat menyimpan penyesuaian stock opname.');

        $request->validate([
            'stok_fisik' => 'required|array',
            'stok_fisik.*' => 'required|integer|min:0',
            'keterangan' => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $catatanMap = $this->bacaCatatanOpname();
        foreach ($request->input('keterangan', []) as $idProduk => $ket) {
            $catatanMap['produk_' . (int) $idProduk] = trim((string) $ket);
        }
        $this->simpanCatatanOpname($catatanMap);

        DB::transaction(function () use ($request) {
            foreach ($request->input('stok_fisik', []) as $idProduk => $nilaiFisik) {
                $produk = Produk::find((int) $idProduk);
                if (!$produk || $produk->isKustom()) {
                    continue;
                }

                $fisikBaru = max(0, (int) $nilaiFisik);
                $prodCount = (int) ProduksiDapur::where('id_produk', $produk->id_produk)
                    ->where('status_produksi', 'Selesai')
                    ->sum('jumlah_matang');
                $jualAll = (int) DetailTransaksi::where('id_produk', $produk->id_produk)->sum('qty_beli');
                $baselineLama = (int) ($produk->stok_etalase ?? 0) + $jualAll;

                if ($prodCount === 0 && $baselineLama > 0) {
                    ProduksiDapur::create([
                        'id_user' => Auth::id() ?? 1,
                        'id_produk' => $produk->id_produk,
                        'jumlah_batch' => null,
                        'jumlah_matang' => $baselineLama,
                        'tanggal_produksi' => ($produk->created_at ?? now()->startOfMonth())->toDateString(),
                        'stok_sisa_batch' => $baselineLama,
                        'catatan_produksi' => 'Stok awal pendataan etalase',
                        'status_produksi' => 'Selesai',
                    ]);
                }

                $produk->stok_etalase = $fisikBaru;
                $produk->save();
            }
        });

        return redirect()->route('laporan.index', array_filter([
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'tab' => 'opname_roti',
        ]))->with('success', 'Hasil cek fisik dan keterangan stock opname roti jadi berhasil disimpan.');
    }

    /**
     * Simpan hasil cek fisik stock opname bahan baku ke stok gudang
     */
    public function simpanOpnameBahan(Request $request)
    {
        abort_unless(Auth::user()?->isOwner(), 403, 'Hanya Owner yang dapat menyimpan penyesuaian stock opname.');

        $request->validate([
            'stok_fisik' => 'required|array',
            'stok_fisik.*' => 'required|numeric|min:0',
            'keterangan' => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $catatanMap = $this->bacaCatatanOpname();
        foreach ($request->input('keterangan', []) as $idBahan => $ket) {
            $catatanMap['bahan_' . (int) $idBahan] = trim((string) $ket);
        }
        $this->simpanCatatanOpname($catatanMap);

        $pakaiAllByBahan = [];
        foreach (ProduksiDapur::with('produk.reseps')->get() as $pd) {
            if (!$pd->produk) {
                continue;
            }
            $multiplier = ($pd->jumlah_batch && $pd->produk->isBatch())
                ? (float) $pd->jumlah_batch
                : (float) $pd->jumlah_matang;
            foreach ($pd->produk->reseps as $resep) {
                $bid = (int) $resep->id_bahan;
                $pakaiAllByBahan[$bid] = ($pakaiAllByBahan[$bid] ?? 0.0) + ((float) $resep->takaran * $multiplier);
            }
        }

        DB::transaction(function () use ($request, $pakaiAllByBahan) {
            foreach ($request->input('stok_fisik', []) as $idBahan => $nilaiFisik) {
                $bahan = BahanBaku::find((int) $idBahan);
                if (!$bahan) {
                    continue;
                }

                $fisikBaru = round(max(0, (float) $nilaiFisik), 2);
                $masukAll = (float) RestockBahan::where('id_bahan', $bahan->id_bahan)->sum('jumlah_tambah');
                $pakaiAll = (float) ($pakaiAllByBahan[$bahan->id_bahan] ?? 0.0);
                $baselineLama = round((float) $bahan->jumlah_stok + $pakaiAll, 2);

                if ($masukAll == 0.0 && $baselineLama > 0) {
                    RestockBahan::create([
                        'id_bahan' => $bahan->id_bahan,
                        'id_user' => Auth::id(),
                        'jumlah_tambah' => $baselineLama,
                        'harga_beli' => null,
                        'supplier' => 'Stok awal pendataan gudang',
                        'tanggal_waktu' => $bahan->created_at ?? now()->startOfMonth(),
                    ]);
                }

                $bahan->jumlah_stok = $fisikBaru;
                $bahan->save();
            }
        });

        return redirect()->route('laporan.index', array_filter([
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'tab' => 'opname_bahan',
        ]))->with('success', 'Hasil cek fisik dan keterangan stock opname bahan baku berhasil disimpan.');
    }

    /**
     * Batalkan (Void) transaksi kasir dan kembalikan stok etalase (Khusus Owner)
     */
    public function voidTransaksi(Request $request, Transaksi $transaksi)
    {
        abort_unless(Auth::user()?->isOwner(), 403, 'Hanya Owner yang dapat membatalkan (void) transaksi.');

        $idTrx = $transaksi->id_transaksi;

        DB::transaction(function () use ($transaksi) {
            $transaksi->load(['detailTransaksis.produk', 'pelanggan', 'shift']);
            $pelanggan = $transaksi->pelanggan;
            $shift = $transaksi->shift;

            foreach ($transaksi->detailTransaksis as $detail) {
                if ($detail->produk && !$detail->produk->isKustom()) {
                    $detail->produk->stok_etalase += (int) $detail->qty_beli;
                    $detail->produk->save();
                }
            }

            $transaksi->detailTransaksis()->delete();
            $transaksi->delete();

            if ($pelanggan) {
                $pelanggan->hitungUlangDayaBeli();
            }

            if ($shift) {
                $shift->hitungUlangKas();
                if ($shift->status === 'Closed') {
                    $ekspektasi = (float) $shift->modal_awal + (float) $shift->total_penjualan_tunai;
                    $shift->ekspektasi_kas = $ekspektasi;
                    if ($shift->uang_fisik_aktual !== null) {
                        $shift->selisih_kas = (float) $shift->uang_fisik_aktual - $ekspektasi;
                    }
                    $shift->save();
                }
            }
        });

        return redirect()->route('laporan.index', array_filter([
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'tab' => 'transaksi',
        ]))->with('success', "Transaksi #{$idTrx} berhasil dibatalkan (void), stok roti telah dikembalikan ke etalase, dan rekap omset telah disesuaikan.");
    }

    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    public function exportCsv(Request $request)
    {
        abort_unless(Auth::user()?->isOwner(), 403, 'Hanya Owner yang dapat mengekspor laporan.');

        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::today()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::today()->endOfDay();
        $jenis = (string) $request->query('jenis', 'laba');

        if ($jenis === 'opname_roti') {
            [$opnameRoti] = $this->hitungOpnameRoti($startDate, $endDate);
            $filename = 'stock_opname_roti_jadi_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=$filename",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];
            $columns = ['Menu Roti', 'Kategori', 'Stok Awal (pcs)', 'Roti Jadi (pcs)', 'Roti Terjual (pcs)', 'Sisa Seharusnya (pcs)', 'Sisa Fisik Etalase (pcs)', 'Selisih (pcs)', 'Status', 'Keterangan / Alasan Selisih'];

            return response()->stream(function () use ($opnameRoti, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($opnameRoti as $row) {
                    fputcsv($file, [
                        $this->sanitizeCsvCell($row['nama_produk']),
                        $this->sanitizeCsvCell($row['kategori']),
                        $row['stok_awal'],
                        $row['roti_jadi'],
                        $row['roti_terjual'],
                        $row['sisa_seharusnya'],
                        $row['sisa_fisik'],
                        $row['selisih'],
                        $row['sesuai'] ? 'Sesuai' : 'Tidak Sesuai',
                        $this->sanitizeCsvCell($row['keterangan'] ?? ''),
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        if ($jenis === 'opname_bahan') {
            [$opnameBahan] = $this->hitungOpnameBahan($startDate, $endDate);
            $filename = 'stock_opname_bahan_baku_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=$filename",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];
            $columns = ['Nama Bahan Baku', 'Satuan', 'Stok Awal', 'Bahan Masuk', 'Bahan Dipakai', 'Sisa Seharusnya', 'Sisa Bahan (Fisik)', 'Selisih', 'Status', 'Keterangan / Alasan Selisih'];

            return response()->stream(function () use ($opnameBahan, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($opnameBahan as $row) {
                    fputcsv($file, [
                        $this->sanitizeCsvCell($row['nama_bahan']),
                        $this->sanitizeCsvCell($row['satuan']),
                        $row['stok_awal'],
                        $row['bahan_masuk'],
                        $row['bahan_dipakai'],
                        $row['sisa_seharusnya'],
                        $row['sisa_fisik'],
                        $row['selisih'],
                        $row['sesuai'] ? 'Sesuai' : 'Tidak Sesuai',
                        $this->sanitizeCsvCell($row['keterangan'] ?? ''),
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        $transaksis = Transaksi::with(['user', 'detailTransaksis.produk.reseps.bahanBaku'])
            ->whereBetween('tanggal_waktu', [$startDate, $endDate])
            ->orderBy('tanggal_waktu', 'desc')
            ->get();

        $filename = "laporan_laba_rugi_" . date('Y-m-d_H-i-s') . ".csv";

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('ID Transaksi', 'Tanggal Waktu', 'Kasir', 'Jenis Pesanan', 'Metode Pembayaran', 'Total Belanja (Omset)', 'Estimasi HPP Bahan', 'Laba Kotor');

        $callback = function() use($transaksis, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($transaksis as $trx) {
                $trxHpp = 0;
                foreach ($trx->detailTransaksis as $detail) {
                    $prod = $detail->produk;
                    $trxHpp += ($prod ? $prod->hitungHpp() : 0) * $detail->qty_beli;
                }
                $trxLaba = $trx->total_belanja - $trxHpp;

                $row = array(
                    $trx->id_transaksi,
                    $trx->tanggal_waktu->format('Y-m-d H:i:s'),
                    $trx->user->name ?? 'Unknown',
                    $trx->jenis_pesanan,
                    $trx->metode_pembayaran,
                    $trx->total_belanja,
                    $trxHpp,
                    $trxLaba
                );
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
