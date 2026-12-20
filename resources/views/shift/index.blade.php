<x-app-layout>
    <x-page title="Shift dan kas" sub="Catat modal awal laci, pantau kas kasir, audit selisih, dan cetak struk tutup shift.">
        <x-slot name="actions">
            <x-btn variant="secondary" :href="route('kasir.index')">Ke mesin kasir</x-btn>
            @if($currentActiveShift)
                @php $rincianAktif = $currentActiveShift->rincianPembayaran(); @endphp
                <x-btn variant="danger" onclick="openModalTutupShift({{ $currentActiveShift->id_shift }}, {{ (float) $currentActiveShift->modal_awal }}, {{ (float) $rincianAktif['tunai'] }}, {{ (float) $rincianAktif['nontunai'] }}, {{ (float) $rincianAktif['transfer'] }}, {{ (float) $rincianAktif['qris'] }}, {{ (float) $currentActiveShift->kas_akhir_sistem }})">Tutup shift #{{ $currentActiveShift->id_shift }}</x-btn>
            @else
                <x-btn onclick="openModalBukaShift()">Buka shift baru</x-btn>
            @endif
        </x-slot>

        @if(!empty($rekapTutupShift))
            @php $rincianRekapBanner = $rekapTutupShift->rincianPembayaran(); @endphp
            <div class="rounded-lg border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
                <div>
                    <p class="font-semibold text-emerald-900 dark:text-emerald-200">Rekap akhir shift #{{ $rekapTutupShift->id_shift }}</p>
                    <p class="text-emerald-800/90 dark:text-emerald-300/90 tabular-nums mt-0.5">
                        Penjualan tunai: <strong class="font-semibold">Rp {{ number_format($rincianRekapBanner['tunai'], 0, ',', '.') }}</strong>
                        <span class="mx-1.5 opacity-60">·</span>
                        Penjualan non-tunai: <strong class="font-semibold">Rp {{ number_format($rincianRekapBanner['nontunai'], 0, ',', '.') }}</strong>
                        <span class="text-xs opacity-90">(Transfer Rp {{ number_format($rincianRekapBanner['transfer'], 0, ',', '.') }} · QRIS Rp {{ number_format($rincianRekapBanner['qris'], 0, ',', '.') }})</span>
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <x-btn variant="secondary" size="sm" onclick="openModalRekapTutupShift()">Lihat rincian</x-btn>
                    <x-btn size="sm" :href="route('shift.cetak', $rekapTutupShift->id_shift)" target="_blank">Cetak struk rekap</x-btn>
                </div>
            </div>
        @endif

        <x-stats>
            <x-stat label="Shift Anda sekarang"
                    :value="$currentActiveShift ? 'Aktif #' . $currentActiveShift->id_shift : 'Belum buka'"
                    :sub="$currentActiveShift ? 'Buka sejak ' . $currentActiveShift->waktu_buka->format('H:i') : 'Klik tombol untuk mulai'"
                    :tone="$currentActiveShift ? 'good' : null" />
            <x-stat label="Penjualan tunai" :value="'Rp ' . number_format($totalKasHariIni, 0, ',', '.')" sub="Akumulasi tunai hari ini" />
            <x-stat label="Penjualan non-tunai" :value="'Rp ' . number_format($totalNonTunaiHariIni, 0, ',', '.')" :sub="'Transfer Rp ' . number_format($totalTransferHariIni, 0, ',', '.') . ' · QRIS Rp ' . number_format($totalQrisHariIni, 0, ',', '.')" />
            <x-stat label="Selisih kas" :value="($totalSelisihHariIni >= 0 ? '+Rp ' : '-Rp ') . number_format(abs($totalSelisihHariIni), 0, ',', '.')" sub="Total selisih laci tutup" :tone="$totalSelisihHariIni < 0 ? 'bad' : null" />
        </x-stats>

        <x-panel flush title="Riwayat shift" :sub="$shifts->total() . ' sesi tercatat'">
            <x-slot name="actions">
                <form method="GET" action="{{ route('shift.index') }}" class="flex items-center gap-2">
                    <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="inp !w-auto !py-1.5">
                    <x-btn type="submit" size="sm" variant="secondary">Filter</x-btn>
                    @if(request('tanggal'))<x-btn variant="link" :href="route('shift.index')">Reset</x-btn>@endif
                </form>
            </x-slot>

            <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th>Kasir</th>
                            <th>Buka dan tutup</th>
                            <th class="r">Modal awal</th>
                            <th class="r">Penjualan tunai</th>
                            <th class="r">Penjualan non-tunai</th>
                            <th class="r">Kas sistem</th>
                            <th class="r">Kas fisik</th>
                            <th class="r">Selisih</th>
                            <th>Status</th>
                            <th class="r">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $s)
                            @php $rincianRow = $s->rincianPembayaran(); @endphp
                            <tr>
                                <td class="num font-mono font-semibold">#{{ str_pad($s->id_shift, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $s->user->name ?? 'Kasir' }}</p>
                                    <p class="text-xs text-gray-500">{{ $s->user->role_label ?? 'Staf' }}</p>
                                </td>
                                <td class="num text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    <p>{{ $s->waktu_buka->format('d/m/y H:i') }}</p>
                                    <p class="text-gray-400">{{ $s->waktu_tutup ? $s->waktu_tutup->format('d/m/y H:i') : 'sedang berjalan' }}</p>
                                </td>
                                <td class="r num">Rp {{ number_format($s->modal_awal, 0, ',', '.') }}</td>
                                <td class="r num font-semibold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($rincianRow['tunai'], 0, ',', '.') }}</td>
                                <td class="r num">
                                    <p class="font-semibold text-indigo-600 dark:text-indigo-400">Rp {{ number_format($rincianRow['nontunai'], 0, ',', '.') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">Transfer Rp {{ number_format($rincianRow['transfer'], 0, ',', '.') }} · QRIS Rp {{ number_format($rincianRow['qris'], 0, ',', '.') }}</p>
                                </td>
                                <td class="r num">Rp {{ number_format($s->kas_akhir_sistem, 0, ',', '.') }}</td>
                                <td class="r num">{{ is_null($s->kas_akhir_fisik) ? '-' : 'Rp ' . number_format($s->kas_akhir_fisik, 0, ',', '.') }}</td>
                                <td class="r num font-semibold">
                                    @if(is_null($s->selisih))
                                        <span class="text-gray-400 font-normal">-</span>
                                    @elseif($s->selisih == 0)
                                        <span class="text-emerald-600 dark:text-emerald-400">Pas</span>
                                    @elseif($s->selisih > 0)
                                        <span class="text-amber-600 dark:text-amber-400">+Rp {{ number_format($s->selisih, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-red-600 dark:text-red-400">-Rp {{ number_format(abs($s->selisih), 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($s->status === 'Open')
                                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">Terbuka</span>
                                    @else
                                        <span class="text-gray-500">Ditutup</span>
                                    @endif
                                </td>
                                <td class="r whitespace-nowrap">
                                    @if($s->status === 'Open')
                                        @if($s->id_user === Auth::id() || Auth::user()->isOwner())
                                            <button type="button" onclick="openModalTutupShift({{ $s->id_shift }}, {{ (float) $s->modal_awal }}, {{ (float) $rincianRow['tunai'] }}, {{ (float) $rincianRow['nontunai'] }}, {{ (float) $rincianRow['transfer'] }}, {{ (float) $rincianRow['qris'] }}, {{ (float) $s->kas_akhir_sistem }})" class="text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4">Tutup</button>
                                        @endif
                                    @else
                                        <a href="{{ route('shift.cetak', $s->id_shift) }}" target="_blank" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">Cetak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-14 text-center">
                                    <p class="font-semibold text-gray-700 dark:text-gray-200">Belum ada catatan shift kasir</p>
                                    <p class="text-sm text-gray-400">Buka shift baru untuk mencatat modal awal laci.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($shifts->hasPages())
                <div class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700">{{ $shifts->links() }}</div>
            @endif
        </x-panel>
    </x-page>

    <!-- Modal buka shift -->
    <div id="modalBukaShift" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="titleBukaShift">
        <div class="fixed inset-0 bg-black/50" onclick="closeModalBukaShift()"></div>
        <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-md max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                <form method="POST" action="{{ route('shift.buka') }}" class="flex flex-col min-h-0 overflow-hidden">
                    @csrf
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-4 sm:px-6 sm:pt-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleBukaShift" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Buka shift kasir</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Siapkan uang tunai kembalian awal di laci.</p>
                            </div>
                            <button type="button" onclick="closeModalBukaShift()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="fld">
                            <label for="modal_awal_input">Modal awal (uang kembalian)</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">Rp</span>
                                <input type="number" name="modal_awal" id="modal_awal_input" min="0" step="500" value="100000" required class="inp !pl-10 text-base sm:text-lg font-bold tabular-nums">
                            </div>
                            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                <span class="text-xs text-gray-400">Pilihan cepat:</span>
                                @foreach([50000 => '50 rb', 100000 => '100 rb', 200000 => '200 rb', 500000 => '500 rb'] as $nominal => $lbl)
                                    <button type="button" onclick="setModalAwal({{ $nominal }})" class="text-xs font-semibold px-2.5 py-1 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-gray-900 dark:hover:border-gray-300">{{ $lbl }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="fld">
                            <label for="catatan_buka">Catatan (opsional)</label>
                            <input type="text" name="catatan" id="catatan_buka" placeholder="Misal: pecahan 5.000 (10 lembar), 10.000 (5 lembar)" class="inp">
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalBukaShift()">Batal</x-btn>
                        <x-btn type="submit">Buka shift</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal tutup shift -->
    <div id="modalTutupShift" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="titleTutupShift">
        <div class="fixed inset-0 bg-black/50" onclick="closeModalTutupShift()"></div>
        <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-lg max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                <form id="formTutupShift" method="POST" action="" class="flex flex-col min-h-0 overflow-hidden">
                    @csrf
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-3.5 sm:px-6 sm:pt-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleTutupShift" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Tutup shift kasir</h2>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">Rekap uang tunai laci dan bandingkan dengan catatan sistem.</p>
                            </div>
                            <button type="button" onclick="closeModalTutupShift()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm divide-y divide-gray-200 dark:divide-gray-700">
                            <div class="grid grid-cols-2 divide-x divide-gray-200 dark:divide-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
                                <div class="px-3.5 py-2 flex flex-col justify-between">
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Total penjualan tunai (cash)</p>
                                        <p class="font-display text-base font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400 mt-0.5" id="tutupPenjualanTunai">Rp 0</p>
                                    </div>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Masuk laci kas</p>
                                </div>
                                <div class="px-3.5 py-2">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Penjualan non-tunai (QRIS / TF)</p>
                                    <p class="font-display text-base font-extrabold tabular-nums text-indigo-600 dark:text-indigo-400 mt-0.5" id="tutupPenjualanNonTunai">Rp 0</p>
                                    <div class="mt-1 pt-1 border-t border-gray-200/80 dark:border-gray-700/80 space-y-0.5 text-xs tabular-nums">
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>Transfer</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200" id="tutupPenjualanTransfer">Rp 0</span>
                                        </div>
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>QRIS</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200" id="tutupPenjualanQris">Rp 0</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Total penjualan shift</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" id="tutupTotalOmset">Rp 0</span>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Modal awal laci</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" id="tutupModalAwal">Rp 0</span>
                            </div>
                            <div class="flex justify-between items-baseline px-3.5 py-2">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">Uang tunai seharusnya di laci</span>
                                <span class="font-display text-base sm:text-lg font-extrabold tabular-nums text-gray-900 dark:text-gray-50" id="tutupKasSistem">Rp 0</span>
                            </div>
                        </div>

                        <div class="fld">
                            <label for="kas_akhir_fisik_input">Uang fisik di laci</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">Rp</span>
                                <input type="number" name="kas_akhir_fisik" id="kas_akhir_fisik_input" min="0" step="500" oninput="hitungSelisihLive()" required placeholder="Hitung semua lembaran dan koin di laci saat ini" class="inp !pl-10 text-base font-bold tabular-nums">
                            </div>
                        </div>

                        <div id="boxSelisih" class="px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 text-sm flex items-center justify-between font-semibold text-gray-500 dark:text-gray-400">
                            <span>Status selisih kas</span>
                            <span id="textSelisih">Masukkan nominal kas fisik</span>
                        </div>

                        <div class="fld">
                            <label for="catatan_tutup">Catatan penutupan (opsional)</label>
                            <input type="text" name="catatan" id="catatan_tutup" placeholder="Keterangan jika ada selisih kas atau hal khusus" class="inp">
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalTutupShift()">Batal</x-btn>
                        <x-btn type="submit" variant="accent">Tutup shift dan rekap kas</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(!empty($rekapTutupShift))
        @php
            $rincianModalRekap = $rekapTutupShift->rincianPembayaran();
            $totalOmsetRekap = $rincianModalRekap['omset'];
            $selisihRekap = (float) ($rekapTutupShift->selisih ?? 0);
        @endphp
        <!-- Modal ringkasan akhir shift setelah ditutup -->
        <div id="modalRekapTutupShift" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="titleRekapTutupShift">
            <div class="fixed inset-0 bg-black/50" onclick="closeModalRekapTutupShift()"></div>
            <div class="relative flex h-full w-full items-center justify-center p-4 pointer-events-none">
                <div class="pointer-events-auto w-full max-w-md max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl">
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-5 pt-4 pb-4 sm:px-6 sm:pt-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titleRekapTutupShift" class="font-display text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-50">Shift #{{ $rekapTutupShift->id_shift }} selesai ditutup</h2>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                    {{ $rekapTutupShift->user->name ?? 'Kasir' }} · {{ $rekapTutupShift->waktu_buka->format('H:i') }} – {{ optional($rekapTutupShift->waktu_tutup)->format('H:i') ?? '-' }}
                                </p>
                            </div>
                            <button type="button" onclick="closeModalRekapTutupShift()" aria-label="Tutup" class="rounded-lg p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm divide-y divide-gray-200 dark:divide-gray-700">
                            <div class="grid grid-cols-2 divide-x divide-gray-200 dark:divide-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
                                <div class="px-3.5 py-2.5 flex flex-col justify-between">
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Total penjualan tunai (cash)</p>
                                        <p class="font-display text-base sm:text-lg font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400 mt-0.5">Rp {{ number_format($rincianModalRekap['tunai'], 0, ',', '.') }}</p>
                                    </div>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Masuk laci kas</p>
                                </div>
                                <div class="px-3.5 py-2.5">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Penjualan non-tunai (QRIS / TF)</p>
                                    <p class="font-display text-base sm:text-lg font-extrabold tabular-nums text-indigo-600 dark:text-indigo-400 mt-0.5">Rp {{ number_format($rincianModalRekap['nontunai'], 0, ',', '.') }}</p>
                                    <div class="mt-1 pt-1 border-t border-gray-200/80 dark:border-gray-700/80 space-y-0.5 text-xs tabular-nums">
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>Transfer</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200">Rp {{ number_format($rincianModalRekap['transfer'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                                            <span>QRIS</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-200">Rp {{ number_format($rincianModalRekap['qris'], 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-between px-3.5 py-2">
                                <span class="text-gray-500 dark:text-gray-400">Total penjualan shift ({{ $rekapTutupShift->total_transaksi }} transaksi)</span>
                                <span class="font-bold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($totalOmsetRekap, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Modal awal laci</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($rekapTutupShift->modal_awal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Uang tunai seharusnya di laci</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($rekapTutupShift->kas_akhir_sistem, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between px-3.5 py-1.5">
                                <span class="text-gray-500 dark:text-gray-400">Uang fisik dihitung</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">Rp {{ number_format($rekapTutupShift->kas_akhir_fisik ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-baseline px-3.5 py-2">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">Selisih kas</span>
                                @if($selisihRekap == 0)
                                    <span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">Sesuai (Rp 0)</span>
                                @elseif($selisihRekap > 0)
                                    <span class="font-bold tabular-nums text-amber-600 dark:text-amber-400">Surplus +Rp {{ number_format($selisihRekap, 0, ',', '.') }}</span>
                                @else
                                    <span class="font-bold tabular-nums text-red-600 dark:text-red-400">Minus -Rp {{ number_format(abs($selisihRekap), 0, ',', '.') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex-none flex items-center justify-end gap-3 px-5 sm:px-6 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800">
                        <x-btn variant="secondary" onclick="closeModalRekapTutupShift()">Selesai</x-btn>
                        <x-btn :href="route('shift.cetak', $rekapTutupShift->id_shift)" target="_blank">Cetak struk rekap</x-btn>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        let currentTargetKasSistem = 0;

        function openModalBukaShift() {
            document.getElementById('modalBukaShift')?.classList.remove('hidden');
            const input = document.getElementById('modal_awal_input');
            if (input) setTimeout(() => { input.focus(); input.select(); }, 30);
        }
        function closeModalBukaShift() { document.getElementById('modalBukaShift')?.classList.add('hidden'); }
        function setModalAwal(val) { document.getElementById('modal_awal_input').value = val; }

        function openModalTutupShift(shiftId, modalAwal, penjualanTunai, penjualanNonTunai, penjualanTransfer, penjualanQris, kasSistem) {
            currentTargetKasSistem = kasSistem;
            const totalOmset = Number(penjualanTunai || 0) + Number(penjualanNonTunai || 0);
            document.getElementById('titleTutupShift').innerText = `Tutup shift kasir #${shiftId}`;
            document.getElementById('tutupModalAwal').innerText = `Rp ${Number(modalAwal).toLocaleString('id-ID')}`;
            document.getElementById('tutupPenjualanTunai').innerText = `Rp ${Number(penjualanTunai).toLocaleString('id-ID')}`;
            const nonTunaiEl = document.getElementById('tutupPenjualanNonTunai');
            if (nonTunaiEl) nonTunaiEl.innerText = `Rp ${Number(penjualanNonTunai || 0).toLocaleString('id-ID')}`;
            const transferEl = document.getElementById('tutupPenjualanTransfer');
            if (transferEl) transferEl.innerText = `Rp ${Number(penjualanTransfer || 0).toLocaleString('id-ID')}`;
            const qrisEl = document.getElementById('tutupPenjualanQris');
            if (qrisEl) qrisEl.innerText = `Rp ${Number(penjualanQris || 0).toLocaleString('id-ID')}`;
            const omsetEl = document.getElementById('tutupTotalOmset');
            if (omsetEl) omsetEl.innerText = `Rp ${totalOmset.toLocaleString('id-ID')}`;
            document.getElementById('tutupKasSistem').innerText = `Rp ${Number(kasSistem).toLocaleString('id-ID')}`;
            document.getElementById('formTutupShift').action = `/shift/${shiftId}/tutup`;
            const input = document.getElementById('kas_akhir_fisik_input');
            input.value = '';
            hitungSelisihLive();
            document.getElementById('modalTutupShift').classList.remove('hidden');
            setTimeout(() => input.focus(), 30);
        }

        function closeModalTutupShift() { document.getElementById('modalTutupShift')?.classList.add('hidden'); }

        function openModalRekapTutupShift() { document.getElementById('modalRekapTutupShift')?.classList.remove('hidden'); }
        function closeModalRekapTutupShift() { document.getElementById('modalRekapTutupShift')?.classList.add('hidden'); }

        function hitungSelisihLive() {
            const inputVal = document.getElementById('kas_akhir_fisik_input').value;
            const box = document.getElementById('boxSelisih');
            const text = document.getElementById('textSelisih');
            const base = 'px-3.5 py-2.5 rounded-lg border text-sm flex items-center justify-between font-semibold ';

            if (inputVal === '' || isNaN(inputVal)) {
                box.className = base + 'border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400';
                text.innerText = 'Masukkan nominal kas fisik';
                return;
            }

            const selisih = parseFloat(inputVal) - currentTargetKasSistem;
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

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModalBukaShift();
                closeModalTutupShift();
                closeModalRekapTutupShift();
            }
        });
    </script>
</x-app-layout>
