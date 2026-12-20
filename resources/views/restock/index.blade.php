<x-app-layout>
    <div x-data="restockNotaModal()">
        <x-page title="Restock" sub="Riwayat pembelian dan penambahan stok bahan baku.">
            <x-slot name="actions">
                <x-btn @click="showRestock = true">Catat restock</x-btn>
            </x-slot>

            <x-panel flush>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Bahan baku</th>
                                <th class="r">Jumlah</th>
                                <th class="r">Harga beli</th>
                                <th>Supplier / Nota</th>
                                <th>Dicatat oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($restocks as $index => $restock)
                                <tr>
                                    <td class="num text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ \Carbon\Carbon::parse($restock->tanggal_waktu)->format('d M Y, H:i') }}</td>
                                    <td class="font-semibold text-gray-900 dark:text-gray-100">{{ $restock->bahanBaku->nama_bahan ?? '-' }}</td>
                                    <td class="r num font-semibold text-emerald-600 dark:text-emerald-400">+{{ $restock->jumlah_tambah }} <span class="font-normal text-gray-400 dark:text-gray-500">{{ $restock->bahanBaku->satuan ?? '' }}</span></td>
                                    <td class="r num">{{ $restock->harga_beli ? 'Rp ' . number_format($restock->harga_beli, 0, ',', '.') : '-' }}</td>
                                    <td class="text-gray-600 dark:text-gray-300">{{ $restock->supplier ?: '-' }}</td>
                                    <td class="text-gray-600 dark:text-gray-300">{{ $restock->user->name ?? 'Sistem' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-14 text-center text-gray-400 dark:text-gray-500">Belum ada riwayat restock bahan baku.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </x-page>

        <x-dialog show="showRestock" title="Catat nota restock bahan baku" wide>
            <form action="{{ route('restock.store') }}" method="POST" class="space-y-5">
                @csrf
                <div class="fld">
                    <label for="supplier_nota">Supplier / Keterangan nota (opsional)</label>
                    <input type="text" name="supplier" id="supplier_nota" x-model="supplier" class="inp" placeholder="Contoh: Toko Maju · Nota #INV-01">
                    <p class="hint">Satu nota dapat memuat beberapa item bahan baku sekaligus.</p>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Daftar item bahan baku (<span x-text="items.length"></span> item)</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tambahkan semua bahan baku yang dibeli pada nota ini.</p>
                        </div>
                        <x-btn type="button" size="sm" variant="secondary" @click="tambahBaris()">+ Tambah item</x-btn>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, idx) in items" :key="item.uid">
                            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3.5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Item #<span x-text="idx + 1"></span></span>
                                    <button type="button" @click="hapusBaris(idx)" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4">
                                        <span x-text="items.length > 1 ? 'Hapus item' : 'Reset'"></span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="fld sm:col-span-6">
                                        <div class="flex items-center justify-between gap-2">
                                            <label>Bahan baku</label>
                                            <button type="button"
                                                    @click="item.id_bahan = (item.id_bahan === '__baru__' ? '' : '__baru__')"
                                                    class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">
                                                <span x-text="item.id_bahan === '__baru__' ? 'Pilih dari daftar' : '+ Bahan baru'"></span>
                                            </button>
                                        </div>
                                        <select :name="'items[' + idx + '][id_bahan]'" x-model="item.id_bahan" class="inp" required>
                                            <option value="">Pilih bahan baku</option>
                                            @foreach($bahanBakus as $bahan)
                                                <option value="{{ $bahan->id_bahan }}">{{ $bahan->nama_bahan }} (stok {{ $bahan->jumlah_stok }} {{ $bahan->satuan }})</option>
                                            @endforeach
                                            <option value="__baru__">+ Tambah bahan baku baru (belum pernah ada)</option>
                                        </select>
                                    </div>
                                    <div class="fld sm:col-span-3">
                                        <label>Jumlah masuk <span x-show="satuanBahan(item)" class="text-gray-400 dark:text-gray-500 font-normal" x-text="'(' + satuanBahan(item) + ')'"></span></label>
                                        <input type="number" step="0.01" min="0.01" :name="'items[' + idx + '][jumlah_tambah]'" x-model="item.jumlah_tambah" class="inp" placeholder="0" required>
                                    </div>
                                    <div class="fld sm:col-span-3">
                                        <label>Total harga beli (Rp)</label>
                                        <input type="number" step="1" min="0" :name="'items[' + idx + '][harga_beli]'" x-model="item.harga_beli" class="inp" placeholder="50000">
                                    </div>
                                </div>

                                <div x-show="item.id_bahan === '__baru__'" x-cloak class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                    <div class="fld sm:col-span-8">
                                        <label>Nama bahan baku baru</label>
                                        <input type="text" :name="'items[' + idx + '][nama_bahan_baru]'" x-model="item.nama_bahan_baru" :required="item.id_bahan === '__baru__'" class="inp" placeholder="Contoh: Cokelat Bubuk / Keju Cheddar">
                                    </div>
                                    <div class="fld sm:col-span-4">
                                        <label>Satuan bahan baru</label>
                                        <input type="text" :name="'items[' + idx + '][satuan_baru]'" x-model="item.satuan_baru" :required="item.id_bahan === '__baru__'" class="inp" placeholder="kg, gram, liter, pcs">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <button type="button" @click="tambahBaris()" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">
                            + Tambah item bahan lainnya
                        </button>
                        <div class="text-sm text-gray-600 dark:text-gray-300">
                            Total nota: <span class="font-bold num text-gray-900 dark:text-gray-100" x-text="formatRupiah(totalHargaNota())"></span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                    <x-btn type="button" variant="secondary" @click="showRestock = false">Batal</x-btn>
                    <x-btn type="submit">Simpan nota restock</x-btn>
                </div>
            </form>
        </x-dialog>
    </div>

    <script>
        function restockNotaModal() {
            const masterSatuan = {
                @foreach($bahanBakus as $bahan)
                    '{{ $bahan->id_bahan }}': @json($bahan->satuan),
                @endforeach
            };
            let counter = 1;
            return {
                showRestock: false,
                supplier: '',
                items: [
                    { uid: counter++, id_bahan: '', nama_bahan_baru: '', satuan_baru: 'kg', jumlah_tambah: '', harga_beli: '' }
                ],
                tambahBaris() {
                    this.items.push({ uid: counter++, id_bahan: '', nama_bahan_baru: '', satuan_baru: 'kg', jumlah_tambah: '', harga_beli: '' });
                },
                hapusBaris(idx) {
                    if (this.items.length <= 1) {
                        this.items[0].id_bahan = '';
                        this.items[0].nama_bahan_baru = '';
                        this.items[0].satuan_baru = 'kg';
                        this.items[0].jumlah_tambah = '';
                        this.items[0].harga_beli = '';
                        return;
                    }
                    this.items.splice(idx, 1);
                },
                satuanBahan(item) {
                    if (!item) return '';
                    if (item.id_bahan === '__baru__') return item.satuan_baru || '';
                    return masterSatuan[item.id_bahan] || '';
                },
                totalHargaNota() {
                    return this.items.reduce((sum, row) => {
                        const val = parseFloat(row.harga_beli);
                        return sum + (isNaN(val) ? 0 : val);
                    }, 0);
                },
                formatRupiah(angka) {
                    return 'Rp ' + Math.round(angka || 0).toLocaleString('id-ID');
                }
            };
        }
    </script>
</x-app-layout>
