<x-app-layout>
    <div x-data="formNotaBahanMasuk()">
        <x-page title="Catat bahan baku masuk" sub="Input beberapa item bahan baku sekaligus dalam satu nota pembelian." narrow>
            <x-panel>
                <form action="{{ route('bahanbaku.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div class="fld">
                        <label for="supplier_nota_bahan">Supplier / Keterangan nota (opsional)</label>
                        <input type="text" name="supplier" id="supplier_nota_bahan" x-model="supplier" class="inp" placeholder="Contoh: Toko Bahan Kue Maju · Nota #001">
                        <p class="hint">Jika nama bahan sudah ada di gudang, stok otomatis ditambahkan ke bahan tersebut.</p>
                    </div>

                    <datalist id="datalist_bahan_gudang">
                        @foreach($daftarBahan ?? [] as $bItem)
                            <option value="{{ $bItem->nama_bahan }}">{{ $bItem->satuan }} · Stok: {{ $bItem->jumlah_stok }}</option>
                        @endforeach
                    </datalist>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-gray-100">Daftar item bahan baku (<span x-text="items.length"></span> item)</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Tambahkan semua bahan baku yang tercantum pada nota.</p>
                            </div>
                            <x-btn type="button" size="sm" variant="secondary" @click="tambahItem()">+ Tambah item</x-btn>
                        </div>

                        <div class="space-y-4">
                            <template x-for="(item, idx) in items" :key="item.uid">
                                <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 space-y-4">
                                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700/70">
                                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Item #<span x-text="idx + 1"></span></span>
                                        <button type="button" @click="hapusItem(idx)" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4">
                                            <span x-text="items.length > 1 ? 'Hapus item' : 'Reset baris'"></span>
                                        </button>
                                    </div>

                                    <div class="fld">
                                        <label>Nama bahan baku</label>
                                        <input type="text"
                                               list="datalist_bahan_gudang"
                                               :name="'items[' + idx + '][nama_bahan]'"
                                               x-model="item.nama_bahan"
                                               @input="cekBahanExisting(idx)"
                                               class="inp"
                                               placeholder="Contoh: Tepung segitiga biru"
                                               required>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                        <div class="fld">
                                            <label>Jumlah stok masuk</label>
                                            <input type="number" step="0.01" min="0" :name="'items[' + idx + '][jumlah_stok]'" x-model="item.jumlah_stok" class="inp" placeholder="0" required>
                                        </div>
                                        <div class="fld">
                                            <label>Satuan</label>
                                            <input type="text" :name="'items[' + idx + '][satuan]'" x-model="item.satuan" class="inp" placeholder="kg, gram, pcs, liter" required>
                                        </div>
                                        <div class="fld">
                                            <label>Harga beli / satuan (Rp)</label>
                                            <input type="number" step="1" min="0" :name="'items[' + idx + '][harga_beli_satuan]'" x-model="item.harga_beli_satuan" class="inp" placeholder="12000">
                                        </div>
                                        <div class="fld">
                                            <label>Batas minimum stok</label>
                                            <input type="number" step="0.01" min="0" :name="'items[' + idx + '][stok_minimum]'" x-model="item.stok_minimum" class="inp" placeholder="5">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-end text-xs text-gray-500 dark:text-gray-400">
                                        Subtotal item: <span class="ml-1.5 font-semibold num text-gray-800 dark:text-gray-200" x-text="formatRupiah(subtotalItem(item))"></span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <button type="button" @click="tambahItem()" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline underline-offset-4">
                                + Tambah item bahan lainnya
                            </button>
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                Estimasi total nota: <span class="font-bold num text-gray-900 dark:text-gray-100" x-text="formatRupiah(totalNota())"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 pt-5 border-t border-gray-200 dark:border-gray-700">
                        <x-btn type="submit">Simpan nota ke gudang</x-btn>
                        <x-btn variant="link" :href="route('bahanbaku.index')">Batal</x-btn>
                    </div>
                </form>
            </x-panel>
        </x-page>
    </div>

    <script>
        function formNotaBahanMasuk() {
            const katalogBahan = [
                @foreach($daftarBahan ?? [] as $bItem)
                    {
                        nama: @json($bItem->nama_bahan),
                        satuan: @json($bItem->satuan),
                        harga: {{ (float) ($bItem->harga_beli_satuan ?? 0) }},
                        minimum: {{ (float) ($bItem->stok_minimum ?? 5) }}
                    },
                @endforeach
            ];
            let nextUid = 1;
            return {
                supplier: '',
                items: [
                    { uid: nextUid++, nama_bahan: '', jumlah_stok: '', satuan: '', harga_beli_satuan: 0, stok_minimum: 5 }
                ],
                tambahItem() {
                    this.items.push({
                        uid: nextUid++,
                        nama_bahan: '',
                        jumlah_stok: '',
                        satuan: '',
                        harga_beli_satuan: 0,
                        stok_minimum: 5
                    });
                },
                hapusItem(idx) {
                    if (this.items.length <= 1) {
                        this.items[0].nama_bahan = '';
                        this.items[0].jumlah_stok = '';
                        this.items[0].satuan = '';
                        this.items[0].harga_beli_satuan = 0;
                        this.items[0].stok_minimum = 5;
                        return;
                    }
                    this.items.splice(idx, 1);
                },
                cekBahanExisting(idx) {
                    const row = this.items[idx];
                    if (!row || !row.nama_bahan) return;
                    const key = row.nama_bahan.trim().toLowerCase();
                    const found = katalogBahan.find(b => b.nama.toLowerCase() === key);
                    if (found) {
                        if (!row.satuan) row.satuan = found.satuan;
                        if (!row.harga_beli_satuan || Number(row.harga_beli_satuan) === 0) row.harga_beli_satuan = found.harga;
                        row.stok_minimum = found.minimum;
                    }
                },
                subtotalItem(item) {
                    const qty = parseFloat(item.jumlah_stok) || 0;
                    const harga = parseFloat(item.harga_beli_satuan) || 0;
                    return qty * harga;
                },
                totalNota() {
                    return this.items.reduce((acc, item) => acc + this.subtotalItem(item), 0);
                },
                formatRupiah(val) {
                    return 'Rp ' + Math.round(val || 0).toLocaleString('id-ID');
                }
            };
        }
    </script>
</x-app-layout>
