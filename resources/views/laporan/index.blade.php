<x-app-layout>
    @php
        $fmtQty = function ($val) {
            $num = round((float) $val, 2);
            if (abs($num - round($num)) < 0.005) {
                return number_format(round($num), 0, ',', '.');
            }
            return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
        };
    @endphp

    <div x-data="{ activeTab: '{{ $initialTab }}' }">
        <x-page :title="Auth::user()->isOwner() ? 'Laporan dan stock opname' : 'Riwayat transaksi'"
                :sub="Auth::user()->isOwner() ? 'Pantau laba penjualan, stock opname roti jadi, dan stock opname bahan baku.' : 'Daftar transaksi penjualan beserta cetak ulang struk.'">
            @if(Auth::user()->isOwner())
                <x-slot name="actions">
                    <x-btn variant="secondary" :href="route('laporan.export', request()->only(['start_date', 'end_date']))">Ekspor CSV laba</x-btn>
                </x-slot>
            @endif

            <!-- Filter periode -->
            <form action="{{ route('laporan.index') }}" method="GET" class="flex flex-wrap items-end gap-4">
                <input type="hidden" name="tab" :value="activeTab">
                <div class="fld">
                    <label for="start_date">Dari tanggal</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="inp !w-auto">
                </div>
                <div class="fld">
                    <label for="end_date">Sampai tanggal</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="inp !w-auto">
                </div>
                <x-btn type="submit">Terapkan</x-btn>
            </form>

            <!-- Statistik ringkasan penjualan & laba -->
            <div x-show="activeTab === 'produk' || activeTab === 'transaksi'">
                <x-stats :class="Auth::user()->isOwner() ? '' : 'lg:!grid-cols-1 sm:max-w-xs'">
                    <x-stat label="Total transaksi" :value="number_format($totalTransaksi)" sub="Transaksi kasir tercatat" />
                    @if(Auth::user()->isOwner())
                        <x-stat label="Total omset" :value="'Rp ' . number_format($totalPendapatan, 0, ',', '.')" sub="Pendapatan kotor" />
                        <x-stat label="HPP bahan baku" :value="'Rp ' . number_format($totalHpp, 0, ',', '.')" sub="Berdasarkan resep terpakai" />
                        <x-stat label="Laba kotor" :value="'Rp ' . number_format($labaKotor, 0, ',', '.')" :sub="'Margin ' . $marginPersen . '%'" tone="good" />
                    @endif
                </x-stats>
            </div>

            @if(Auth::user()->isOwner())
                <!-- Statistik ringkasan stock opname roti jadi -->
                <div x-show="activeTab === 'opname_roti'" x-cloak>
                    <dl class="grid grid-cols-2 lg:grid-cols-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800 divide-x divide-y lg:divide-y-0 divide-gray-200 dark:divide-gray-700 overflow-hidden">
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Roti jadi</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameRoti['total_jadi'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">pcs</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $ringkasanOpnameRoti['total_stok_awal'] > 0 ? 'Stok awal: ' . number_format($ringkasanOpnameRoti['total_stok_awal'], 0, ',', '.') . ' pcs' : 'Diproduksi matang periode ini' }}</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Roti terjual</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameRoti['total_terjual'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">pcs</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Keluar lewat transaksi kasir</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Sisa seharusnya</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameRoti['total_sisa_seharusnya'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">pcs</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Hitung jadi dikurangi terjual</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Status kesesuaian</dt>
                            <dd id="stat-opname-roti-val" class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums {{ $ringkasanOpnameRoti['jumlah_tidak_sesuai'] === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $ringkasanOpnameRoti['jumlah_tidak_sesuai'] === 0 ? 'Sesuai' : $ringkasanOpnameRoti['jumlah_tidak_sesuai'] . ' selisih' }}
                            </dd>
                            <p id="stat-opname-roti-sub" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ $ringkasanOpnameRoti['jumlah_tidak_sesuai'] === 0 ? 'Semua stok etalase cocok' : 'Periksa menu yang tidak sesuai' }}
                            </p>
                        </div>
                    </dl>
                </div>

                <!-- Statistik ringkasan stock opname bahan baku -->
                <div x-show="activeTab === 'opname_bahan'" x-cloak>
                    <dl class="grid grid-cols-2 lg:grid-cols-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800 divide-x divide-y lg:divide-y-0 divide-gray-200 dark:divide-gray-700 overflow-hidden">
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Jenis bahan baku</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameBahan['total_jenis'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">bahan</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Terdata di gudang</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Bahan masuk</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameBahan['jenis_masuk'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">jenis</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Restock masuk periode ini</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Bahan dipakai</dt>
                            <dd class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50">{{ number_format($ringkasanOpnameBahan['jenis_dipakai'], 0, ',', '.') }}<span class="ml-1.5 text-base font-semibold text-gray-400">jenis</span></dd>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Terpakai produksi resep</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Status kesesuaian</dt>
                            <dd id="stat-opname-bahan-val" class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums {{ $ringkasanOpnameBahan['jumlah_tidak_sesuai'] === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $ringkasanOpnameBahan['jumlah_tidak_sesuai'] === 0 ? 'Sesuai' : $ringkasanOpnameBahan['jumlah_tidak_sesuai'] . ' selisih' }}
                            </dd>
                            <p id="stat-opname-bahan-sub" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ $ringkasanOpnameBahan['jumlah_tidak_sesuai'] === 0 ? 'Semua sisa bahan cocok' : 'Periksa bahan yang tidak sesuai' }}
                            </p>
                        </div>
                    </dl>
                </div>
            @endif

            <div class="space-y-5">
                @if(Auth::user()->isOwner())
                    <div class="flex items-center gap-1 border-b border-gray-200 dark:border-gray-800 overflow-x-auto custom-scrollbar" role="tablist">
                        <button type="button" role="tab" @click="activeTab = 'produk'"
                                :class="activeTab === 'produk' ? 'border-indigo-600 text-gray-900 dark:text-gray-50' : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-gray-100'"
                                class="px-4 py-3 -mb-px text-sm font-semibold border-b-2 transition-colors whitespace-nowrap">
                            Laba per menu <span class="ml-1 text-gray-400 tabular-nums">{{ count($laporanProduk) }}</span>
                        </button>
                        <button type="button" role="tab" @click="activeTab = 'opname_roti'"
                                :class="activeTab === 'opname_roti' ? 'border-indigo-600 text-gray-900 dark:text-gray-50' : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-gray-100'"
                                class="px-4 py-3 -mb-px text-sm font-semibold border-b-2 transition-colors whitespace-nowrap">
                            Stock opname roti jadi
                            <span id="badge-tab-roti" class="ml-1 tabular-nums {{ $ringkasanOpnameRoti['jumlah_tidak_sesuai'] > 0 ? 'text-red-600 dark:text-red-400 font-bold' : 'text-gray-400' }}">
                                {{ $ringkasanOpnameRoti['jumlah_tidak_sesuai'] > 0 ? $ringkasanOpnameRoti['jumlah_tidak_sesuai'] . ' selisih' : count($opnameRoti) }}
                            </span>
                        </button>
                        <button type="button" role="tab" @click="activeTab = 'opname_bahan'"
                                :class="activeTab === 'opname_bahan' ? 'border-indigo-600 text-gray-900 dark:text-gray-50' : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-gray-100'"
                                class="px-4 py-3 -mb-px text-sm font-semibold border-b-2 transition-colors whitespace-nowrap">
                            Stock opname bahan baku
                            <span id="badge-tab-bahan" class="ml-1 tabular-nums {{ $ringkasanOpnameBahan['jumlah_tidak_sesuai'] > 0 ? 'text-red-600 dark:text-red-400 font-bold' : 'text-gray-400' }}">
                                {{ $ringkasanOpnameBahan['jumlah_tidak_sesuai'] > 0 ? $ringkasanOpnameBahan['jumlah_tidak_sesuai'] . ' selisih' : count($opnameBahan) }}
                            </span>
                        </button>
                        <button type="button" role="tab" @click="activeTab = 'transaksi'"
                                :class="activeTab === 'transaksi' ? 'border-indigo-600 text-gray-900 dark:text-gray-50' : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-gray-100'"
                                class="px-4 py-3 -mb-px text-sm font-semibold border-b-2 transition-colors whitespace-nowrap">
                            Riwayat transaksi <span class="ml-1 text-gray-400 tabular-nums">{{ $totalTransaksi }}</span>
                        </button>
                    </div>
                @endif

                @if(Auth::user()->isOwner())
                    <!-- Tab 1: Laba per menu -->
                    <x-panel flush x-show="activeTab === 'produk'" title="Profitabilitas dan HPP per menu" sub="HPP dihitung dari harga beli bahan baku di resep standar.">
                        <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                            <table class="tbl">
                                <thead>
                                    <tr>
                                        <th>Menu</th>
                                        <th>Tipe</th>
                                        <th class="r">Terjual</th>
                                        <th class="r">Harga jual</th>
                                        <th class="r">HPP satuan</th>
                                        <th class="r">Omset</th>
                                        <th class="r">Total HPP</th>
                                        <th class="r">Laba kotor</th>
                                        <th class="r">Margin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($laporanProduk as $item)
                                        @php $marginItemPersen = $item['total_omset'] > 0 ? round(($item['total_laba'] / $item['total_omset']) * 100, 1) : 0; @endphp
                                        <tr>
                                            <td class="font-semibold text-gray-900 dark:text-gray-100">{{ $item['nama_produk'] }}</td>
                                            <td class="text-gray-500">{{ $item['tipe_produksi'] }}</td>
                                            <td class="r num">{{ number_format($item['qty_terjual']) }} pcs</td>
                                            <td class="r num">Rp {{ number_format($item['harga_jual_rata'], 0, ',', '.') }}</td>
                                            <td class="r num">Rp {{ number_format($item['hpp_satuan'], 0, ',', '.') }}</td>
                                            <td class="r num">Rp {{ number_format($item['total_omset'], 0, ',', '.') }}</td>
                                            <td class="r num">Rp {{ number_format($item['total_hpp'], 0, ',', '.') }}</td>
                                            <td class="r num font-semibold {{ $item['total_laba'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">Rp {{ number_format($item['total_laba'], 0, ',', '.') }}</td>
                                            <td class="r num">{{ $marginItemPersen }}%</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" class="py-14 text-center text-gray-400">Tidak ada penjualan produk pada rentang tanggal ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-panel>

                    <!-- Tab 2: Stock opname roti jadi -->
                    <x-panel flush x-show="activeTab === 'opname_roti'" x-cloak
                             title="Stock opname roti jadi"
                             sub="Berapa roti yang jadi dikurangi roti yang terjual, lalu dicocokkan dengan sisa roti di etalase.">
                        <x-slot name="actions">
                            <x-btn variant="secondary" size="sm" :href="route('laporan.export', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'jenis' => 'opname_roti'])">Ekspor CSV</x-btn>
                            @if($isPeriodeSaatIni && count($opnameRoti) > 0)
                                <x-btn variant="secondary" size="sm" type="submit" form="formOpnameRoti">Simpan cek fisik</x-btn>
                            @endif
                        </x-slot>

                        <form id="formOpnameRoti" method="POST" action="{{ route('laporan.opname_produk') }}">
                            @csrf
                            <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                            <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">

                            <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                                <table class="tbl">
                                    <thead>
                                        <tr>
                                            <th>Menu roti</th>
                                            <th class="r">Roti jadi</th>
                                            <th class="r">Roti terjual</th>
                                            <th class="r">Sisa seharusnya</th>
                                            <th class="r">Sisa roti (fisik)</th>
                                            <th class="r">Kesesuaian</th>
                                            <th>Keterangan / Alasan selisih</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($opnameRoti as $row)
                                            <tr class="row-opname-roti"
                                                data-id="{{ $row['id_produk'] }}"
                                                data-expected="{{ $row['sisa_seharusnya'] }}">
                                                <td>
                                                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $row['nama_produk'] }}</p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $row['kategori'] }} @if($row['stok_awal'] > 0) · Stok awal: {{ number_format($row['stok_awal'], 0, ',', '.') }} pcs @endif
                                                    </p>
                                                </td>
                                                <td class="r num font-semibold text-emerald-700 dark:text-emerald-400">
                                                    +{{ number_format($row['roti_jadi'], 0, ',', '.') }} pcs
                                                </td>
                                                <td class="r num text-gray-700 dark:text-gray-300">
                                                    -{{ number_format($row['roti_terjual'], 0, ',', '.') }} pcs
                                                </td>
                                                <td class="r num font-semibold text-gray-900 dark:text-gray-100">
                                                    {{ number_format($row['sisa_seharusnya'], 0, ',', '.') }} pcs
                                                </td>
                                                <td class="r whitespace-nowrap">
                                                    @if($isPeriodeSaatIni)
                                                        <div class="inline-flex items-center justify-end gap-1.5">
                                                            <input type="number"
                                                                   min="0"
                                                                   step="1"
                                                                   name="stok_fisik[{{ $row['id_produk'] }}]"
                                                                   value="{{ $row['sisa_fisik'] }}"
                                                                   oninput="recalcOpnameRoti()"
                                                                   aria-label="Sisa fisik {{ $row['nama_produk'] }}"
                                                                   class="inp-fisik-roti inp !w-20 !h-8 !py-1 !px-2.5 text-right tabular-nums font-semibold">
                                                            <span class="text-xs text-gray-400">pcs</span>
                                                        </div>
                                                    @else
                                                        <span class="num font-semibold text-gray-900 dark:text-gray-100">{{ number_format($row['sisa_fisik'], 0, ',', '.') }} pcs</span>
                                                    @endif
                                                </td>
                                                <td class="r whitespace-nowrap">
                                                    @if($row['sesuai'])
                                                        <span id="status-roti-{{ $row['id_produk'] }}" class="font-semibold text-emerald-600 dark:text-emerald-400">Sesuai</span>
                                                    @elseif($row['selisih'] > 0)
                                                        <span id="status-roti-{{ $row['id_produk'] }}" class="font-semibold text-amber-600 dark:text-amber-400">Tidak sesuai (+{{ number_format($row['selisih'], 0, ',', '.') }} pcs)</span>
                                                    @else
                                                        <span id="status-roti-{{ $row['id_produk'] }}" class="font-semibold text-red-600 dark:text-red-400">Tidak sesuai ({{ number_format($row['selisih'], 0, ',', '.') }} pcs)</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($isPeriodeSaatIni)
                                                        <input type="text"
                                                               name="keterangan[{{ $row['id_produk'] }}]"
                                                               value="{{ $row['keterangan'] ?? '' }}"
                                                               placeholder="Contoh: Roti rusak / kedaluwarsa"
                                                               class="inp !h-8 !py-1 !px-2.5 text-xs min-w-[12rem]">
                                                    @else
                                                        <span class="text-xs text-gray-600 dark:text-gray-300">{{ !empty($row['keterangan']) ? $row['keterangan'] : '-' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="py-14 text-center text-gray-400">Belum ada produk reguler (etalase) untuk stock opname.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </form>

                        @if(!empty($produkKustomRingkasan))
                            <div class="px-5 sm:px-6 py-3.5 border-t border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30 text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-semibold text-gray-700 dark:text-gray-200">Pesanan kustom (dibuat sesuai pesanan, tanpa stok etalase):</span>
                                @foreach($produkKustomRingkasan as $idx => $kr)
                                    {{ $idx > 0 ? ' · ' : ' ' }}{{ $kr['nama_produk'] }} (diproduksi {{ $kr['roti_jadi'] }} unit, terjual {{ $kr['roti_terjual'] }} unit)
                                @endforeach
                            </div>
                        @endif
                    </x-panel>

                    <!-- Tab 3: Stock opname bahan baku -->
                    <x-panel flush x-show="activeTab === 'opname_bahan'" x-cloak
                             title="Stock opname bahan baku"
                             sub="Cek berapa bahan yang masuk, berapa bahan yang dipakai produksi, dan berapa sisa bahan apakah sesuai atau tidak.">
                        <x-slot name="actions">
                            <x-btn variant="secondary" size="sm" :href="route('laporan.export', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'jenis' => 'opname_bahan'])">Ekspor CSV</x-btn>
                            @if($isPeriodeSaatIni && count($opnameBahan) > 0)
                                <x-btn variant="secondary" size="sm" type="submit" form="formOpnameBahan">Simpan cek fisik</x-btn>
                            @endif
                        </x-slot>

                        <form id="formOpnameBahan" method="POST" action="{{ route('laporan.opname_bahan') }}">
                            @csrf
                            <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                            <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">

                            <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                                <table class="tbl">
                                    <thead>
                                        <tr>
                                            <th>Bahan baku</th>
                                            <th class="r">Bahan masuk</th>
                                            <th class="r">Bahan dipakai</th>
                                            <th class="r">Sisa seharusnya</th>
                                            <th class="r">Sisa bahan (fisik)</th>
                                            <th class="r">Kesesuaian</th>
                                            <th>Keterangan / Alasan selisih</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($opnameBahan as $row)
                                            <tr class="row-opname-bahan"
                                                data-id="{{ $row['id_bahan'] }}"
                                                data-expected="{{ $row['sisa_seharusnya'] }}"
                                                data-satuan="{{ $row['satuan'] }}">
                                                <td>
                                                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $row['nama_bahan'] }}</p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        Satuan: {{ $row['satuan'] }} @if($row['stok_awal'] > 0) · Stok awal: {{ $fmtQty($row['stok_awal']) }} {{ $row['satuan'] }} @endif
                                                    </p>
                                                </td>
                                                <td class="r num font-semibold text-emerald-700 dark:text-emerald-400">
                                                    +{{ $fmtQty($row['bahan_masuk']) }} <span class="font-normal text-gray-400">{{ $row['satuan'] }}</span>
                                                </td>
                                                <td class="r num text-gray-700 dark:text-gray-300">
                                                    -{{ $fmtQty($row['bahan_dipakai']) }} <span class="font-normal text-gray-400">{{ $row['satuan'] }}</span>
                                                </td>
                                                <td class="r num font-semibold text-gray-900 dark:text-gray-100">
                                                    {{ $fmtQty($row['sisa_seharusnya']) }} <span class="font-normal text-gray-400">{{ $row['satuan'] }}</span>
                                                </td>
                                                <td class="r whitespace-nowrap">
                                                    @if($isPeriodeSaatIni)
                                                        <div class="inline-flex items-center justify-end gap-1.5">
                                                            <input type="number"
                                                                   min="0"
                                                                   step="0.01"
                                                                   name="stok_fisik[{{ $row['id_bahan'] }}]"
                                                                   value="{{ $row['sisa_fisik'] }}"
                                                                   oninput="recalcOpnameBahan()"
                                                                   aria-label="Sisa fisik {{ $row['nama_bahan'] }}"
                                                                   class="inp-fisik-bahan inp !w-24 !h-8 !py-1 !px-2.5 text-right tabular-nums font-semibold">
                                                            <span class="text-xs text-gray-400">{{ $row['satuan'] }}</span>
                                                        </div>
                                                    @else
                                                        <span class="num font-semibold text-gray-900 dark:text-gray-100">{{ $fmtQty($row['sisa_fisik']) }} {{ $row['satuan'] }}</span>
                                                    @endif
                                                </td>
                                                <td class="r whitespace-nowrap">
                                                    @if($row['sesuai'])
                                                        <span id="status-bahan-{{ $row['id_bahan'] }}" class="font-semibold text-emerald-600 dark:text-emerald-400">Sesuai</span>
                                                    @elseif($row['selisih'] > 0)
                                                        <span id="status-bahan-{{ $row['id_bahan'] }}" class="font-semibold text-amber-600 dark:text-amber-400">Tidak sesuai (+{{ $fmtQty($row['selisih']) }} {{ $row['satuan'] }})</span>
                                                    @else
                                                        <span id="status-bahan-{{ $row['id_bahan'] }}" class="font-semibold text-red-600 dark:text-red-400">Tidak sesuai ({{ $fmtQty($row['selisih']) }} {{ $row['satuan'] }})</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($isPeriodeSaatIni)
                                                        <input type="text"
                                                               name="keterangan[{{ $row['id_bahan'] }}]"
                                                               value="{{ $row['keterangan'] ?? '' }}"
                                                               placeholder="Contoh: Tumpah / susut timbangan"
                                                               class="inp !h-8 !py-1 !px-2.5 text-xs min-w-[12rem]">
                                                    @else
                                                        <span class="text-xs text-gray-600 dark:text-gray-300">{{ !empty($row['keterangan']) ? $row['keterangan'] : '-' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="py-14 text-center text-gray-400">Belum ada data bahan baku di gudang.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </x-panel>
                @endif

                <!-- Tab 4: Riwayat transaksi -->
                <x-panel flush x-show="activeTab === 'transaksi'" :title="Auth::user()->isOwner() ? 'Rincian transaksi kasir' : 'Daftar transaksi'" sub="Struk transaksi beserta opsi cetak ulang.">
                    <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Waktu</th>
                                    <th>Kasir</th>
                                    <th>Tipe</th>
                                    <th>Metode</th>
                                    <th class="r">Total</th>
                                    @if(Auth::user()->isOwner())
                                        <th class="r">HPP</th>
                                        <th class="r">Laba kotor</th>
                                    @endif
                                    <th class="r">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transaksis as $trx)
                                    @php
                                        $trxHpp = 0;
                                        if (Auth::user()->isOwner()) {
                                            foreach ($trx->detailTransaksis as $dtl) {
                                                $prodHpp = $dtl->produk ? $dtl->produk->hitungHpp() : 0;
                                                $trxHpp += ($prodHpp * $dtl->qty_beli);
                                            }
                                        }
                                        $trxLaba = $trx->total_belanja - $trxHpp;
                                    @endphp
                                    <tr>
                                        <td class="font-mono font-semibold">#{{ $trx->id_transaksi }}</td>
                                        <td class="num text-gray-500 whitespace-nowrap">{{ $trx->tanggal_waktu->format('d M Y, H:i') }}</td>
                                        <td>{{ $trx->user->name ?? '-' }}</td>
                                        <td class="text-gray-600 dark:text-gray-300">{{ $trx->jenis_pesanan }}</td>
                                        <td class="text-gray-600 dark:text-gray-300">{{ $trx->metode_pembayaran }}</td>
                                        <td class="r num font-semibold text-gray-900 dark:text-gray-100">Rp {{ number_format($trx->total_belanja, 0, ',', '.') }}</td>
                                        @if(Auth::user()->isOwner())
                                            <td class="r num text-gray-500">Rp {{ number_format($trxHpp, 0, ',', '.') }}</td>
                                            <td class="r num font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($trxLaba, 0, ',', '.') }}</td>
                                        @endif
                                        <td class="r whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-3">
                                                <a href="{{ route('kasir.cetak', $trx->id_transaksi) }}" target="_blank" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">Cetak</a>
                                                @if(Auth::user()->isOwner())
                                                    <form action="{{ route('laporan.void_transaksi', $trx->id_transaksi) }}" method="POST" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                                                        <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
                                                        <button type="submit"
                                                                onclick="return confirm('Batalkan (void) transaksi #{{ $trx->id_transaksi }}? Stok produk akan dikembalikan ke etalase dan rekap omset akan disesuaikan.')"
                                                                class="text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4">
                                                            Batalkan
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ Auth::user()->isOwner() ? 9 : 7 }}" class="py-14 text-center text-gray-400">Tidak ada transaksi pada rentang tanggal ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-panel>
            </div>
        </x-page>
    </div>

    @if(Auth::user()->isOwner())
        <script>
            function formatQtyId(val) {
                const rounded = Math.round(val * 100) / 100;
                if (Math.abs(rounded - Math.round(rounded)) < 0.005) {
                    return Math.round(rounded).toLocaleString('id-ID');
                }
                return rounded.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            }

            function recalcOpnameRoti() {
                const rows = document.querySelectorAll('.row-opname-roti');
                let mismatchCount = 0;

                rows.forEach(row => {
                    const id = row.getAttribute('data-id');
                    const expected = parseInt(row.getAttribute('data-expected') || '0', 10);
                    const input = row.querySelector('.inp-fisik-roti');
                    const statusEl = document.getElementById('status-roti-' + id);
                    if (!input || !statusEl) return;

                    const raw = input.value.trim();
                    const actual = raw === '' ? NaN : parseInt(raw, 10);
                    if (isNaN(actual)) {
                        statusEl.className = 'font-semibold text-gray-400 dark:text-gray-500';
                        statusEl.innerText = 'Isi fisik';
                        mismatchCount++;
                        return;
                    }

                    const diff = actual - expected;
                    if (diff === 0) {
                        statusEl.className = 'font-semibold text-emerald-600 dark:text-emerald-400';
                        statusEl.innerText = 'Sesuai';
                    } else if (diff > 0) {
                        statusEl.className = 'font-semibold text-amber-600 dark:text-amber-400';
                        statusEl.innerText = `Tidak sesuai (+${diff.toLocaleString('id-ID')} pcs)`;
                        mismatchCount++;
                    } else {
                        statusEl.className = 'font-semibold text-red-600 dark:text-red-400';
                        statusEl.innerText = `Tidak sesuai (${diff.toLocaleString('id-ID')} pcs)`;
                        mismatchCount++;
                    }
                });

                const statVal = document.getElementById('stat-opname-roti-val');
                const statSub = document.getElementById('stat-opname-roti-sub');
                const badgeTab = document.getElementById('badge-tab-roti');

                if (statVal && statSub) {
                    if (mismatchCount === 0) {
                        statVal.className = 'mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400';
                        statVal.innerText = 'Sesuai';
                        statSub.innerText = 'Semua stok etalase cocok';
                    } else {
                        statVal.className = 'mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-red-600 dark:text-red-400';
                        statVal.innerText = `${mismatchCount} selisih`;
                        statSub.innerText = 'Periksa menu yang tidak sesuai';
                    }
                }
                if (badgeTab) {
                    if (mismatchCount > 0) {
                        badgeTab.className = 'ml-1 tabular-nums text-red-600 dark:text-red-400 font-bold';
                        badgeTab.innerText = `${mismatchCount} selisih`;
                    } else {
                        badgeTab.className = 'ml-1 tabular-nums text-gray-400';
                        badgeTab.innerText = String(rows.length);
                    }
                }
            }

            function recalcOpnameBahan() {
                const rows = document.querySelectorAll('.row-opname-bahan');
                let mismatchCount = 0;

                rows.forEach(row => {
                    const id = row.getAttribute('data-id');
                    const expected = parseFloat(row.getAttribute('data-expected') || '0');
                    const satuan = row.getAttribute('data-satuan') || '';
                    const input = row.querySelector('.inp-fisik-bahan');
                    const statusEl = document.getElementById('status-bahan-' + id);
                    if (!input || !statusEl) return;

                    const raw = input.value.trim();
                    const actual = raw === '' ? NaN : parseFloat(raw);
                    if (isNaN(actual)) {
                        statusEl.className = 'font-semibold text-gray-400 dark:text-gray-500';
                        statusEl.innerText = 'Isi fisik';
                        mismatchCount++;
                        return;
                    }

                    let diff = Math.round((actual - expected) * 100) / 100;
                    if (Math.abs(diff) < 0.005) diff = 0;

                    if (diff === 0) {
                        statusEl.className = 'font-semibold text-emerald-600 dark:text-emerald-400';
                        statusEl.innerText = 'Sesuai';
                    } else if (diff > 0) {
                        statusEl.className = 'font-semibold text-amber-600 dark:text-amber-400';
                        statusEl.innerText = `Tidak sesuai (+${formatQtyId(diff)} ${satuan})`;
                        mismatchCount++;
                    } else {
                        statusEl.className = 'font-semibold text-red-600 dark:text-red-400';
                        statusEl.innerText = `Tidak sesuai (${formatQtyId(diff)} ${satuan})`;
                        mismatchCount++;
                    }
                });

                const statVal = document.getElementById('stat-opname-bahan-val');
                const statSub = document.getElementById('stat-opname-bahan-sub');
                const badgeTab = document.getElementById('badge-tab-bahan');

                if (statVal && statSub) {
                    if (mismatchCount === 0) {
                        statVal.className = 'mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400';
                        statVal.innerText = 'Sesuai';
                        statSub.innerText = 'Semua sisa bahan cocok';
                    } else {
                        statVal.className = 'mt-2 font-display text-2xl sm:text-3xl font-extrabold tabular-nums text-red-600 dark:text-red-400';
                        statVal.innerText = `${mismatchCount} selisih`;
                        statSub.innerText = 'Periksa bahan yang tidak sesuai';
                    }
                }
                if (badgeTab) {
                    if (mismatchCount > 0) {
                        badgeTab.className = 'ml-1 tabular-nums text-red-600 dark:text-red-400 font-bold';
                        badgeTab.innerText = `${mismatchCount} selisih`;
                    } else {
                        badgeTab.className = 'ml-1 tabular-nums text-gray-400';
                        badgeTab.innerText = String(rows.length);
                    }
                }
            }
        </script>
    @endif
</x-app-layout>
