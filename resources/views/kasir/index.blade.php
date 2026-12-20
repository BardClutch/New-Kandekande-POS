<x-app-layout>
    <div class="flex flex-col lg:h-[calc(100vh-3.5rem)] lg:overflow-hidden">

        <!-- Bar atas kasir -->
        <div class="flex-none px-4 sm:px-6 lg:px-8 py-3 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-baseline gap-4 flex-wrap min-w-0">
                <h1 class="font-display text-2xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Kasir</h1>
                @if($activeShift)
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1.5 align-middle"></span>
                        Shift #{{ $activeShift->id_shift }} <span class="mx-1 text-gray-300 dark:text-gray-600">·</span> laci Rp {{ number_format($activeShift->kas_akhir_sistem, 0, ',', '.') }}
                    </p>
                @else
                    <button type="button" onclick="openModalBukaShiftPos()" class="text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4">Shift belum dibuka</button>
                @endif
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span id="pos-realtime-clock" class="hidden 2xl:inline text-sm text-gray-500 dark:text-gray-400 tabular-nums mr-2">Memuat waktu...</span>
                @if($activeShift)
                    @php $rincianShiftAktif = $activeShift->rincianPembayaran(); @endphp
                    <x-btn variant="danger" size="sm" onclick="openModalTutupShiftPos({{ $activeShift->id_shift }}, {{ (float) $activeShift->modal_awal }}, {{ (float) $rincianShiftAktif['tunai'] }}, {{ (float) $rincianShiftAktif['nontunai'] }}, {{ (float) $rincianShiftAktif['transfer'] }}, {{ (float) $rincianShiftAktif['qris'] }}, {{ (float) $activeShift->kas_akhir_sistem }})">Tutup shift</x-btn>
                @else
                    <x-btn size="sm" onclick="openModalBukaShiftPos()">Buka shift</x-btn>
                @endif
                <x-btn variant="secondary" size="sm" onclick="openModalStokEtalasePos()">Isi stok etalase</x-btn>
                <x-btn variant="secondary" size="sm" :href="route('shift.index')">Rekap kas</x-btn>
                @if(Auth::user()->hasPermission('produk'))
                    <x-btn variant="secondary" size="sm" :href="route('produk.index')">Katalog</x-btn>
                @endif
                @if(Auth::user()->hasPermission('diskon'))
                    <x-btn variant="secondary" size="sm" :href="route('diskon.index')">Promo</x-btn>
                @endif
                @if(Auth::user()->hasPermission('laporan'))
                    <x-btn variant="secondary" size="sm" :href="route('laporan.index')">{{ Auth::user()->isOwner() ? 'Laporan' : 'Riwayat' }}</x-btn>
                @endif
            </div>
        </div>

        <div class="flex-1 min-h-0 flex flex-col lg:flex-row lg:overflow-hidden">

            <!-- Produk -->
            <div class="flex-1 min-w-0 lg:overflow-y-auto custom-scrollbar px-4 sm:px-6 lg:px-8 py-6">

                @if(!$activeShift)
                    <div class="mb-5 rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 px-4 py-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-amber-900 dark:text-amber-200">Shift kasir belum dibuka hari ini</p>
                            <p class="text-sm text-amber-800/80 dark:text-amber-300/80">Masukkan modal awal laci agar transaksi tunai tercatat di rekap shift.</p>
                        </div>
                        <x-btn size="sm" onclick="openModalBukaShiftPos()">Buka shift sekarang</x-btn>
                    </div>
                @endif

                @if(session('success'))
                    <div class="mb-5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-emerald-900 dark:text-emerald-200">{{ session('success') }}</p>
                            @if(session('success_sub'))
                                <p class="text-sm text-emerald-800/80 dark:text-emerald-300/80 tabular-nums">{{ session('success_sub') }}</p>
                            @elseif(session('cetak_id'))
                                <p class="text-sm text-emerald-800/80 dark:text-emerald-300/80">Stok produk otomatis terpotong dari etalase.</p>
                            @endif
                        </div>
                        @if(session('cetak_id'))
                            <div class="flex items-center gap-2 flex-wrap">
                                @if(!empty($strukSukses))
                                    <x-btn variant="secondary" size="sm" onclick="openModalSuksesBayarPos()">Kirim ke WhatsApp</x-btn>
                                @endif
                                <x-btn size="sm" :href="route('kasir.cetak', session('cetak_id'))" target="_blank">Print struk</x-btn>
                            </div>
                        @endif
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-sm font-semibold text-red-800 dark:text-red-300">{{ session('error') }}</div>
                @endif

                @if($errors->any())
                    <div class="mb-5 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-sm font-semibold text-red-800 dark:text-red-300">{{ $errors->first() }}</div>
                @endif

                <!-- Cari dan kategori -->
                <div class="flex flex-col gap-3 mb-6">
                    <input type="text" id="searchInput" placeholder="Cari produk atau menu" class="inp sm:max-w-xs" oninput="filterProducts()" onkeyup="filterProducts()">

                    @php $uniqueCategories = $produks->pluck('kategori')->filter()->unique('id_kategori'); @endphp
                    @if($uniqueCategories->count() > 0)
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" onclick="filterByCategory('all')" id="cat-btn-all"
                                    class="category-filter-btn px-3.5 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 active-category">Semua</button>
                            @foreach($uniqueCategories as $cat)
                                <button type="button" onclick="filterByCategory('{{ $cat->id_kategori }}')" id="cat-btn-{{ $cat->id_kategori }}"
                                        class="category-filter-btn px-3.5 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors text-gray-600 dark:text-gray-300 hover:bg-gray-200/60 dark:hover:bg-gray-800">{{ $cat->nama_kategori }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Grid produk -->
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-3 pb-10" id="productGrid">
                    @forelse($produks as $item)
                        @php
                            $isKustom = $item->isKustom();
                            $isHabis = !$isKustom && ($item->stok_etalase ?? 0) <= 0;
                            $maxBuyQty = $isKustom ? 999 : (int) $item->stok_etalase;
                            $activePromo = $item->diskonPromos->first();
                            $promoCount = $item->diskonPromos->count();
                            $discountPercent = $activePromo ? (float) $activePromo->persentase : 0;
                            $promoName = $activePromo ? $activePromo->nama_promo : '';
                            $discountLabel = $discountPercent == (int) $discountPercent
                                ? (int) $discountPercent
                                : rtrim(rtrim(number_format($discountPercent, 2, ',', '.'), '0'), ',');
                        @endphp
                        @if($isHabis)
                            <div class="product-card rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-100/80 dark:bg-gray-900/60 grayscale opacity-60 transition-colors flex flex-col select-none"
                                 data-name="{{ strtolower($item->nama_produk) }}"
                                 data-category="{{ $item->kategori->id_kategori ?? 'uncategorized' }}">

                                <button type="button" disabled aria-disabled="true" class="text-left px-4 pt-4 pb-2 flex-1 cursor-not-allowed focus:outline-none">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="font-semibold leading-snug text-gray-600 dark:text-gray-400">{{ $item->nama_produk }}</span>
                                        <span class="flex-shrink-0 px-1.5 py-0.5 rounded text-xs font-semibold bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Habis</span>
                                    </span>
                                    <span class="mt-2.5 block font-display text-lg font-extrabold tabular-nums text-gray-500 dark:text-gray-400">
                                        Rp {{ number_format($item->harga_dasar, 0, ',', '.') }}
                                    </span>
                                    <span class="block text-xs font-medium text-gray-500 dark:text-gray-400">Stok habis (0)</span>
                                </button>
                                <div class="px-4 pb-3 pt-1">
                                    <button type="button" onclick="openModalStokEtalasePos({{ $item->id_produk }})"
                                            class="text-xs font-semibold text-gray-700 dark:text-gray-300 hover:underline underline-offset-4 focus:outline-none">
                                        + Isi stok etalase
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="product-card group rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800 hover:border-gray-400 dark:hover:border-gray-500 has-[[id^=grid-controls-].flex]:border-indigo-600 dark:has-[[id^=grid-controls-].flex]:border-indigo-400 transition-colors flex flex-col"
                                 data-name="{{ strtolower($item->nama_produk) }}"
                                 data-category="{{ $item->kategori->id_kategori ?? 'uncategorized' }}">

                                <button type="button" class="text-left p-4 flex-1 focus:outline-none"
                                        onclick="addToCart({{ $item->id_produk }}, '{{ addslashes($item->nama_produk) }}', {{ $item->harga_dasar }}, {{ $maxBuyQty }}, {{ $isKustom ? 'true' : 'false' }})">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="font-semibold leading-snug text-gray-900 dark:text-gray-100">{{ $item->nama_produk }}</span>
                                        @if($activePromo)
                                            <span class="flex-shrink-0 px-1.5 py-0.5 rounded text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">Promo -{{ $discountLabel }}%</span>
                                        @endif
                                    </span>
                                    @if($activePromo)
                                        <span class="block text-xs font-medium text-emerald-600 dark:text-emerald-400 truncate mt-0.5">{{ $promoName }}{{ $promoCount > 1 ? ' (+' . ($promoCount - 1) . ' opsi)' : '' }}</span>
                                    @endif
                                    <span class="mt-2.5 block font-display text-lg font-extrabold tabular-nums text-gray-900 dark:text-gray-50">
                                        Rp {{ number_format($item->harga_dasar, 0, ',', '.') }}
                                    </span>
                                    @if($isKustom)
                                        <span class="block text-xs font-medium text-indigo-600 dark:text-indigo-400">Dibuat sesuai pesanan</span>
                                    @else
                                        <span class="block text-xs {{ $item->stok_etalase <= ($item->stok_minimum ?? 0) ? 'text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }}">Stok {{ $item->stok_etalase }}</span>
                                    @endif
                                </button>

                                <!-- Kontrol jumlah (tampil saat produk ada di keranjang) -->
                                <div id="grid-controls-{{ $item->id_produk }}" class="hidden items-center justify-between gap-2 px-4 pb-3">
                                    <button type="button" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4" onclick="event.stopPropagation(); window.removeItem({{ $item->id_produk }})">Hapus</button>
                                    <div class="flex items-center gap-1">
                                        <button type="button" class="w-7 h-7 rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300 flex items-center justify-center font-bold" onclick="event.stopPropagation(); window.updateQty({{ $item->id_produk }}, -1)" aria-label="Kurangi">−</button>
                                        <span class="text-sm font-bold w-6 text-center tabular-nums select-none" id="grid-qty-{{ $item->id_produk }}">0</span>
                                        <button type="button" class="w-7 h-7 rounded-md bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 hover:bg-indigo-600 dark:hover:bg-indigo-400 flex items-center justify-center font-bold" onclick="event.stopPropagation(); addToCart({{ $item->id_produk }}, '{{ addslashes($item->nama_produk) }}', {{ $item->harga_dasar }}, {{ $maxBuyQty }}, {{ $isKustom ? 'true' : 'false' }})" aria-label="Tambah">+</button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="col-span-full text-center py-16 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                            <p class="font-semibold text-gray-700 dark:text-gray-300">Belum ada produk terdaftar di katalog.</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Tambahkan produk atau menu baru terlebih dahulu di katalog.</p>
                        </div>
                    @endforelse

                    <div id="noSearchMatch" class="hidden col-span-full text-center py-12 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                        <p class="font-semibold text-gray-700 dark:text-gray-300">Menu yang dicari tidak ditemukan.</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Coba kata kunci lain atau pilih kategori Semua.</p>
                    </div>
                </div>
            </div>

            <!-- Keranjang -->
            <form action="{{ route('kasir.store') }}" method="POST" id="formKasir"
                  class="w-full lg:w-[340px] xl:w-[400px] flex-none flex flex-col bg-white dark:bg-gray-800 border-t lg:border-t-0 lg:border-l border-gray-200 dark:border-gray-800 lg:h-full lg:min-h-0 lg:overflow-hidden">
                @csrf

                <div class="flex-none flex items-center justify-between px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <h2 class="font-display text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Pesanan</h2>
                        <span id="cart-count-badge" class="hidden px-2 py-0.5 rounded-full text-xs font-semibold tabular-nums bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">0 item</span>
                    </div>
                    <button type="button" class="text-sm font-semibold text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition-colors" onclick="window.clearCart()">Kosongkan</button>
                </div>

                <!-- Area tengah yang dapat digulir: daftar pesanan + detail pembayaran -->
                <div id="cart-scroll-area" class="flex-1 min-h-0 lg:overflow-y-auto custom-scrollbar flex flex-col">
                    <!-- Isi keranjang -->
                    <div class="grow shrink-0 min-h-[200px] xl:min-h-[220px] px-5 divide-y divide-gray-200 dark:divide-gray-700 flex flex-col" id="cart-items">
                        <div class="my-auto py-8 text-center">
                            <p class="text-sm text-gray-400">Keranjang masih kosong</p>
                            <p class="text-xs text-gray-400/80 mt-0.5">Pilih produk di sebelah kiri untuk menambahkan</p>
                        </div>
                    </div>

                    <div class="flex-none px-5 py-3.5 space-y-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30">
                        <!-- Pelanggan -->
                        <div x-data="{
                            open: false,
                            selectedName: '',
                            selectedPhone: '',
                            selectedTier: '',
                            pelangganList: @js($pelanggans ?? []),
                            onCustomerSelect(val) {
                                const found = this.pelangganList.find(p => p.nama_pelanggan.toLowerCase() === val.toLowerCase());
                                if (found) {
                                    this.selectedPhone = found.no_hp || '';
                                    this.selectedTier = found.tipe_pelanggan || '';
                                } else {
                                    this.selectedTier = '';
                                }
                            }
                        }" @open-customer-notes.window="open = true">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between text-sm font-semibold text-gray-700 dark:text-gray-200">
                                <span>Pelanggan & catatan <span class="font-normal text-gray-400">(opsional)</span><span x-show="selectedTier" x-text="' · ' + selectedTier" class="text-indigo-600 dark:text-indigo-400"></span></span>
                                <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak class="mt-2.5 space-y-2">
                                <input type="text" name="nama_pelanggan" list="pelanggan_datalist" x-model="selectedName" @input="onCustomerSelect($event.target.value)" placeholder="Nama pelanggan atau cari riwayat" class="inp !h-9 !py-1.5 !text-sm">
                                <datalist id="pelanggan_datalist">
                                    @foreach($pelanggans as $cust)
                                        <option value="{{ $cust->nama_pelanggan }}">{{ $cust->nama_pelanggan }} ({{ $cust->tipe_pelanggan }} - {{ $cust->no_hp ?? 'No WA -' }})</option>
                                    @endforeach
                                </datalist>
                                <input type="text" name="no_hp_pelanggan" x-model="selectedPhone" placeholder="WhatsApp (08...)" class="inp !h-9 !py-1.5 !text-sm">
                                <input type="text" name="catatan_pesanan" placeholder="Catatan / spesifikasi pesanan kustom untuk dapur" class="inp !h-9 !py-1.5 !text-sm">
                            </div>
                        </div>

                        <!-- Opsi diskon yang berlaku (dibuat oleh Owner) -->
                        @php
                            $activePromosList = ($activePromos ?? collect())->map(function ($p) {
                                $isSemua = $p->isSemuaProduk();
                                $isSelamanya = $p->isSelamanya();
                                return [
                                    'id_promo' => (int) $p->id_promo,
                                    'id_produk' => $isSemua ? null : (int) $p->id_produk,
                                    'is_semua_produk' => $isSemua,
                                    'is_selamanya' => $isSelamanya,
                                    'nama_promo' => $p->nama_promo,
                                    'nama_produk' => $isSemua ? 'Semua produk' : ($p->produk->nama_produk ?? 'Produk'),
                                    'harga_dasar' => $isSemua ? 0 : (float) ($p->produk->harga_dasar ?? 0),
                                    'persentase' => (float) $p->persentase,
                                    'tgl_akhir' => (!$isSelamanya && $p->tgl_akhir) ? \Carbon\Carbon::parse($p->tgl_akhir)->format('d/m/Y') : 'Selamanya',
                                ];
                            })->values();
                        @endphp
                        <div class="pt-2.5 border-t border-gray-200/80 dark:border-gray-700/80">
                            <div id="selected-promos-inputs"></div>
                            <button type="button" onclick="togglePromoOptionsBox()" class="w-full flex items-center justify-between text-left text-sm font-semibold text-gray-700 dark:text-gray-200">
                                <span>
                                    Promo dan diskon
                                    <span id="promo-header-status" class="ml-1 text-xs font-normal {{ $activePromosList->count() > 0 ? 'text-indigo-600 dark:text-indigo-400 font-semibold' : 'text-gray-400' }}">
                                        {{ $activePromosList->count() > 0 ? '· ' . $activePromosList->count() . ' berlaku' : '(belum ada)' }}
                                    </span>
                                </span>
                                <svg id="promo-options-chevron" class="w-4 h-4 text-gray-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div id="promo-options-panel" class="hidden mt-2.5 space-y-2">
                                @if($activePromosList->count() > 0)
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">Pilih diskon yang berlaku:</span>
                                        <div class="flex items-center gap-2.5">
                                            <button type="button" id="btn-apply-matching-promos" onclick="applyAllMatchingPromos()"
                                                    class="hidden font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-2">
                                                Pakai semua cocok
                                            </button>
                                            <button type="button" id="btn-clear-selected-promos" onclick="clearSelectedPromos()"
                                                    class="hidden font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-2">
                                                Tanpa diskon
                                            </button>
                                        </div>
                                    </div>
                                    <div id="promo-options-list" class="space-y-1.5 max-h-44 overflow-y-auto custom-scrollbar pr-0.5"></div>
                                @else
                                    <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-700 px-3 py-2.5 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                                        <p>Belum ada promo atau diskon yang berlaku hari ini.</p>
                                        @if(Auth::user()->hasPermission('diskon'))
                                            <a href="{{ route('diskon.index') }}" class="inline-block font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-2">+ Buat opsi promo di menu Promo</a>
                                        @else
                                            <p class="text-gray-400 dark:text-gray-500">Opsi diskon dibuat dan diatur oleh Owner.</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Pembayaran -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="fld">
                                <label for="jenis_pesanan" class="!text-xs !mb-1 !text-gray-500 dark:!text-gray-400">Jenis pesanan</label>
                                <select name="jenis_pesanan" id="jenis_pesanan" class="inp !h-9 !py-1.5 !text-sm">
                                    <option value="Offline">Offline</option>
                                    <option value="Whatsapp">WhatsApp</option>
                                </select>
                            </div>
                            <div class="fld">
                                <label for="kategori_pembayaran" class="!text-xs !mb-1 !text-gray-500 dark:!text-gray-400">Metode bayar</label>
                                <select id="kategori_pembayaran" onchange="handlePaymentMethodChange()" class="inp !h-9 !py-1.5 !text-sm">
                                    <option value="Tunai">Tunai</option>
                                    <option value="Non-tunai">Non-tunai</option>
                                </select>
                                <input type="hidden" name="metode_pembayaran" id="metode_pembayaran" value="Tunai">
                            </div>
                        </div>

                        <div id="nontunai-options-box" class="hidden space-y-1.5">
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Sub metode non-tunai</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" id="btn-sub-transfer" onclick="selectNonTunaiSub('Transfer')"
                                        class="h-9 rounded-lg border text-sm font-semibold transition-colors border-indigo-600 dark:border-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300">
                                    Transfer
                                </button>
                                <button type="button" id="btn-sub-qris" onclick="selectNonTunaiSub('QRIS')"
                                        class="h-9 rounded-lg border text-sm font-semibold transition-colors border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">
                                    QRIS
                                </button>
                            </div>
                        </div>

                        <div id="cash-calculator-box" class="space-y-2">
                            <div class="flex items-center justify-between gap-3">
                                <label for="uangDiterimaInput" class="text-sm text-gray-600 dark:text-gray-300">Uang diterima</label>
                                <div class="relative w-40">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">Rp</span>
                                    <input type="number" name="uang_diterima" id="uangDiterimaInput" min="0" step="any" placeholder="0" class="inp !h-9 !py-1.5 !text-sm !pl-9 text-right tabular-nums" oninput="calculateChange()">
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                <button type="button" onclick="setQuickCash('pas')" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">Uang pas</button>
                                <button type="button" onclick="setQuickCash(20000)" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">20rb</button>
                                <button type="button" onclick="setQuickCash(50000)" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">50rb</button>
                                <button type="button" onclick="setQuickCash(100000)" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">100rb</button>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-300">Kembalian</span>
                                <span class="font-bold tabular-nums text-gray-800 dark:text-gray-200" id="display-kembalian">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total & tombol bayar (menempel di bawah) -->
                <div class="flex-none px-5 py-3 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 space-y-2.5">
                    <div class="space-y-1">
                        <div id="row-subtotal-awal" class="hidden items-center justify-between text-xs">
                            <span class="text-gray-500 dark:text-gray-400">Subtotal awal</span>
                            <span class="tabular-nums text-gray-500 dark:text-gray-400" id="subtotal-awal-display">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="text-gray-500 dark:text-gray-400">Potongan diskon</span>
                                <button type="button" id="btn-shortcut-diskon" onclick="togglePromoOptionsBox(true)"
                                        class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-2">
                                    {{ $activePromosList->count() > 0 ? 'Pilih diskon (' . $activePromosList->count() . ')' : 'Lihat promo' }}
                                </button>
                            </div>
                            <span class="font-semibold tabular-nums text-gray-400 dark:text-gray-500" id="total-diskon">Rp 0</span>
                        </div>
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Total bayar</span>
                            <span class="font-display text-2xl font-extrabold tabular-nums text-gray-900 dark:text-gray-50" id="total-display">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" id="btn-checkout" disabled
                            class="w-full rounded-full bg-indigo-600 hover:bg-indigo-700 text-white font-display text-base font-extrabold py-2.5 transition-colors opacity-50 cursor-not-allowed">
                        Proses pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Jam waktu nyata
        function updatePosClock() {
            const now = new Date();
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const pad = n => String(n).padStart(2, '0');
            const clockEl = document.getElementById('pos-realtime-clock');
            if (clockEl) {
                clockEl.innerText = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()} · ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
            }
        }
        setInterval(updatePosClock, 1000);
        updatePosClock();

        // Cari dan filter kategori
        let currentCategory = 'all';
        const CAT_ON = ['bg-gray-900', 'dark:bg-gray-100', 'text-gray-50', 'dark:text-gray-900', 'active-category'];
        const CAT_OFF = ['text-gray-600', 'dark:text-gray-300', 'hover:bg-gray-200/60', 'dark:hover:bg-gray-800'];

        function filterProducts() {
            const input = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.getElementsByClassName('product-card');
            let visibleCount = 0;
            for (let i = 0; i < cards.length; i++) {
                const name = cards[i].getAttribute('data-name') || '';
                const cat = cards[i].getAttribute('data-category') || '';
                const show = name.includes(input) && (currentCategory === 'all' || cat === currentCategory);
                cards[i].style.display = show ? '' : 'none';
                if (show) visibleCount++;
            }
            const emptySearchEl = document.getElementById('noSearchMatch');
            if (emptySearchEl) {
                emptySearchEl.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
            }
        }

        function filterByCategory(categoryId) {
            currentCategory = categoryId;
            document.querySelectorAll('.category-filter-btn').forEach(btn => {
                btn.classList.remove(...CAT_ON);
                btn.classList.add(...CAT_OFF);
            });
            const activeBtn = document.getElementById('cat-btn-' + categoryId);
            if (activeBtn) {
                activeBtn.classList.remove(...CAT_OFF);
                activeBtn.classList.add(...CAT_ON);
            }
            filterProducts();
        }

        // Keranjang & pilihan promo resmi dari Owner
        let cart = {};
        let currentGrandTotal = 0;
        const availablePromos = @js($activePromosList);
        // Promo yang berlaku untuk semua produk (maksimal 1 aktif)
        let selectedGlobalPromo = null;
        // Map id_produk -> objek promo spesifik produk yang dipilih kasir
        let selectedPromosByProduct = {};

        function formatPctLabel(pct) {
            return Number.isInteger(pct)
                ? String(pct)
                : pct.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        }

        function togglePromoOptionsBox(forceOpen = null) {
            const panel = document.getElementById('promo-options-panel');
            const chevron = document.getElementById('promo-options-chevron');
            if (!panel) return;

            const shouldOpen = forceOpen !== null ? forceOpen : panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !shouldOpen);
            if (chevron) chevron.classList.toggle('rotate-180', shouldOpen);

            if (shouldOpen) {
                renderPromoOptionsList();
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        window.toggleSelectPromo = function (promoId) {
            promoId = parseInt(promoId);
            const found = availablePromos.find(p => p.id_promo === promoId);
            if (!found) return;

            if (found.is_semua_produk) {
                if (selectedGlobalPromo && selectedGlobalPromo.id_promo === promoId) {
                    selectedGlobalPromo = null;
                } else {
                    selectedGlobalPromo = found;
                }
            } else {
                const prodId = found.id_produk;
                if (selectedPromosByProduct[prodId] && selectedPromosByProduct[prodId].id_promo === promoId) {
                    delete selectedPromosByProduct[prodId];
                } else {
                    selectedPromosByProduct[prodId] = found;
                }
            }
            renderCart();
        };

        function applyAllMatchingPromos() {
            const globalCandidates = availablePromos.filter(p => p.is_semua_produk);
            const bestGlobal = globalCandidates.length > 0 ? globalCandidates[0] : null;
            if (bestGlobal && Object.keys(cart).length > 0) {
                selectedGlobalPromo = bestGlobal;
            }

            // Pilih promo spesifik produk jika persentasenya lebih besar daripada promo semua produk (atau bila tidak ada promo semua produk)
            for (const key in cart) {
                if (cart.hasOwnProperty(key)) {
                    const prodId = parseInt(key);
                    const matching = availablePromos.filter(p => !p.is_semua_produk && p.id_produk === prodId);
                    if (matching.length > 0) {
                        if (!selectedGlobalPromo || matching[0].persentase >= selectedGlobalPromo.persentase) {
                            selectedPromosByProduct[prodId] = matching[0];
                        }
                    }
                }
            }
            renderCart();
        }

        function clearSelectedPromos() {
            selectedGlobalPromo = null;
            selectedPromosByProduct = {};
            renderCart();
        }

        function renderPromoOptionsList() {
            const listEl = document.getElementById('promo-options-list');
            const inputsContainer = document.getElementById('selected-promos-inputs');
            const headerStatus = document.getElementById('promo-header-status');
            const shortcutBtn = document.getElementById('btn-shortcut-diskon');
            const clearBtn = document.getElementById('btn-clear-selected-promos');
            const applyMatchingBtn = document.getElementById('btn-apply-matching-promos');

            const activeSelectedList = [
                ...(selectedGlobalPromo ? [selectedGlobalPromo] : []),
                ...Object.values(selectedPromosByProduct)
            ];

            // Sinkron hidden inputs id_promo[] hanya untuk promo yang dipilih
            if (inputsContainer) {
                inputsContainer.innerHTML = '';
                activeSelectedList.forEach(promo => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'id_promo[]';
                    inp.value = promo.id_promo;
                    inputsContainer.appendChild(inp);
                });
            }

            const selectedCount = activeSelectedList.length;
            const cartKeys = Object.keys(cart);
            const hasGlobalAvailable = availablePromos.some(p => p.is_semua_produk);

            // Cek berapa produk di keranjang yang punya promo tersedia namun belum memakai diskon
            let unappliedMatchingCount = 0;
            for (const key of cartKeys) {
                const prodId = parseInt(key);
                const hasSpecificAvailable = availablePromos.some(p => !p.is_semua_produk && p.id_produk === prodId);
                const alreadyCovered = Boolean(selectedPromosByProduct[prodId] || selectedGlobalPromo);
                if ((hasSpecificAvailable || hasGlobalAvailable) && !alreadyCovered) {
                    unappliedMatchingCount++;
                }
            }

            if (clearBtn) clearBtn.classList.toggle('hidden', selectedCount === 0);
            if (applyMatchingBtn) applyMatchingBtn.classList.toggle('hidden', unappliedMatchingCount === 0);

            if (headerStatus) {
                if (selectedCount > 0) {
                    headerStatus.className = 'ml-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums';
                    headerStatus.innerText = `· ${selectedCount} dipilih`;
                } else if (availablePromos.length > 0) {
                    headerStatus.className = 'ml-1 text-xs font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums';
                    headerStatus.innerText = `· ${availablePromos.length} berlaku`;
                } else {
                    headerStatus.className = 'ml-1 text-xs font-normal text-gray-400';
                    headerStatus.innerText = '(belum ada)';
                }
            }

            if (shortcutBtn) {
                if (selectedCount > 0) {
                    shortcutBtn.innerText = `Ubah diskon (${selectedCount})`;
                } else if (availablePromos.length > 0) {
                    shortcutBtn.innerText = `Pilih diskon (${availablePromos.length})`;
                } else {
                    shortcutBtn.innerText = 'Lihat promo';
                }
            }

            if (!listEl || availablePromos.length === 0) return;

            listEl.innerHTML = '';
            // Urutkan: promo Semua produk paling atas, lalu promo produk yang ada di keranjang, lalu sisanya
            const sortedPromos = [...availablePromos].sort((a, b) => {
                if (a.is_semua_produk !== b.is_semua_produk) {
                    return a.is_semua_produk ? -1 : 1;
                }
                const aInCart = (!a.is_semua_produk && cart[a.id_produk]) ? 1 : 0;
                const bInCart = (!b.is_semua_produk && cart[b.id_produk]) ? 1 : 0;
                return bInCart - aInCart;
            });

            sortedPromos.forEach(promo => {
                const isSelected = promo.is_semua_produk
                    ? Boolean(selectedGlobalPromo && selectedGlobalPromo.id_promo === promo.id_promo)
                    : Boolean(selectedPromosByProduct[promo.id_produk] && selectedPromosByProduct[promo.id_produk].id_promo === promo.id_promo);

                const pctText = formatPctLabel(promo.persentase);
                let sublineHtml = '';

                if (promo.is_semua_produk) {
                    if (cartKeys.length > 0) {
                        let globalEstSaving = 0;
                        for (const cKey of cartKeys) {
                            const cItem = cart[cKey];
                            // Hanya hitung item yang tidak tertutup promo spesifik lain jika sedang aktif
                            if (!selectedPromosByProduct[cItem.id]) {
                                globalEstSaving += Math.round(cItem.price * (promo.persentase / 100)) * cItem.qty;
                            }
                        }
                        if (globalEstSaving > 0) {
                            sublineHtml = `<span class="block text-xs text-emerald-600 dark:text-emerald-400 tabular-nums">Semua produk · Hemat Rp ${globalEstSaving.toLocaleString('id-ID')}</span>`;
                        } else {
                            sublineHtml = `<span class="block text-xs text-indigo-600 dark:text-indigo-400">Semua produk${promo.is_selamanya ? ' · Selamanya' : ''}</span>`;
                        }
                    } else {
                        sublineHtml = `<span class="block text-xs text-indigo-600 dark:text-indigo-400">Semua produk${promo.is_selamanya ? ' · Selamanya' : ''}</span>`;
                    }
                } else {
                    const inCartItem = cart[promo.id_produk] || null;
                    const unitDisc = Math.round(promo.harga_dasar * (promo.persentase / 100));
                    const estSaving = inCartItem ? unitDisc * inCartItem.qty : unitDisc;

                    sublineHtml = inCartItem
                        ? `<span class="block text-xs text-emerald-600 dark:text-emerald-400 tabular-nums">${escapeHtml(promo.nama_produk)} · Hemat Rp ${estSaving.toLocaleString('id-ID')}</span>`
                        : `<span class="block text-xs text-gray-500 dark:text-gray-400">${escapeHtml(promo.nama_produk)} <span class="text-gray-400 dark:text-gray-500">(belum di pesanan)</span></span>`;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.onclick = () => window.toggleSelectPromo(promo.id_promo);
                btn.className = isSelected
                    ? 'w-full rounded-lg border border-indigo-600 dark:border-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/30 px-3 py-2 text-left transition-colors flex items-start justify-between gap-2'
                    : 'w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-gray-400 dark:hover:border-gray-500 px-3 py-2 text-left transition-colors flex items-start justify-between gap-2';

                const indicatorHtml = isSelected
                    ? `<span class="mt-0.5 w-4 h-4 rounded-full bg-indigo-600 dark:bg-indigo-400 text-white dark:text-gray-900 flex items-center justify-center flex-shrink-0"><svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>`
                    : `<span class="mt-0.5 w-4 h-4 rounded-full border border-gray-300 dark:border-gray-600 flex-shrink-0"></span>`;

                btn.innerHTML = `
                    <span class="flex items-start gap-2 min-w-0">
                        ${indicatorHtml}
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">${escapeHtml(promo.nama_promo)}</span>
                            ${sublineHtml}
                        </span>
                    </span>
                    <span class="flex-shrink-0 px-1.5 py-0.5 rounded text-xs font-semibold tabular-nums bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">-${pctText}%</span>
                `;
                listEl.appendChild(btn);
            });
        }

        function addToCart(id, name, price, maxStock, isKustom = false) {
            id = parseInt(id);
            price = parseFloat(price);
            maxStock = parseInt(maxStock);
            if (!isKustom && (isNaN(maxStock) || maxStock <= 0)) return;

            if (isKustom) {
                window.dispatchEvent(new CustomEvent('open-customer-notes'));
            }

            if (cart[id]) {
                if (cart[id].qty < maxStock) {
                    cart[id].qty += 1;
                } else {
                    alert(`Stok maksimal etalase untuk ${name} adalah ${maxStock}`);
                }
            } else {
                cart[id] = {
                    id: id,
                    name: name,
                    price: price,
                    qty: 1,
                    maxStock: maxStock,
                    isKustom: Boolean(isKustom)
                };
            }
            renderCart();
        }

        window.updateQty = function (id, change) {
            id = parseInt(id);
            change = parseInt(change);
            if (cart[id]) {
                const newQty = cart[id].qty + change;
                if (newQty > 0 && newQty <= cart[id].maxStock) {
                    cart[id].qty = newQty;
                } else if (newQty === 0) {
                    delete cart[id];
                    delete selectedPromosByProduct[id];
                    if (Object.keys(cart).length === 0) selectedGlobalPromo = null;
                } else if (newQty > cart[id].maxStock) {
                    alert(`Stok maksimal adalah ${cart[id].maxStock}`);
                }
                renderCart();
            }
        };

        window.removeItem = function (id) {
            id = parseInt(id);
            if (cart[id]) {
                delete cart[id];
                delete selectedPromosByProduct[id];
                if (Object.keys(cart).length === 0) selectedGlobalPromo = null;
                renderCart();
            }
        };

        window.clearCart = function () {
            const hasPromos = Boolean(selectedGlobalPromo) || Object.keys(selectedPromosByProduct).length > 0;
            const uangInput = document.getElementById('uangDiterimaInput');
            if (uangInput) uangInput.value = '';
            if (Object.keys(cart).length > 0 || hasPromos) {
                cart = {};
                selectedGlobalPromo = null;
                selectedPromosByProduct = {};
                renderCart();
            } else {
                calculateChange();
            }
        };

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            const totalDisplay = document.getElementById('total-display');
            const totalDiskonDisplay = document.getElementById('total-diskon');
            const rowSubtotalAwal = document.getElementById('row-subtotal-awal');
            const subtotalAwalDisplay = document.getElementById('subtotal-awal-display');
            const btnCheckout = document.getElementById('btn-checkout');
            const countBadge = document.getElementById('cart-count-badge');

            container.innerHTML = '';
            let total = 0;
            let grossTotal = 0;
            let totalDiscountVal = 0;
            let itemCount = 0;
            let totalQty = 0;

            for (const key in cart) {
                if (cart.hasOwnProperty(key)) {
                    const item = cart[key];
                    const chosenPromo = selectedPromosByProduct[item.id] || selectedGlobalPromo || null;
                    const discountPercent = chosenPromo ? parseFloat(chosenPromo.persentase) : 0;
                    const promoName = chosenPromo ? chosenPromo.nama_promo : '';
                    const hasDiscount = discountPercent > 0;
                    const discountAmount = hasDiscount ? Math.round(item.price * (discountPercent / 100)) : 0;
                    const finalPrice = Math.max(0, item.price - discountAmount);
                    const grossSubtotal = item.price * item.qty;
                    const subtotal = finalPrice * item.qty;
                    const itemDiscountTotal = (item.price - finalPrice) * item.qty;
                    const pctLabel = formatPctLabel(discountPercent);

                    // Cek apakah produk ini punya opsi promo tersedia (spesifik maupun semua produk) yang belum dipilih kasir
                    const hasUnselectedPromo = !hasDiscount && availablePromos.some(p => p.is_semua_produk || p.id_produk === item.id);

                    grossTotal += grossSubtotal;
                    total += subtotal;
                    totalDiscountVal += itemDiscountTotal;
                    itemCount++;
                    totalQty += item.qty;

                    const discountBadgeHtml = hasDiscount
                        ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 ml-1">-${pctLabel}%</span>`
                        : '';

                    const subtotalHtml = hasDiscount
                        ? `<span class="text-xs text-gray-400 line-through tabular-nums mr-1">Rp ${Math.round(grossSubtotal).toLocaleString('id-ID')}</span><span class="text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp ${Math.round(subtotal).toLocaleString('id-ID')}</span>`
                        : `<span class="text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp ${Math.round(subtotal).toLocaleString('id-ID')}</span>`;

                    let promoInfoHtml = '';
                    if (hasDiscount) {
                        promoInfoHtml = `<div class="text-xs text-emerald-600 dark:text-emerald-400 tabular-nums">${promoName ? escapeHtml(promoName) + ' · ' : ''}Hemat Rp ${Math.round(itemDiscountTotal).toLocaleString('id-ID')}</div>`;
                    } else if (hasUnselectedPromo) {
                        promoInfoHtml = `<div><button type="button" onclick="togglePromoOptionsBox(true)" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-2">Promo tersedia · klik untuk pilih</button></div>`;
                    }

                    const unitPriceHtml = hasDiscount
                        ? `<span class="text-xs text-gray-500 dark:text-gray-400 tabular-nums"><span class="line-through text-gray-400 mr-1">Rp ${Math.round(item.price).toLocaleString('id-ID')}</span>Rp ${Math.round(finalPrice).toLocaleString('id-ID')} × ${item.qty}</span>`
                        : `<span class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">Rp ${Math.round(finalPrice).toLocaleString('id-ID')} × ${item.qty}</span>`;

                    const row = document.createElement('div');
                    row.className = 'py-2.5 flex flex-col gap-1';
                    row.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 leading-snug">${escapeHtml(item.name)}${discountBadgeHtml}</span>
                            <span class="text-right flex-shrink-0">${subtotalHtml}</span>
                        </div>
                        ${promoInfoHtml}
                        <div class="flex items-center justify-between gap-2 mt-0.5">
                            ${unitPriceHtml}
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4 mr-1" onclick="window.removeItem(${item.id})">Hapus</button>
                                <button type="button" class="w-6 h-6 rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300 flex items-center justify-center text-sm font-bold leading-none" onclick="window.updateQty(${item.id}, -1)" aria-label="Kurangi">−</button>
                                <span class="text-xs font-bold w-5 text-center tabular-nums select-none text-gray-900 dark:text-gray-100">${item.qty}</span>
                                <button type="button" class="w-6 h-6 rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300 flex items-center justify-center text-sm font-bold leading-none" onclick="window.updateQty(${item.id}, 1)" aria-label="Tambah">+</button>
                            </div>
                        </div>
                        <input type="hidden" name="id_produk[]" value="${item.id}">
                        <input type="hidden" name="qty_beli[]" value="${item.qty}">
                    `;
                    container.appendChild(row);
                }
            }

            if (countBadge) {
                if (totalQty > 0) {
                    countBadge.innerText = `${totalQty} item`;
                    countBadge.classList.remove('hidden');
                } else {
                    countBadge.classList.add('hidden');
                }
            }

            // Sinkron kontrol jumlah di grid
            document.querySelectorAll('[id^="grid-controls-"]').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('flex');
            });
            for (const key in cart) {
                if (cart.hasOwnProperty(key)) {
                    const gridQtyEl = document.getElementById(`grid-qty-${key}`);
                    if (gridQtyEl) gridQtyEl.innerText = cart[key].qty;
                    const gridControlsEl = document.getElementById(`grid-controls-${key}`);
                    if (gridControlsEl) {
                        gridControlsEl.classList.remove('hidden');
                        gridControlsEl.classList.add('flex');
                    }
                }
            }

            renderPromoOptionsList();

            currentGrandTotal = total;
            totalDisplay.innerText = 'Rp ' + Math.round(total).toLocaleString('id-ID');

            const roundedDiscount = Math.round(totalDiscountVal);
            if (roundedDiscount > 0) {
                if (rowSubtotalAwal && subtotalAwalDisplay) {
                    subtotalAwalDisplay.innerText = 'Rp ' + Math.round(grossTotal).toLocaleString('id-ID');
                    rowSubtotalAwal.classList.remove('hidden');
                    rowSubtotalAwal.classList.add('flex');
                }
                totalDiskonDisplay.className = 'font-semibold tabular-nums text-emerald-600 dark:text-emerald-400';
                totalDiskonDisplay.innerText = '−Rp ' + roundedDiscount.toLocaleString('id-ID');
            } else {
                if (rowSubtotalAwal) {
                    rowSubtotalAwal.classList.add('hidden');
                    rowSubtotalAwal.classList.remove('flex');
                }
                totalDiskonDisplay.className = 'font-semibold tabular-nums text-gray-400 dark:text-gray-500';
                totalDiskonDisplay.innerText = 'Rp 0';
            }

            if (itemCount === 0) {
                container.innerHTML = `<div class="my-auto py-8 text-center"><p class="text-sm text-gray-400">Keranjang masih kosong</p><p class="text-xs text-gray-400/80 mt-0.5">Pilih produk di sebelah kiri untuk menambahkan</p></div>`;
            }

            calculateChange();
        }

        renderPromoOptionsList();

        // Kalkulator uang tunai, pilihan sub non-tunai (Transfer / QRIS), & validasi kecukupan pembayaran
        let selectedNonTunaiSub = 'Transfer';
        const SUB_ACTIVE_CLS = ['border-indigo-600', 'dark:border-indigo-400', 'bg-indigo-50/70', 'dark:bg-indigo-950/40', 'text-indigo-700', 'dark:text-indigo-300'];
        const SUB_INACTIVE_CLS = ['border-gray-300', 'dark:border-gray-600', 'text-gray-700', 'dark:text-gray-200', 'hover:border-gray-900', 'dark:hover:border-gray-300'];

        function selectNonTunaiSub(sub) {
            selectedNonTunaiSub = sub;
            const kategori = document.getElementById('kategori_pembayaran')?.value || 'Tunai';
            const hiddenInput = document.getElementById('metode_pembayaran');
            if (hiddenInput && kategori !== 'Tunai') {
                hiddenInput.value = sub;
            }
            const btnTf = document.getElementById('btn-sub-transfer');
            const btnQris = document.getElementById('btn-sub-qris');
            if (btnTf && btnQris) {
                if (sub === 'Transfer') {
                    btnTf.classList.remove(...SUB_INACTIVE_CLS);
                    btnTf.classList.add(...SUB_ACTIVE_CLS);
                    btnQris.classList.remove(...SUB_ACTIVE_CLS);
                    btnQris.classList.add(...SUB_INACTIVE_CLS);
                } else {
                    btnQris.classList.remove(...SUB_INACTIVE_CLS);
                    btnQris.classList.add(...SUB_ACTIVE_CLS);
                    btnTf.classList.remove(...SUB_ACTIVE_CLS);
                    btnTf.classList.add(...SUB_INACTIVE_CLS);
                }
            }
            updateCheckoutButtonState();
        }

        function handlePaymentMethodChange() {
            const kategori = document.getElementById('kategori_pembayaran')?.value || 'Tunai';
            const hiddenInput = document.getElementById('metode_pembayaran');
            const isTunai = kategori === 'Tunai';

            if (hiddenInput) {
                hiddenInput.value = isTunai ? 'Tunai' : selectedNonTunaiSub;
            }
            document.getElementById('cash-calculator-box').style.display = isTunai ? 'block' : 'none';
            const nonTunaiBox = document.getElementById('nontunai-options-box');
            if (nonTunaiBox) {
                nonTunaiBox.classList.toggle('hidden', isTunai);
            }
            calculateChange();
        }

        function updateCheckoutButtonState() {
            const btnCheckout = document.getElementById('btn-checkout');
            if (!btnCheckout) return;

            const itemCount = Object.keys(cart).length;
            const method = document.getElementById('metode_pembayaran')?.value || 'Tunai';
            const inputEl = document.getElementById('uangDiterimaInput');
            const rawVal = inputEl ? inputEl.value.trim() : '';
            const parsedVal = rawVal === '' ? NaN : parseFloat(rawVal);
            const grandTotal = Math.round(currentGrandTotal);

            if (itemCount === 0) {
                btnCheckout.disabled = true;
                btnCheckout.classList.add('opacity-50', 'cursor-not-allowed');
                btnCheckout.innerText = 'Proses pembayaran';
                return;
            }

            if (method === 'Tunai') {
                if (grandTotal > 0 && (rawVal === '' || isNaN(parsedVal) || Math.round(parsedVal) <= 0)) {
                    btnCheckout.disabled = true;
                    btnCheckout.classList.add('opacity-50', 'cursor-not-allowed');
                    btnCheckout.innerText = 'Masukkan uang diterima';
                    return;
                }
                const nominalBayar = isNaN(parsedVal) ? 0 : Math.round(parsedVal);
                if (nominalBayar < grandTotal) {
                    btnCheckout.disabled = true;
                    btnCheckout.classList.add('opacity-50', 'cursor-not-allowed');
                    btnCheckout.innerText = 'Uang diterima belum cukup';
                    return;
                }
            }

            btnCheckout.disabled = false;
            btnCheckout.classList.remove('opacity-50', 'cursor-not-allowed');
            btnCheckout.innerText = 'Proses pembayaran';
        }

        function calculateChange() {
            const changeDisplay = document.getElementById('display-kembalian');
            const itemCount = Object.keys(cart).length;
            const inputEl = document.getElementById('uangDiterimaInput');
            const rawVal = inputEl ? inputEl.value.trim() : '';
            const parsedVal = rawVal === '' ? NaN : parseFloat(rawVal);
            const grandTotal = Math.round(currentGrandTotal);

            if (changeDisplay) {
                if (itemCount === 0) {
                    changeDisplay.className = 'font-bold tabular-nums text-gray-800 dark:text-gray-200';
                    changeDisplay.innerText = 'Rp 0';
                } else if (rawVal === '' || isNaN(parsedVal)) {
                    if (grandTotal > 0) {
                        changeDisplay.className = 'text-xs font-semibold text-amber-600 dark:text-amber-400';
                        changeDisplay.innerText = 'Belum diisi';
                    } else {
                        changeDisplay.className = 'font-bold tabular-nums text-emerald-600 dark:text-emerald-400';
                        changeDisplay.innerText = 'Rp 0';
                    }
                } else {
                    const change = Math.round(parsedVal) - grandTotal;
                    if (change >= 0) {
                        changeDisplay.className = 'font-bold tabular-nums text-emerald-600 dark:text-emerald-400';
                        changeDisplay.innerText = 'Rp ' + change.toLocaleString('id-ID');
                    } else {
                        changeDisplay.className = 'font-bold tabular-nums text-red-600 dark:text-red-400';
                        changeDisplay.innerText = 'Kurang Rp ' + Math.abs(change).toLocaleString('id-ID');
                    }
                }
            }

            updateCheckoutButtonState();
        }

        function setQuickCash(amount) {
            const input = document.getElementById('uangDiterimaInput');
            if (!input) return;
            input.value = amount === 'pas' ? Math.round(currentGrandTotal) : amount;
            calculateChange();
        }

        document.getElementById('formKasir')?.addEventListener('submit', function (e) {
            const itemCount = Object.keys(cart).length;
            if (itemCount === 0) {
                e.preventDefault();
                return;
            }
            const method = document.getElementById('metode_pembayaran')?.value || 'Tunai';
            const grandTotal = Math.round(currentGrandTotal);
            const inputEl = document.getElementById('uangDiterimaInput');

            if (method === 'Tunai') {
                const rawVal = inputEl ? inputEl.value.trim() : '';
                const parsedVal = rawVal === '' ? (grandTotal === 0 ? 0 : NaN) : parseFloat(rawVal);
                if (isNaN(parsedVal) || Math.round(parsedVal) < grandTotal) {
                    e.preventDefault();
                    calculateChange();
                    if (inputEl) inputEl.focus();
                    return;
                }
                if (rawVal === '' && grandTotal === 0 && inputEl) {
                    inputEl.value = '0';
                }
            }

            const btnCheckout = document.getElementById('btn-checkout');
            if (btnCheckout) {
                btnCheckout.disabled = true;
                btnCheckout.classList.add('opacity-50', 'cursor-not-allowed');
            }
        });

        // Modal shift kasir
        let currentTargetKasSistemPos = 0;

        function openModalBukaShiftPos() {
            const modal = document.getElementById('modalBukaShiftPos');
            if (!modal) return;
            modal.classList.remove('hidden');
            const input = document.getElementById('modal_awal_pos_input');
            if (input) {
                setTimeout(() => { input.focus(); input.select(); }, 30);
            }
        }
        function closeModalBukaShiftPos() { document.getElementById('modalBukaShiftPos')?.classList.add('hidden'); }
        function setModalAwalPos(val) { document.getElementById('modal_awal_pos_input').value = val; }

        function openModalTutupShiftPos(shiftId, modalAwal, penjualanTunai, penjualanNonTunai, penjualanTransfer, penjualanQris, kasSistem) {
            currentTargetKasSistemPos = kasSistem;
            const totalOmset = Number(penjualanTunai || 0) + Number(penjualanNonTunai || 0);
            document.getElementById('titleTutupShiftPos').innerText = `Tutup shift kasir #${shiftId}`;
            document.getElementById('tutupModalAwalPos').innerText = `Rp ${Number(modalAwal).toLocaleString('id-ID')}`;
            document.getElementById('tutupPenjualanTunaiPos').innerText = `Rp ${Number(penjualanTunai).toLocaleString('id-ID')}`;
            const nonTunaiEl = document.getElementById('tutupPenjualanNonTunaiPos');
            if (nonTunaiEl) nonTunaiEl.innerText = `Rp ${Number(penjualanNonTunai || 0).toLocaleString('id-ID')}`;
            const transferEl = document.getElementById('tutupPenjualanTransferPos');
            if (transferEl) transferEl.innerText = `Rp ${Number(penjualanTransfer || 0).toLocaleString('id-ID')}`;
            const qrisEl = document.getElementById('tutupPenjualanQrisPos');
            if (qrisEl) qrisEl.innerText = `Rp ${Number(penjualanQris || 0).toLocaleString('id-ID')}`;
            const omsetEl = document.getElementById('tutupTotalOmsetPos');
            if (omsetEl) omsetEl.innerText = `Rp ${totalOmset.toLocaleString('id-ID')}`;
            document.getElementById('tutupKasSistemPos').innerText = `Rp ${Number(kasSistem).toLocaleString('id-ID')}`;
            document.getElementById('formTutupShiftPos').action = `/shift/${shiftId}/tutup`;
            const input = document.getElementById('kas_akhir_fisik_pos_input');
            input.value = '';
            hitungSelisihLivePos();
            document.getElementById('modalTutupShiftPos').classList.remove('hidden');
            setTimeout(() => input.focus(), 30);
        }

        function closeModalTutupShiftPos() { document.getElementById('modalTutupShiftPos')?.classList.add('hidden'); }

        function hitungSelisihLivePos() {
            const inputVal = document.getElementById('kas_akhir_fisik_pos_input').value;
            const box = document.getElementById('boxSelisihPos');
            const text = document.getElementById('textSelisihPos');
            const base = 'px-3.5 py-2.5 rounded-lg border text-sm flex items-center justify-between font-semibold ';

            if (inputVal === '' || isNaN(inputVal)) {
                box.className = base + 'border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400';
                text.innerText = 'Masukkan nominal kas fisik';
                return;
            }

            const selisih = parseFloat(inputVal) - currentTargetKasSistemPos;
            if (selisih === 0) {
                box.className = base + 'border-emerald-300 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300';
                text.innerText = 'Sesuai (Rp 0)';
            } else if (selisih > 0) {
                box.className = base + 'border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-300';
                text.innerText = `Surplus +Rp ${Math.abs(selisih).toLocaleString('id-ID')}`;
            } else {
                box.className = base + 'border-red-300 dark:border-red-800 text-red-700 dark:text-red-300';
                text.innerText = `Minus -Rp ${Math.abs(selisih).toLocaleString('id-ID')}`;
            }
        }

        function openModalStokEtalasePos(preselectedProdukId = null) {
            const modal = document.getElementById('modalStokEtalasePos');
            const select = document.getElementById('stok_etalase_produk_pos');
            const batchInput = document.getElementById('stok_etalase_batch_pos');
            const catatanInput = document.getElementById('stok_etalase_catatan_pos');
            if (!modal || !select || !batchInput) return;

            if (preselectedProdukId && preselectedProdukId !== 'open') {
                select.value = String(preselectedProdukId);
            }
            if (!select.value && select.options.length > 1) {
                select.selectedIndex = 1;
            }
            batchInput.value = '1';
            if (catatanInput) catatanInput.value = '';
            updateStokEtalasePreviewPos();
            modal.classList.remove('hidden');
            setTimeout(() => select.focus(), 30);
        }

        function closeModalStokEtalasePos() {
            document.getElementById('modalStokEtalasePos')?.classList.add('hidden');
        }

        function updateStokEtalasePreviewPos() {
            const select = document.getElementById('stok_etalase_produk_pos');
            const batchInput = document.getElementById('stok_etalase_batch_pos');
            const previewEl = document.getElementById('stok_etalase_preview_pos');
            const panelBahan = document.getElementById('panel_bahan_pos');
            const listBahan = document.getElementById('list_bahan_pos');
            const statusBahan = document.getElementById('stok_etalase_status_bahan_pos');
            const submitBtn = document.getElementById('btnSubmitStokEtalasePos');
            if (!select || !batchInput || !previewEl || !panelBahan || !listBahan || !submitBtn) return;

            const selected = select.options[select.selectedIndex];
            if (!selected || !selected.value) {
                previewEl.textContent = 'Pilih produk terlebih dahulu';
                previewEl.className = 'text-sm font-semibold text-gray-500 dark:text-gray-400';
                panelBahan.classList.add('hidden');
                submitBtn.disabled = true;
                return;
            }

            const yieldPerBatch = Math.max(1, parseInt(selected.getAttribute('data-yield') || '1', 10));
            const stokSekarang = Math.max(0, parseInt(selected.getAttribute('data-stok') || '0', 10));
            const rawBatch = parseInt(batchInput.value || '1', 10);
            const batchCount = Math.max(1, isNaN(rawBatch) ? 1 : rawBatch);
            const tambahanPcs = batchCount * yieldPerBatch;
            const totalBaru = stokSekarang + tambahanPcs;

            previewEl.textContent = `+${tambahanPcs} pcs · total jadi ${totalBaru} pcs`;
            previewEl.className = 'font-display text-sm sm:text-base font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400';

            let reseps = [];
            try {
                reseps = JSON.parse(selected.getAttribute('data-reseps') || '[]');
            } catch (err) {
                reseps = [];
            }

            panelBahan.classList.remove('hidden');
            listBahan.innerHTML = '';

            if (!reseps.length) {
                if (statusBahan) {
                    statusBahan.textContent = 'Resep belum diatur';
                    statusBahan.className = 'text-xs font-semibold text-amber-600 dark:text-amber-400';
                }
                listBahan.innerHTML = '<p class="py-2 text-xs text-amber-700 dark:text-amber-300">Produk ini belum memiliki resep bahan baku. Minta Owner mengaturnya di menu Resep.</p>';
                submitBtn.disabled = true;
                return;
            }

            let semuaCukup = true;
            reseps.forEach((r) => {
                const butuh = parseFloat(r.takaran || 0) * batchCount;
                const butuhLabel = Number.isInteger(butuh) ? butuh : parseFloat(butuh.toFixed(2));
                const stokAda = parseFloat(r.stok || 0);
                const stokLabel = Number.isInteger(stokAda) ? stokAda : parseFloat(stokAda.toFixed(2));
                const cukup = stokAda >= butuh;
                if (!cukup) semuaCukup = false;

                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-2 py-1.5';

                const left = document.createElement('div');
                left.className = 'flex items-center gap-2 min-w-0';
                const dot = document.createElement('span');
                dot.className = 'w-1.5 h-1.5 rounded-full flex-shrink-0 ' + (cukup ? 'bg-emerald-500' : 'bg-red-500');
                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate text-gray-700 dark:text-gray-300';
                nameSpan.textContent = r.nama_bahan || 'Bahan';
                left.appendChild(dot);
                left.appendChild(nameSpan);

                const right = document.createElement('div');
                right.className = 'text-right flex-shrink-0 tabular-nums';
                const qtySpan = document.createElement('span');
                qtySpan.className = 'font-semibold ' + (cukup ? 'text-gray-800 dark:text-gray-200' : 'text-red-600 dark:text-red-400');
                qtySpan.textContent = `${butuhLabel} ${r.satuan || ''}`.trim();
                const availSpan = document.createElement('span');
                availSpan.className = 'text-xs text-gray-400 dark:text-gray-500 ml-1';
                availSpan.textContent = `(sisa ${stokLabel})`;
                right.appendChild(qtySpan);
                right.appendChild(availSpan);

                row.appendChild(left);
                row.appendChild(right);
                listBahan.appendChild(row);
            });

            if (statusBahan) {
                statusBahan.textContent = semuaCukup ? 'Bahan mencukupi' : 'Bahan gudang kurang';
                statusBahan.className = 'text-xs font-semibold ' + (semuaCukup ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400');
            }
            submitBtn.disabled = !semuaCukup;
        }

        @php
            $waReceiptText = '';
            $totalTagihanModal = 0;
            $uangDiterimaModal = 0;
            $kembalianModal = 0;
            $defaultWaPhone = '';
            $noStrukPadded = '';
            $waktuStruk = '';

            if (!empty($strukSukses)) {
                $totalTagihanModal = round((float) $strukSukses->total_belanja);
                $uangDiterimaModal = !is_null($strukSukses->uang_diterima)
                    ? round((float) $strukSukses->uang_diterima)
                    : $totalTagihanModal;
                $kembalianModal = !is_null($strukSukses->kembalian)
                    ? round((float) $strukSukses->kembalian)
                    : max(0, $uangDiterimaModal - $totalTagihanModal);
                $defaultWaPhone = $strukSukses->no_hp_pelanggan ?: ($strukSukses->pelanggan->no_hp ?? '');
                $noStrukPadded = str_pad($strukSukses->id_transaksi, 5, '0', STR_PAD_LEFT);
                $waktuStruk = \Carbon\Carbon::parse($strukSukses->tanggal_waktu)->format('d/m/Y H.i');

                $subtotalAwalWa = 0;
                $totalDiskonWa = 0;
                $barisItemWa = [];
                foreach ($strukSukses->details as $dt) {
                    $namaProdWa = $dt->produk->nama_produk ?? 'Produk';
                    $hargaKotorWa = round((float) $dt->harga_satuan * (int) $dt->qty_beli);
                    $subAkhirWa = round((float) $dt->subtotal);
                    $discWa = max(0, $hargaKotorWa - $subAkhirWa);
                    $subtotalAwalWa += $hargaKotorWa;
                    $totalDiskonWa += $discWa;

                    $line = $dt->qty_beli . 'x ' . $namaProdWa . ' @Rp ' . number_format($dt->harga_satuan, 0, ',', '.');
                    if ($discWa > 0) {
                        $line .= ' (-Disc Rp ' . number_format($discWa, 0, ',', '.') . ')';
                    }
                    $line .= ' = Rp ' . number_format($subAkhirWa, 0, ',', '.');
                    $barisItemWa[] = $line;
                }

                $waLines = [
                    '*Kandakande*',
                    'No: #' . $noStrukPadded,
                    'Tanggal: ' . $waktuStruk,
                    'Kasir: ' . ($strukSukses->user->name ?? 'Kasir'),
                    'Metode: ' . $strukSukses->metode_pembayaran . ' (' . $strukSukses->jenis_pesanan . ')',
                ];
                if (!empty($strukSukses->nama_pelanggan)) {
                    $waLines[] = 'Pelanggan: ' . $strukSukses->nama_pelanggan;
                }
                if (!empty($strukSukses->catatan_pesanan)) {
                    $waLines[] = 'Catatan: ' . $strukSukses->catatan_pesanan;
                }
                $waLines[] = '--------------------------------';
                foreach ($barisItemWa as $bLine) {
                    $waLines[] = $bLine;
                }
                $waLines[] = '--------------------------------';
                if ($totalDiskonWa > 0) {
                    $waLines[] = 'Subtotal: Rp ' . number_format($subtotalAwalWa, 0, ',', '.');
                    $waLines[] = 'Diskon: -Rp ' . number_format($totalDiskonWa, 0, ',', '.');
                }
                $waLines[] = '*Total: Rp ' . number_format($totalTagihanModal, 0, ',', '.') . '*';
                $waLines[] = 'Uang Diterima: Rp ' . number_format($uangDiterimaModal, 0, ',', '.');
                $waLines[] = '*Kembalian: Rp ' . number_format($kembalianModal, 0, ',', '.') . '*';
                $waLines[] = '--------------------------------';
                $waLines[] = 'Terima kasih telah berbelanja di Kandekande!';

                $waReceiptText = implode("\n", $waLines);
            }
        @endphp

        const waReceiptTextPos = @js($waReceiptText);

        function openModalSuksesBayarPos() {
            const modal = document.getElementById('modalSuksesBayarPos');
            if (!modal) return;
            document.getElementById('wa_struk_error_pos')?.classList.add('hidden');
            modal.classList.remove('hidden');
        }

        function closeModalSuksesBayarPos() {
            document.getElementById('modalSuksesBayarPos')?.classList.add('hidden');
        }

        function sendReceiptWhatsappPos() {
            const phoneInput = document.getElementById('wa_struk_phone_pos');
            const errEl = document.getElementById('wa_struk_error_pos');
            if (!waReceiptTextPos) return;

            const rawPhone = (phoneInput ? phoneInput.value : '').trim();
            let digits = rawPhone.replace(/[^0-9]/g, '');

            if (!digits || digits.length < 9) {
                if (errEl) {
                    errEl.textContent = 'Masukkan nomor WhatsApp pelanggan terlebih dahulu (contoh: 08123456789).';
                    errEl.classList.remove('hidden');
                }
                if (phoneInput) phoneInput.focus();
                return;
            }

            if (errEl) errEl.classList.add('hidden');

            if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            } else if (digits.startsWith('8')) {
                digits = '62' + digits;
            }

            const waUrl = 'https://wa.me/' + digits + '?text=' + encodeURIComponent(waReceiptTextPos);
            window.open(waUrl, '_blank', 'noopener,noreferrer');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModalBukaShiftPos();
                closeModalTutupShiftPos();
                closeModalStokEtalasePos();
                closeModalSuksesBayarPos();
            }
        });

        @php
            $autoOpenBukaShift = !$activeShift && request()->boolean('buka_shift');
            $autoOpenIsiStok = !$autoOpenBukaShift ? request()->query('isi_stok') : null;
        @endphp
        @if($autoOpenBukaShift)
            document.addEventListener('DOMContentLoaded', function () {
                openModalBukaShiftPos();
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, '{{ route('kasir.index') }}');
                }
            });
        @elseif($autoOpenIsiStok)
            document.addEventListener('DOMContentLoaded', function () {
                openModalStokEtalasePos(@json($autoOpenIsiStok));
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, '{{ route('kasir.index') }}');
                }
            });
        @endif
    </script>

    <!-- Modal buka shift -->
    <div id="modalBukaShiftPos" class="fixed inset-0 z-50 {{ $autoOpenBukaShift ? '' : 'hidden' }}" role="dialog" aria-modal="true" aria-labelledby="titleBukaShiftPos">
        <div class="fixed inset-0 bg-black/50" onclick="closeModalBukaShiftPos()"></div>
        <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-md max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                <form method="POST" action="{{ route('shift.buka') }}" class="flex flex-col min-h-0 overflow-hidden">
                    @csrf
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-4 sm:px-6 sm:pt-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleBukaShiftPos" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Buka shift kasir</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Siapkan uang tunai kembalian awal di laci.</p>
                            </div>
                            <button type="button" onclick="closeModalBukaShiftPos()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="fld">
                            <label for="modal_awal_pos_input">Modal awal (uang kembalian)</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">Rp</span>
                                <input type="number" name="modal_awal" id="modal_awal_pos_input" min="0" step="500" value="100000" required class="inp !pl-10 text-base sm:text-lg font-bold tabular-nums">
                            </div>
                            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                <span class="text-xs text-gray-400">Pilihan cepat:</span>
                                @foreach([50000 => '50k', 100000 => '100k', 200000 => '200k', 500000 => '500k'] as $nominal => $lbl)
                                    <button type="button" onclick="setModalAwalPos({{ $nominal }})" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">{{ $lbl }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="fld">
                            <label for="catatan_buka_pos">Catatan (opsional)</label>
                            <input type="text" name="catatan" id="catatan_buka_pos" placeholder="Misal: pecahan 2.000 (10 lembar), 5.000 (10 lembar)" class="inp">
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalBukaShiftPos()">Batal</x-btn>
                        <x-btn type="submit">Buka shift</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal tutup shift -->
    <div id="modalTutupShiftPos" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="titleTutupShiftPos">
        <div class="fixed inset-0 bg-black/50" onclick="closeModalTutupShiftPos()"></div>
        <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-lg max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                <form id="formTutupShiftPos" method="POST" action="" class="flex flex-col min-h-0 overflow-hidden">
                    @csrf
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-3.5 sm:px-6 sm:pt-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleTutupShiftPos" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Tutup shift kasir</h2>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">Rekap uang kas laci dan hitung selisih fisik.</p>
                            </div>
                            <button type="button" onclick="closeModalTutupShiftPos()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm divide-y divide-gray-200 dark:divide-gray-700">
                            <div class="grid grid-cols-2 divide-x divide-gray-200 dark:divide-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
                                <div class="px-3.5 py-2 flex flex-col justify-between">
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Total penjualan tunai (cash)</p>
                                        <p class="font-display text-base font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400 mt-0.5" id="tutupPenjualanTunaiPos">Rp 0</p>
                                    </div>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Masuk laci kas</p>
                                </div>
                                <div class="px-3.5 py-2">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Penjualan non-tunai (QRIS / TF)</p>
                                    <p class="font-display text-base font-extrabold tabular-nums text-indigo-600 dark:text-indigo-400 mt-0.5" id="tutupPenjualanNonTunaiPos">Rp 0</p>
                                    <div class="mt-1 pt-1 border-t border-gray-200/80 dark:border-gray-700/80 space-y-0.5 text-xs tabular-nums">
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>Transfer</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200" id="tutupPenjualanTransferPos">Rp 0</span>
                                        </div>
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>QRIS</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200" id="tutupPenjualanQrisPos">Rp 0</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Total penjualan shift</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" id="tutupTotalOmsetPos">Rp 0</span>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Modal awal laci</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" id="tutupModalAwalPos">Rp 0</span>
                            </div>
                            <div class="flex justify-between items-baseline px-3.5 py-2">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">Uang tunai seharusnya di laci</span>
                                <span class="font-display text-base sm:text-lg font-extrabold tabular-nums text-gray-900 dark:text-gray-50" id="tutupKasSistemPos">Rp 0</span>
                            </div>
                        </div>

                        <div class="fld">
                            <label for="kas_akhir_fisik_pos_input">Uang fisik di laci</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">Rp</span>
                                <input type="number" name="kas_akhir_fisik" id="kas_akhir_fisik_pos_input" min="0" step="500" oninput="hitungSelisihLivePos()" required placeholder="Hitung semua uang tunai fisik di laci saat ini" class="inp !pl-10 text-base font-bold tabular-nums">
                            </div>
                        </div>

                        <div id="boxSelisihPos" class="px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 text-sm flex items-center justify-between font-semibold text-gray-500 dark:text-gray-400">
                            <span>Status selisih kas</span>
                            <span id="textSelisihPos">Masukkan nominal kas fisik</span>
                        </div>

                        <div class="fld">
                            <label for="catatan_tutup_pos">Catatan penutupan (opsional)</label>
                            <input type="text" name="catatan" id="catatan_tutup_pos" placeholder="Keterangan jika ada selisih kas" class="inp">
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalTutupShiftPos()">Batal</x-btn>
                        <x-btn type="submit" variant="accent">Tutup shift dan rekap kas</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal isi stok etalase (bantuan dari kasir saat dapur sibuk) -->
    @php
        $batchProduks = $produks->filter(fn ($p) => !$p->isKustom())
            ->sortBy([
                fn ($a, $b) => ((int) ($a->stok_etalase ?? 0)) <=> ((int) ($b->stok_etalase ?? 0)),
                fn ($a, $b) => strcmp($a->nama_produk, $b->nama_produk),
            ]);
    @endphp
    <div id="modalStokEtalasePos" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="titleStokEtalasePos">
        <div class="fixed inset-0 bg-black/50" onclick="closeModalStokEtalasePos()"></div>
        <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-lg max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                <form id="formStokEtalasePos" method="POST" action="{{ route('kasir.stok_etalase') }}" class="flex flex-col min-h-0 overflow-hidden" onsubmit="const btn = document.getElementById('btnSubmitStokEtalasePos'); if (btn) btn.disabled = true;">
                    @csrf
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-3.5 sm:px-6 sm:pt-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleStokEtalasePos" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Isi stok etalase</h2>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">Bantu input produk matang ke etalase saat dapur sedang sibuk.</p>
                            </div>
                            <button type="button" onclick="closeModalStokEtalasePos()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="fld">
                            <label for="stok_etalase_produk_pos">Produk matang</label>
                            <select name="id_produk" id="stok_etalase_produk_pos" required onchange="updateStokEtalasePreviewPos()" class="inp">
                                <option value="">Pilih produk yang sudah matang</option>
                                @foreach($batchProduks as $bp)
                                    @php
                                        $stokBp = (int) ($bp->stok_etalase ?? 0);
                                        $yieldBp = max(1, (int) ($bp->jumlah_per_batch ?? 1));
                                        $resepRingkas = $bp->reseps->map(fn ($r) => [
                                            'takaran' => (float) $r->takaran,
                                            'nama_bahan' => $r->bahanBaku->nama_bahan ?? 'Bahan',
                                            'satuan' => $r->bahanBaku->satuan ?? '',
                                            'stok' => (float) ($r->bahanBaku->jumlah_stok ?? 0),
                                        ])->values();
                                    @endphp
                                    <option value="{{ $bp->id_produk }}"
                                            data-stok="{{ $stokBp }}"
                                            data-yield="{{ $yieldBp }}"
                                            data-reseps='@json($resepRingkas)'>
                                        {{ $bp->nama_produk }} — {{ $stokBp <= 0 ? 'Habis (0)' : 'stok ' . $stokBp }} · {{ $yieldBp }} pcs/batch
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="fld">
                                <label for="stok_etalase_batch_pos">Jumlah batch matang</label>
                                <div class="relative">
                                    <input type="number" name="jumlah_batch" id="stok_etalase_batch_pos" min="1" value="1" required oninput="updateStokEtalasePreviewPos()" class="inp !pr-14 font-bold tabular-nums">
                                    <span class="absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-gray-400 dark:text-gray-500 pointer-events-none">batch</span>
                                </div>
                            </div>
                            <div class="rounded-lg border border-gray-200 dark:border-gray-700 px-3.5 py-2 flex flex-col justify-center">
                                <span class="text-xs text-gray-500 dark:text-gray-400">Tambahan ke etalase</span>
                                <span id="stok_etalase_preview_pos" class="font-display text-sm sm:text-base font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400 mt-0.5">-</span>
                            </div>
                        </div>

                        <div id="panel_bahan_pos" class="hidden">
                            <div class="flex items-baseline justify-between mb-1">
                                <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Bahan baku terpakai (otomatis terpotong)</span>
                                <span id="stok_etalase_status_bahan_pos" class="text-xs font-semibold"></span>
                            </div>
                            <div id="list_bahan_pos" class="max-h-28 overflow-y-auto custom-scrollbar rounded-lg border border-gray-200 dark:border-gray-700 px-3 text-xs sm:text-sm divide-y divide-gray-200 dark:divide-gray-700"></div>
                        </div>

                        <div class="fld">
                            <label for="stok_etalase_catatan_pos">Catatan untuk dapur <span class="font-normal text-gray-400 dark:text-gray-500">(opsional)</span></label>
                            <input type="text" name="catatan_produksi" id="stok_etalase_catatan_pos" maxlength="200" placeholder="Misal: loyang sore sudah masuk etalase" class="inp">
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalStokEtalasePos()">Batal</x-btn>
                        <x-btn type="submit" id="btnSubmitStokEtalasePos">Tambah ke etalase</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal pembayaran berhasil (print struk atau kirim ke WhatsApp) -->
    @if(!empty($strukSukses))
        <div id="modalSuksesBayarPos" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="titleSuksesBayarPos">
            <div class="fixed inset-0 bg-black/50" onclick="closeModalSuksesBayarPos()"></div>
            <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
                <div class="pointer-events-auto w-full max-w-md max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                    <!-- Ilustrasi struk & kantong roti Kandekande -->
                    <div class="relative flex-none h-28 bg-[#FAF3E8] dark:bg-[#1E1A17] border-b border-gray-200 dark:border-gray-700 overflow-hidden select-none">
                        <svg viewBox="0 0 420 116" preserveAspectRatio="xMidYMax slice" aria-hidden="true" class="w-full h-full block">
                            <!-- Kanopi bergaris khas toko Kandekande -->
                            <g>
                                @foreach(range(0, 13) as $idx)
                                    <rect x="{{ $idx * 30 }}" y="0" width="30" height="8"
                                          class="{{ $idx % 2 ? 'fill-[#FFF4DE] dark:fill-[#38302A]' : 'fill-[#E5492C] dark:fill-[#B83820]' }}" />
                                    <circle cx="{{ 15 + $idx * 30 }}" cy="8" r="15"
                                            class="{{ $idx % 2 ? 'fill-[#FFF4DE] dark:fill-[#38302A]' : 'fill-[#E5492C] dark:fill-[#B83820]' }}" />
                                @endforeach
                            </g>

                            <!-- Aksen titik & bintang dekoratif statis -->
                            <circle cx="66" cy="52" r="3" class="fill-[#E5B869] dark:fill-[#D79A4B]" opacity="0.7" />
                            <circle cx="88" cy="78" r="2" class="fill-[#D4501E] dark:fill-[#F08A57]" opacity="0.55" />
                            <circle cx="344" cy="48" r="3" class="fill-[#10B981]" opacity="0.65" />
                            <circle cx="326" cy="74" r="2" class="fill-[#E5B869] dark:fill-[#D79A4B]" opacity="0.6" />
                            <rect x="352" y="68" width="5" height="5" rx="1" transform="rotate(45 354.5 70.5)" class="fill-[#D4501E] dark:fill-[#F08A57]" opacity="0.5" />
                            <rect x="74" y="62" width="5" height="5" rx="1" transform="rotate(45 76.5 64.5)" class="fill-[#10B981]" opacity="0.5" />

                            <!-- Meja kasir / alas hangat -->
                            <rect x="0" y="104" width="420" height="12" class="fill-[#EDE3D2] dark:fill-[#2A2420]" />
                            <line x1="56" y1="104" x2="364" y2="104" stroke-width="1.5" class="stroke-[#D8CCB8] dark:stroke-[#3D352F]" />

                            <!-- Roti hangat di dalam kantong kertas -->
                            <g transform="translate(114, 28)">
                                <!-- Baguette miring -->
                                <g transform="rotate(-14 26 22)">
                                    <rect x="8" y="4" width="24" height="44" rx="12" fill="#D79A4B" />
                                    <rect x="13" y="12" width="10" height="3" rx="1.5" transform="rotate(-28 18 13.5)" fill="#F5DFA8" />
                                    <rect x="13" y="20" width="10" height="3" rx="1.5" transform="rotate(-28 18 21.5)" fill="#F5DFA8" />
                                    <rect x="13" y="28" width="10" height="3" rx="1.5" transform="rotate(-28 18 29.5)" fill="#F5DFA8" />
                                </g>
                                <!-- Roti bulat manis -->
                                <path d="M32 34c0-11 8-17 17-17s17 6 17 17z" fill="#B67A33" />
                                <path d="M35 34c0-9 6.5-14 14-14s14 5 14 14z" fill="#E0A458" />
                                <rect x="44" y="23" width="9" height="2.8" rx="1.4" transform="rotate(-25 48.5 24.4)" fill="#F5DFA8" />

                                <!-- Kantong kertas kraft Kandekande -->
                                <path d="M6 31 L12 27 L18 31 L24 27 L30 31 L36 27 L42 31 L48 27 L54 31 L60 27 L66 31 V76 H6 Z" fill="#C98A55" />
                                <rect x="6" y="31" width="60" height="45" rx="3" fill="#D99B66" />
                                <rect x="6" y="31" width="13" height="45" rx="2" fill="#C58550" />
                                <!-- Label papan kecil ala Kandekande -->
                                <rect x="23" y="46" width="32" height="14" rx="3" fill="#2A1B12" />
                                <line x1="28" y1="53" x2="50" y2="53" stroke="#FFE8B8" stroke-width="2" stroke-linecap="round" />
                            </g>

                            <!-- Bayangan halus struk -->
                            <path d="M208 29 H284 a4 4 0 0 1 4 4 V103 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 V33 a4 4 0 0 1 4 -4 Z"
                                  class="fill-[#1B1612]" opacity="0.10" />

                            <!-- Kertas struk thermal bergerigi -->
                            <path d="M204 26 H280 a4 4 0 0 1 4 4 V100 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 l-7 -5 l-7 5 V30 a4 4 0 0 1 4 -4 Z"
                                  class="fill-[#FFFDF9] dark:fill-[#F3EEE7] stroke-[#E2D9C8] dark:stroke-[#4A423B]" stroke-width="1" />

                            <!-- Isi baris struk -->
                            <rect x="225" y="35" width="34" height="4.5" rx="2.25" fill="#D4501E" />
                            <line x1="212" y1="45" x2="272" y2="45" stroke="#D5CCC0" stroke-width="1" stroke-dasharray="3 2" />
                            <rect x="212" y="52" width="34" height="3.5" rx="1.75" fill="#9E9489" />
                            <rect x="256" y="52" width="16" height="3.5" rx="1.75" fill="#6F665E" />
                            <rect x="212" y="60" width="28" height="3.5" rx="1.75" fill="#9E9489" />
                            <rect x="258" y="60" width="14" height="3.5" rx="1.75" fill="#6F665E" />
                            <rect x="212" y="68" width="31" height="3.5" rx="1.75" fill="#9E9489" />
                            <rect x="255" y="68" width="17" height="3.5" rx="1.75" fill="#6F665E" />
                            <line x1="212" y1="77" x2="272" y2="77" stroke="#D5CCC0" stroke-width="1" stroke-dasharray="3 2" />
                            <rect x="212" y="83" width="22" height="4.5" rx="2.25" fill="#1B1612" />
                            <rect x="246" y="83" width="24" height="4.5" rx="2.25" fill="#1F6B3A" />

                            <!-- Lencana centang berhasil -->
                            <circle cx="286" cy="84" r="18" class="fill-[#FAF3E8] dark:fill-[#1E1A17]" />
                            <circle cx="286" cy="84" r="15" fill="#10B981" />
                            <path d="M279.5 84.2 l4.3 4.3 l9.2 -9.5" fill="none" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>

                        <button type="button" onclick="closeModalSuksesBayarPos()" aria-label="Tutup"
                                class="absolute top-2.5 right-2.5 rounded-full p-1.5 bg-white/85 dark:bg-gray-900/80 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white border border-gray-200/80 dark:border-gray-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-3.5 pb-3.5 sm:px-6 space-y-3">
                        <div>
                            <h2 id="titleSuksesBayarPos" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Pembayaran berhasil</h2>
                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 tabular-nums">Struk #{{ $noStrukPadded }} · {{ $strukSukses->metode_pembayaran }} · {{ $waktuStruk }}</p>
                        </div>

                        <dl class="rounded-lg border border-gray-200 dark:border-gray-700 divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <div class="flex justify-between px-3.5 py-1.5">
                                <dt class="text-gray-500 dark:text-gray-400">Total bayar</dt>
                                <dd class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($totalTagihanModal, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <dt class="text-gray-500 dark:text-gray-400">Uang diterima</dt>
                                <dd class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($uangDiterimaModal, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between items-baseline px-3.5 py-2">
                                <dt class="font-semibold text-gray-900 dark:text-gray-100">Kembalian</dt>
                                <dd class="font-display text-base sm:text-lg font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($kembalianModal, 0, ',', '.') }}</dd>
                            </div>
                        </dl>

                        <div class="fld">
                            <label for="wa_struk_phone_pos">Nomor WhatsApp pelanggan <span class="font-normal text-gray-400 dark:text-gray-500">(untuk kirim struk)</span></label>
                            <input type="tel" id="wa_struk_phone_pos" value="{{ $defaultWaPhone }}" placeholder="Contoh: 08123456789"
                                   oninput="document.getElementById('wa_struk_error_pos')?.classList.add('hidden')"
                                   onkeydown="if (event.key === 'Enter') { event.preventDefault(); sendReceiptWhatsappPos(); }"
                                   class="inp !h-9 !py-1.5 !text-sm tabular-nums">
                            <p id="wa_struk_error_pos" class="hidden text-xs font-semibold text-red-600 dark:text-red-400 mt-1"></p>
                        </div>
                    </div>

                    <div class="flex-none flex flex-wrap items-center justify-between gap-2 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="link" onclick="closeModalSuksesBayarPos()">Tutup</x-btn>
                        <div class="flex items-center gap-2 flex-wrap">
                            <x-btn variant="secondary" size="sm" onclick="sendReceiptWhatsappPos()">Kirim ke WhatsApp</x-btn>
                            <x-btn size="sm" :href="route('kasir.cetak', $strukSukses->id_transaksi)" target="_blank">Print struk</x-btn>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-app-layout>
