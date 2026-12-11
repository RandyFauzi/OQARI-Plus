<div x-data="cashOutModalHandler()" 
     @open-cash-out-modal.window="openModal($event.detail?.type || 'CASH_OUT')" 
     @keydown.escape.window="closeModal()" 
     x-cloak>
    
    {{-- BACKDROP & MODAL WRAPPER --}}
    <div x-show="isOpen" 
         class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs font-['DM_Sans',sans-serif]"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="relative w-full max-w-lg rounded-[24px] bg-white p-5 md:p-6 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.22)] border border-[#e6e5e0] space-y-4 max-h-[92vh] overflow-y-auto"
             @click.away="closeModal()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            
            {{-- MODAL HEADER --}}
            <div class="flex items-center justify-between border-b pb-3.5 border-[#f0f0ee]">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-[12px] flex items-center justify-center text-sm shadow-2xs shrink-0 border"
                         :class="isCashIn ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-[#fff6f0] border-[#f5d5c6] text-[#df5826]'">
                        <i class="fas" :class="isCashIn ? 'fa-circle-plus' : 'fa-file-invoice-dollar'"></i>
                    </div>
                    <div>
                        <h3 class="text-[16px] font-bold text-[#18181b]" x-text="isCashIn ? 'Catat Kas Masuk / Top Up' : 'Catat Kas Keluar'">Catat Mutasi Kas</h3>
                        <p class="text-[11.5px] text-[#71717a]" x-text="isCashIn ? 'Penambahan modal atau top up petty cash ke laci kasir' : 'Pengeluaran uang tunai operasional dari laci kasir'"></p>
                    </div>
                </div>
                <button type="button" @click="closeModal()" class="w-8 h-8 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            {{-- FORM --}}
            <form @submit.prevent="submitForm()" class="space-y-4">
                {{-- PILIH JENIS MUTASI (KAS KELUAR vs KAS MASUK / TOP UP) --}}
                <div class="grid grid-cols-2 gap-2 rounded-[14px] bg-[#f4f4f2] p-1 border border-[#e6e5e0]">
                    <button type="button" @click="setType('CASH_OUT')"
                            class="flex items-center justify-center gap-2 py-2 px-3 rounded-[10px] text-xs font-bold transition cursor-pointer"
                            :class="!isCashIn ? 'bg-white text-[#df5826] shadow-xs border border-[#f5d5c6]' : 'text-[#71717a] hover:text-[#18181b]'">
                        <i class="fas fa-arrow-up-from-bracket text-[11px]"></i>
                        <span>Kas Keluar</span>
                    </button>
                    <button type="button" @click="setType('CASH_IN')"
                            class="flex items-center justify-center gap-2 py-2 px-3 rounded-[10px] text-xs font-bold transition cursor-pointer"
                            :class="isCashIn ? 'bg-white text-emerald-600 shadow-xs border border-emerald-200' : 'text-[#71717a] hover:text-[#18181b]'">
                        <i class="fas fa-arrow-down-to-bracket text-[11px]"></i>
                        <span>Kas Masuk / Top Up</span>
                    </button>
                </div>

                {{-- ITEM / KEPERLUAN --}}
                <div>
                    <label for="cash-out-item" class="block text-xs font-bold text-[#18181b] mb-1.5">
                        <span x-text="isCashIn ? 'Sumber / Keperluan Kas Masuk' : 'Item / Keperluan Pengeluaran'">Item / Keperluan</span> <span class="text-red-500">*</span>
                    </label>

                    <div class="relative">
                        <input id="cash-out-item" type="text" x-model="form.item" required maxlength="150"
                               :placeholder="isCashIn ? 'Contoh: Top up kembalian, tambahan modal owner' : 'Contoh: beli es batu, gas lpg, plastik'"
                               class="w-full px-3.5 py-2.5 rounded-[12px] border border-[#e6e5e0] bg-white focus:border-[#df5826] focus:ring-1 focus:ring-[#df5826] text-xs font-semibold text-[#18181b] outline-none transition placeholder:text-gray-400">
                    </div>

                    {{-- QUICK CHIPS SUGGESTIONS --}}
                    <div class="flex items-center justify-between gap-1.5 mt-2 flex-wrap">
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="suggestion in currentSuggestions" :key="suggestion">
                                <button type="button" @click="selectChip(suggestion)"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-medium border transition cursor-pointer"
                                        :class="form.item === suggestion ? (isCashIn ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-[#df5826] text-white border-[#df5826]') : 'bg-[#fafaf9] text-[#71717a] border-[#e6e5e0] hover:bg-gray-100'">
                                    <span x-text="suggestion"></span>
                                </button>
                            </template>
                        </div>
                        <button type="button" @click="form.item = ''" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#df5826] hover:underline cursor-pointer">
                            <i class="fas fa-rotate text-[10px]"></i>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                {{-- KATEGORI --}}
                <div>
                    <label class="block text-xs font-bold text-[#18181b] mb-1.5">
                        Kategori
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="cat in currentCategories" :key="cat">
                            <button type="button" @click="form.category = cat"
                                    class="py-2 px-3 rounded-[10px] text-xs font-semibold border transition text-center cursor-pointer"
                                    :class="form.category === cat ? (isCashIn ? 'bg-emerald-50 border-emerald-500 text-emerald-700' : 'bg-[#fff8f5] border-[#df5826] text-[#df5826]') : 'bg-white border-[#e6e5e0] text-[#71717a] hover:bg-gray-50'">
                                <span x-text="cat"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- NOMINAL (RP) --}}
                <div>
                    <label for="cash-out-amount" class="block text-xs font-bold text-[#18181b] mb-1.5">
                        <span x-text="isCashIn ? 'Nominal Kas Masuk' : 'Nominal Kas Keluar'">Nominal</span> <span class="text-red-500">*</span>
                    </label>

                    <div class="relative">
                        <span class="absolute left-3.5 top-2.5 text-xs font-bold text-gray-400">Rp.</span>
                        <input id="cash-out-amount" type="text" inputmode="numeric" :value="form.amount ? Number(form.amount).toLocaleString('id-ID') : ''" @input="formatAmount($event)" required
                               placeholder="0"
                               class="w-full pl-10 pr-3.5 py-2.5 rounded-[12px] border border-[#e6e5e0] bg-white focus:border-[#df5826] focus:ring-1 focus:ring-[#df5826] text-sm font-bold text-[#18181b] outline-none transition placeholder:text-gray-400">
                    </div>

                    {{-- QUICK AMOUNT CHIPS --}}
                    <div class="flex items-center justify-between gap-1.5 mt-2 flex-wrap">
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="addAmount(5000)" class="px-2.5 py-1 rounded-[8px] text-[11px] font-semibold bg-[#fafaf9] text-[#71717a] hover:bg-gray-100 border border-[#e6e5e0] cursor-pointer">+5rb</button>
                            <button type="button" @click="addAmount(10000)" class="px-2.5 py-1 rounded-[8px] text-[11px] font-semibold bg-[#fafaf9] text-[#71717a] hover:bg-gray-100 border border-[#e6e5e0] cursor-pointer">+10rb</button>
                            <button type="button" @click="addAmount(20000)" class="px-2.5 py-1 rounded-[8px] text-[11px] font-semibold bg-[#fafaf9] text-[#71717a] hover:bg-gray-100 border border-[#e6e5e0] cursor-pointer">+20rb</button>
                            <button type="button" @click="addAmount(50000)" class="px-2.5 py-1 rounded-[8px] text-[11px] font-semibold bg-[#fafaf9] text-[#71717a] hover:bg-gray-100 border border-[#e6e5e0] cursor-pointer">+50rb</button>
                            <button type="button" @click="addAmount(100000)" class="px-2.5 py-1 rounded-[8px] text-[11px] font-semibold bg-[#fafaf9] text-[#71717a] hover:bg-gray-100 border border-[#e6e5e0] cursor-pointer">+100rb</button>
                        </div>
                        <button type="button" @click="form.amount = ''" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#df5826] hover:underline cursor-pointer">
                            <i class="fas fa-rotate text-[10px]"></i>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                {{-- CATATAN (OPSIONAL) --}}
                <div>
                    <label for="cash-out-notes" class="block text-xs font-bold text-[#18181b] mb-1.5">
                        Catatan <span class="text-[11px] text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea id="cash-out-notes" x-model="form.notes" rows="2" maxlength="255"
                              :placeholder="isCashIn ? 'Contoh: tambah uang pecahan Rp 5.000 & Rp 10.000' : 'Contoh: beli di warung sebelah'"
                              class="w-full px-3.5 py-2 rounded-[12px] border border-[#e6e5e0] bg-white focus:border-[#df5826] focus:ring-1 focus:ring-[#df5826] text-xs text-[#18181b] outline-none transition placeholder:text-gray-400 resize-none"></textarea>
                </div>

                {{-- ACTIONS --}}
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-[#f0f0ee]">
                    <button type="button" @click="closeModal()" 
                            class="px-5 py-2.5 rounded-[12px] bg-white border border-[#e6e5e0] text-xs font-semibold text-[#71717a] hover:bg-gray-50 transition cursor-pointer">
                        Batalkan
                    </button>
                    <button type="submit" :disabled="isSubmitting || !isFormValid"
                            class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-[12px] disabled:opacity-50 disabled:cursor-not-allowed text-xs font-bold text-white transition shadow-sm cursor-pointer"
                            :class="isCashIn ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-[#df5826] hover:bg-[#c84a1d]'">
                        <i class="fas" :class="isSubmitting ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                        <span x-text="isSubmitting ? 'Menyimpan...' : (isCashIn ? 'Simpan Kas Masuk' : 'Simpan Kas Keluar')">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cashOutModalHandler() {
    return {
        isOpen: false,
        isSubmitting: false,
        categoriesByType: {
            CASH_OUT: ['Operasional', 'Belanja Bahan', 'Lainnya'],
            CASH_IN: ['Top Up Modal', 'Kembalian', 'Lainnya']
        },
        suggestionsByType: {
            CASH_OUT: ['Beli Es Batu', 'Gas LPG', 'Kebersihan', 'Kasbon', 'Parkir'],
            CASH_IN: ['Top Up Kembalian', 'Tambahan Modal', 'Titipan Owner', 'Pengembalian Kasbon']
        },
        form: {
            type: 'CASH_OUT',
            item: '',
            category: 'Operasional',
            amount: '',
            notes: ''
        },

        get isCashIn() {
            return this.form.type === 'CASH_IN';
        },

        get currentCategories() {
            return this.categoriesByType[this.form.type] || this.categoriesByType.CASH_OUT;
        },

        get currentSuggestions() {
            return this.suggestionsByType[this.form.type] || this.suggestionsByType.CASH_OUT;
        },

        get isFormValid() {
            return this.form.item && this.form.item.trim().length > 0 && Number(this.form.amount) >= 100;
        },

        get formattedAmount() {
            const val = Number(this.form.amount);
            if (!val || isNaN(val) || val <= 0) return '';
            return 'Rp ' + val.toLocaleString('id-ID');
        },

        setType(nextType) {
            const normalized = nextType === 'CASH_IN' ? 'CASH_IN' : 'CASH_OUT';
            if (this.form.type === normalized) return;
            this.form.type = normalized;
            this.form.category = this.currentCategories[0];
        },

        openModal(defaultType = 'CASH_OUT') {
            this.form.type = defaultType === 'CASH_IN' ? 'CASH_IN' : 'CASH_OUT';
            this.form.item = '';
            this.form.category = this.currentCategories[0];
            this.form.amount = '';
            this.form.notes = '';
            this.isOpen = true;
            this.$nextTick(() => {
                const input = document.getElementById('cash-out-item');
                if (input) input.focus();
            });
        },

        closeModal() {
            if (this.isSubmitting) return;
            this.isOpen = false;
        },

        selectChip(val) {
            this.form.item = val;
        },

        addAmount(val) {
            const current = Number(this.form.amount) || 0;
            this.form.amount = current + val;
        },

        formatAmount(e) {
            const input = e.target;
            const oldVal = input.value;
            const oldCursor = input.selectionStart || 0;
            const digitsBefore = oldVal.slice(0, oldCursor).replace(/\D/g, '').length;
            const clean = oldVal.replace(/\D/g, '');
            this.form.amount = clean ? parseInt(clean, 10) : '';
            const formatted = this.form.amount ? Number(this.form.amount).toLocaleString('id-ID') : '';
            input.value = formatted;
            let newCursor = 0, count = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/\d/.test(formatted[i])) count++;
                if (count === digitsBefore) { newCursor = i + 1; break; }
            }
            if (count < digitsBefore) newCursor = formatted.length;
            input.setSelectionRange(newCursor, newCursor);
        },

        async submitForm() {
            if (!this.isFormValid || this.isSubmitting) return;
            this.isSubmitting = true;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                || '{{ csrf_token() }}';

            try {
                const response = await fetch('{{ route('shift.cash-out') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        type: this.form.type,
                        item: this.form.item,
                        category: this.form.category,
                        amount: this.form.amount,
                        notes: this.form.notes
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const titleText = this.isCashIn ? 'Kas Masuk Berhasil!' : 'Kas Keluar Berhasil!';
                    this.isOpen = false;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: titleText,
                            text: data.message,
                            confirmButtonColor: '#df5826',
                            confirmButtonText: 'Selesai'
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        alert(data.message);
                        window.location.reload();
                    }
                } else {
                    const message = data.message || 'Terjadi kesalahan saat mencatat mutasi kas.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Peringatan',
                            text: message,
                            confirmButtonColor: '#df5826',
                            confirmButtonText: 'Tutup'
                        });
                    } else {
                        alert(message);
                    }
                }
            } catch (error) {
                console.error('Error recording cash movement:', error);
                const errorMsg = 'Gagal mengirim data mutasi kas. Silakan periksa koneksi atau coba lagi.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Koneksi Gagal',
                        text: errorMsg,
                        confirmButtonColor: '#df5826',
                        confirmButtonText: 'Tutup'
                    });
                } else {
                    alert(errorMsg);
                }
            } finally {
                this.isSubmitting = false;
            }
        }
    };
}
</script>