<x-app-layout>
    <x-page title="Atur komposisi bahan resep" sub="Pilih produk untuk menambahkan atau mengubah bahan baku beserta takarannya." narrow>
        <x-panel>
            <form action="{{ route('resep.store') }}" method="POST" id="form_resep" class="space-y-7">
                @csrf
                <input type="hidden" name="sync_resep" value="1">

                <div class="fld">
                    <label for="id_produk">Produk roti atau kue</label>
                    <select name="id_produk" id="id_produk" class="inp" required>
                        <option value="">Pilih produk yang akan diatur resepnya</option>
                        @foreach($produks as $produk)
                            <option value="{{ $produk->id_produk }}"
                                    data-tipe="{{ $produk->tipe_produksi }}"
                                    data-yield="{{ $produk->jumlah_per_batch }}"
                                    {{ (old('id_produk', request('id_produk')) == $produk->id_produk) ? 'selected' : '' }}>
                                {{ $produk->nama_produk }} ({{ $produk->tipe_produksi === 'Kustom' ? 'pesanan kustom' : '1 batch = ' . $produk->jumlah_per_batch . ' pcs' }})
                            </option>
                        @endforeach
                    </select>
                    @error('id_produk')<p class="hint !text-red-600">{{ $message }}</p>@enderror
                    <p id="produk_info_box" class="hidden hint"><span id="produk_info_desc"></span></p>
                </div>

                <div>
                    <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
                        <div>
                            <p class="font-semibold text-gray-900 dark:text-gray-100">Bahan baku yang digunakan dan takaran</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Anda dapat mengubah bahan yang sudah ada, menyesuaikan takaran, menghapus, atau menambah bahan baru.</p>
                        </div>
                        <x-btn type="button" id="btn_add_bahan" size="sm" variant="secondary">+ Tambah bahan</x-btn>
                    </div>

                    @php
                        $selectedProdukId = old('id_produk', request('id_produk'));
                        $initialRows = old('bahans');
                        if (!$initialRows && $selectedProdukId) {
                            $selectedProdModel = $produks->firstWhere('id_produk', $selectedProdukId);
                            if ($selectedProdModel && $selectedProdModel->reseps->isNotEmpty()) {
                                $initialRows = $selectedProdModel->reseps->map(fn ($r) => [
                                    'id_bahan' => $r->id_bahan,
                                    'takaran' => $r->takaran,
                                ])->toArray();
                            }
                        }
                        if (empty($initialRows)) {
                            $initialRows = [['id_bahan' => old('id_bahan', ''), 'takaran' => old('takaran', '')]];
                        }
                    @endphp

                    <div id="bahan_rows_container" class="space-y-3">
                        @foreach($initialRows as $index => $row)
                            <div class="bahan-row rounded-lg border border-gray-200 dark:border-gray-700 p-3 space-y-2.5">
                                <div class="grid grid-cols-[2rem_1fr_auto] sm:grid-cols-[2rem_1fr_14rem_auto] items-center gap-3">
                                    <span class="row-number text-sm font-semibold text-gray-400 tabular-nums">{{ $loop->iteration }}</span>
                                    <select name="bahans[{{ $index }}][id_bahan]" required class="select-bahan inp">
                                        <option value="">Pilih bahan baku</option>
                                        @foreach($bahans as $bahan)
                                            <option value="{{ $bahan->id_bahan }}" data-satuan="{{ $bahan->satuan }}" {{ ($row['id_bahan'] == $bahan->id_bahan) ? 'selected' : '' }}>
                                                {{ $bahan->nama_bahan }} ({{ $bahan->satuan }}), stok {{ $bahan->jumlah_stok }}
                                            </option>
                                        @endforeach
                                        <option value="__baru__" data-satuan="satuan">+ Tambah bahan baku baru (belum ada di gudang)</option>
                                    </select>
                                    <div class="flex items-center gap-2 col-span-3 sm:col-span-1 order-last sm:order-none">
                                        <input type="number" step="0.001" min="0.0001" name="bahans[{{ $index }}][takaran]" value="{{ $row['takaran'] }}" required placeholder="0.5" class="input-takaran inp">
                                        <span class="label-satuan text-sm text-gray-500 w-12 flex-shrink-0">satuan</span>
                                    </div>
                                    <button type="button" class="btn-remove-row text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4" title="Hapus baris">Hapus</button>
                                </div>
                                <div class="box-bahan-baru hidden grid-cols-1 sm:grid-cols-3 gap-3 pl-8 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                    <div class="fld sm:col-span-2">
                                        <label>Nama bahan baku baru</label>
                                        <input type="text" name="bahans[{{ $index }}][nama_bahan_baru]" class="input-nama-baru inp" placeholder="Contoh: Cokelat Bubuk / Keju">
                                    </div>
                                    <div class="fld">
                                        <label>Satuan</label>
                                        <input type="text" name="bahans[{{ $index }}][satuan_baru]" value="kg" class="input-satuan-baru inp" placeholder="kg, gram, pcs">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        <x-btn type="button" id="btn_add_bahan_bottom" variant="secondary" size="sm">+ Tambah baris bahan baku lainnya</x-btn>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-5 border-t border-gray-200 dark:border-gray-700">
                    <x-btn type="submit">Simpan perubahan komposisi</x-btn>
                    <x-btn variant="link" :href="route('resep.index')">Kembali ke buku resep</x-btn>
                </div>
            </form>
        </x-panel>
    </x-page>

    <template id="template_bahan_row">
        <div class="bahan-row rounded-lg border border-gray-200 dark:border-gray-700 p-3 space-y-2.5">
            <div class="grid grid-cols-[2rem_1fr_auto] sm:grid-cols-[2rem_1fr_14rem_auto] items-center gap-3">
                <span class="row-number text-sm font-semibold text-gray-400 tabular-nums">__INDEX_NUMBER__</span>
                <select name="bahans[__INDEX__][id_bahan]" required class="select-bahan inp">
                    <option value="">Pilih bahan baku</option>
                    @foreach($bahans as $bahan)
                        <option value="{{ $bahan->id_bahan }}" data-satuan="{{ $bahan->satuan }}">{{ $bahan->nama_bahan }} ({{ $bahan->satuan }}), stok {{ $bahan->jumlah_stok }}</option>
                    @endforeach
                    <option value="__baru__" data-satuan="satuan">+ Tambah bahan baku baru (belum ada di gudang)</option>
                </select>
                <div class="flex items-center gap-2 col-span-3 sm:col-span-1 order-last sm:order-none">
                    <input type="number" step="0.001" min="0.0001" name="bahans[__INDEX__][takaran]" required placeholder="0.5" class="input-takaran inp">
                    <span class="label-satuan text-sm text-gray-500 w-12 flex-shrink-0">satuan</span>
                </div>
                <button type="button" class="btn-remove-row text-sm font-semibold text-red-600 dark:text-red-400 hover:underline underline-offset-4" title="Hapus baris">Hapus</button>
            </div>
            <div class="box-bahan-baru hidden grid-cols-1 sm:grid-cols-3 gap-3 pl-8 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                <div class="fld sm:col-span-2">
                    <label>Nama bahan baku baru</label>
                    <input type="text" name="bahans[__INDEX__][nama_bahan_baru]" class="input-nama-baru inp" placeholder="Contoh: Cokelat Bubuk / Keju">
                </div>
                <div class="fld">
                    <label>Satuan</label>
                    <input type="text" name="bahans[__INDEX__][satuan_baru]" value="kg" class="input-satuan-baru inp" placeholder="kg, gram, pcs">
                </div>
            </div>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('bahan_rows_container');
            const template = document.getElementById('template_bahan_row').innerHTML;
            const btnAdd = document.getElementById('btn_add_bahan');
            const btnAddBottom = document.getElementById('btn_add_bahan_bottom');
            const selectProduk = document.getElementById('id_produk');
            const infoBox = document.getElementById('produk_info_box');
            const infoDesc = document.getElementById('produk_info_desc');
            let nextIndex = container.querySelectorAll('.bahan-row').length;

            const resepExistingPerProduk = {
                @foreach($produks as $prod)
                    '{{ $prod->id_produk }}': [
                        @foreach($prod->reseps as $r)
                            { id_bahan: '{{ $r->id_bahan }}', takaran: '{{ $r->takaran }}' },
                        @endforeach
                    ],
                @endforeach
            };

            function updateProductInfo() {
                const opt = selectProduk.options[selectProduk.selectedIndex];
                if (!opt || !opt.value) { infoBox.classList.add('hidden'); return; }
                const tipe = opt.getAttribute('data-tipe');
                const yieldVal = opt.getAttribute('data-yield') || '1';
                infoBox.classList.remove('hidden');
                infoDesc.textContent = tipe === 'Kustom'
                    ? 'Pesanan kustom: takaran bahan dihitung untuk 1 unit pesanan kue.'
                    : `Sistem batch, 1 batch = ${yieldVal} pcs. Takaran dihitung untuk 1 batch adonan.`;
            }

            function refreshRowLabels() {
                container.querySelectorAll('.bahan-row').forEach((row, idx) => {
                    const numberEl = row.querySelector('.row-number');
                    if (numberEl) numberEl.textContent = (idx + 1);
                    const select = row.querySelector('.select-bahan');
                    const labelSatuan = row.querySelector('.label-satuan');
                    const boxBaru = row.querySelector('.box-bahan-baru');
                    const inputNamaBaru = row.querySelector('.input-nama-baru');
                    const inputSatuanBaru = row.querySelector('.input-satuan-baru');
                    if (select && labelSatuan) {
                        if (select.value === '__baru__') {
                            if (boxBaru) {
                                boxBaru.classList.remove('hidden');
                                boxBaru.classList.add('grid');
                            }
                            if (inputNamaBaru) inputNamaBaru.required = true;
                            labelSatuan.textContent = (inputSatuanBaru && inputSatuanBaru.value) ? inputSatuanBaru.value : 'satuan';
                        } else {
                            if (boxBaru) {
                                boxBaru.classList.add('hidden');
                                boxBaru.classList.remove('grid');
                            }
                            if (inputNamaBaru) inputNamaBaru.required = false;
                            const opt = select.options[select.selectedIndex];
                            labelSatuan.textContent = (opt && opt.getAttribute('data-satuan')) ? opt.getAttribute('data-satuan') : 'satuan';
                        }
                    }
                });
            }

            function createRowElement(idBahan = '', takaran = '') {
                const html = template
                    .replace(/__INDEX__/g, nextIndex)
                    .replace(/__INDEX_NUMBER__/g, container.querySelectorAll('.bahan-row').length + 1);
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = html.trim();
                const rowEl = tempDiv.firstChild;
                if (idBahan !== '') {
                    rowEl.querySelector('.select-bahan').value = String(idBahan);
                }
                if (takaran !== '') {
                    rowEl.querySelector('.input-takaran').value = takaran;
                }
                nextIndex++;
                return rowEl;
            }

            function addRow() {
                container.appendChild(createRowElement());
                refreshRowLabels();
            }

            selectProduk.addEventListener('change', function () {
                updateProductInfo();
                const idProd = selectProduk.value;
                if (!idProd) return;
                const existingList = resepExistingPerProduk[idProd] || [];
                container.innerHTML = '';
                if (existingList.length > 0) {
                    existingList.forEach(item => {
                        container.appendChild(createRowElement(item.id_bahan, item.takaran));
                    });
                } else {
                    container.appendChild(createRowElement());
                }
                refreshRowLabels();
            });

            updateProductInfo();
            btnAdd.addEventListener('click', addRow);
            btnAddBottom.addEventListener('click', addRow);

            container.addEventListener('click', function (e) {
                const btnRemove = e.target.closest('.btn-remove-row');
                if (!btnRemove) return;
                const rows = container.querySelectorAll('.bahan-row');
                if (rows.length <= 1) {
                    const row = rows[0];
                    row.querySelector('.select-bahan').value = '';
                    row.querySelector('.input-takaran').value = '';
                    row.querySelector('.label-satuan').textContent = 'satuan';
                    return;
                }
                btnRemove.closest('.bahan-row').remove();
                refreshRowLabels();
            });

            container.addEventListener('change', function (e) {
                if (e.target.classList.contains('select-bahan')) {
                    refreshRowLabels();
                }
            });

            container.addEventListener('input', function (e) {
                if (e.target.classList.contains('input-satuan-baru')) {
                    refreshRowLabels();
                }
            });

            refreshRowLabels();
        });
    </script>
</x-app-layout>
