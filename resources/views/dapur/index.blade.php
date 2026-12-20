<x-app-layout>
    <x-page title="Dapur" sub="Input produk matang ke etalase dan pantau informasi pesanan kustom dari kasir.">
        <div class="grid grid-cols-1 lg:grid-cols-[340px_1fr] gap-6 items-start">

            <!-- Input produk matang -->
            <x-panel title="Input produk matang" sub="Langsung menambah stok etalase dan memotong bahan" class="lg:sticky lg:top-6">
                <form action="{{ route('dapur.store') }}" method="POST" id="form_produksi" class="mt-4 space-y-5">
                    @csrf

                    <div class="fld">
                        <label for="select_produk">Produk</label>
                        <select name="id_produk" id="select_produk" required class="inp">
                            <option value="">Pilih produk yang sudah matang</option>
                            @foreach($produks as $p)
                                <option value="{{ $p->id_produk }}"
                                        data-tipe="{{ $p->tipe_produksi ?? 'Batch' }}"
                                        data-yield="{{ $p->jumlah_per_batch ?? 1 }}"
                                        data-reseps='@json($p->reseps)'>
                                    {{ $p->nama_produk }} {{ ($p->tipe_produksi ?? 'Batch') === 'Kustom' ? '[kustom]' : '[' . ($p->jumlah_per_batch ?? 1) . ' pcs/batch]' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Mode batch -->
                    <div id="panel_batch" class="space-y-4">
                        <div class="fld">
                            <label for="input_jumlah_batch">Jumlah batch yang sudah matang</label>
                            <div class="relative">
                                <input type="number" name="jumlah_batch" id="input_jumlah_batch" min="1" value="1" class="inp !pr-16" placeholder="1">
                                <span class="absolute inset-y-0 right-3 flex items-center text-sm text-gray-400 pointer-events-none">batch</span>
                            </div>
                        </div>

                        <dl class="rounded-lg border border-gray-200 dark:border-gray-700 divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <dt class="text-gray-500 dark:text-gray-400">Hasil 1 batch</dt>
                                <dd class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" id="badge_yield_per_batch">1 pcs</dd>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <dt class="font-semibold text-gray-900 dark:text-gray-100">Total masuk etalase</dt>
                                <dd class="font-display text-lg font-extrabold tabular-nums text-indigo-600 dark:text-indigo-400" id="badge_target_matang">1 pcs</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Mode kustom -->
                    <div id="panel_kustom" class="space-y-4 hidden">
                        <p class="text-sm text-gray-600 dark:text-gray-300 rounded-lg border border-gray-200 dark:border-gray-700 px-4 py-3">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">Pemakaian bahan kustom.</span> Mencatat kue pesanan khusus yang telah selesai dibuat.
                        </p>
                        <div class="fld">
                            <label for="input_jumlah_kustom">Jumlah pesanan selesai (unit)</label>
                            <input type="number" name="jumlah_matang" id="input_jumlah_kustom" min="1" value="1" class="inp" placeholder="1">
                        </div>
                        <div class="fld">
                            <label for="input_catatan_kustom">Catatan pesanan <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input type="text" name="catatan_produksi" id="input_catatan_kustom" maxlength="255" class="inp" placeholder="Misal: pesanan #12 kue ultah 20 cm">
                        </div>
                    </div>

                    <!-- Kebutuhan bahan -->
                    <div id="panel_kebutuhan_bahan" class="hidden">
                        <div class="flex items-baseline justify-between mb-1.5">
                            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Bahan baku terpakai</p>
                            <span id="label_kebutuhan_mode" class="text-xs text-gray-500 dark:text-gray-400"></span>
                        </div>
                        <div id="list_kebutuhan_bahan" class="max-h-44 overflow-y-auto custom-scrollbar rounded-lg border border-gray-200 dark:border-gray-700 px-3 text-sm divide-y divide-gray-200 dark:divide-gray-700"></div>
                    </div>

                    <p class="flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                        <span>Tanggal input</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100 tabular-nums">{{ date('d/m/Y') }} (hari ini)</span>
                    </p>

                    <x-btn type="submit" id="btn_submit_produksi" class="w-full !py-3">Simpan produk matang</x-btn>
                </form>
            </x-panel>

            <!-- Kolom kanan: informasi orderan kustom dari kasir & catatan matang terbaru -->
            <div class="space-y-6 min-w-0 order-first lg:order-none">

                <!-- Bagian 1: Informasi orderan kustom dari kasir -->
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-200 dark:border-gray-800">
                        <div class="flex items-baseline gap-2.5">
                            <h2 class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Pesanan kustom dari kasir</h2>
                            <span id="badge_count_pesanan" class="px-2 py-0.5 rounded-full text-xs font-semibold tabular-nums bg-gray-200/80 dark:bg-gray-800 text-gray-700 dark:text-gray-200">{{ count($pesananMasuk) }}</span>
                        </div>

                        <div class="flex items-center gap-3 text-sm">
                            <span id="ws_status_indicator" class="inline-flex items-center gap-1.5 text-gray-500 dark:text-gray-400">
                                <span id="ws_status_dot" class="w-2 h-2 rounded-full {{ !empty($pusherConfig['enabled']) ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                                <span id="ws_status_text">{{ !empty($pusherConfig['enabled']) ? 'Menghubungkan WebSocket...' : 'Sinkron tiap 4 detik' }}</span>
                            </span>
                            <button type="button" id="btn_toggle_audio" onclick="toggleKitchenAudio()" class="font-semibold text-gray-700 dark:text-gray-200 hover:text-indigo-600 dark:hover:text-indigo-400">
                                <span id="audio_text">Bel dapur: aktif</span>
                            </button>
                            <button type="button" onclick="testKitchenSound()" class="font-semibold text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400" title="Uji suara bel">Uji bel</button>
                        </div>
                    </div>

                    <div id="container_pesanan_masuk" class="grid grid-cols-1 2xl:grid-cols-2 gap-4">
                        @forelse($pesananMasuk as $trx)
                            @php
                                $hpPelanggan = $trx->no_hp_pelanggan ?: ($trx->pelanggan->no_hp ?? null);
                            @endphp
                            <div class="order-card rounded-xl border {{ $trx->status_pesanan == 'Menunggu Dapur' ? 'border-amber-400 dark:border-amber-600' : 'border-gray-200 dark:border-gray-700' }} bg-white dark:bg-gray-800 p-5 transition-all"
                                 id="order-card-{{ $trx->id_transaksi }}" data-id="{{ $trx->id_transaksi }}">

                                <div class="flex items-start justify-between gap-3 pb-3 mb-3 border-b border-gray-200 dark:border-gray-700">
                                    <div>
                                        <p class="flex items-baseline gap-2">
                                            <span class="font-display text-xl font-extrabold text-gray-900 dark:text-gray-50">#{{ $trx->id_transaksi }}</span>
                                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ $trx->jenis_pesanan }}</span>
                                        </p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400 tabular-nums">{{ $trx->tanggal_waktu->format('H:i') }} · {{ $trx->tanggal_waktu->diffForHumans() }}</p>
                                    </div>
                                    <span class="order-status-badge text-sm font-semibold {{ $trx->status_pesanan == 'Menunggu Dapur' ? 'text-amber-600 dark:text-amber-400' : 'text-indigo-600 dark:text-indigo-400' }}">{{ $trx->status_pesanan }}</span>
                                </div>

                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $trx->nama_pelanggan ?: ($trx->pelanggan->nama_pelanggan ?? 'Pelanggan umum') }}
                                        @if($trx->pelanggan && $trx->pelanggan->tipe_pelanggan == 'VIP')
                                            <span class="ml-1 text-xs font-bold text-indigo-600 dark:text-indigo-400">VIP</span>
                                        @endif
                                    </p>
                                    @if($hpPelanggan)
                                        <span class="text-xs font-medium tabular-nums text-gray-500 dark:text-gray-400">WA: {{ $hpPelanggan }}</span>
                                    @endif
                                </div>

                                @if($trx->catatan_pesanan)
                                    <div class="mt-2.5 rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 px-3.5 py-2.5">
                                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Detail / permintaan kustom:</p>
                                        <p class="text-sm font-medium text-amber-950 dark:text-amber-100 mt-0.5">{{ $trx->catatan_pesanan }}</p>
                                    </div>
                                @else
                                    <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">Tanpa catatan tambahan dari kasir.</p>
                                @endif

                                <ul class="my-4 divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                    @foreach($trx->detailTransaksis as $d)
                                        @php $itemIsKustom = ($d->produk->tipe_produksi ?? 'Batch') === 'Kustom'; @endphp
                                        <li class="flex items-center justify-between py-2 gap-2">
                                            <span class="min-w-0">
                                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $d->qty_beli }}×</span>
                                                <span class="{{ $itemIsKustom ? 'font-semibold text-gray-900 dark:text-gray-100' : 'text-gray-600 dark:text-gray-400' }}">{{ $d->produk->nama_produk ?? 'Produk' }}</span>
                                            </span>
                                            @if($itemIsKustom)
                                                <span class="flex-shrink-0 px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300">Pesanan kustom</span>
                                            @else
                                                <span class="flex-shrink-0 text-xs text-gray-400 dark:text-gray-500">Dari etalase</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="flex items-center gap-2 pt-3.5 border-t border-gray-200 dark:border-gray-700">
                                    @if($trx->status_pesanan == 'Menunggu Dapur')
                                        <button type="button" onclick="updateKitchenOrderStatus({{ $trx->id_transaksi }}, 'Sedang Disiapkan')"
                                                class="w-full rounded-full bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 hover:bg-indigo-600 dark:hover:bg-indigo-400 font-semibold py-2.5 text-sm transition-colors">Mulai kerjakan</button>
                                    @elseif($trx->status_pesanan == 'Sedang Disiapkan')
                                        <button type="button" onclick="updateKitchenOrderStatus({{ $trx->id_transaksi }}, 'Siap Disajikan')"
                                                class="w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 text-sm transition-colors">Pesanan kustom siap</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full py-14 text-center rounded-xl border border-dashed border-gray-300 dark:border-gray-700" id="empty_pesanan_masuk_msg">
                                <h3 class="font-display text-lg font-extrabold text-gray-800 dark:text-gray-100">Belum ada pesanan kustom dari kasir</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">Pembelian roti reguler langsung diambil dari etalase. Jika ada orderan kue kustom di kasir, informasinya otomatis muncul di sini disertai bunyi bel.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Bagian 2: Riwayat produk matang terbaru (tanpa antrean produksi) -->
                <x-panel flush title="Catatan produk matang terbaru" sub="Riwayat produk matang yang sudah diinput oleh dapur maupun kasir">
                    <ul class="mt-4 divide-y divide-gray-200 dark:divide-gray-700 border-t border-gray-200 dark:border-gray-700">
                        @forelse($produksis as $item)
                            @php
                                $prodIsKustom = ($item->produk->tipe_produksi ?? '') === 'Kustom';
                                $pencatat = $item->user->name ?? 'Staf';
                                $catatanTeks = trim((string) ($item->catatan_produksi ?? ''));
                                $dariKasir = ($item->user && $item->user->isKasir())
                                    || str_starts_with($catatanTeks, 'Kasir:')
                                    || $catatanTeks === 'Diinput dari kasir';
                                $catatanBersih = $catatanTeks === 'Diinput dari kasir'
                                    ? ''
                                    : trim((string) preg_replace('/^Kasir:\s*/', '', $catatanTeks));
                            @endphp
                            <li class="px-5 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $item->produk->nama_produk ?? '-' }}</p>
                                        @if($dariKasir)
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300">Diinput kasir</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        #{{ $item->id_produksi }} · {{ $item->tanggal_produksi ? $item->tanggal_produksi->format('d/m/Y') : '-' }} · oleh {{ $pencatat }}
                                        @if($prodIsKustom)
                                            · Pesanan kustom
                                            @if($catatanBersih !== '')
                                                · "{{ $catatanBersih }}"
                                            @endif
                                        @else
                                            · {{ $item->jumlah_batch ?? 1 }} batch · Masuk etalase
                                            @if($catatanBersih !== '')
                                                · "{{ $catatanBersih }}"
                                            @endif
                                        @endif
                                    </p>
                                </div>

                                <div class="flex items-center gap-5 flex-shrink-0">
                                    <div class="text-right">
                                        <p class="font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                                            @if($prodIsKustom) +{{ $item->jumlah_matang }} unit @else +{{ $item->jumlah_matang }} pcs @endif
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Matang</p>
                                    </div>
                                    <form action="{{ route('dapur.destroy', $item->id_produksi) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan catatan ini? Stok bahan baku (dan stok etalase) akan dikembalikan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4" title="Batalkan input dan kembalikan stok bahan baku">Batal</button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="py-12 text-center text-sm text-gray-400">Belum ada produk matang yang dicatat.</li>
                        @endforelse
                    </ul>
                </x-panel>

            </div>
        </div>
    </x-page>

    <!-- Wadah notifikasi pesanan kustom baru -->
    <div id="kitchen-toast-container" class="fixed top-20 right-6 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none"></div>

    <script>
        function escapeHtmlDapur(str) {
            const div = document.createElement('div');
            div.textContent = str ?? '';
            return div.innerHTML;
        }

        // Bel dapur: dua nada sintetis lewat Web Audio API
        let kitchenAudioEnabled = localStorage.getItem('kitchen_audio_enabled') !== 'false';

        function updateAudioButtonUI() {
            const btn = document.getElementById('btn_toggle_audio');
            const text = document.getElementById('audio_text');
            if (!btn) return;
            text.textContent = kitchenAudioEnabled ? 'Bel dapur: aktif' : 'Bel dapur: bisu';
            btn.classList.toggle('opacity-60', !kitchenAudioEnabled);
        }

        function toggleKitchenAudio() {
            kitchenAudioEnabled = !kitchenAudioEnabled;
            localStorage.setItem('kitchen_audio_enabled', kitchenAudioEnabled);
            updateAudioButtonUI();
            if (kitchenAudioEnabled) playKitchenBell();
        }

        function testKitchenSound() { playKitchenBell(); }

        function playKitchenBell() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();

                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(659.25, ctx.currentTime);
                gain1.gain.setValueAtTime(0.2, ctx.currentTime);
                gain1.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
                osc1.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(ctx.currentTime);
                osc1.stop(ctx.currentTime + 0.5);

                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(880, ctx.currentTime + 0.16);
                gain2.gain.setValueAtTime(0.25, ctx.currentTime + 0.16);
                gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1.1);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start(ctx.currentTime + 0.16);
                osc2.stop(ctx.currentTime + 1.1);
            } catch (e) {
                console.warn('Audio not playable:', e);
            }
        }

        // Notifikasi pesanan kustom baru
        function showKitchenToast(order) {
            const container = document.getElementById('kitchen-toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto bg-white dark:bg-gray-800 rounded-xl p-4 shadow-2xl border border-indigo-600 transform transition-all duration-300 translate-y-2 opacity-0 flex items-start gap-3';

            let itemSummary = '';
            if (order.detail_transaksis && order.detail_transaksis.length > 0) {
                const customItems = order.detail_transaksis.filter(d => d.produk && d.produk.tipe_produksi === 'Kustom');
                const targetList = customItems.length > 0 ? customItems : order.detail_transaksis;
                itemSummary = targetList.map(d => `${d.qty_beli}× ${d.produk ? d.produk.nama_produk : 'Item'}`).join(', ');
            }

            const custName = order.nama_pelanggan || (order.pelanggan ? order.pelanggan.nama_pelanggan : 'Pelanggan umum');

            toast.innerHTML = `
                <div class="flex-1 min-w-0">
                    <p class="font-display font-extrabold text-gray-900 dark:text-gray-100">Pesanan kustom baru #${order.id_transaksi}</p>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 truncate">${escapeHtmlDapur(custName)}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2">${escapeHtmlDapur(itemSummary || 'Detail pesanan kustom')}</p>
                    ${order.catatan_pesanan ? `<p class="text-xs font-medium text-amber-700 dark:text-amber-300 mt-1 line-clamp-2">"${escapeHtmlDapur(order.catatan_pesanan)}"</p>` : ''}
                </div>
                <button type="button" class="text-gray-400 hover:text-gray-600 text-sm font-bold" onclick="this.parentElement.remove()" aria-label="Tutup">×</button>
            `;

            container.appendChild(toast);
            requestAnimationFrame(() => { toast.classList.remove('translate-y-2', 'opacity-0'); });

            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => toast.remove(), 400);
            }, 7000);
        }

        const BTN_SIAP = 'w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 text-sm transition-colors';

        function applyOrderStatusUI(orderId, newStatus) {
            const card = document.getElementById(`order-card-${orderId}`);
            if (!card) return;

            if (newStatus === 'Siap Disajikan' || newStatus === 'Selesai') {
                card.classList.add('opacity-40', 'scale-95');
                setTimeout(() => { card.remove(); updateOrderCountBadge(); }, 400);
            } else {
                const badge = card.querySelector('.order-status-badge');
                if (badge) {
                    badge.textContent = newStatus;
                    badge.className = 'order-status-badge text-sm font-semibold text-indigo-600 dark:text-indigo-400';
                }
                card.classList.remove('border-amber-400', 'dark:border-amber-600');
                card.classList.add('border-gray-200', 'dark:border-gray-700');
                const actions = card.querySelector('.border-t button');
                if (actions) {
                    actions.outerHTML = `<button type="button" onclick="updateKitchenOrderStatus(${orderId}, 'Siap Disajikan')" class="${BTN_SIAP}">Pesanan kustom siap</button>`;
                }
            }
        }

        // Ubah status pesanan kustom lewat AJAX
        async function updateKitchenOrderStatus(orderId, newStatus) {
            try {
                const res = await fetch(`{{ url('/dapur/pesanan') }}/${orderId}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ status_pesanan: newStatus })
                });

                if (res.ok) {
                    applyOrderStatusUI(orderId, newStatus);
                }
            } catch (err) {
                console.error('Failed to update status:', err);
            }
        }

        const EMPTY_HTML = `
            <div class="col-span-full py-14 text-center rounded-xl border border-dashed border-gray-300 dark:border-gray-700" id="empty_pesanan_masuk_msg">
                <h3 class="font-display text-lg font-extrabold text-gray-800 dark:text-gray-100">Belum ada pesanan kustom dari kasir</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">Pembelian roti reguler langsung diambil dari etalase. Jika ada orderan kue kustom di kasir, informasinya otomatis muncul di sini disertai bunyi bel.</p>
            </div>`;

        function updateOrderCountBadge() {
            const count = document.querySelectorAll('#container_pesanan_masuk .order-card').length;
            const badge = document.getElementById('badge_count_pesanan');
            if (badge) badge.textContent = count;
            const emptyMsg = document.getElementById('empty_pesanan_masuk_msg');
            if (count === 0 && !emptyMsg) {
                const container = document.getElementById('container_pesanan_masuk');
                if (container) container.innerHTML = EMPTY_HTML;
            }
        }

        // Sinkronisasi pesanan kustom baru (WebSocket Pusher utama + fallback AJAX polling 4 detik)
        let lastKnownOrderId = {{ $latestTransaksiId ?? 0 }};
        let pollTimer = null;

        function handleIncomingOrders(orders) {
            if (!Array.isArray(orders) || orders.length === 0) return;

            let adaBaru = false;
            orders.forEach(order => {
                const orderId = Number(order.id_transaksi || 0);
                if (orderId > lastKnownOrderId) {
                    lastKnownOrderId = orderId;
                }
                if (!document.getElementById(`order-card-${orderId}`)) {
                    adaBaru = true;
                    showKitchenToast(order);
                    appendOrderCard(order);
                }
            });

            if (adaBaru) {
                if (kitchenAudioEnabled) playKitchenBell();
                updateOrderCountBadge();
            }
        }

        async function pollKitchenOrders() {
            try {
                const res = await fetch(`{{ route('dapur.cek_pesanan') }}?last_id=${lastKnownOrderId}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();

                if (data.has_new && data.new_orders && data.new_orders.length > 0) {
                    if (Number(data.latest_id || 0) > lastKnownOrderId) {
                        lastKnownOrderId = Number(data.latest_id);
                    }
                    handleIncomingOrders(data.new_orders);
                }
            } catch (e) {
                console.warn('Kitchen poll error:', e);
            }
        }

        function setSyncIndicator(dotClass, labelText) {
            const dot = document.getElementById('ws_status_dot');
            const txt = document.getElementById('ws_status_text');
            if (dot) dot.className = `w-2 h-2 rounded-full ${dotClass}`;
            if (txt) txt.textContent = labelText;
        }

        function startFallbackPolling() {
            if (pollTimer) return;
            pollTimer = setInterval(pollKitchenOrders, 4000);
        }

        function stopFallbackPolling() {
            if (!pollTimer) return;
            clearInterval(pollTimer);
            pollTimer = null;
        }

        function appendOrderCard(order) {
            const container = document.getElementById('container_pesanan_masuk');
            if (!container) return;
            const emptyMsg = document.getElementById('empty_pesanan_masuk_msg');
            if (emptyMsg) emptyMsg.remove();

            if (document.getElementById(`order-card-${order.id_transaksi}`)) return;

            const card = document.createElement('div');
            card.className = 'order-card rounded-xl border border-amber-400 dark:border-amber-600 bg-white dark:bg-gray-800 p-5 transition-all';
            card.id = `order-card-${order.id_transaksi}`;
            card.setAttribute('data-id', order.id_transaksi);

            let itemsHtml = '';
            if (order.detail_transaksis) {
                order.detail_transaksis.forEach(d => {
                    const isKustom = d.produk && d.produk.tipe_produksi === 'Kustom';
                    const prodName = escapeHtmlDapur(d.produk ? d.produk.nama_produk : 'Produk');
                    itemsHtml += `
                        <li class="flex items-center justify-between py-2 gap-2">
                            <span class="min-w-0">
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">${d.qty_beli}×</span>
                                <span class="${isKustom ? 'font-semibold text-gray-900 dark:text-gray-100' : 'text-gray-600 dark:text-gray-400'}">${prodName}</span>
                            </span>
                            ${isKustom
                                ? '<span class="flex-shrink-0 px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300">Pesanan kustom</span>'
                                : '<span class="flex-shrink-0 text-xs text-gray-400 dark:text-gray-500">Dari etalase</span>'}
                        </li>`;
                });
            }

            const custName = escapeHtmlDapur(order.nama_pelanggan || (order.pelanggan ? order.pelanggan.nama_pelanggan : 'Pelanggan umum'));
            const custPhone = order.no_hp_pelanggan || (order.pelanggan ? order.pelanggan.no_hp : '');
            const noteHtml = order.catatan_pesanan
                ? `<div class="mt-2.5 rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 px-3.5 py-2.5">
                       <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Detail / permintaan kustom:</p>
                       <p class="text-sm font-medium text-amber-950 dark:text-amber-100 mt-0.5">${escapeHtmlDapur(order.catatan_pesanan)}</p>
                   </div>`
                : `<p class="mt-2 text-xs text-gray-400 dark:text-gray-500">Tanpa catatan tambahan dari kasir.</p>`;

            card.innerHTML = `
                <div class="flex items-start justify-between gap-3 pb-3 mb-3 border-b border-gray-200 dark:border-gray-700">
                    <div>
                        <p class="flex items-baseline gap-2">
                            <span class="font-display text-xl font-extrabold text-gray-900 dark:text-gray-50">#${order.id_transaksi}</span>
                            <span class="text-sm text-gray-500 dark:text-gray-400">${escapeHtmlDapur(order.jenis_pesanan)}</span>
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Baru saja masuk</p>
                    </div>
                    <span class="order-status-badge text-sm font-semibold text-amber-600 dark:text-amber-400">Menunggu Dapur</span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-semibold text-gray-900 dark:text-gray-100">${custName}</p>
                    ${custPhone ? `<span class="text-xs font-medium tabular-nums text-gray-500 dark:text-gray-400">WA: ${escapeHtmlDapur(custPhone)}</span>` : ''}
                </div>
                ${noteHtml}
                <ul class="my-4 divide-y divide-gray-200 dark:divide-gray-700 text-sm">${itemsHtml}</ul>
                <div class="flex items-center gap-2 pt-3.5 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="updateKitchenOrderStatus(${order.id_transaksi}, 'Sedang Disiapkan')" class="w-full rounded-full bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 hover:bg-indigo-600 dark:hover:bg-indigo-400 font-semibold py-2.5 text-sm transition-colors">Mulai kerjakan</button>
                </div>
            `;

            container.prepend(card);
        }

        function initKitchenWebSocket() {
            const pusherCfg = @json($pusherConfig ?? ['enabled' => false]);
            if (!pusherCfg.enabled || !pusherCfg.key) {
                setSyncIndicator('bg-emerald-500', 'Sinkron tiap 4 detik');
                startFallbackPolling();
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://js.pusher.com/8.4.0/pusher.min.js';
            script.async = true;
            script.onload = function () {
                if (typeof window.Pusher === 'undefined') {
                    setSyncIndicator('bg-emerald-500', 'Sinkron tiap 4 detik');
                    startFallbackPolling();
                    return;
                }

                const pusher = new window.Pusher(pusherCfg.key, {
                    cluster: pusherCfg.cluster || 'ap1',
                    forceTLS: true,
                    channelAuthorization: {
                        endpoint: '{{ route('dapur.pusher_auth') }}',
                        transport: 'ajax',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    }
                });

                pusher.connection.bind('connected', function () {
                    stopFallbackPolling();
                    setSyncIndicator('bg-emerald-500', 'WebSocket aktif');
                });

                pusher.connection.bind('connecting', function () {
                    setSyncIndicator('bg-amber-500', 'Menghubungkan WebSocket...');
                });

                pusher.connection.bind('unavailable', function () {
                    setSyncIndicator('bg-amber-500', 'Fallback sinkron 4 detik');
                    startFallbackPolling();
                });

                pusher.connection.bind('disconnected', function () {
                    setSyncIndicator('bg-amber-500', 'Fallback sinkron 4 detik');
                    startFallbackPolling();
                });

                const channel = pusher.subscribe(pusherCfg.channel);
                channel.bind('pesanan-kustom-baru', function (orderData) {
                    handleIncomingOrders([orderData]);
                });
                channel.bind('status-pesanan-diubah', function (data) {
                    if (data && data.id_transaksi && data.status_pesanan) {
                        applyOrderStatusUI(data.id_transaksi, data.status_pesanan);
                    }
                });
                channel.bind('pusher:subscription_error', function () {
                    setSyncIndicator('bg-amber-500', 'Fallback sinkron 4 detik');
                    startFallbackPolling();
                });
            };
            script.onerror = function () {
                setSyncIndicator('bg-emerald-500', 'Sinkron tiap 4 detik');
                startFallbackPolling();
            };
            document.head.appendChild(script);
        }

        initKitchenWebSocket();
        updateAudioButtonUI();

        // Kalkulator reaktif produk matang
        document.addEventListener('DOMContentLoaded', function () {
            const selectProduk = document.getElementById('select_produk');
            const panelBatch = document.getElementById('panel_batch');
            const panelKustom = document.getElementById('panel_kustom');
            const inputJumlahBatch = document.getElementById('input_jumlah_batch');
            const inputJumlahKustom = document.getElementById('input_jumlah_kustom');
            const badgeYield = document.getElementById('badge_yield_per_batch');
            const badgeTargetMatang = document.getElementById('badge_target_matang');
            const panelBahan = document.getElementById('panel_kebutuhan_bahan');
            const listBahan = document.getElementById('list_kebutuhan_bahan');
            const labelKebutuhanMode = document.getElementById('label_kebutuhan_mode');

            function updateUI() {
                const selected = selectProduk.options[selectProduk.selectedIndex];
                if (!selected || !selected.value) {
                    panelBatch.classList.remove('hidden');
                    panelKustom.classList.add('hidden');
                    panelBahan.classList.add('hidden');
                    badgeYield.textContent = '-';
                    badgeTargetMatang.textContent = '-';
                    return;
                }

                const tipe = selected.getAttribute('data-tipe') || 'Batch';
                const yieldPerBatch = parseInt(selected.getAttribute('data-yield') || '1', 10);
                const resepsRaw = selected.getAttribute('data-reseps');
                let reseps = [];
                try { reseps = resepsRaw ? JSON.parse(resepsRaw) : []; } catch (e) { reseps = []; }

                let multiplier = 1;

                if (tipe === 'Kustom') {
                    panelBatch.classList.add('hidden');
                    panelKustom.classList.remove('hidden');
                    inputJumlahBatch.removeAttribute('required');
                    inputJumlahKustom.setAttribute('required', 'required');

                    const qtyKustom = parseInt(inputJumlahKustom.value || '1', 10);
                    multiplier = Math.max(1, isNaN(qtyKustom) ? 1 : qtyKustom);
                    labelKebutuhanMode.textContent = `untuk ${multiplier} unit kue kustom`;
                } else {
                    panelBatch.classList.remove('hidden');
                    panelKustom.classList.add('hidden');
                    inputJumlahKustom.removeAttribute('required');
                    inputJumlahBatch.setAttribute('required', 'required');

                    const batchCount = parseInt(inputJumlahBatch.value || '1', 10);
                    const validBatch = Math.max(1, isNaN(batchCount) ? 1 : batchCount);
                    multiplier = validBatch;

                    const totalPcs = validBatch * yieldPerBatch;
                    badgeYield.textContent = `${yieldPerBatch} pcs / batch`;
                    badgeTargetMatang.textContent = `${totalPcs} pcs (${validBatch} batch)`;
                    labelKebutuhanMode.textContent = `untuk ${validBatch} batch = ${totalPcs} pcs`;
                }

                if (reseps.length > 0) {
                    panelBahan.classList.remove('hidden');
                    listBahan.innerHTML = '';
                    reseps.forEach(r => {
                        const bahan = r.bahan_baku;
                        const butuh = (parseFloat(r.takaran) * multiplier);
                        const butuhFormatted = Number.isInteger(butuh) ? butuh : butuh.toFixed(2);
                        const stokAda = bahan ? parseFloat(bahan.jumlah_stok) : 0;
                        const cukup = stokAda >= butuh;

                        const itemDiv = document.createElement('div');
                        itemDiv.className = 'flex items-center justify-between py-2';
                        itemDiv.innerHTML = `
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full ${cukup ? 'bg-emerald-500' : 'bg-red-500'}"></span>
                                <span class="text-gray-700 dark:text-gray-300">${bahan ? escapeHtmlDapur(bahan.nama_bahan) : 'Bahan'}</span>
                            </div>
                            <div class="text-right">
                                <span class="font-semibold tabular-nums ${cukup ? 'text-gray-800 dark:text-gray-200' : 'text-red-600 dark:text-red-400'}">${butuhFormatted} ${bahan ? escapeHtmlDapur(bahan.satuan) : ''}</span>
                                <span class="text-xs text-gray-400 ml-1">(ada ${stokAda})</span>
                            </div>
                        `;
                        listBahan.appendChild(itemDiv);
                    });
                } else {
                    panelBahan.classList.remove('hidden');
                    listBahan.innerHTML = `<p class="text-sm text-amber-600 dark:text-amber-400 py-2">Produk ini belum punya komposisi resep. Atur di menu Resep.</p>`;
                }
            }

            selectProduk.addEventListener('change', updateUI);
            inputJumlahBatch.addEventListener('input', updateUI);
            inputJumlahKustom.addEventListener('input', updateUI);
            updateUI();
        });
    </script>
</x-app-layout>
