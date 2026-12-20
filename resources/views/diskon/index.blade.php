<x-app-layout>
    <div x-data="{
        modalTambahPromo: false,
        tambahTipePeriode: 'tanggal',
        modalUbahPromo: false,
        editPromo: { id_promo: '', id_produk: '', nama_promo: '', persentase: '', tipe_periode: 'tanggal', tgl_mulai: '', tgl_akhir: '' }
    }">
        <x-page title="Promo dan diskon" sub="Atur opsi potongan harga untuk semua produk atau menu tertentu beserta masa berlakunya.">
            <x-slot name="actions">
                <x-btn variant="secondary" :href="route('kasir.index')">Buka kasir</x-btn>
                <x-btn @click="tambahTipePeriode = 'tanggal'; modalTambahPromo = true">Tambah promo</x-btn>
            </x-slot>

            <x-panel flush>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Promo</th>
                                <th class="hidden sm:table-cell">Cakupan produk</th>
                                <th class="r">Diskon</th>
                                <th class="hidden md:table-cell">Masa berlaku</th>
                                <th>Status</th>
                                <th class="r">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($promos as $promo)
                                @php
                                    $today = \Carbon\Carbon::now()->format('Y-m-d');
                                    $isSemua = $promo->isSemuaProduk();
                                    $isSelamanya = $promo->isSelamanya();
                                    $mulaiYmd = $promo->tgl_mulai ? \Carbon\Carbon::parse($promo->tgl_mulai)->format('Y-m-d') : $today;
                                    $akhirYmd = $promo->tgl_akhir ? \Carbon\Carbon::parse($promo->tgl_akhir)->format('Y-m-d') : \Carbon\Carbon::now()->addDays(7)->format('Y-m-d');
                                    $is_active = $isSelamanya || ($mulaiYmd <= $today && $akhirYmd >= $today);
                                    $is_upcoming = !$isSelamanya && $mulaiYmd > $today;
                                    $hargaAwal = (!$isSemua && $promo->produk) ? (float) $promo->produk->harga_dasar : 0;
                                    $hargaPromo = max(0, $hargaAwal - round($hargaAwal * ((float) $promo->persentase / 100)));
                                    $pctLabel = (float) $promo->persentase == (int) $promo->persentase
                                        ? (int) $promo->persentase
                                        : rtrim(rtrim(number_format((float) $promo->persentase, 2, ',', '.'), '0'), ',');
                                    $periodeText = $isSelamanya
                                        ? 'Selamanya'
                                        : (\Carbon\Carbon::parse($mulaiYmd)->format('d/m/Y') . ' – ' . \Carbon\Carbon::parse($akhirYmd)->format('d/m/Y'));
                                    $promoPayload = [
                                        'id_promo' => $promo->id_promo,
                                        'id_produk' => $isSemua ? 'semua' : (string) $promo->id_produk,
                                        'nama_promo' => $promo->nama_promo,
                                        'persentase' => $promo->persentase,
                                        'tipe_periode' => $isSelamanya ? 'selamanya' : 'tanggal',
                                        'tgl_mulai' => $mulaiYmd,
                                        'tgl_akhir' => $akhirYmd,
                                    ];
                                @endphp
                                <tr>
                                    <td>
                                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $promo->nama_promo }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 sm:hidden mt-0.5">
                                            {{ $isSemua ? 'Semua produk' : ($promo->produk->nama_produk ?? '-') }} · {{ $periodeText }}
                                        </p>
                                    </td>
                                    <td class="hidden sm:table-cell text-gray-600 dark:text-gray-300">
                                        @if($isSemua)
                                            <p class="font-semibold text-indigo-600 dark:text-indigo-400">Semua produk</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Berlaku untuk seluruh menu</p>
                                        @elseif($promo->produk)
                                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $promo->produk->nama_produk }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                                <span class="line-through mr-1">Rp {{ number_format($hargaAwal, 0, ',', '.') }}</span>
                                                <span class="font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($hargaPromo, 0, ',', '.') }}</span>
                                            </p>
                                        @else
                                            <span>-</span>
                                        @endif
                                    </td>
                                    <td class="r num font-semibold text-emerald-600 dark:text-emerald-400">-{{ $pctLabel }}%</td>
                                    <td class="hidden md:table-cell num text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        @if($isSelamanya)
                                            <span class="font-medium text-gray-900 dark:text-gray-100">Selamanya</span>
                                        @else
                                            {{ $periodeText }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($is_active)
                                            <span class="font-semibold text-emerald-600 dark:text-emerald-400">Aktif</span>
                                        @elseif($is_upcoming)
                                            <span class="font-semibold text-amber-600 dark:text-amber-400">Mendatang</span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">Berakhir</span>
                                        @endif
                                    </td>
                                    <td class="r">
                                        <div class="inline-flex items-center gap-3 sm:gap-4">
                                            <button type="button" @click="editPromo = @js($promoPayload); modalUbahPromo = true" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">Ubah</button>
                                            <form action="{{ route('diskon.destroy', $promo->id_promo) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4" onclick="return confirm('Hapus promo ini?')">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-14 text-center text-gray-400 dark:text-gray-500">Belum ada promo terdaftar. Klik tombol Tambah promo di kanan atas untuk membuat opsi diskon kasir.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </x-page>

        <x-dialog show="modalTambahPromo" title="Tambah promo">
            <form action="{{ route('diskon.store') }}" method="POST" class="space-y-5">
                @csrf
                <div class="fld">
                    <label for="tambah_nama_promo">Nama promo</label>
                    <input type="text" id="tambah_nama_promo" name="nama_promo" required placeholder="Contoh: Diskon pelanggan tetap" class="inp">
                </div>
                <div class="fld">
                    <label for="tambah_id_produk">Cakupan produk</label>
                    <select id="tambah_id_produk" name="id_produk" required class="inp">
                        <option value="semua">Semua produk (seluruh menu)</option>
                        @foreach($produks as $produk)
                            <option value="{{ $produk->id_produk }}">{{ $produk->nama_produk }} (Rp {{ number_format($produk->harga_dasar, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="fld">
                    <label for="tambah_persentase">Besar diskon (%)</label>
                    <input type="number" id="tambah_persentase" step="0.01" min="0.01" max="100" name="persentase" required placeholder="Contoh: 10" class="inp tabular-nums">
                </div>
                <div class="fld">
                    <span class="lbl">Masa berlaku</span>
                    <input type="hidden" name="tipe_periode" :value="tambahTipePeriode">
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900">
                        <button type="button" @click="tambahTipePeriode = 'tanggal'"
                                :class="tambahTipePeriode === 'tanggal' ? 'bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 font-semibold' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100 font-medium'"
                                class="py-1.5 px-3 rounded-md text-sm transition-colors">
                            Rentang tanggal
                        </button>
                        <button type="button" @click="tambahTipePeriode = 'selamanya'"
                                :class="tambahTipePeriode === 'selamanya' ? 'bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 font-semibold' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100 font-medium'"
                                class="py-1.5 px-3 rounded-md text-sm transition-colors">
                            Selamanya
                        </button>
                    </div>
                </div>
                <div x-show="tambahTipePeriode === 'tanggal'" class="grid grid-cols-2 gap-4">
                    <div class="fld">
                        <label for="tambah_tgl_mulai">Mulai</label>
                        <input type="date" id="tambah_tgl_mulai" name="tgl_mulai" value="{{ now()->format('Y-m-d') }}" :required="tambahTipePeriode === 'tanggal'" class="inp">
                    </div>
                    <div class="fld">
                        <label for="tambah_tgl_akhir">Berakhir</label>
                        <input type="date" id="tambah_tgl_akhir" name="tgl_akhir" value="{{ now()->addDays(7)->format('Y-m-d') }}" :required="tambahTipePeriode === 'tanggal'" class="inp">
                    </div>
                </div>
                <p x-show="tambahTipePeriode === 'selamanya'" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                    Promo ini akan selalu aktif dan tersedia di Kasir tanpa batas tanggal berakhir sampai diubah atau dihapus.
                </p>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-btn variant="secondary" @click="modalTambahPromo = false">Batal</x-btn>
                    <x-btn type="submit">Simpan promo</x-btn>
                </div>
            </form>
        </x-dialog>

        <x-dialog show="modalUbahPromo" title="Ubah promo">
            <form :action="'{{ url('diskon') }}/' + editPromo.id_promo" method="POST" class="space-y-5">
                @csrf
                @method('PUT')
                <div class="fld">
                    <label for="ubah_nama_promo">Nama promo</label>
                    <input type="text" id="ubah_nama_promo" name="nama_promo" x-model="editPromo.nama_promo" required class="inp">
                </div>
                <div class="fld">
                    <label for="ubah_id_produk">Cakupan produk</label>
                    <select id="ubah_id_produk" name="id_produk" x-model="editPromo.id_produk" required class="inp">
                        <option value="semua">Semua produk (seluruh menu)</option>
                        @foreach($produks as $produk)
                            <option value="{{ $produk->id_produk }}">{{ $produk->nama_produk }} (Rp {{ number_format($produk->harga_dasar, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="fld">
                    <label for="ubah_persentase">Besar diskon (%)</label>
                    <input type="number" id="ubah_persentase" step="0.01" min="0.01" max="100" name="persentase" x-model="editPromo.persentase" required class="inp tabular-nums">
                </div>
                <div class="fld">
                    <span class="lbl">Masa berlaku</span>
                    <input type="hidden" name="tipe_periode" :value="editPromo.tipe_periode">
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900">
                        <button type="button" @click="editPromo.tipe_periode = 'tanggal'"
                                :class="editPromo.tipe_periode === 'tanggal' ? 'bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 font-semibold' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100 font-medium'"
                                class="py-1.5 px-3 rounded-md text-sm transition-colors">
                            Rentang tanggal
                        </button>
                        <button type="button" @click="editPromo.tipe_periode = 'selamanya'"
                                :class="editPromo.tipe_periode === 'selamanya' ? 'bg-gray-900 dark:bg-gray-100 text-gray-50 dark:text-gray-900 font-semibold' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100 font-medium'"
                                class="py-1.5 px-3 rounded-md text-sm transition-colors">
                            Selamanya
                        </button>
                    </div>
                </div>
                <div x-show="editPromo.tipe_periode === 'tanggal'" class="grid grid-cols-2 gap-4">
                    <div class="fld">
                        <label for="ubah_tgl_mulai">Mulai</label>
                        <input type="date" id="ubah_tgl_mulai" name="tgl_mulai" x-model="editPromo.tgl_mulai" :required="editPromo.tipe_periode === 'tanggal'" class="inp">
                    </div>
                    <div class="fld">
                        <label for="ubah_tgl_akhir">Berakhir</label>
                        <input type="date" id="ubah_tgl_akhir" name="tgl_akhir" x-model="editPromo.tgl_akhir" :required="editPromo.tipe_periode === 'tanggal'" class="inp">
                    </div>
                </div>
                <p x-show="editPromo.tipe_periode === 'selamanya'" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                    Promo ini akan selalu aktif dan tersedia di Kasir tanpa batas tanggal berakhir sampai diubah atau dihapus.
                </p>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-btn variant="secondary" @click="modalUbahPromo = false">Batal</x-btn>
                    <x-btn type="submit">Simpan perubahan</x-btn>
                </div>
            </form>
        </x-dialog>
    </div>
</x-app-layout>
