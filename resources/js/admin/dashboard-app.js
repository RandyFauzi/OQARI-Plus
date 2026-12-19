import { isAwaitingStaticQris, orderChannelMeta } from './order-channels.js';

const getCsrfToken = () =>
    (typeof document !== 'undefined'
        ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        : null) || (typeof window !== 'undefined' ? window.INITIAL_DATA?.csrfToken : '') || '';

        const formatRp = (num) => {
            if (num === null || num === undefined || num === '') return 'Rp 0';
            if (typeof num === 'string') {
                const trimmed = num.trim();
                if (trimmed.startsWith('Rp')) {
                    const stripped = trimmed.replace(/^Rp\s*/i, '').replace(/\./g, '').replace(/,/g, '.');
                    const parsed = parseFloat(stripped);
                    if (!isNaN(parsed)) return 'Rp ' + Math.round(parsed).toLocaleString('id-ID');
                    return trimmed;
                }
                const parsed = parseFloat(trimmed);
                if (!isNaN(parsed)) return 'Rp ' + Math.round(parsed).toLocaleString('id-ID');
            }
            const cleanNum = Number(num);
            return 'Rp ' + (isNaN(cleanNum) ? 0 : Math.round(cleanNum)).toLocaleString('id-ID');
        };

        export function createDashboardApp() {
            return ({
                formatRp(n) { return formatRp(n); },
                user: window.INITIAL_DATA.user || {},
                can(ability) { return window.INITIAL_DATA.permissions.includes(ability); },
                isMinimized: window.innerWidth < 1024,
                mobileNavOpen: false,
                isLoadingSummary: true,
                isLoadingMenus: true,
                isLoadingAnalytics: true,
                currentTab: window.INITIAL_DATA?.page || 'dashboard',
                showAddCategoryModal: false,
                showManageCategoryModal: false,
                editingCategoryId: null,
                editingCategoryName: '',
                editingCategoryIcon: 'fa-mug-hot',
                isSavingCategoryAction: false,
                newCategoryName: '',
                newCategoryIcon: 'fa-mug-hot',
                categoryIcons: [
                    { icon: 'fa-mug-hot', label: 'Kopi' },
                    { icon: 'fa-glass-water', label: 'Minuman' },
                    { icon: 'fa-leaf', label: 'Teh' },
                    { icon: 'fa-utensils', label: 'Makanan' },
                    { icon: 'fa-bowl-rice', label: 'Nasi' },
                    { icon: 'fa-hamburger', label: 'Burger' },
                    { icon: 'fa-bread-slice', label: 'Roti' },
                    { icon: 'fa-ice-cream', label: 'Dessert' },
                    { icon: 'fa-layer-group', label: 'Lainnya' }
                ],
                isBranchMode: Boolean(window.INITIAL_DATA?.isBranchMode),
                activeBranchName: window.INITIAL_DATA?.activeBranchName ?? null,
                canManageVouchers: Boolean(window.INITIAL_DATA?.canManageVouchers),
                shopBranches: window.INITIAL_DATA?.shopBranches ?? [],
                branchOverrideModal: {
                    show: false,
                    isSaving: false,
                    isResetting: false,
                    item: null,
                    is_available: true,
                    price_override: '',
                    discount_price_override: '',
                    is_discount_active_override: null,
                },
                showAddMenuModal: false,
                showAddTableModal: false,
                showResetQRModal: false,
                qrTableToReset: null,
                isResettingQR: false,
                users: [],
                categories: [],
                tables: (window.INITIAL_DATA.tables || []).map(t => typeof t === 'string' ? { id: t, name: t } : { id: t.name || t.id, name: t.name || t.id }),
                shopProducts: (window.INITIAL_DATA.shopProducts || []).map(p => ({
                    id: Number(p.id),
                    name: p.name,
                    price: Number(p.price || 0),
                    category_id: p.category_id || (p.category ? p.category.id : null),
                    category_name: p.category ? p.category.name : (p.category_name || '')
                })),
                menuItems: [],
                openBillModal: {
                    show: false,
                    isLoading: false,
                    isSaving: false,
                    recalledOrderId: null,
                    recalledOrderTotal: 0,
                    tableBadge: '',
                    customerName: '',
                    selectedTable: '',
                    fulfillmentType: 'DINE_IN',
                    searchQuery: '',
                    selectedCategory: 'all',
                    showPriceBreakdown: true,
                    products: [],
                    categories: [],
                    cart: [],
                    modifierModal: {
                        show: false,
                        product: null,
                        selectedVariant: null,
                        selectedModifiers: [],
                        notes: '',
                        qty: 1,
                    }
                },
                expandedCompletedBatches: {},
                orders: [],
                analytics: null,
                topProductsFilter: 'today',
                isSaving: false,
                incomingOrderQueue: [],
                activeIncomingOrder: null,
                incomingOrderState: 'idle',
                incomingTimer: 45,
                incomingTimerInterval: null,
                formatTime(seconds) {
                    const m = Math.floor(seconds / 60);
                    const s = seconds % 60;
                    return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
                },
                newTableId: '',
                activeMenuFilter: 'all',
                menuSortOrder: 'newest',
                menuPage: 1,
                menuPerPage: 8,
                selectedMenuIds: [],
                activeOrderFilter: 'all',
                subOrderStatusFilter: 'all',
                orderFulfillmentFilter: 'all',
                orderPaymentFilter: 'all',
                orderDateFilter: 'all',
                orderChannelMeta,
                searchQuery: '',
                newMenu: { id: null, name: '', price: '', desc: '', categoryId: '', imagePreview: null, cogs: 0, recipes: [] },
                
                // Inventory & Recipes State
                rawMaterials: [],
                stockMutations: [],
                inventoryMetrics: { total_materials: 0, low_stock_count: 0, total_asset_value: 0 },
                inventorySubTab: window.INITIAL_DATA?.inventorySubTab || 'materials',
                materialSearch: '',
                materialFilterCategory: 'all',
                materialFilterStatus: 'all',
                materialSortOrder: 'name_asc',
                materialPage: 1,
                materialPerPage: 12,
                selectedMaterialIds: [],
                isLoadingInventory: false,
                showMaterialModal: false,
                isSavingMaterial: false,
                stockUnits: window.INITIAL_DATA?.stockUnits || {},
                editingUnitLocked: false,
                get outOfStockCount() {
                    return this.rawMaterials.filter(m => Number(m.current_stock || 0) <= 0).length;
                },
                get lowStockCount() {
                    return this.rawMaterials.filter(m => {
                        const cur = Number(m.current_stock || 0);
                        const min = Number(m.minimum_stock || 0);
                        return cur > 0 && cur <= min;
                    }).length;
                },
                get safeStockCount() {
                    return this.rawMaterials.filter(m => {
                        const cur = Number(m.current_stock || 0);
                        const min = Number(m.minimum_stock || 0);
                        return cur > min;
                    }).length;
                },
                get selectedAdjustMaterial() {
                    if (!this.adjustForm.raw_material_id) return null;
                    return this.rawMaterials.find(m => m.id == this.adjustForm.raw_material_id) || null;
                },
                get adjustCurrentStock() {
                    return this.selectedAdjustMaterial ? Number(this.selectedAdjustMaterial.current_stock || 0) : 0;
                },
                get adjustUnitShort() {
                    return this.selectedAdjustMaterial ? this.stockUnitShort(this.selectedAdjustMaterial.unit) : '';
                },
                get adjustUnitLabel() {
                    return this.selectedAdjustMaterial ? (this.selectedAdjustMaterial.unit_label || this.stockUnitLabel(this.selectedAdjustMaterial.unit)) : '';
                },
                get adjustCalculatedStockAfter() {
                    const current = this.adjustCurrentStock;
                    const amt = Number(this.adjustForm.amount || 0);
                    if (!this.adjustForm.amount && this.adjustForm.amount !== 0) return current;
                    if (this.adjustForm.type === 'in') return current + amt;
                    if (this.adjustForm.type === 'out' || this.adjustForm.type === 'waste') return Math.max(0, current - amt);
                    if (this.adjustForm.type === 'adjustment') return amt;
                    return current;
                },
                get adjustOldCost() {
                    return this.selectedAdjustMaterial ? Number(this.selectedAdjustMaterial.cost_per_unit || 0) : 0;
                },
                get adjustNewCost() {
                    if (this.adjustForm.type === 'in' && Number(this.adjustForm.new_cost_per_unit) > 0) {
                        return Number(this.adjustForm.new_cost_per_unit);
                    }
                    return this.adjustOldCost;
                },
                get adjustCostDiff() {
                    if (this.adjustForm.type !== 'in' || !Number(this.adjustForm.new_cost_per_unit)) {
                        return 0;
                    }
                    return this.adjustNewCost - this.adjustOldCost;
                },
                formatStock(value) { return Number(value || 0).toLocaleString('id-ID', {maximumFractionDigits: 6}); },
                stockUnitLabel(unit) { return this.stockUnits[unit] || unit || '—'; },
                stockUnitShort(unit) {
                    if (!unit) return '—';
                    const lower = String(unit).toLowerCase();
                    if (lower === 'pcs') return 'Pcs';
                    if (lower === 'dus') return 'Dus';
                    if (lower === 'cup') return 'Cup';
                    const label = this.stockUnits[lower] || unit;
                    return String(label).split(' ')[0] || label;
                },
                async createQuickUnit(nameOrKey) {
                    const raw = String(nameOrKey || '').trim();
                    if (!raw) return null;
                    const key = raw.toLowerCase().replace(/[^a-z0-9_-]/g, '_');
                    const label = raw;
                    try {
                        const res = await window.oqariFetch('/admin/api/inventory/units', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ unit: key, label: label })
                        });
                        const data = await res.json();
                        if (data.success) {
                            if (data.units) {
                                this.stockUnits = data.units;
                            } else {
                                this.stockUnits[key] = label;
                            }
                            if (typeof this.addToast === 'function') {
                                this.addToast(data.message || 'Satuan berhasil ditambahkan', 'success');
                            }
                            return key;
                        } else {
                            if (typeof this.addToast === 'function') {
                                this.addToast(data.message || 'Gagal menambahkan satuan', 'error');
                            }
                            return null;
                        }
                    } catch (e) {
                        console.error('Error creating custom unit:', e);
                        this.stockUnits[key] = label;
                        return key;
                    }
                },
                materialForm: { id: null, name: '', sku: '', unit: 'pcs', current_stock: 0, minimum_stock: 0, cost_per_unit: 0 },
                showAdjustModal: false,
                isSavingAdjustment: false,
                adjustForm: { raw_material_id: '', type: 'in', amount: '', notes: '', new_cost_per_unit: '' },

                getMaterialCategory(item) {
                    if (item.category) return item.category;
                    const name = (item.name || '').toLowerCase();
                    if (name.includes('kopi') || name.includes('coffee') || name.includes('beans') || name.includes('espresso')) return 'Coffee';
                    if (name.includes('susu') || name.includes('milk') || name.includes('cream') || name.includes('cheese') || name.includes('keju') || name.includes('dairy')) return 'Dairy';
                    if (name.includes('gula') || name.includes('sugar') || name.includes('aren') || name.includes('sirup') || name.includes('syrup') || name.includes('sweetener')) return 'Sweetener';
                    if (name.includes('powder') || name.includes('bubuk') || name.includes('matcha') || name.includes('cokelat') || name.includes('chocolate') || name.includes('tea') || name.includes('teh')) return 'Powder';
                    if (name.includes('daging') || name.includes('beef') || name.includes('chicken') || name.includes('patty') || name.includes('fillet') || name.includes('ayam') || name.includes('meat')) return 'Meat';
                    if (name.includes('fries') || name.includes('kentang') || name.includes('frozen') || name.includes('nugget') || name.includes('sosis')) return 'Frozen Food';
                    if (name.includes('minyak') || name.includes('oil') || name.includes('garam') || name.includes('salt') || name.includes('sauce') || name.includes('saos') || name.includes('bumbu')) return 'Cooking';
                    return 'Bahan Baku';
                },

                getMaterialCategoryBadgeClass(cat) {
                    switch (cat) {
                        case 'Coffee': return 'bg-[#fdf8f3] text-[#74472d]';
                        case 'Dairy': return 'bg-[#eef0ff] text-[#2a3ba2]';
                        case 'Sweetener': return 'bg-[#e8fbff] text-[#086d87]';
                        case 'Powder': return 'bg-[#f3e8ff] text-[#6b21a8]';
                        case 'Meat': return 'bg-[#fff0f4] text-[#b91f50]';
                        case 'Frozen Food': return 'bg-[#e8fbff] text-[#086d87]';
                        case 'Cooking': return 'bg-[#fef9c3] text-[#854d0e]';
                        default: return 'bg-[#f1f3f5] text-[#53565a]';
                    }
                },

                getMaterialStatus(item) {
                    const current = Number(item.current_stock || 0);
                    const min = Number(item.minimum_stock || 0);
                    if (current <= 0) return 'Habis';
                    if (current <= min) return 'Menipis';
                    return 'Aman';
                },

                get filteredMaterials() {
                    let items = [...this.rawMaterials];
                    if (this.materialSearch) {
                        const q = this.materialSearch.toLowerCase();
                        items = items.filter(m => (m.name && m.name.toLowerCase().includes(q)) || (m.sku && m.sku.toLowerCase().includes(q)));
                    }
                    if (this.materialFilterCategory !== 'all') {
                        items = items.filter(m => this.getMaterialCategory(m) === this.materialFilterCategory);
                    }
                    if (this.materialFilterStatus !== 'all') {
                        items = items.filter(m => this.getMaterialStatus(m) === this.materialFilterStatus);
                    }
                    if (this.materialSortOrder === 'name_asc') {
                        items.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
                    } else if (this.materialSortOrder === 'name_desc') {
                        items.sort((a, b) => (b.name || '').localeCompare(a.name || ''));
                    } else if (this.materialSortOrder === 'stock_asc') {
                        items.sort((a, b) => Number(a.current_stock || 0) - Number(b.current_stock || 0));
                    } else if (this.materialSortOrder === 'stock_desc') {
                        items.sort((a, b) => Number(b.current_stock || 0) - Number(a.current_stock || 0));
                    } else if (this.materialSortOrder === 'cost_asc') {
                        items.sort((a, b) => Number(a.cost_per_unit || 0) - Number(b.cost_per_unit || 0));
                    } else if (this.materialSortOrder === 'cost_desc') {
                        items.sort((a, b) => Number(b.cost_per_unit || 0) - Number(a.cost_per_unit || 0));
                    }
                    return items;
                },

                get paginatedMaterials() {
                    const start = (this.materialPage - 1) * this.materialPerPage;
                    return this.filteredMaterials.slice(start, start + this.materialPerPage);
                },

                get totalMaterialPages() {
                    return Math.max(1, Math.ceil(this.filteredMaterials.length / this.materialPerPage));
                },

                get isAllMaterialsSelected() {
                    return this.paginatedMaterials.length > 0 && this.paginatedMaterials.every(m => this.selectedMaterialIds.includes(m.id));
                },

                toggleSelectAllMaterials(e) {
                    if (e.target.checked) {
                        const pageIds = this.paginatedMaterials.map(m => m.id);
                        this.selectedMaterialIds = Array.from(new Set([...this.selectedMaterialIds, ...pageIds]));
                    } else {
                        const pageIds = new Set(this.paginatedMaterials.map(m => m.id));
                        this.selectedMaterialIds = this.selectedMaterialIds.filter(id => !pageIds.has(id));
                    }
                },

                prevMaterialPage() {
                    if (this.materialPage > 1) this.materialPage--;
                },

                nextMaterialPage() {
                    if (this.materialPage < this.totalMaterialPages) this.materialPage++;
                },

                getMaterialUnit(materialId) {
                    const m = this.rawMaterials.find(x => x.id == materialId);
                    return m ? (m.unit_label || this.stockUnitLabel(m.unit)) : '';
                },

                calculateSingleRecipeCost(rec) {
                    if (!rec.raw_material_id || !rec.amount) return 0;
                    const m = this.rawMaterials.find(x => x.id == rec.raw_material_id);
                    return m ? Math.round(Number(m.cost_per_unit || 0) * Number(rec.amount || 0)) : 0;
                },

                get calculatedMenuHpp() {
                    if (!this.newMenu.recipes || this.newMenu.recipes.length === 0) return Number(this.newMenu.cogs || 0);
                    return this.newMenu.recipes.reduce((sum, r) => sum + this.calculateSingleRecipeCost(r), 0);
                },

                get estimatedProfitAmount() {
                    const price = Number(this.newMenu.price || 0);
                    return Math.max(0, price - this.calculatedMenuHpp);
                },

                get estimatedProfitMargin() {
                    const price = Number(this.newMenu.price || 0);
                    if (price <= 0) return 0;
                    return (this.estimatedProfitAmount / price) * 100;
                },

                addMenuRecipeRow() {
                    if (!this.newMenu.recipes) this.newMenu.recipes = [];
                    const defaultMat = this.rawMaterials.length > 0 ? this.rawMaterials[0].id : '';
                    this.newMenu.recipes.push({ raw_material_id: defaultMat, amount: 1 });
                },

                removeMenuRecipeRow(index) {
                    this.newMenu.recipes.splice(index, 1);
                },

                fetchInventory() {
    if (!this.can('manage-inventory')) { this.isLoadingInventory = false; return; }
                    this.isLoadingInventory = true;
                    window.oqariFetch('/admin/api/inventory', {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isLoadingInventory = false;
                        this.rawMaterials = data.materials || [];
                        this.stockMutations = data.mutations || [];
                        this.inventoryMetrics = data.metrics || { total_materials: 0, low_stock_count: 0, total_asset_value: 0 };
                        if (data.units) this.stockUnits = data.units;
                    })
                    .catch(err => {
                        this.isLoadingInventory = false;
                    });
                },

                openAddMaterialModal() {
                    this.editingUnitLocked = false;
                    this.materialForm = { id: null, name: '', sku: '', unit: 'pcs', current_stock: 0, minimum_stock: 10, cost_per_unit: 0 };
                    this.showMaterialModal = true;
                },

                editMaterial(item) {
                    this.editingUnitLocked = !!item.unit_locked;
                    this.materialForm = {
                        id: item.id,
                        name: item.name,
                        sku: item.sku || '',
                        unit: item.unit || 'pcs',
                        current_stock: Number(item.current_stock),
                        minimum_stock: Number(item.minimum_stock),
                        cost_per_unit: Number(item.cost_per_unit)
                    };
                    this.showMaterialModal = true;
                },

                saveMaterial() {
                    if (!this.materialForm.name || !this.materialForm.unit) {
                        this.addToast('Nama bahan dan satuan wajib diisi', 'error');
                        return;
                    }
                    this.isSavingMaterial = true;
                    window.oqariFetch('/admin/api/inventory/material', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify(this.materialForm)
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingMaterial = false;
                        if (data.success) {
                            this.addToast(data.message, 'success');
                            this.showMaterialModal = false;
                            this.fetchInventory();
                        } else {
                            this.addToast(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Gagal menyimpan bahan', 'error');
                        }
                    })
                    .catch(err => {
                        this.isSavingMaterial = false;
                        this.addToast('Terjadi kesalahan koneksi', 'error');
                    });
                },

                deleteMaterial(id) {
                    Swal.fire({
                        title: 'Hapus Bahan Baku?',
                        text: 'Bahan ini akan dihapus dari daftar inventori.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.oqariFetch('/admin/api/inventory/material/' + id, {
                                method: 'DELETE',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': getCsrfToken()
                                }
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    this.addToast(data.message, 'success');
                                    this.fetchInventory();
                                }
                            });
                        }
                    });
                },

                deleteSelectedMaterials() {
                    if (!this.selectedMaterialIds || this.selectedMaterialIds.length === 0) return;
                    const count = this.selectedMaterialIds.length;
                    Swal.fire({
                        title: `Hapus ${count} Bahan Baku?`,
                        text: `Sebanyak ${count} bahan terpilih akan dihapus dari daftar inventori.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#df5826',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: `Ya, Hapus (${count})`,
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.oqariFetch('/admin/api/inventory/materials/bulk-delete', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': getCsrfToken()
                                },
                                body: JSON.stringify({ ids: this.selectedMaterialIds })
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    this.addToast(data.message, 'success');
                                    this.selectedMaterialIds = [];
                                    this.fetchInventory();
                                } else {
                                    this.addToast(data.message || 'Gagal menghapus bahan terpilih', 'error');
                                }
                            })
                            .catch(err => {
                                this.addToast('Terjadi kesalahan koneksi', 'error');
                            });
                        }
                    });
                },

                openStockAdjustModal(materialId = null, defaultType = 'in') {
                    this.adjustForm = {
                        raw_material_id: materialId || (this.rawMaterials.length > 0 ? this.rawMaterials[0].id : ''),
                        type: defaultType || 'in',
                        amount: '',
                        notes: '',
                        new_cost_per_unit: ''
                    };
                    this.showAdjustModal = true;
                },

                quickRestock(item) {
                    this.openStockAdjustModal(item.id, 'in');
                },

                openManageStock(item) {
                    this.openStockAdjustModal(item.id, 'in');
                },

                submitStockAdjustment() {
                    if (!this.adjustForm.raw_material_id || this.adjustForm.amount === '' || !Number.isFinite(Number(this.adjustForm.amount)) || Number(this.adjustForm.amount) < 0 || (this.adjustForm.type !== 'adjustment' && Number(this.adjustForm.amount) === 0)) {
                        this.addToast('Pilih bahan dan masukkan jumlah yang valid', 'error');
                        return;
                    }
                    this.isSavingAdjustment = true;
                    window.oqariFetch('/admin/api/inventory/adjust', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify(this.adjustForm)
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingAdjustment = false;
                        if (data.success) {
                            this.addToast(data.message, 'success');
                            this.showAdjustModal = false;
                            this.fetchInventory();
                            this.loadMenu();
                        } else {
                            this.addToast(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Gagal menyesuaikan stok', 'error');
                        }
                    })
                    .catch(err => {
                        this.isSavingAdjustment = false;
                        this.addToast('Terjadi kesalahan koneksi', 'error');
                    });
                },

                showBulkUpload: false,
                isSavingBulk: false,
                draftMenus: [],
                categories: window.INITIAL_DATA.categories || [],
                rawMaterials: window.INITIAL_DATA.rawMaterials || [],
                initBulkUpload() {
                    // Always clear previous draft/edit state so "+ Tambah Menu" is never stuck in Edit mode
                    this.draftMenus = [];
                    this.addDraftRow();
                    this.showBulkUpload = true;
                },
                closeBulkUpload() {
                    this.showBulkUpload = false;
                    this.draftMenus = [];
                },
                addDraftRow() {
                    this.draftMenus.push({ 
                        id: null, 
                        name: '', 
                        price: '', 
                        discount_price: null,
                        discount_type: 'nominal',
                        discount_percent: null,
                        is_discount_active: false,
                        is_merchant_price_active: false,
                        merchant_prices: this.defaultMerchantPrices(),
                        categoryId: this.categories.length > 0 ? this.categories[0].id : '', 
                        desc: '',
                        imagePreview: null, 
                        imageFile: null,
                        has_addons: false,
                        modifier_group_ids: [],
                        has_recipes: false,
                        recipes: []
                    });
                },
                rawMaterialById(id) {
                    return (this.rawMaterials || []).find(m => Number(m.id) === Number(id)) || null;
                },
                addDraftRecipeRow(draft) {
                    if (!Array.isArray(draft.recipes)) draft.recipes = [];
                    const firstUnused = (this.rawMaterials || []).find(m => !draft.recipes.some(r => Number(r.raw_material_id) === Number(m.id)));
                    draft.recipes.push({
                        raw_material_id: firstUnused ? String(firstUnused.id) : '',
                        amount: 1
                    });
                },
                removeDraftRecipeRow(draft, rIdx) {
                    if (!Array.isArray(draft.recipes)) return;
                    draft.recipes.splice(rIdx, 1);
                },
                draftRecipeHpp(draft) {
                    if (!draft || !draft.has_recipes || !Array.isArray(draft.recipes)) return 0;
                    return draft.recipes.reduce((sum, r) => {
                        const mat = this.rawMaterialById(r.raw_material_id);
                        const qty = Number(r.amount || 0);
                        return sum + (mat && qty > 0 ? Number(mat.cost_per_unit || 0) * qty : 0);
                    }, 0);
                },
                defaultMerchantPrices(raw = null) {
                    const src = raw && typeof raw === 'object' ? raw : {};
                    const out = {};
                    ['GOJEK', 'SHOPEE', 'GRAB'].forEach(code => {
                        const entry = src[code] && typeof src[code] === 'object' ? src[code] : {};
                        out[code] = {
                            type: entry.type === 'percent' ? 'percent' : 'nominal',
                            value: entry.value !== undefined && entry.value !== null ? entry.value : '',
                            fee_type: entry.fee_type === 'nominal' ? 'nominal' : 'percent',
                            fee_value: entry.fee_value !== undefined && entry.fee_value !== null ? entry.fee_value : ''
                        };
                    });
                    return out;
                },
                merchantPreviewPrice(draft, code) {
                    const cfg = draft?.merchant_prices?.[code];
                    const val = Number(cfg?.value || 0);
                    if (!val || val <= 0) return null;
                    if (cfg.type === 'percent') {
                        const base = Number(draft.price || 0);
                        return base > 0 ? Math.round(base * (1 + (val / 100))) : null;
                    }
                    return val;
                },
                merchantEffectivePosPrice(draft, code) {
                    const custom = this.merchantPreviewPrice(draft, code);
                    if (custom !== null) return custom;
                    const base = Number(draft?.price || 0);
                    return base > 0 ? base : 0;
                },
                merchantFeeAmount(draft, code) {
                    const cfg = draft?.merchant_prices?.[code];
                    const feeVal = Number(cfg?.fee_value || 0);
                    const posPrice = this.merchantEffectivePosPrice(draft, code);
                    if (!feeVal || feeVal <= 0 || posPrice <= 0) return 0;
                    if (cfg?.fee_type === 'nominal') {
                        return Math.min(posPrice, feeVal);
                    }
                    return Math.round(posPrice * (feeVal / 100));
                },
                merchantNetPrice(draft, code) {
                    const posPrice = this.merchantEffectivePosPrice(draft, code);
                    if (posPrice <= 0) return 0;
                    return Math.max(0, posPrice - this.merchantFeeAmount(draft, code));
                },
                setDiscountType(draft, type) {
                    draft.discount_type = type;
                    const basePrice = Number(draft.price) || 0;
                    if (type === 'percent') {
                        if (basePrice > 0 && draft.discount_price !== null && draft.discount_price !== '' && Number(draft.discount_price) < basePrice) {
                            draft.discount_percent = Math.round(((basePrice - Number(draft.discount_price)) / basePrice) * 100);
                        } else if (draft.discount_percent) {
                            this.handleDiscountPercentInput(draft);
                        }
                    } else {
                        if (basePrice > 0 && draft.discount_percent > 0 && draft.discount_percent < 100) {
                            draft.discount_price = Math.round(basePrice * (1 - (draft.discount_percent / 100)));
                        }
                    }
                },
                handleDiscountPercentInput(draft) {
                    const basePrice = Number(draft.price) || 0;
                    const percent = Number(draft.discount_percent);
                    if (basePrice > 0 && percent > 0 && percent < 100) {
                        draft.discount_price = Math.round(basePrice * (1 - (percent / 100)));
                    } else if (!percent || percent <= 0) {
                        draft.discount_price = null;
                    }
                },
                handleDiscountPriceInput(draft) {
                    const basePrice = Number(draft.price) || 0;
                    const discPrice = Number(draft.discount_price);
                    if (basePrice > 0 && discPrice > 0 && discPrice < basePrice) {
                        draft.discount_percent = Math.round(((basePrice - discPrice) / basePrice) * 100);
                    } else {
                        draft.discount_percent = null;
                    }
                },
                handleBasePriceChange(draft) {
                    const basePrice = Number(draft.price) || 0;
                    if (draft.discount_type === 'percent' && draft.discount_percent > 0 && draft.discount_percent < 100) {
                        draft.discount_price = Math.round(basePrice * (1 - (draft.discount_percent / 100)));
                    } else if (draft.discount_price > 0 && basePrice > 0 && Number(draft.discount_price) < basePrice) {
                        draft.discount_percent = Math.round(((basePrice - Number(draft.discount_price)) / basePrice) * 100);
                    }
                },
                removeDraftRow(index) {
                    this.draftMenus.splice(index, 1);
                    if (this.draftMenus.length === 0) this.addDraftRow();
                },
                removeDraftImage(index) {
                    if (this.draftMenus[index]) {
                        this.draftMenus[index].imagePreview = null;
                        this.draftMenus[index].imageFile = null;
                    }
                },
                handleDraftImageUpload(event, index) {
                    const file = event.target.files[0];
                    if (!file) return;
                    if (file.size > 5 * 1024 * 1024) {
                        this.addToast('Ukuran gambar maksimal 5MB', 'error');
                        return;
                    }
                    this.draftMenus[index].imageFile = file;
                    const reader = new FileReader();
                    reader.onload = (e) => { this.draftMenus[index].imagePreview = e.target.result; };
                    reader.readAsDataURL(file);
                },
                downloadExcelTemplate() {
                    if (typeof XLSX !== 'undefined') {
                        try {
                            const wb = XLSX.utils.book_new();

                            // Sheet 1: Template Menu
                            const menuData = [
                                ['Nama Menu', 'Kategori', 'Harga', 'Deskripsi'],
                                ['Americano', 'Coffee', 22000, 'Espresso dengan air panas'],
                                ['Caffe Latte', 'Coffee', 28000, 'Espresso dengan steamed milk lembut'],
                                ['Matcha Latte', 'Drinks', 30000, 'Matcha Jepang murni dengan susu segar'],
                                ['Butter Croissant', 'Pastry', 24000, 'Pastry renyah dengan butter premium'],
                                ['Beef Burger', 'Main Course', 45000, 'Patty daging sapi gurih dengan saus spesial'],
                                ['Nasi Goreng Spesial', 'Main Course', 45000, 'Nasi goreng lezat dengan rempah pilihan dan telur']
                            ];

                            const wsMenu = XLSX.utils.aoa_to_sheet(menuData);
                            wsMenu['!cols'] = [
                                { wch: 28 }, // Nama Menu
                                { wch: 20 }, // Kategori
                                { wch: 16 }, // Harga
                                { wch: 50 }  // Deskripsi
                            ];

                            XLSX.utils.book_append_sheet(wb, wsMenu, 'Template Menu');

                            // Sheet 2: Petunjuk
                            const guideData = [
                                ['PANDUAN FORMAT BULK UPLOAD MENU'],
                                [''],
                                ['Kolom', 'Status', 'Tipe Data', 'Penjelasan & Contoh'],
                                ['Nama Menu', 'Wajib', 'Teks', 'Nama menu makanan atau minuman. Contoh: Americano, Beef Burger'],
                                ['Kategori', 'Wajib', 'Teks', 'Kategori menu (Coffee, Drinks, Pastry, Main Course). Jika belum ada di sistem, otomatis dibuatkan.'],
                                ['Harga', 'Wajib', 'Angka', 'Harga jual dalam rupiah tanpa tanda titik/koma/simbol Rp. Contoh: 25000'],
                                ['Deskripsi', 'Opsional', 'Teks', 'Deskripsi singkat menu. Contoh: Espresso dengan air panas'],
                                [''],
                                ['CATATAN:'],
                                ['1. Jangan mengubah nama kolom pada baris 1 Sheet "Template Menu".'],
                                ['2. Tambahkan data menu baru mulai dari baris berikutnya.'],
                                ['3. Simpan file sebagai file Excel (.xlsx) dan upload kembali pada menu Bulk Upload Excel.']
                            ];

                            const wsGuide = XLSX.utils.aoa_to_sheet(guideData);
                            wsGuide['!cols'] = [
                                { wch: 18 },
                                { wch: 12 },
                                { wch: 14 },
                                { wch: 80 }
                            ];

                            XLSX.utils.book_append_sheet(wb, wsGuide, 'Petunjuk');

                            XLSX.writeFile(wb, 'template_menu_oqari.xlsx');
                            this.addToast('Template Excel berhasil diunduh. Silakan isi dan upload kembali.', 'info');
                            return;
                        } catch (err) {
                            console.error('Error generating Excel in browser:', err);
                        }
                    }

                    // Fallback ke download route Laravel
                    const link = document.createElement('a');
                    link.href = window.INITIAL_DATA?.routes?.menuTemplateExcel || '/admin/menu/template/excel';
                    link.setAttribute('download', 'template_menu_oqari.xlsx');
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    this.addToast('Template Excel berhasil diunduh. Silakan isi dan upload kembali.', 'info');
                },
                downloadCsvTemplate() {
                    this.downloadExcelTemplate();
                },
                handleFileUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    const fileName = (file.name || '').toLowerCase();
                    const isExcel = fileName.endsWith('.xlsx') || fileName.endsWith('.xls');

                    if (isExcel && typeof XLSX !== 'undefined') {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            try {
                                const data = new Uint8Array(e.target.result);
                                const workbook = XLSX.read(data, { type: 'array' });
                                if (!workbook.SheetNames || workbook.SheetNames.length === 0) {
                                    this.addToast('File Excel tidak memiliki lembar kerja (sheet).', 'error');
                                    return;
                                }

                                const sheetName = workbook.SheetNames.includes('Template Menu') ? 'Template Menu' : workbook.SheetNames[0];
                                const worksheet = workbook.Sheets[sheetName];
                                const rawRows = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: '' });

                                if (!rawRows || rawRows.length === 0) {
                                    this.addToast('File Excel kosong.', 'error');
                                    return;
                                }

                                let headerIdx = -1;
                                for (let r = 0; r < Math.min(rawRows.length, 10); r++) {
                                    const rowTexts = (rawRows[r] || []).map(c => String(c).toLowerCase().replace(/[^a-z0-9]/g, ''));
                                    const hasName = rowTexts.some(h => h.includes('nama') || h.includes('name') || h.includes('menu') || h.includes('item'));
                                    const hasPrice = rowTexts.some(h => h.includes('harga') || h.includes('price') || h.includes('nominal'));
                                    if (hasName || hasPrice) {
                                        headerIdx = r;
                                        break;
                                    }
                                }

                                if (headerIdx === -1) headerIdx = 0;

                                const headers = (rawRows[headerIdx] || []).map(h => String(h).toLowerCase().replace(/[^a-z0-9]/g, ''));
                                let nameIdx = headers.findIndex(h => h.includes('nama') || h.includes('name') || h.includes('menu') || h.includes('item'));
                                let catIdx = headers.findIndex(h => h.includes('kategori') || h.includes('category') || h.includes('cat'));
                                let priceIdx = headers.findIndex(h => h.includes('harga') || h.includes('price') || h.includes('nominal'));
                                let descIdx = headers.findIndex(h => h.includes('deskripsi') || h.includes('desc') || h.includes('description') || h.includes('ket'));

                                if (nameIdx === -1) nameIdx = 0;
                                if (catIdx === -1) catIdx = 1;
                                if (priceIdx === -1) priceIdx = 2;
                                if (descIdx === -1) descIdx = 3;

                                const newDrafts = [];
                                for (let i = headerIdx + 1; i < rawRows.length; i++) {
                                    const cols = rawRows[i];
                                    if (!cols || cols.length === 0) continue;

                                    const name = cols[nameIdx] !== undefined ? String(cols[nameIdx]).trim() : '';
                                    if (!name) continue;

                                    if (name.toLowerCase().startsWith('catatan') || name.toLowerCase().startsWith('panduan')) continue;

                                    const catRaw = (cols[catIdx] !== undefined ? String(cols[catIdx]).trim() : '') || 'Coffee';
                                    const priceRaw = cols[priceIdx] !== undefined ? String(cols[priceIdx]).replace(/[^0-9]/g, '') : '0';
                                    const price = parseInt(priceRaw, 10) || 0;
                                    const desc = (descIdx !== -1 && cols[descIdx] !== undefined) ? String(cols[descIdx]).trim() : '';

                                    let matchedCatId = '';
                                    const foundCat = this.categories.find(c => c.name && c.name.toLowerCase() === catRaw.toLowerCase());
                                    if (foundCat) {
                                        matchedCatId = foundCat.id;
                                    } else {
                                        matchedCatId = catRaw;
                                    }

                                    newDrafts.push({
                                        id: null,
                                        name: name,
                                        categoryId: matchedCatId,
                                        price: price,
                                        desc: desc,
                                        imagePreview: null,
                                        imageFile: null
                                    });
                                }

                                if (newDrafts.length > 0) {
                                    if (this.draftMenus.length === 1 && !this.draftMenus[0].name && !this.draftMenus[0].price) {
                                        this.draftMenus = [];
                                    }
                                    this.draftMenus.push(...newDrafts);
                                    this.addToast(`Berhasil memuat ${newDrafts.length} menu dari file Excel! Periksa data dan klik Publish Menu.`, 'success');
                                } else {
                                    this.addToast('Tidak ada data menu yang valid ditemukan di dalam file Excel.', 'error');
                                }
                            } catch (err) {
                                console.error('Excel parse error:', err);
                                this.addToast('Gagal memproses file Excel: ' + (err.message || 'Format tidak didukung'), 'error');
                            } finally {
                                event.target.value = '';
                            }
                        };
                        reader.readAsArrayBuffer(file);
                    } else {
                        // Fallback CSV parsing
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            try {
                                const text = e.target.result;
                                if (!text || text.trim() === '') {
                                    this.addToast('File CSV/Excel kosong', 'error');
                                    return;
                                }

                                const lines = text.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);
                                if (lines.length < 2) {
                                    this.addToast('File harus memiliki baris judul dan minimal 1 baris data', 'error');
                                    return;
                                }

                                const headerLine = lines[0];
                                const commaCount = (headerLine.match(/,/g) || []).length;
                                const semiCount = (headerLine.match(/;/g) || []).length;
                                const delimiter = semiCount > commaCount ? ';' : ',';

                                const parseLine = (lineStr) => {
                                    const row = [];
                                    let current = '';
                                    let inQuotes = false;
                                    for (let i = 0; i < lineStr.length; i++) {
                                        const c = lineStr[i];
                                        if (c === '"') {
                                            if (inQuotes && lineStr[i + 1] === '"') {
                                                current += '"';
                                                i++;
                                            } else {
                                                inQuotes = !inQuotes;
                                            }
                                        } else if (c === delimiter && !inQuotes) {
                                            row.push(current.trim());
                                            current = '';
                                        } else {
                                            current += c;
                                        }
                                    }
                                    row.push(current.trim());
                                    return row;
                                };

                                const headers = parseLine(headerLine).map(h => h.toLowerCase().replace(/[^a-z0-9]/g, ''));

                                let nameIdx = headers.findIndex(h => h.includes('nama') || h.includes('name') || h.includes('menu') || h.includes('item'));
                                let catIdx = headers.findIndex(h => h.includes('kategori') || h.includes('category') || h.includes('cat'));
                                let priceIdx = headers.findIndex(h => h.includes('harga') || h.includes('price') || h.includes('nominal'));
                                let descIdx = headers.findIndex(h => h.includes('deskripsi') || h.includes('desc') || h.includes('description') || h.includes('ket'));

                                if (nameIdx === -1) nameIdx = 0;
                                if (catIdx === -1) catIdx = 1;
                                if (priceIdx === -1) priceIdx = 2;
                                if (descIdx === -1) descIdx = 3;

                                const newDrafts = [];
                                for (let i = 1; i < lines.length; i++) {
                                    const cols = parseLine(lines[i]);
                                    const name = cols[nameIdx] ? cols[nameIdx].replace(/^["']|["']$/g, '').trim() : '';
                                    if (!name) continue;

                                    const catRaw = (cols[catIdx] ? cols[catIdx].replace(/^["']|["']$/g, '').trim() : '') || 'Coffee';
                                    const priceRaw = cols[priceIdx] ? String(cols[priceIdx]).replace(/[^0-9]/g, '') : '0';
                                    const price = parseInt(priceRaw, 10) || 0;
                                    const desc = (descIdx !== -1 && cols[descIdx]) ? cols[descIdx].replace(/^["']|["']$/g, '').trim() : '';

                                    let matchedCatId = '';
                                    const foundCat = this.categories.find(c => c.name && c.name.toLowerCase() === catRaw.toLowerCase());
                                    if (foundCat) {
                                        matchedCatId = foundCat.id;
                                    } else {
                                        matchedCatId = catRaw;
                                    }

                                    newDrafts.push({
                                        id: null,
                                        name: name,
                                        categoryId: matchedCatId,
                                        price: price,
                                        desc: desc,
                                        imagePreview: null,
                                        imageFile: null
                                    });
                                }

                                if (newDrafts.length > 0) {
                                    if (this.draftMenus.length === 1 && !this.draftMenus[0].name && !this.draftMenus[0].price) {
                                        this.draftMenus = [];
                                    }
                                    this.draftMenus.push(...newDrafts);
                                    this.addToast(`Berhasil memuat ${newDrafts.length} menu dari file! Periksa data dan klik Publish Menu.`, 'success');
                                } else {
                                    this.addToast('Tidak ada data menu yang valid ditemukan di dalam file.', 'error');
                                }
                            } catch (err) {
                                console.error('CSV parse error:', err);
                                this.addToast('Gagal memproses file: Format tidak didukung', 'error');
                            } finally {
                                event.target.value = '';
                            }
                        };
                        reader.readAsText(file);
                    }
                },
                handleCSVUpload(event) {
                    this.handleFileUpload(event);
                },
                saveBulkMenu() {
                    const validItems = this.draftMenus.filter(m => m.name && m.name.trim() !== '' && m.price !== '' && !isNaN(Number(m.price)));
                    if (validItems.length === 0) {
                        this.addToast('Mohon isi minimal Nama dan Harga menu', 'error');
                        return;
                    }
                    
                    this.isSavingBulk = true;
                    let formData = new FormData();
                    validItems.forEach((item, index) => {
                        if (item.id) formData.append(`items[${index}][id]`, item.id);
                        formData.append(`items[${index}][name]`, item.name.trim());
                        formData.append(`items[${index}][price]`, item.price);
                        formData.append(`items[${index}][category_id]`, item.categoryId);
                        formData.append(`items[${index}][category_name]`, item.categoryId);
                        formData.append(`items[${index}][discount_price]`, (item.discount_price !== undefined && item.discount_price !== null && item.discount_price !== '') ? item.discount_price : '');
                        formData.append(`items[${index}][is_discount_active]`, item.is_discount_active ? '1' : '0');
                        formData.append(`items[${index}][is_merchant_price_active]`, item.is_merchant_price_active ? '1' : '0');
                        formData.append(`items[${index}][merchant_prices]`, JSON.stringify(item.merchant_prices || {}));
                        if (item.desc) formData.append(`items[${index}][description]`, item.desc);
                        if (item.imageFile) formData.append(`images[${index}]`, item.imageFile);
                        if (item.has_addons && Array.isArray(item.modifier_group_ids)) {
                            item.modifier_group_ids.forEach((gid, gIdx) => {
                                formData.append(`items[${index}][modifier_group_ids][${gIdx}]`, gid);
                            });
                        } else {
                            formData.append(`items[${index}][modifier_group_ids]`, '[]');
                        }
                        const cleanRecipes = (item.has_recipes && Array.isArray(item.recipes))
                            ? item.recipes
                                .filter(r => r.raw_material_id && Number(r.amount) > 0)
                                .map(r => ({ raw_material_id: Number(r.raw_material_id), amount: Number(r.amount) }))
                            : [];
                        formData.append(`items[${index}][recipes]`, JSON.stringify(cleanRecipes));
                    });

                    window.oqariFetch('/admin/api/menu/bulk', {
                        method: 'POST',
                        headers: { 
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken() 
                        },
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingBulk = false;
                        if (data.success) {
                            if (data.categories && Array.isArray(data.categories)) {
                                this.categories = data.categories;
                            }
                            if (data.menus && Array.isArray(data.menus)) {
                                data.menus.forEach(savedItem => {
                                    const formatted = {
                                        id: savedItem.id,
                                        name: savedItem.name,
                                        price: Number(savedItem.price),
                                        discount_price: savedItem.discount_price !== null && savedItem.discount_price !== undefined ? Number(savedItem.discount_price) : null,
                                        is_discount_active: Boolean(savedItem.is_discount_active),
                                        is_merchant_price_active: Boolean(savedItem.is_merchant_price_active),
                                        merchant_prices: savedItem.merchant_prices || null,
                                        effective_price: Number(savedItem.effective_price || savedItem.price),
                                        discount_percentage: savedItem.discount_percentage || null,
                                        has_active_discount: Boolean(savedItem.has_active_discount),
                                        category_name: savedItem.category ? savedItem.category.name : (savedItem.category_name || 'Coffee'),
                                        categoryId: savedItem.category_id,
                                        category_id: savedItem.category_id,
                                        cogs: Number(savedItem.cogs || 0),
                                        recipes: savedItem.recipes || [],
                                        modifier_groups: savedItem.modifier_groups || savedItem.modifierGroups || [],
                                        is_sold_out: savedItem.is_sold_out,
                                        image: savedItem.image_url ? (savedItem.image_url + '?v=' + Date.now()) : null,
                                        desc: savedItem.description || ''
                                    };
                                    const existingIdx = this.menuItems.findIndex(m => m.id === savedItem.id);
                                    if (existingIdx !== -1) {
                                        this.menuItems[existingIdx] = Object.assign({}, this.menuItems[existingIdx], formatted);
                                    } else {
                                        this.menuItems.unshift(formatted);
                                    }
                                });
                            }
                            this.addToast('Berhasil menyimpan menu!', 'success');
                            this.showBulkUpload = false;
                            this.draftMenus = [];
                        } else {
                            this.addToast(data.message || 'Gagal menyimpan menu', 'error');
                        }
                    }).catch(err => {
                        this.isSavingBulk = false;
                        this.addToast('Terjadi kesalahan saat menyimpan menu', 'error');
                    });
                },
                toasts: [],
                addToast(message, type = 'success') {
                    const id = Date.now();
                    this.toasts.push({ id, message, type });
                    setTimeout(() => {
                        this.removeToast(id);
                    }, 3000);
                },
                removeToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },
                brandColorOptions: window.OQARI_THEME.primaryOptions,
                fontOptions: [
                    { id: 'poppins', name: 'Poppins', category: 'Modern Sans', family: "'Poppins', sans-serif", preview: 'Modern, bersih & mudah dibaca' },
                    { id: 'playfair', name: 'Playfair Display', category: 'Elegan Serif', family: "'Playfair Display', serif", preview: 'Elegan, mewah & klasik' },
                    { id: 'nunito', name: 'Nunito', category: 'Rounded Sans', family: "'Nunito', sans-serif", preview: 'Ramah, hangat & santai' },
                    { id: 'jakarta', name: 'Plus Jakarta Sans', category: 'Trendy Sans', family: "'Plus Jakarta Sans', sans-serif", preview: 'Dinamis, bersih & profesional' },
                    { id: 'lora', name: 'Lora', category: 'Bistro Serif', family: "'Lora', serif", preview: 'Artisan bistro & coffeehouse' },
                    { id: 'cinzel', name: 'Cinzel', category: 'Luxury Display', family: "'Cinzel', serif", preview: 'Eksklusif, megah & berkelas' },
                    { id: 'montserrat', name: 'Montserrat', category: 'Urban Sans', family: "'Montserrat', sans-serif", preview: 'Tegas, urban & kontemporer' },
                    { id: 'oswald', name: 'Oswald', category: 'Industrial Display', family: "'Oswald', sans-serif", preview: 'BOLD ROASTERY & ESPRESSO' },
                    { id: 'caveat', name: 'Caveat', category: 'Handwritten', family: "'Caveat', cursive", preview: 'Sentuhan kapur tulis papan cafe' },
                    { id: 'quicksand', name: 'Quicksand', category: 'Soft Casual', family: "'Quicksand', sans-serif", preview: 'Lembut, manis & dessert bakery' },
                    { id: 'cormorant', name: 'Cormorant Garamond', category: 'Vintage Serif', family: "'Cormorant Garamond', serif", preview: 'Klasik Eropa & warisan cafe' },
                    { id: 'inter', name: 'Inter', category: 'Minimalist Sans', family: "'Inter', sans-serif", preview: 'Ultra minimalis & presisi tinggi' },
                ],
                getFontFamilyCss(key) {
                    const found = this.fontOptions.find(f => f.id === key);
                    return found ? found.family : "'Poppins', sans-serif";
                },
                getFontName(key) {
                    const found = this.fontOptions.find(f => f.id === key);
                    return found ? found.name : (key ? key.charAt(0).toUpperCase() + key.slice(1) : 'Poppins');
                },
                getFontCategory(key) {
                    const found = this.fontOptions.find(f => f.id === key);
                    return found ? found.category : 'Sans-serif';
                },
                allShopProducts: (window.INITIAL_DATA.shopProducts || []).map(p => {
                    const price = Number(p.price || 0);
                    const discPrice = (p.discount_price !== null && p.discount_price !== undefined && p.discount_price !== '') ? Number(p.discount_price) : null;
                    const isDiscActive = Boolean(p.is_discount_active);
                    const hasDiscount = isDiscActive && discPrice !== null && discPrice > 0 && discPrice < price;
                    const effectivePrice = hasDiscount ? discPrice : price;
                    const discountPct = hasDiscount ? Math.round(((price - discPrice) / price) * 100) : null;
                    return {
                        ...p,
                        price,
                        discount_price: discPrice,
                        is_discount_active: isDiscActive,
                        effective_price: effectivePrice,
                        discount_percentage: discountPct,
                        has_active_discount: hasDiscount,
                        image_url: p.image_url || (p.image_path ? (p.image_path.startsWith('http') || p.image_path.startsWith('/') ? p.image_path : (p.image_path.startsWith('uploads/') ? '/' + p.image_path : '/uploads/' + p.image_path)) : null),
                        is_best_seller: Boolean(p.is_best_seller)
                    };
                }),
                bestSellerSearch: '',
                bestSellerFilter: 'all',
                get filteredBestSellerProducts() {
                    let prods = this.allShopProducts || [];
                    if (this.bestSellerFilter === 'selected') {
                        prods = prods.filter(p => this.settings.best_seller_ids.includes(p.id));
                    }
                    if (this.bestSellerSearch && this.bestSellerSearch.trim() !== '') {
                        const q = this.bestSellerSearch.toLowerCase().trim();
                        prods = prods.filter(p => p.name.toLowerCase().includes(q) || (p.category && p.category.name && p.category.name.toLowerCase().includes(q)));
                    }
                    return prods;
                },
                toggleBestSeller(productId) {
                    const id = Number(productId);
                    const idx = this.settings.best_seller_ids.indexOf(id);
                    if (idx > -1) {
                        this.settings.best_seller_ids.splice(idx, 1);
                    } else {
                        this.settings.best_seller_ids.push(id);
                    }
                    const prod = this.allShopProducts.find(p => p.id === id);
                    if (prod) {
                        prod.is_best_seller = this.settings.best_seller_ids.includes(id);
                    }
                },
                handleBgImageUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    if (file.size > 5 * 1024 * 1024) {
                        this.addToast('Ukuran gambar latar maksimal 5MB!', 'error');
                        return;
                    }
                    this.settings.backgroundImageFile = file;
                    this.settings.removeBackgroundImage = false;
                    this.settings.background_type = 'image';
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.settings.backgroundImagePreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                removeBgImage() {
                    this.settings.backgroundImageFile = null;
                    this.settings.backgroundImagePreview = null;
                    this.settings.removeBackgroundImage = true;
                    if (this.settings.background_type === 'image') {
                        this.settings.background_type = 'pattern';
                    }
                },
                settings: {
                    name: window.INITIAL_DATA.shop?.name || '',
                    slug: window.INITIAL_DATA.shop?.slug || '',
                    primary_color: window.INITIAL_DATA.shop?.primary_color || window.OQARI_THEME.primary,
                    logoPreview: window.INITIAL_DATA.shop?.logo_url ? window.INITIAL_DATA.shop.logo_url : '',
                    logoFile: null,
                    slogan: window.INITIAL_DATA.shop?.slogan || '',
                    is_open: window.INITIAL_DATA.shop?.is_open ?? true,
                    allow_negative_stock: Boolean(window.INITIAL_DATA.shop?.allow_negative_stock ?? false),
                    theme_style: ['list', 'grid', 'compact', 'cards', 'sticker', 'bistro'].includes(window.INITIAL_DATA.shop?.theme_style) ? window.INITIAL_DATA.shop?.theme_style : 'list',
                    ordering_mode: ['qr_menu', 'pickup_only'].includes(window.INITIAL_DATA.shop?.ordering_mode) ? window.INITIAL_DATA.shop?.ordering_mode : 'qr_menu',
                    sales_modes: (Array.isArray(window.INITIAL_DATA.shop?.sales_modes) && window.INITIAL_DATA.shop.sales_modes.length > 0)
                        ? window.INITIAL_DATA.shop.sales_modes
                        : ['TAKEAWAY', 'DELIVERY'],
                    font_family: window.INITIAL_DATA.shop?.font_family || 'poppins',
                    title_font_family: window.INITIAL_DATA.shop?.title_font_family || 'poppins',
                    receipt_header: window.INITIAL_DATA.shop?.receipt_header || '',
                    receipt_footer: window.INITIAL_DATA.shop?.receipt_footer || 'Terima kasih atas kunjungan Anda!\nSilakan datang kembali.',
                    receipt_settings: Object.assign({
                        show_logo: true,
                        show_address: true,
                        show_phone: true,
                        show_social: true,
                        show_wifi: false,
                        wifi_ssid: '',
                        wifi_password: '',
                        show_qr: false,
                        qr_type: 'menu',
                        paper_width: '58mm',
                        font_size: (() => {
                            const raw = window.INITIAL_DATA.shop?.receipt_settings?.font_size;
                            if (raw === 'small') return 10;
                            if (raw === 'large') return 14;
                            if (raw === 'normal' || raw === undefined || raw === null || raw === '') return 12;
                            const num = Number(raw);
                            return Number.isFinite(num) ? Math.min(16, Math.max(9, Math.round(num))) : 12;
                        })(),
                        kitchen_ticket_title: 'TIKET PESANAN DAPUR',
                        kitchen_show_prices: false,
                        kitchen_font_size: 'normal',
                        kitchen_highlight_notes: true,
                        kitchen_show_cashier: true
                    }, window.INITIAL_DATA.shop?.receipt_settings || {}),
                    printers: (window.INITIAL_DATA.shop?.printers && window.INITIAL_DATA.shop?.printers.length > 0)
                        ? window.INITIAL_DATA.shop.printers
                        : ((window.INITIAL_DATA.shop?.printer_settings && window.INITIAL_DATA.shop?.printer_settings.length > 0)
                            ? window.INITIAL_DATA.shop.printer_settings
                            : [
                                { id: 1, name: 'Printer Kasir Utama', location: 'cashier', connection_type: 'browser', ip_address: '', port: 9100, paper_width: '58mm', category_ids: [], is_active: true, auto_print: true },
                                { id: 2, name: 'Printer Dapur / Bar', location: 'kitchen', connection_type: 'browser', ip_address: '', port: 9100, paper_width: '58mm', category_ids: [], is_active: true, auto_print: false }
                            ]),
                    receiptPreviewTab: 'customer',
                    discount_settings: Object.assign({
                        is_enabled: true,
                        allow_custom: true,
                        show_highlight_menu: true,
                        show_discount_section: true,
                        show_discount_badge: true,
                        highlight_title: 'Menu Rekomendasi Pilihan',
                        presets: [
                            { id: 'p1', name: '5%', type: 'percentage', value: 5 },
                            { id: 'p2', name: '10%', type: 'percentage', value: 10 },
                            { id: 'p3', name: '15%', type: 'percentage', value: 15 },
                            { id: 'p4', name: '20%', type: 'percentage', value: 20 },
                            { id: 'p5', name: 'Rp 5.000', type: 'fixed', value: 5000 },
                            { id: 'p6', name: 'Rp 10.000', type: 'fixed', value: 10000 }
                        ]
                    }, window.INITIAL_DATA.shop?.discount_settings || {}),
                    instagram_link: window.INITIAL_DATA.shop?.instagram_link || '',
                    tiktok_link: window.INITIAL_DATA.shop?.tiktok_link || '',
                    social_settings: Object.assign({
                        show_whatsapp: true,
                        show_instagram: true,
                        show_tiktok: true,
                        show_maps: true
                    }, window.INITIAL_DATA.shop?.social_settings || {}),
                    landing_page_settings: Object.assign({
                        enabled: true,
                        admin_whatsapp: '085252035523',
                        headline: '',
                        subheadline: '',
                        template: ''
                    }, window.INITIAL_DATA.shop?.landing_page_settings || {}),
                    whatsapp_number: window.INITIAL_DATA.shop?.whatsapp_number || '',
                    maps_link: window.INITIAL_DATA.shop?.maps_link || '',
                    is_banner_active: window.INITIAL_DATA.shop?.is_banner_active ?? true,
                    banners: (window.INITIAL_DATA.shop?.banners || []).map(b => b ? (b.startsWith('http') || b.startsWith('/') ? b : (b.startsWith('uploads/') ? '/' + b : '/uploads/' + b)) : null).concat([null, null, null, null, null]).slice(0, 5),
                    bannerFiles: [null, null, null, null, null],
                    bannerPaths: (window.INITIAL_DATA.shop?.banners || []).concat([null, null, null, null, null]).slice(0, 5),
                    background_type: window.INITIAL_DATA.shop?.background_type || 'pattern',
                    background_pattern: window.INITIAL_DATA.shop?.background_pattern || 'dots',
                    background_color: window.INITIAL_DATA.shop?.background_color || '#fdfbf7',
                    background_overlay_opacity: window.INITIAL_DATA.shop?.background_overlay_opacity ?? 85,
                    backgroundImagePreview: window.INITIAL_DATA.shop?.background_image_url || null,
                    backgroundImageFile: null,
                    removeBackgroundImage: false,
                    best_seller_ids: (window.INITIAL_DATA.shopProducts || []).filter(p => p.is_best_seller).map(p => p.id),
                    operating_hours: window.INITIAL_DATA.shop?.operating_hours || {
                        monday: { open: '08:00', close: '22:00', is_closed: false },
                        tuesday: { open: '08:00', close: '22:00', is_closed: false },
                        wednesday: { open: '08:00', close: '22:00', is_closed: false },
                        thursday: { open: '08:00', close: '22:00', is_closed: false },
                        friday: { open: '08:00', close: '22:00', is_closed: false },
                        saturday: { open: '08:00', close: '22:00', is_closed: false },
                        sunday: { open: '08:00', close: '22:00', is_closed: false },
                    }
                },
                isSavingSettings: false,
                operatingHours: (() => {
                    const raw = window.INITIAL_DATA.shop?.operating_hours;
                    const defWeekly = {
                        monday: { open: '08:00', close: '22:00', is_closed: false },
                        tuesday: { open: '08:00', close: '22:00', is_closed: false },
                        wednesday: { open: '08:00', close: '22:00', is_closed: false },
                        thursday: { open: '08:00', close: '21:00', is_closed: false },
                        friday: { open: '08:00', close: '23:00', is_closed: false },
                        saturday: { open: '08:00', close: '23:00', is_closed: false },
                        sunday: { open: '08:00', close: '22:00', is_closed: true }
                    };
                    let weekly = { ...defWeekly };
                    if (raw?.weekly && typeof raw.weekly === 'object') {
                        weekly = { ...defWeekly, ...raw.weekly };
                    } else if (raw?.monday) {
                        weekly = { ...defWeekly, ...raw };
                    }
                    return {
                        weekly: weekly,
                        holidays: Array.isArray(raw?.holidays) ? JSON.parse(JSON.stringify(raw.holidays)) : [
                            { date: '2026-08-17', name: 'Hari Kemerdekaan', is_closed: true },
                            { date: '2026-12-25', name: 'Hari Natal', is_closed: true }
                        ],
                        timezone: raw?.timezone || 'Asia/Jakarta',
                        auto_close: raw?.auto_close ?? true,
                        allow_preorder: raw?.allow_preorder ?? false
                    };
                })(),
                originalOperatingHours: null,
                isSavingHours: false,
                showHolidayModal: false,
                newHoliday: { date: '', name: '', is_closed: true },
                timeOptions: [
                    '06:00', '06:30', '07:00', '07:30', '08:00', '08:30', '09:00', '09:30',
                    '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '13:30',
                    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
                    '18:00', '18:30', '19:00', '19:30', '20:00', '20:30', '21:00', '21:30',
                    '22:00', '22:30', '23:00', '23:30', '23:59', '00:00', '01:00', '02:00'
                ],
                daysList: [
                    { key: 'monday', label: 'Senin' },
                    { key: 'tuesday', label: 'Selasa' },
                    { key: 'wednesday', label: 'Rabu' },
                    { key: 'thursday', label: 'Kamis' },
                    { key: 'friday', label: 'Jumat' },
                    { key: 'saturday', label: 'Sabtu' },
                    { key: 'sunday', label: 'Minggu' }
                ],
                get todayFormatted() {
                    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const now = new Date();
                    return days[now.getDay()] + ', ' + String(now.getDate()).padStart(2, '0') + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
                },
                get currentDayKey() {
                    const dayKeys = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
                    return dayKeys[new Date().getDay()];
                },
                get todaySchedule() {
                    return this.operatingHours?.weekly?.[this.currentDayKey] || { open: '08:00', close: '22:00', is_closed: false };
                },
                get tzShort() {
                    if (this.operatingHours?.timezone === 'Asia/Makassar') return 'WITA';
                    if (this.operatingHours?.timezone === 'Asia/Jayapura') return 'WIT';
                    return 'WIB';
                },
                formatHolidayDate(dateStr) {
                    if (!dateStr) return '';
                    try {
                        const parts = dateStr.split('-');
                        if (parts.length === 3) {
                            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                            const day = parseInt(parts[2], 10);
                            const m = parseInt(parts[1], 10) - 1;
                            const y = parts[0];
                            return day + ' ' + (months[m] || parts[1]) + ' ' + y;
                        }
                        return dateStr;
                    } catch(e) {
                        return dateStr;
                    }
                },
                openAddHolidayModal() {
                    this.newHoliday = {
                        date: new Date().toISOString().split('T')[0],
                        name: '',
                        is_closed: true
                    };
                    this.showHolidayModal = true;
                },
                addHoliday() {
                    if (!this.newHoliday.date || !this.newHoliday.name.trim()) {
                        this.addToast('Tanggal dan keterangan wajib diisi!', 'error');
                        return;
                    }
                    if (!this.operatingHours.holidays) {
                        this.operatingHours.holidays = [];
                    }
                    this.operatingHours.holidays.push({
                        date: this.newHoliday.date,
                        name: this.newHoliday.name.trim(),
                        is_closed: Boolean(this.newHoliday.is_closed)
                    });
                    this.operatingHours.holidays.sort((a, b) => new Date(a.date) - new Date(b.date));
                    this.showHolidayModal = false;
                    this.addToast('Tanggal khusus berhasil ditambahkan!', 'success');
                },
                removeHoliday(idx) {
                    this.operatingHours.holidays.splice(idx, 1);
                    this.addToast('Tanggal khusus dihapus', 'info');
                },
                resetOperatingHours() {
                    if (this.originalOperatingHours) {
                        this.operatingHours = JSON.parse(JSON.stringify(this.originalOperatingHours));
                        this.addToast('Jadwal operasional dikembalikan ke kondisi sebelumnya', 'info');
                    }
                },
                saveOperatingHours() {
                    this.isSavingHours = true;
                    window.oqariFetch('/admin/api/operating-hours', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({ operating_hours: this.operatingHours })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingHours = false;
                        if (data.success) {
                            this.addToast('Jadwal operasional berhasil disimpan!', 'success');
                            this.originalOperatingHours = JSON.parse(JSON.stringify(this.operatingHours));
                            if (window.INITIAL_DATA.shop) {
                                window.INITIAL_DATA.shop.operating_hours = JSON.parse(JSON.stringify(this.operatingHours));
                            }
                            this.settings.operating_hours = this.operatingHours;
                        } else {
                            this.addToast(data.message || 'Gagal menyimpan jadwal operasional', 'error');
                        }
                    })
                    .catch(err => {
                        this.isSavingHours = false;
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    });
                },
                get filteredMenuItems() {
                    let items = [...this.menuItems];
                    if (this.activeMenuFilter !== 'all') {
                        items = items.filter(m => {
                            if (m.categoryId == this.activeMenuFilter) return true;
                            if (String(m.categoryId).toLowerCase() === String(this.activeMenuFilter).toLowerCase()) return true;
                            if (m.categoryName && String(m.categoryName).toLowerCase() === String(this.activeMenuFilter).toLowerCase()) return true;
                            return false;
                        });
                    }
                    if (this.searchQuery) {
                        const q = this.searchQuery.toLowerCase();
                        items = items.filter(m => {
                            const name = (m.name || '').toLowerCase();
                            const desc = (m.desc || m.description || '').toLowerCase();
                            return name.includes(q) || desc.includes(q);
                        });
                    }
                    if (this.menuSortOrder === 'price_asc') {
                        items.sort((a, b) => (Number(a.price) || 0) - (Number(b.price) || 0));
                    } else if (this.menuSortOrder === 'price_desc') {
                        items.sort((a, b) => (Number(b.price) || 0) - (Number(a.price) || 0));
                    } else {
                        items.sort((a, b) => (b.id || 0) - (a.id || 0));
                    }
                    return items;
                },
                get paginatedMenuItems() {
                    const start = (this.menuPage - 1) * this.menuPerPage;
                    return this.filteredMenuItems.slice(start, start + this.menuPerPage);
                },
                get totalMenuPages() {
                    return Math.max(1, Math.ceil(this.filteredMenuItems.length / this.menuPerPage));
                },
                get isAllMenusSelected() {
                    return this.paginatedMenuItems.length > 0 && this.paginatedMenuItems.every(m => this.selectedMenuIds.includes(m.id));
                },
                toggleSelectAllMenus(e) {
                    if (e.target.checked) {
                        const pageIds = this.paginatedMenuItems.map(m => m.id);
                        this.selectedMenuIds = Array.from(new Set([...this.selectedMenuIds, ...pageIds]));
                    } else {
                        const pageIds = new Set(this.paginatedMenuItems.map(m => m.id));
                        this.selectedMenuIds = this.selectedMenuIds.filter(id => !pageIds.has(id));
                    }
                },
                setMenuFilter(filter) {
                    this.activeMenuFilter = filter;
                    this.menuPage = 1;
                },
                prevMenuPage() {
                    if (this.menuPage > 1) this.menuPage--;
                },
                nextMenuPage() {
                    if (this.menuPage < this.totalMenuPages) this.menuPage++;
                },
                getCategoryBadgeClass(catName) {
                    if (!catName) return 'bg-[#fdf8f3] text-[#74472d]';
                    const name = catName.toLowerCase();
                    if (name.includes('coffee') || name.includes('kopi')) {
                        return 'bg-[#fdf8f3] text-[#74472d]';
                    }
                    if (name.includes('snack') || name.includes('cemilan')) {
                        return 'bg-[#faf5ff] text-[#7e22ce]';
                    }
                    if (name.includes('drink') || name.includes('minuman') || name.includes('tea') || name.includes('latte') || name.includes('matcha')) {
                        return 'bg-[#ecfeff] text-[#0e7490]';
                    }
                    if (name.includes('main') || name.includes('makanan') || name.includes('food') || name.includes('meal') || name.includes('nasi') || name.includes('burger')) {
                        return 'bg-[#fff7ed] text-[#c2410c]';
                    }
                    return 'bg-[#fdf8f3] text-[#74472d]';
                },
                getCategoryIcon(catName) {
                    if (!catName) return 'fa-utensils';
                    const name = catName.toLowerCase();
                    if (name.includes('promo') || name.includes('diskon')) return 'fa-percent';
                    if (name.includes('kopi') || name.includes('coffee') || name.includes('espresso')) return 'fa-coffee';
                    if (name.includes('teh') || name.includes('tea') || name.includes('leaf') || name.includes('matcha')) return 'fa-leaf';
                    if (name.includes('makan') || name.includes('food') || name.includes('rice') || name.includes('nasi') || name.includes('mie') || name.includes('ayam') || name.includes('sate')) return 'fa-utensils';
                    if (name.includes('snack') || name.includes('cemilan') || name.includes('roti') || name.includes('toast') || name.includes('cookie') || name.includes('kentang')) return 'fa-cookie';
                    if (name.includes('minum') || name.includes('drink') || name.includes('beverage') || name.includes('juice') || name.includes('boba') || name.includes('soda')) return 'fa-cocktail';
                    if (name.includes('dessert') || name.includes('manis') || name.includes('ice') || name.includes('es')) return 'fa-ice-cream';
                    return 'fa-layer-group';
                },
                get previewProducts() {
                    if (this.allShopProducts && this.allShopProducts.length > 0) {
                        return this.allShopProducts.slice(0, 4);
                    }
                    return [
                        {
                            id: 'mock-1',
                            name: 'Americano',
                            price: 25000,
                            discount_price: 20000,
                            effective_price: 20000,
                            has_active_discount: true,
                            discount_percentage: 20,
                            description: 'Espresso dengan air panas segar mantap.',
                            image_url: '/images/sparta/iced-americano.png',
                            is_best_seller: true,
                        },
                        {
                            id: 'mock-2',
                            name: 'Mont Blanc',
                            price: 35000,
                            discount_price: null,
                            effective_price: 35000,
                            has_active_discount: false,
                            discount_percentage: null,
                            description: 'Kopi creamy dengan busa lembut dan saus spesial.',
                            image_url: '/images/sparta/mont-blanc.png',
                            is_best_seller: false,
                        },
                        {
                            id: 'mock-3',
                            name: 'Blue Ocean',
                            price: 45000,
                            discount_price: null,
                            effective_price: 45000,
                            has_active_discount: false,
                            discount_percentage: null,
                            description: 'Minuman soda segar bersoda sirup curacao.',
                            image_url: null,
                            is_best_seller: false,
                        },
                        {
                            id: 'mock-4',
                            name: 'Red Velvet',
                            price: 35000,
                            discount_price: null,
                            effective_price: 35000,
                            has_active_discount: false,
                            discount_percentage: null,
                            description: 'Minuman manis gurih red velvet dengan susu.',
                            image_url: null,
                            is_best_seller: false,
                        }
                    ];
                },
                get previewGridProducts() {
                    return this.previewProducts.slice(0, 4);
                },
                get previewListProducts() {
                    return this.previewProducts.slice(0, 2);
                },
                formatStickerPrice(amount) {
                    const num = Number(amount);
                    if (isNaN(num)) return amount;
                    if (num >= 1000 && num % 1000 === 0) {
                        return (num / 1000) + 'k';
                    }
                    if (num >= 1000) {
                        const k = (num / 1000).toFixed(1).replace('.0', '');
                        return k + 'k';
                    }
                    return 'Rp' + num.toLocaleString('id-ID');
                },
                get previewCategories() {
                    let list = [];
                    if (this.settings?.discount_settings?.show_discount_section ?? true) {
                        list.push({ id: 'cat-promo', name: 'Promo', icon: 'fa-percent' });
                    }
                    if (this.categories && this.categories.length > 0) {
                        list = list.concat(this.categories.slice(0, list.length > 0 ? 2 : 3));
                    } else {
                        list = list.concat([
                            { id: 'mock-cat-1', name: 'Coffee' },
                            { id: 'mock-cat-2', name: 'Foods' }
                        ]);
                    }
                    return list;
                },
                isAwaitingPaymentOrder(o) {
                    return isAwaitingStaticQris(o);
                },
                isOpenBillOrder(o) {
                    if (!o) return false;
                    if (this.isAwaitingPaymentOrder(o)) return false;
                    if (o.status === 'HOLD' || o.order_status === 'HOLD') return true;
                    if (o.is_open_bill) return true;
                    return (o.payment_status === 'UNPAID' && !['Completed', 'COMPLETED', 'Dibatalkan', 'CANCELLED'].includes(o.status || o.order_status));
                },
                isVoidOrder(o) {
                    if (!o) return false;
                    const s = String(o.order_status || o.status || '').toUpperCase();
                    return ['VOIDED', 'PARTIALLY_VOIDED'].includes(s);
                },
                isPaidOrder(o) {
                    if (!o) return false;
                    const s = String(o.order_status || o.status || '').toUpperCase();
                    if (['VOIDED', 'CANCELLED', 'DIBATALKAN'].includes(s)) return false;
                    return !this.isOpenBillOrder(o) && !this.isAwaitingPaymentOrder(o);
                },
                matchesOrderDateFilter(o) {
                    const f = this.orderDateFilter || 'all';
                    if (f === 'all') return true;
                    const raw = o?.created_at || o?.paid_at;
                    if (!raw) return false;
                    const dt = new Date(raw);
                    if (Number.isNaN(dt.getTime())) return false;
                    const now = new Date();
                    const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                    if (f === 'today') {
                        return dt >= startOfToday;
                    }
                    if (f === 'yesterday') {
                        const startOfYesterday = new Date(startOfToday);
                        startOfYesterday.setDate(startOfYesterday.getDate() - 1);
                        return dt >= startOfYesterday && dt < startOfToday;
                    }
                    if (f === '7days') {
                        const sevenDaysAgo = new Date(startOfToday);
                        sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 6);
                        return dt >= sevenDaysAgo;
                    }
                    if (f === 'this_month') {
                        const startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
                        return dt >= startOfMonth;
                    }
                    return true;
                },
                canManagePayments: Boolean(window.INITIAL_DATA.canManagePayments),
                acceptOrderPayment(order) {
                    if (this.canManagePayments && this.isAwaitingPaymentOrder(order)) {
                        this.viewOrderDetails(order);
                    }
                },
                setPrimaryOrderFilter(tab) {
                    this.activeOrderFilter = tab;
                    this.subOrderStatusFilter = 'all';
                },
                formatTableDisplay(tbl) {
                    if (!tbl || tbl === 'TA' || tbl === '-') return 'TA';
                    const s = String(tbl).trim();
                    if (s.toLowerCase().startsWith('meja')) {
                        return s.replace(/^meja\s*/i, 'Meja ');
                    }
                    return 'Meja ' + s;
                },
                formatTableBadge(tbl) {
                    if (!tbl || tbl === 'TA' || tbl === '-') return 'TA';
                    const s = String(tbl).trim();
                    const match = s.match(/\d+/);
                    if (match) return match[0].padStart(2, '0');
                    return s.replace(/^meja\s*/i, '').substring(0, 3).toUpperCase() || 'TA';
                },
                getKitchenQueueBadgeClass(status) {
                    const s = String(status || '').toLowerCase().trim();
                    if (s.includes('baru') || s === 'new') {
                        return 'bg-[#e0f2fe] border border-[#bae6fd] text-[#0284c7]';
                    }
                    if (s.includes('konfirmasi') || s === 'confirmed') {
                        return 'bg-[#e0f2fe] border border-[#bae6fd] text-[#0284c7]';
                    }
                    if (s.includes('proses') || s.includes('masak') || s === 'cooking') {
                        return 'bg-[#f3e8ff] border border-[#e9d5ff] text-[#7e22ce]';
                    }
                    if (s.includes('siap') || s.includes('saji') || s === 'ready') {
                        return 'bg-[#dcfce7] border border-[#bbf7d0] text-[#15803d]';
                    }
                    if (s.includes('selesai') || s === 'completed') {
                        return 'bg-[#f4f4f5] border border-[#e4e4e7] text-[#71717a]';
                    }
                    return 'bg-[#fff6f0] border border-[#fed7aa] text-[#c94d00]';
                },
                getOrderSubStatus(o) {
                    if (!o) return 'new';
                    if (Array.isArray(o.items) && o.items.length > 0) {
                        const statuses = o.items.map(i => i.status || 'new');
                        if (statuses.includes('new')) return 'new';
                        if (statuses.includes('cooking')) return 'cooking';
                        if (statuses.includes('ready')) return 'ready';
                        if (statuses.every(s => s === 'cancelled' || s === 'voided')) return 'cancelled';
                        if (statuses.every(s => s === 'completed')) return 'completed';
                    }
                    const s = o.status || o.order_status || '';
                    if (['Completed', 'COMPLETED'].includes(s)) return 'completed';
                    if (['Ready', 'READY'].includes(s)) return 'ready';
                    if (['In Progress', 'PREPARING', 'MEMASAK'].includes(s)) return 'cooking';
                    if (['Dibatalkan', 'CANCELLED', 'VOIDED'].includes(s)) return 'cancelled';
                    return 'new';
                },
                getOrderBatches(order) {
                    if (!order || !Array.isArray(order.items) || order.items.length === 0) return [];
                    const map = new Map();
                    order.items.forEach(item => {
                        const bNo = parseInt(item.batch_no || 1);
                        if (!map.has(bNo)) {
                            map.set(bNo, {
                                batch_no: bNo,
                                status: item.status || 'new',
                                items: [],
                                total_qty: 0,
                                created_at: item.created_at || order.time || null,
                            });
                        }
                        const b = map.get(bNo);
                        b.items.push(item);
                        b.total_qty += parseInt(item.qty || item.quantity || 1);
                        if (!b.created_at && item.created_at) {
                            b.created_at = item.created_at;
                        }
                    });

                    const batches = Array.from(map.values()).map(b => {
                        const statuses = b.items.map(i => i.status || 'new');
                        let effStatus = 'completed';
                        if (statuses.includes('new')) effStatus = 'new';
                        else if (statuses.includes('cooking')) effStatus = 'cooking';
                        else if (statuses.includes('ready')) effStatus = 'ready';
                        else if (statuses.every(s => s === 'cancelled')) effStatus = 'cancelled';
                        b.status = effStatus;
                        return b;
                    });

                    return batches.sort((a, b) => b.batch_no - a.batch_no);
                },
                getActiveBatches(order) {
                    return this.getOrderBatches(order).filter(b => b.status !== 'completed' && b.status !== 'cancelled');
                },
                getCompletedBatches(order) {
                    return this.getOrderBatches(order).filter(b => b.status === 'completed');
                },
                toggleCompletedBatches(orderId) {
                    this.expandedCompletedBatches[orderId] = !this.expandedCompletedBatches[orderId];
                },
                isCompletedBatchesExpanded(orderId) {
                    return Boolean(this.expandedCompletedBatches[orderId]);
                },
                getOrderBatchSummary(order) {
                    if (!order) return '';
                    const activeBatches = this.getActiveBatches(order);
                    if (activeBatches.length > 0) {
                        const b = activeBatches[0];
                        return `#${b.batch_no} Order (${b.total_qty || (b.items ? b.items.length : 1)} item)`;
                    }
                    const allBatches = this.getOrderBatches(order);
                    if (allBatches.length > 0) {
                        const b = allBatches[0];
                        return `#${b.batch_no} Order (${b.total_qty || (b.items ? b.items.length : 1)} item)`;
                    }
                    const items = Array.isArray(order.items) ? order.items : [];
                    const totalQty = items.reduce((acc, i) => acc + (Number(i.qty || i.quantity) || 1), 0);
                    return `#1 Order (${totalQty || 1} item)`;
                },
                getItemsByFulfillment(items, type) {
                    if (!Array.isArray(items)) return [];
                    const target = (type || 'DINE_IN').toUpperCase();
                    return items.filter(i => {
                        const sType = (i.serving_type || 'DINE_IN').toUpperCase();
                        if (target === 'DINE_IN') return sType === 'DINE_IN' || (sType !== 'TAKEAWAY' && sType !== 'DELIVERY');
                        if (target === 'TAKEAWAY') return sType === 'TAKEAWAY';
                        if (target === 'DELIVERY') return sType === 'DELIVERY';
                        return false;
                    });
                },
                async updateBatchStatus(orderId, batchNo, nextStatus) {
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || getCsrfToken();
                        const res = await window.oqariFetch(`/admin/api/orders/${orderId}/batch-status`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                batch_no: batchNo,
                                status: nextStatus
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const order = this.orders.find(o => o.id === orderId);
                            if (order && Array.isArray(order.items)) {
                                order.items.forEach(i => {
                                    if (parseInt(i.batch_no || 1) === parseInt(batchNo)) {
                                        i.status = data.batch_status;
                                    }
                                });
                                if (data.order_status) {
                                    order.status = data.order_status;
                                    order.order_status = data.order_status;
                                }
                            }
                        } else {
                            alert(data.message || 'Gagal mengubah status pesanan.');
                        }
                    } catch (err) {
                        console.error('updateBatchStatus network error:', err);
                    }
                },
                getDineInItems(order) {
                    if (!order || !Array.isArray(order.items)) return [];
                    const defaultFulfillment = (order.fulfillment_type || (order.type === 'Takeaway' ? 'TAKEAWAY' : (order.type === 'Delivery' ? 'DELIVERY' : 'DINE_IN'))).toUpperCase();
                    return order.items.filter(i => {
                        const itemType = (i.serving_type || defaultFulfillment).toUpperCase();
                        return itemType === 'DINE_IN' || (itemType !== 'TAKEAWAY' && itemType !== 'DELIVERY');
                    });
                },
                getTakeawayItems(order) {
                    if (!order || !Array.isArray(order.items)) return [];
                    const defaultFulfillment = (order.fulfillment_type || (order.type === 'Takeaway' ? 'TAKEAWAY' : (order.type === 'Delivery' ? 'DELIVERY' : 'DINE_IN'))).toUpperCase();
                    return order.items.filter(i => {
                        const itemType = (i.serving_type || defaultFulfillment).toUpperCase();
                        return itemType === 'TAKEAWAY';
                    });
                },
                getDeliveryItems(order) {
                    if (!order || !Array.isArray(order.items)) return [];
                    const defaultFulfillment = (order.fulfillment_type || (order.type === 'Takeaway' ? 'TAKEAWAY' : (order.type === 'Delivery' ? 'DELIVERY' : 'DINE_IN'))).toUpperCase();
                    return order.items.filter(i => {
                        const itemType = (i.serving_type || defaultFulfillment).toUpperCase();
                        return itemType === 'DELIVERY';
                    });
                },
                get ordersByPrimaryTab() {
                    if (this.activeOrderFilter === 'awaiting_payment') {
                        return this.orders.filter(o => this.isAwaitingPaymentOrder(o));
                    }
                    if (this.activeOrderFilter === 'open_bill') {
                        return this.orders.filter(o => this.isOpenBillOrder(o));
                    }
                    if (this.activeOrderFilter === 'paid' || this.activeOrderFilter === 'completed') {
                        return this.orders.filter(o => this.isPaidOrder(o));
                    }
                    if (this.activeOrderFilter === 'void') {
                        return this.orders.filter(o => this.isVoidOrder(o));
                    }
                    return this.orders;
                },
                get filteredOrders() {
                    let filtered = this.ordersByPrimaryTab;

                    // 1b. Date Filter: 'all', 'today', 'yesterday', '7days', 'this_month'
                    if (this.orderDateFilter && this.orderDateFilter !== 'all') {
                        filtered = filtered.filter(o => this.matchesOrderDateFilter(o));
                    }

                    // 2. Secondary Sub-Status Filter: 'all', 'new', 'cooking', 'ready', 'completed'
                    if (this.subOrderStatusFilter && this.subOrderStatusFilter !== 'all') {
                        filtered = filtered.filter(o => this.getOrderSubStatus(o) === this.subOrderStatusFilter);
                    }

                    // 3. Fulfillment Type Dropdown Filter: 'all', 'DINE_IN', 'TAKEAWAY', 'DELIVERY'
                    if (this.orderFulfillmentFilter && this.orderFulfillmentFilter !== 'all') {
                        const targetFulfillment = this.orderFulfillmentFilter.toUpperCase();
                        filtered = filtered.filter(o => {
                            if (this.orderChannelMeta(targetFulfillment).merchant) {
                                return o.order_channel === targetFulfillment;
                            }
                            const fType = (o.fulfillment_type || (o.type === 'Dine In' ? 'DINE_IN' : (o.type === 'Takeaway' ? 'TAKEAWAY' : 'DELIVERY'))).toUpperCase();
                            return fType === targetFulfillment;
                        });
                    }
                    
                    // 3b. Payment Method Filter
                    if (this.orderPaymentFilter && this.orderPaymentFilter !== 'all') {
                        const targetPayment = this.orderPaymentFilter.toUpperCase();
                        filtered = filtered.filter(o => {
                            if (targetPayment === 'AWAITING_QRIS') {
                                return this.isAwaitingPaymentOrder(o);
                            }
                            return String(o.payment_method || '').toUpperCase() === targetPayment;
                        });
                    }

                    // 4. Search Query Filter
                    if (this.searchQuery) {
                        const q = this.searchQuery.toLowerCase();
                        filtered = filtered.filter(o => 
                            (o.customer || '').toLowerCase().includes(q) || 
                            (o.raw_customer_name || '').toLowerCase().includes(q) ||
                            (o.merchant_order_code || '').toLowerCase().includes(q) ||
                            (o.order_channel && this.orderChannelMeta(o.order_channel).label.toLowerCase().includes(q)) ||
                            (o.id || '').toString().includes(q) ||
                            (o.table && o.table.toLowerCase().includes(q))
                        );
                    }
                    return filtered;
                },
                tabs: window.INITIAL_DATA.pages || [],
                navigateToPage(id) {
                    const destination = this.tabs.find(tab => tab.id === id);
                    if (destination) window.location.assign(destination.url);
                },
                getQRUrl(tableCode, token = '') {
                    const slug = window.INITIAL_DATA.shop?.slug || 'menu';
                    const baseUrl = window.location.origin + '/' + slug;
                    const url = `${baseUrl}?table=${tableCode}${token ? '&token='+token : ''}`;
                    return `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(url)}`;
                },
                get totalRevenue() {
                    return this.orders.filter(o => (o.status === 'Completed' || o.order_status === 'COMPLETED' || o.status === 'COMPLETED')).reduce((sum, o) => sum + (o.total || 0), 0);
                },
                get totalOrders() {
                    return this.orders.length;
                },
                get totalSuccess() {
                    return this.orders.filter(o => (o.status === 'Completed' || o.order_status === 'COMPLETED' || o.status === 'COMPLETED')).length;
                },
                get successRate() {
                    if (this.orders.length === 0) return 100;
                    return Math.round((this.totalSuccess / this.orders.length) * 100);
                },
                get topMenuItems() {
                    const counts = {};
                    this.orders.forEach(order => {
                        (order.items || []).forEach(item => {
                            counts[item.name] = (counts[item.name] || 0) + item.qty;
                        });
                    });
                    
                    let sorted = Object.keys(counts).map(name => {
                        const menuItem = this.menuItems.find(m => m.name === name);
                        const imgSrc = menuItem ? (menuItem.img || menuItem.image) : null;
                        return { 
                            name, 
                            count: counts[name], 
                            img: imgSrc || 'https://images.unsplash.com/photo-1497935586351-b67a49e012bf?w=100&h=100&fit=crop' // Coffee dummy
                        };
                    }).sort((a, b) => b.count - a.count);
                    
                    // Jika data kosong, gunakan permintaan user sebagai fallback
                    if (sorted.length === 0) {
                        const fallbackNames = ['Americano', 'Vanilla Latte', 'Irish Latte'];
                        return fallbackNames.map(name => {
                            const menuItem = this.menuItems.find(m => m.name === name);
                            const imgSrc = menuItem ? (menuItem.img || menuItem.image) : null;
                            return {
                                name: name,
                                count: 0,
                                img: imgSrc || 'https://images.unsplash.com/photo-1497935586351-b67a49e012bf?w=100&h=100&fit=crop'
                            };
                        });
                    }
                    
                    return sorted.slice(0, 3);
                },
                formatRevenue(num) {
                    if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(2) + 'M';
                    if (num >= 1000) return 'Rp ' + (num / 1000).toFixed(1) + 'K';
                    return 'Rp ' + num;
                },

                menuItems: [],
                formatOrderTime(timeStr) {
                    if (!timeStr) return '--:--';
                    const d = new Date(String(timeStr).replace(' ', 'T'));
                    if (isNaN(d.getTime())) return String(timeStr);
                    const now = new Date();
                    const isToday = d.getDate() === now.getDate() && d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
                    const timePart = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
                    if (isToday) return timePart;
                    const datePart = d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    return `${datePart} • ${timePart}`;
                },
                formatOmzetShort(val) {
                    const num = Number(val ?? 0);
                    if (isNaN(num) || num <= 0) return 'Rp0';
                    if (num >= 1000000) {
                        return 'Rp' + (num / 1000000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' jt';
                    }
                    return 'Rp' + num.toLocaleString('id-ID');
                },
                formatPctChange(val) {
                    const num = Number(val ?? 0);
                    if (isNaN(num) || num === 0) return '0%';
                    const prefix = num > 0 ? '+' : '−';
                    return prefix + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%';
                },
                getLiveKitchenQueue() {
                    const queue = [];

                    (this.orders || []).forEach(o => {
                        const orderStatus = (o.status || o.order_status || '').toLowerCase();
                        if (['completed', 'selesai', 'cancelled', 'dibatalkan'].includes(orderStatus)) {
                            return;
                        }

                        // Determine table/type badge and base title
                        const rawTable = String(o.table || o.raw_table || '').trim();
                        const fType = (o.fulfillment_type || (o.type === 'Takeaway' ? 'TAKEAWAY' : (o.type === 'Delivery' ? 'DELIVERY' : 'DINE_IN'))).toUpperCase();
                        const isDelivery = fType === 'DELIVERY' || o.type === 'Delivery';
                        const isTakeaway = fType === 'TAKEAWAY' || o.type === 'Takeaway' || !rawTable || rawTable.toUpperCase() === 'TA' || rawTable.toLowerCase().includes('takeaway');

                        let tableText = 'Takeaway';
                        if (isDelivery) {
                            tableText = 'Delivery';
                        } else if (!isTakeaway) {
                            tableText = rawTable.toLowerCase().includes('meja') ? rawTable : `Meja ${rawTable}`;
                        }

                        const customerName = o.raw_customer_name || (o.customer && !o.customer.toLowerCase().startsWith('meja') ? o.customer : '');
                        const displayCustomer = customerName || (isDelivery ? 'Delivery' : (isTakeaway ? 'Takeaway' : tableText));

                        // Get order batches
                        const allBatches = this.getOrderBatches(o);

                        if (allBatches.length > 0) {
                            // Filter active batches that need cooking/kitchen attention
                            const activeBatches = allBatches.filter(b => ['new', 'cooking'].includes(b.status));

                            activeBatches.forEach(b => {
                                const bItems = Array.isArray(b.items) ? b.items : [];
                                const totalQty = b.total_qty || bItems.reduce((acc, i) => acc + (Number(i.qty || i.quantity) || 1), 0);
                                const itemNames = bItems.slice(0, 2).map(i => `${i.name || 'Menu'} ×${i.qty || i.quantity || 1}`).join(', ');
                                const extraCount = bItems.length > 2 ? bItems.length - 2 : 0;

                                const bStatus = (b.status || 'new').toLowerCase();
                                let statusLabel = 'Sedang Diproses';
                                let progressPct = 70;
                                if (bStatus === 'new') {
                                    if (orderStatus === 'confirmed') {
                                        statusLabel = 'Dikonfirmasi';
                                        progressPct = 55;
                                    } else {
                                        statusLabel = 'Pesanan Baru';
                                        progressPct = 30;
                                    }
                                } else if (orderStatus === 'confirmed' && bStatus !== 'cooking') {
                                    statusLabel = 'Dikonfirmasi';
                                    progressPct = 55;
                                }

                                const hasMultipleBatches = allBatches.length > 1 || o.is_open_bill;
                                const batchSummary = `#${b.batch_no} Order (${totalQty} item)`;

                                const batchTotal = bItems.reduce((sum, i) => {
                                    const p = Number(i.price ?? i.unit_price ?? 0);
                                    const q = Number(i.qty ?? i.quantity ?? 1);
                                    return sum + (p * q);
                                }, 0);
                                const totalAmount = batchTotal > 0 ? batchTotal : Number(o.total || 0);

                                const timeSource = (bItems[0] && bItems[0].created_at) || b.created_at || o.time;
                                let displayTime = '—';
                                let timestamp = 0;
                                if (timeSource) {
                                    const parsed = new Date(String(timeSource).replace(' ', 'T'));
                                    if (!isNaN(parsed.getTime())) {
                                        timestamp = parsed.getTime();
                                        displayTime = parsed.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');
                                    }
                                }

                                queue.push({
                                    id: `${o.id}-b${b.batch_no}`,
                                    orderId: o.id,
                                    batchNo: b.batch_no,
                                    rawOrder: o,
                                    batch: b,
                                    isDelivery: isDelivery,
                                    isTakeaway: isTakeaway,
                                    badgeText: isDelivery ? 'DL' : 'DO',
                                    customerName: displayCustomer,
                                    tableText: tableText,
                                    batchSummary: batchSummary,
                                    titleText: `${displayCustomer} • ${batchSummary}`,
                                    hasMultipleBatches: hasMultipleBatches,
                                    status: statusLabel,
                                    progressPct: progressPct,
                                    total: totalAmount,
                                    items: bItems,
                                    totalQty: totalQty,
                                    itemsText: itemNames ? (itemNames + (extraCount > 0 ? ', ' : '')) : 'Tidak ada rincian item',
                                    extraItemText: extraCount > 0 ? `+${extraCount} menu lainnya` : '',
                                    displayTime: displayTime,
                                    timestamp: timestamp
                                });
                            });
                        } else {
                            // Fallback for orders without item batches
                            if (['masuk', 'pending', 'confirmed', 'in progress', 'preparing', 'memasak'].includes(orderStatus)) {
                                let statusLabel = 'Sedang Diproses';
                                let progressPct = 70;
                                if (['masuk', 'pending'].includes(orderStatus)) {
                                    statusLabel = 'Pesanan Baru';
                                    progressPct = 30;
                                } else if (orderStatus === 'confirmed') {
                                    statusLabel = 'Dikonfirmasi';
                                    progressPct = 55;
                                }

                                let displayTime = '—';
                                let timestamp = 0;
                                if (o.time) {
                                    const parsed = new Date(String(o.time).replace(' ', 'T'));
                                    if (!isNaN(parsed.getTime())) {
                                        timestamp = parsed.getTime();
                                        displayTime = parsed.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');
                                    }
                                }

                                const batchSummary = `#1 Order (1 item)`;

                                queue.push({
                                    id: o.id,
                                    orderId: o.id,
                                    batchNo: 1,
                                    rawOrder: o,
                                    isDelivery: isDelivery,
                                    isTakeaway: isTakeaway,
                                    badgeText: isDelivery ? 'DL' : 'DO',
                                    customerName: displayCustomer,
                                    tableText: tableText,
                                    batchSummary: batchSummary,
                                    titleText: `${displayCustomer} • ${batchSummary}`,
                                    hasMultipleBatches: false,
                                    status: statusLabel,
                                    progressPct: progressPct,
                                    total: Number(o.total || 0),
                                    items: [],
                                    totalQty: 0,
                                    itemsText: 'Tidak ada rincian item',
                                    extraItemText: '',
                                    displayTime: displayTime,
                                    timestamp: timestamp
                                });
                            }
                        }
                    });

                    // FIFO: Oldest orders/batches first
                    return queue.sort((a, b) => {
                        if (a.timestamp && b.timestamp && a.timestamp !== b.timestamp) {
                            return a.timestamp - b.timestamp;
                        }
                        if (a.orderId !== b.orderId) {
                            return Number(a.orderId) - Number(b.orderId);
                        }
                        return (Number(a.batchNo) || 0) - (Number(b.batchNo) || 0);
                    });
                },
                openOrderDetail(item) {
                    if (!item) return;
                    const rawId = item.orderId || (item.rawOrder && item.rawOrder.id) || item.id;
                    const orderId = rawId ? String(rawId).split('-')[0] : null;
                    if (!orderId) return;

                    if (this.currentTab === 'orders') {
                        const target = item.rawOrder || (this.orders || []).find(o => String(o.id) === String(orderId)) || item;
                        this.viewOrderDetails(target);
                    } else {
                        const ordersUrl = window.INITIAL_DATA?.routes?.ordersIndex || '/admin/orders';
                        window.location.assign(`${ordersUrl}?order=${orderId}`);
                    }
                },
                async markOrderReady(item) {
                    if (!item) return;
                    const orderId = item.orderId || item.id || (item.rawOrder && item.rawOrder.id);
                    if (!orderId) return;

                    if (item.batchNo) {
                        await this.updateBatchStatus(orderId, item.batchNo, 'ready');
                    } else {
                        await this.updateStatus(orderId, 'Ready');
                    }
                    this.initAnalytics();
                    if (typeof Swal !== 'undefined') {
                        const targetName = item.titleText || 'Pesanan';
                        Swal.fire({
                            icon: 'success',
                            title: 'Pesanan Siap Disajikan!',
                            text: `Pesanan ${targetName} telah siap disajikan kepada pelanggan.`,
                            timer: 2000,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end'
                        });
                    }
                },
                getTopProductsList() {
                    const period = this.topProductsFilter || 'today';
                    const periodList = this.analytics?.topProductsByPeriod?.[period];
                    let sourceList = Array.isArray(periodList)
                        ? periodList
                        : (period === 'today' && Array.isArray(this.analytics?.topProducts) ? this.analytics.topProducts : []);

                    if ((!sourceList || sourceList.length === 0) && Array.isArray(this.orders) && this.orders.length > 0) {
                        sourceList = this.calculateTopProductsFromOrders(period);
                    }

                    if (Array.isArray(sourceList) && sourceList.length > 0) {
                        return sourceList.map((p, idx) => ({
                            rank: p.rank || (idx + 1),
                            name: p.name || 'Produk',
                            sold: Number(p.sold || 0),
                            revenue: Number(p.revenue || 0),
                            image: p.image || null
                        }));
                    }
                    return [];
                },
                calculateTopProductsFromOrders(period) {
                    if (!Array.isArray(this.orders) || this.orders.length === 0) return [];

                    const now = new Date();
                    const todayStr = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');

                    // Start of week (Monday)
                    const day = now.getDay();
                    const diffToMonday = (day === 0 ? -6 : 1) - day;
                    const startOfWeek = new Date(now);
                    startOfWeek.setDate(now.getDate() + diffToMonday);
                    startOfWeek.setHours(0, 0, 0, 0);

                    // Start of month
                    const startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1, 0, 0, 0, 0);

                    const validOrders = this.orders.filter(o => {
                        const status = String(o.status || o.order_status || '').toUpperCase();
                        if (['DIBATALKAN', 'CANCELLED'].includes(status)) return false;

                        const rawTime = o.time || o.created_at;
                        if (!rawTime) return false;
                        const orderDate = new Date(rawTime);
                        if (isNaN(orderDate.getTime())) return false;

                        if (period === 'today') {
                            const oDateStr = orderDate.getFullYear() + '-' + String(orderDate.getMonth() + 1).padStart(2, '0') + '-' + String(orderDate.getDate()).padStart(2, '0');
                            return oDateStr === todayStr;
                        } else if (period === 'week') {
                            return orderDate >= startOfWeek;
                        } else if (period === 'month') {
                            return orderDate >= startOfMonth;
                        }
                        return true;
                    });

                    const productMap = {};
                    validOrders.forEach(o => {
                        (o.items || []).forEach(item => {
                            const name = item.name || 'Produk';
                            const qty = parseInt(item.qty || 1);
                            const price = parseFloat(item.price || 0);
                            if (!productMap[name]) {
                                productMap[name] = {
                                    name: name,
                                    sold: 0,
                                    revenue: 0,
                                    image: item.image || null
                                };
                            }
                            productMap[name].sold += qty;
                            productMap[name].revenue += (price * qty);
                            if (!productMap[name].image && item.image) {
                                productMap[name].image = item.image;
                            }
                        });
                    });

                    return Object.values(productMap)
                        .sort((a, b) => b.sold - a.sold)
                        .slice(0, 5)
                        .map((p, idx) => ({ ...p, rank: idx + 1 }));
                },
                getBusyHoursBars() {
                    if (Array.isArray(this.analytics?.busyHours?.bars) && this.analytics.busyHours.bars.length > 0) {
                        return this.analytics.busyHours.bars;
                    }
                    const emptyBars = [];
                    for (let h = 9; h <= 20; h++) {
                        emptyBars.push({
                            label: String(h).padStart(2, '0') + ':00',
                            visitors: 0,
                            height: 6,
                            isPeak: false
                        });
                    }
                    return emptyBars;
                },
                getTrendPoints() {
                    if (Array.isArray(this.analytics?.monthlyTrend?.points) && this.analytics.monthlyTrend.points.length > 0) {
                        return this.analytics.monthlyTrend.points;
                    }
                    const defaultMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'];
                    return defaultMonths.map((label, idx) => ({
                        label,
                        revenue: 0,
                        x: idx * 100,
                        y: 170
                    }));
                },
                getTrendLinePath() {
                    const pts = this.getTrendPoints();
                    if (!pts.length) return 'M 0 170 L 500 170';
                    return pts.map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
                },
                getTrendAreaPath() {
                    const pts = this.getTrendPoints();
                    if (!pts.length) return 'M 0 170 L 500 170 L 500 180 L 0 180 Z';
                    const line = pts.map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
                    const lastX = pts[pts.length - 1].x;
                    return `${line} L ${lastX} 180 L 0 180 Z`;
                },

                init() {
                    localStorage.removeItem('activeDashboardTab');
                    const unlockAudio = () => {
                        const chime = document.getElementById('chime-sound');
                        if (chime) {
                            chime.volume = 0;
                            chime.play().then(() => {
                                chime.pause();
                                chime.currentTime = 0;
                                chime.volume = 1;
                            }).catch(() => {});
                        }
                        document.removeEventListener('click', unlockAudio);
                    };
                    document.addEventListener('click', unlockAudio);
                    if (this.currentTab === 'logs') this.fetchLogs(1);
                    if (this.currentTab === 'shifts') this.fetchShifts();
                    if (['menu', 'qr'].includes(this.currentTab)) this.initSummary();
                    if (this.currentTab === 'dashboard') this.initAnalytics();
                    if (['menu', 'inventory'].includes(this.currentTab)) this.loadMenu();
                    if (['menu', 'inventory'].includes(this.currentTab)) this.fetchInventory();
                    this.loadVouchers();
                    this.loadAddons();
                    if (window.INITIAL_DATA.shop) {
                        this.settings.name = window.INITIAL_DATA.shop.name || '';
                        this.settings.slug = window.INITIAL_DATA.shop.slug || '';
                        this.settings.primary_color = window.INITIAL_DATA.shop.primary_color || window.OQARI_THEME.primary;
                        if (window.INITIAL_DATA.shop.logo_url) {
                            this.settings.logoPreview = window.INITIAL_DATA.shop.logo_url + '?v=' + new Date(window.INITIAL_DATA.shop.updated_at).getTime();
                        }
                    }
                    
                    this.originalOperatingHours = JSON.parse(JSON.stringify(this.operatingHours));
                    this.settings.operating_hours = this.operatingHours;
                    if (['dashboard', 'orders'].includes(this.currentTab)) this.fetchLiveOrders(true);
                    window.addEventListener('keydown', (e) => {
                        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                            e.preventDefault();
                            const searchInput = document.getElementById('global-search-input');
                            if (searchInput) {
                                searchInput.focus();
                                searchInput.select();
                            }
                        }
                    });

                    
                    // The global notification engine (orders.js) handles Reverb connection 
                    // and dispatches the 'new-order-received' window event.
                    
                    // Fallback polling just in case WebSocket fails
                    setInterval(() => {
                        if (['dashboard', 'orders'].includes(this.currentTab)) this.fetchLiveOrders(false);
                    }, 5000);


                },
                async loadMenu(page = 1) {
    if (!this.can('manage-menu')) { this.isLoadingMenus = false; return; }
                    this.isLoadingMenus = true;
                    try {
                        const res = await window.oqariFetch('/admin/api/dashboard/products?per_page=50&page=' + page);
                        if (res.ok) {
                            const data = await res.json();
                            this.menuItems = data.data.map(m => {
                                let catId = m.category_id || (m.category ? m.category.id : null);
                                let catName = m.category ? m.category.name : (m.category_name || '');
                                if (!catId && catName && this.categories.length > 0) {
                                    const found = this.categories.find(c => c.name.toLowerCase() === catName.toLowerCase());
                                    if (found) catId = found.id;
                                }
                                return {
                                    ...m,
                                    categoryId: catId || m.category_name || '',
                                    categoryName: catName,
                                    desc: m.description,
                                    image: m.image_url ? (m.image_url + '?v=' + new Date(m.updated_at).getTime()) : null,
                                    tags: m.tags || []
                                };
                            });
                        }
                    } catch(e) {}
                    this.isLoadingMenus = false;
                },
                editMenu(item) {
                    let matchedCatId = item.categoryId || item.category_id || '';
                    if (matchedCatId && this.categories.length > 0 && !this.categories.some(c => c.id == matchedCatId)) {
                        const found = this.categories.find(c => c.name && c.name.toLowerCase() === String(matchedCatId).toLowerCase());
                        if (found) matchedCatId = found.id;
                    }

                    let discPercent = null;
                    const basePrice = Number(item.price) || 0;
                    const discPrice = item.discount_price !== undefined && item.discount_price !== null ? item.discount_price : null;
                    if (basePrice > 0 && discPrice !== null && Number(discPrice) < basePrice) {
                        discPercent = Math.round(((basePrice - Number(discPrice)) / basePrice) * 100);
                    }

                    const attachedGroupIds = (item.modifier_groups || item.modifierGroups || []).map(g => g.id);
                    const hasAddons = attachedGroupIds.length > 0;
                    const attachedRecipes = (item.recipes || []).map(r => ({
                        raw_material_id: String(r.raw_material_id),
                        amount: Number(r.amount || 0),
                    }));

                    this.draftMenus = [{
                        id: item.id,
                        name: item.name,
                        price: item.price,
                        discount_price: discPrice,
                        discount_type: 'nominal',
                        discount_percent: discPercent,
                        is_discount_active: Boolean(item.is_discount_active),
                        is_merchant_price_active: Boolean(item.is_merchant_price_active),
                        merchant_prices: this.defaultMerchantPrices(item.merchant_prices),
                        categoryId: matchedCatId || (this.categories.length > 0 ? this.categories[0].id : ''),
                        desc: item.desc || item.description || '',
                        imagePreview: item.image || item.image_url || null,
                        imageFile: null,
                        has_addons: hasAddons,
                        modifier_group_ids: attachedGroupIds,
                        has_recipes: attachedRecipes.length > 0,
                        recipes: attachedRecipes
                    }];
                    this.showBulkUpload = true;
                },
                async deleteMenu(id) {
                    const result = await Swal.fire({
                        title: 'Hapus Menu?',
                        text: "Data menu ini akan dihapus permanen!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus!',
                        cancelButtonText: 'Batal'
                    });
                    
                    if (result.isConfirmed) {
                        window.oqariFetch('/admin/api/menu/' + id, {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': getCsrfToken(), 'Accept': 'application/json' }
                        }).then(res => res.json()).then(data => {
                            if (data.success) {
                                this.menuItems = this.menuItems.filter(m => m.id !== id);
                                this.addToast('Menu berhasil dihapus', 'success');
                            } else {
                                this.addToast(data.message || 'Gagal menghapus menu', 'error');
                            }
                        }).catch(err => {
                            this.addToast('Terjadi kesalahan jaringan', 'error');
                        });
                    }
                },
                saveNewMenu() {
                    if(!this.newMenu.name || !this.newMenu.price || !this.newMenu.categoryId) {
                        this.addToast('Nama, Harga, dan Kategori wajib diisi!', 'error');
                        return;
                    }
                    
                    let formData = new FormData();
                    if (this.newMenu.id) formData.append('id', this.newMenu.id);
                    formData.append('name', this.newMenu.name);
                    formData.append('price', this.newMenu.price);
                    formData.append('categoryId', this.newMenu.categoryId);
                    formData.append('desc', this.newMenu.desc || '');
                    formData.append('cogs', this.calculatedMenuHpp || 0);
                    formData.append('recipes', JSON.stringify(this.newMenu.recipes || []));
                    if (this.$refs.menuImageInput && this.$refs.menuImageInput.files[0]) {
                        formData.append('image', this.$refs.menuImageInput.files[0]);
                    }
                    
                    window.oqariFetch('/admin/api/menu', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: formData
                    }).then(res => res.json()).then(data => {
                        if (data.success) {
                            if (this.newMenu.id) {
                                const item = this.menuItems.find(m => m.id === this.newMenu.id);
                                if (item) {
                                    item.name = this.newMenu.name;
                                    item.price = parseInt(this.newMenu.price);
                                    item.desc = this.newMenu.desc;
                                    item.categoryId = this.newMenu.categoryId;
                                    if (data.menu.image_url) {
                                        item.image = data.menu.image_url + '?v=' + Date.now();
                                    }
                                }
                            } else {
                                data.menu.categoryId = data.menu.category_name;
                                data.menu.desc = data.menu.description;
                                data.menu.image = data.menu.image_url ? data.menu.image_url : null;
                                this.menuItems.unshift(data.menu);
                            }
                            
                            if (data.has_duplicate_name) {
                                this.addToast('Menu disimpan. Peringatan: Nama menu ini sudah ada sebelumnya!', 'error');
                            } else {
                                this.addToast('Menu berhasil disimpan!', 'success');
                            }
                            
                            this.newMenu = { id: null, name: '', price: '', desc: '', categoryId: '', imagePreview: null };
                            if (this.$refs.menuImageInput) this.$refs.menuImageInput.value = '';
                            this.showAddMenuModal = false;
                        } else {
                            this.addToast(data.message || 'Gagal menyimpan menu', 'error');
                        }
                    }).catch(err => {
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    });
                },
                saveCategory() {
                    if (!this.newCategoryName.trim()) {
                        this.addToast('Nama kategori tidak boleh kosong', 'error');
                        return;
                    }
                    window.oqariFetch('/admin/api/category', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({ 
                            name: this.newCategoryName,
                            icon: this.newCategoryIcon || 'fa-mug-hot'
                        })
                    }).then(res => res.json()).then(data => {
                        if (data.success) {
                            if (!this.categories.some(c => c.id === data.category.id)) {
                                this.categories.push(data.category);
                            } else {
                                const idx = this.categories.findIndex(c => c.id === data.category.id);
                                if (idx !== -1) {
                                    this.categories[idx] = Object.assign({}, this.categories[idx], data.category);
                                }
                            }
                            this.newCategoryName = '';
                            this.newCategoryIcon = 'fa-mug-hot';
                            this.showAddCategoryModal = false;
                            this.addToast(data.already_exists ? 'Kategori sudah tersedia!' : 'Kategori berhasil ditambahkan!', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal menambahkan kategori', 'error');
                        }
                    }).catch(err => {
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    });
                },
                async createQuickCategory(name, draftTarget = null) {
                    const trimmed = (name || '').trim();
                    if (!trimmed) {
                        this.addToast('Nama kategori tidak boleh kosong', 'error');
                        return null;
                    }

                    // Cek apakah sudah ada di categories lokal
                    const existing = this.categories.find(c => c.name && c.name.toLowerCase() === trimmed.toLowerCase());
                    if (existing) {
                        if (draftTarget) {
                            draftTarget.categoryId = existing.id;
                        }
                        this.addToast(`Kategori "${existing.name}" sudah ada dan dipilih`, 'info');
                        return existing;
                    }

                    try {
                        const res = await window.oqariFetch('/admin/api/category', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ name: trimmed })
                        });
                        const data = await res.json();
                        if (data.success && data.category) {
                            if (!this.categories.some(c => c.id === data.category.id)) {
                                this.categories.push(data.category);
                            }
                            if (draftTarget) {
                                draftTarget.categoryId = data.category.id;
                            }
                            this.addToast(`Kategori "${data.category.name}" ${data.already_exists ? 'sudah tersedia dan dipilih' : 'berhasil ditambahkan!'}`, 'success');
                            return data.category;
                        } else {
                            this.addToast(data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal menambahkan kategori'), 'error');
                            return null;
                        }
                    } catch (err) {
                        console.error('Error creating quick category:', err);
                        this.addToast('Terjadi kesalahan jaringan saat menambahkan kategori', 'error');
                        return null;
                    }
                },
                startEditCategory(cat) {
                    this.editingCategoryId = cat.id;
                    this.editingCategoryName = cat.name;
                    this.editingCategoryIcon = cat.icon || 'fa-mug-hot';
                },
                cancelEditCategory() {
                    this.editingCategoryId = null;
                    this.editingCategoryName = '';
                    this.editingCategoryIcon = 'fa-mug-hot';
                },
                async updateCategory(catId) {
                    const trimmed = (this.editingCategoryName || '').trim();
                    if (!trimmed) {
                        this.addToast('Nama kategori tidak boleh kosong', 'error');
                        return;
                    }
                    this.isSavingCategoryAction = true;
                    try {
                        const res = await window.oqariFetch(`/admin/api/category/${catId}`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ 
                                name: trimmed,
                                icon: this.editingCategoryIcon || 'fa-mug-hot'
                            })
                        });
                        const data = await res.json();
                        this.isSavingCategoryAction = false;
                        if (data.success && data.category) {
                            const idx = this.categories.findIndex(c => c.id === catId);
                            if (idx !== -1) {
                                this.categories[idx] = Object.assign({}, this.categories[idx], data.category);
                            }
                            // Update menuItems matching this category
                            this.menuItems.forEach(item => {
                                if (item.categoryId == catId || item.category_id == catId) {
                                    item.categoryName = data.category.name;
                                    item.category_name = data.category.name;
                                }
                            });
                            this.cancelEditCategory();
                            this.addToast(data.message || 'Kategori berhasil diperbarui!', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal memperbarui kategori', 'error');
                        }
                    } catch (err) {
                        this.isSavingCategoryAction = false;
                        console.error('Update category error:', err);
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    }
                },
                async deleteCategory(catId, catName) {
                    const result = await Swal.fire({
                        title: 'Hapus Kategori?',
                        html: `Apakah Anda yakin ingin menghapus kategori <strong>"${catName}"</strong>?<br><span class="text-xs text-gray-500">Menu di dalam kategori ini akan dialihkan ke kategori lain dengan aman.</span>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#df5826',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus!',
                        cancelButtonText: 'Batal'
                    });

                    if (!result.isConfirmed) return;

                    this.isSavingCategoryAction = true;
                    try {
                        const res = await window.oqariFetch(`/admin/api/category/${catId}`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            }
                        });
                        const data = await res.json();
                        this.isSavingCategoryAction = false;
                        if (data.success) {
                            this.categories = this.categories.filter(c => c.id !== catId);
                            
                            // Reassign menuItems
                            const fallbackId = data.fallback_category_id;
                            const fallbackName = data.fallback_category_name || 'Uncategorized';
                            this.menuItems.forEach(item => {
                                if (item.categoryId == catId || item.category_id == catId) {
                                    item.categoryId = fallbackId;
                                    item.category_id = fallbackId;
                                    item.categoryName = fallbackName;
                                    item.category_name = fallbackName;
                                }
                            });

                            if (this.activeMenuFilter == catId) {
                                this.setMenuFilter('all');
                            }

                            this.addToast(data.message || 'Kategori berhasil dihapus!', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal menghapus kategori', 'error');
                        }
                    } catch (err) {
                        this.isSavingCategoryAction = false;
                        console.error('Delete category error:', err);
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    }
                },
                viewOrderDetails(order) {
                    this.$dispatch('open-order-detail', order);
                    if (typeof window !== 'undefined' && window.history && window.location.search.includes('order=')) {
                        const cleanUrl = window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                },

                openCreateOpenBillModal() {
                    this.openBillModal.recalledOrderId = null;
                    this.openBillModal.recalledOrderTotal = 0;
                    this.openBillModal.customerName = '';
                    this.openBillModal.selectedTable = this.tables.length > 0 ? (this.tables[0].name || this.tables[0].id) : '';
                    this.openBillModal.tableBadge = this.formatTableBadge(this.openBillModal.selectedTable);
                    this.openBillModal.fulfillmentType = 'DINE_IN';
                    this.openBillModal.searchQuery = '';
                    this.openBillModal.selectedCategory = 'all';
                    this.openBillModal.cart = [];
                    this.openBillModal.show = true;
                    if (!this.openBillModal.products || this.openBillModal.products.length === 0) {
                        this.fetchOpenBillProducts();
                    }
                },

                openEditOpenBillModal(order) {
                    this.openBillModal.recalledOrderId = order.id;
                    this.openBillModal.recalledOrderTotal = parseFloat(order.total || 0);
                    this.openBillModal.customerName = order.raw_customer_name || (order.customer && !order.customer.startsWith('Meja ') ? order.customer : '') || 'Walk-in Customer';
                    this.openBillModal.selectedTable = order.raw_table || (order.table && order.table !== 'TA' && order.table !== '-' ? order.table : (this.tables.length > 0 ? (this.tables[0].name || this.tables[0].id) : ''));
                    this.openBillModal.tableBadge = this.formatTableBadge(this.openBillModal.selectedTable);
                    this.openBillModal.fulfillmentType = order.fulfillment_type || (order.type === 'Takeaway' ? 'TAKEAWAY' : 'DINE_IN');
                    this.openBillModal.searchQuery = '';
                    this.openBillModal.selectedCategory = 'all';
                    // Empty cart: customer is appending newly ordered items
                    this.openBillModal.cart = [];
                    this.openBillModal.show = true;
                    if (!this.openBillModal.products || this.openBillModal.products.length === 0) {
                        this.fetchOpenBillProducts();
                    }
                },

                getRecalledOrderTotal() {
                    return parseFloat(this.openBillModal.recalledOrderTotal || 0);
                },

                closeOpenBillModal() {
                    this.openBillModal.show = false;
                    this.openBillModal.modifierModal.show = false;
                },

                async fetchOpenBillProducts() {
                    this.openBillModal.isLoading = true;
                    try {
                        const res = await window.oqariFetch('/admin/pos/products');
                        if (res.ok) {
                            const data = await res.json();
                            this.openBillModal.products = data;
                            const catMap = new Map();
                            data.forEach(p => {
                                const cId = p.category_id;
                                const cName = p.category_name || p.category?.name || 'Lainnya';
                                if (cId && !catMap.has(cId)) {
                                    catMap.set(cId, cName);
                                }
                            });
                            this.openBillModal.categories = Array.from(catMap.entries()).map(([id, name]) => ({ id, name }));
                        }
                    } catch(err) {
                        console.error('fetchOpenBillProducts error:', err);
                    } finally {
                        this.openBillModal.isLoading = false;
                    }
                },

                filteredOpenBillProducts() {
                    const q = (this.openBillModal.searchQuery || '').toLowerCase().trim();
                    const cat = this.openBillModal.selectedCategory;
                    return (this.openBillModal.products || []).filter(p => {
                        const matchesQuery = !q || (p.name && p.name.toLowerCase().includes(q)) || (p.category_name && p.category_name.toLowerCase().includes(q));
                        if (!matchesQuery) return false;
                        if (cat === 'all') return true;
                        if (cat === 'best_seller') return Boolean(p.is_best_seller) || (p.sold_count > 0);
                        return String(p.category_id) === String(cat);
                    });
                },

                addToOpenBillCart(product, servingType = 'DINE_IN') {
                    const effectiveServingType = (this.openBillModal.fulfillmentType === 'DELIVERY') ? 'DELIVERY' : (servingType || 'DINE_IN');
                    if ((product.variants && product.variants.length > 0) || (product.modifier_groups && product.modifier_groups.length > 0)) {
                        this.openOpenBillModifierModal(product, effectiveServingType);
                        return;
                    }

                    const existing = this.openBillModal.cart.find(i => i.id === product.id && !i.variant_id && (!i.modifiers || i.modifiers.length === 0) && (i.serving_type || 'DINE_IN') === effectiveServingType);
                    if (existing) {
                        existing.qty = (parseInt(existing.qty) || 1) + 1;
                    } else {
                        this.openBillModal.cart.push({
                            id: product.id,
                            name: product.name,
                            price: Number(product.effective_price || product.price || 0),
                            qty: 1,
                            variant_id: null,
                            variant_name: null,
                            modifiers: [],
                            notes: '',
                            showNotes: false,
                            serving_type: effectiveServingType,
                            image: product.image_url || null,
                        });
                    }
                },

                switchOpenBillFulfillment(type) {
                    if (this.openBillModal.fulfillmentType === type) return;

                    if (type === 'DELIVERY') {
                        const hasNonDelivery = this.openBillModal.cart.some(item => (item.serving_type || 'DINE_IN') !== 'DELIVERY');
                        if (this.openBillModal.cart.length > 0 && hasNonDelivery) {
                            if (confirm('Ubah semua ' + this.openBillModal.cart.length + ' item di keranjang menjadi tipe Delivery?')) {
                                this.openBillModal.fulfillmentType = 'DELIVERY';
                                this.openBillModal.cart.forEach(i => i.serving_type = 'DELIVERY');
                            }
                            return;
                        }
                        this.openBillModal.fulfillmentType = 'DELIVERY';
                        return;
                    }

                    if (type === 'DINE_IN') {
                        const hasDelivery = this.openBillModal.cart.some(item => item.serving_type === 'DELIVERY');
                        if (this.openBillModal.cart.length > 0 && hasDelivery) {
                            if (confirm('Ubah semua ' + this.openBillModal.cart.length + ' item di keranjang menjadi tipe Direct Order (Dine In)?')) {
                                this.openBillModal.fulfillmentType = 'DINE_IN';
                                this.openBillModal.cart.forEach(i => i.serving_type = 'DINE_IN');
                            }
                            return;
                        }
                        this.openBillModal.fulfillmentType = 'DINE_IN';
                    }
                },

                openOpenBillModifierModal(product, servingType = 'DINE_IN') {
                    this.openBillModal.modifierModal = {
                        show: true,
                        product: product,
                        selectedVariant: (product.variants && product.variants.length > 0) ? product.variants[0] : null,
                        selectedModifiers: [],
                        notes: '',
                        qty: 1,
                        servingType: servingType,
                    };
                },

                toggleOpenBillModifier(modifier) {
                    const list = this.openBillModal.modifierModal.selectedModifiers;
                    const idx = list.findIndex(m => m.id === modifier.id);
                    if (idx > -1) {
                        list.splice(idx, 1);
                    } else {
                        list.push(modifier);
                    }
                },

                toggleOpenBillItemServingType(idx) {
                    if (!this.openBillModal.cart[idx] || this.openBillModal.fulfillmentType === 'DELIVERY') return;
                    const cur = this.openBillModal.cart[idx].serving_type || 'DINE_IN';
                    this.openBillModal.cart[idx].serving_type = (cur === 'TAKEAWAY') ? 'DINE_IN' : 'TAKEAWAY';
                },

                splitOpenBillItem(idx) {
                    const item = this.openBillModal.cart[idx];
                    if (!item || item.qty <= 1 || this.openBillModal.cart.length >= 50) return;
                    item.qty--;
                    this.openBillModal.cart.splice(idx + 1, 0, {
                        ...item,
                        modifiers: [...(item.modifiers || [])],
                        qty: 1,
                        showNotes: true
                    });
                },

                saveOpenBillModifier() {
                    const mod = this.openBillModal.modifierModal;
                    const p = mod.product;
                    if (!p) return;

                    let unitPrice = Number(p.effective_price || p.price || 0);
                    if (mod.selectedVariant) {
                        unitPrice += Number(mod.selectedVariant.price_adjustment || 0);
                    }
                    mod.selectedModifiers.forEach(m => {
                        unitPrice += Number(m.price_adjustment || 0);
                    });

                    this.openBillModal.cart.push({
                        id: p.id,
                        name: p.name,
                        price: unitPrice,
                        qty: mod.qty || 1,
                        variant_id: mod.selectedVariant ? mod.selectedVariant.id : null,
                        variant_name: mod.selectedVariant ? mod.selectedVariant.name : null,
                        modifiers: [...mod.selectedModifiers.map(m => m.id)],
                        modifier_names: mod.selectedModifiers.map(m => m.name),
                        notes: (mod.notes || '').trim(),
                        showNotes: Boolean(mod.notes),
                        serving_type: mod.servingType || 'DINE_IN',
                        image: p.image_url || null,
                    });

                    this.openBillModal.modifierModal.show = false;
                },

                openBillCartTotal() {
                    return (this.openBillModal.cart || []).reduce((sum, item) => sum + (Number(item.price || 0) * Number(item.qty || 1)), 0);
                },

                async submitOpenBill() {
                    if (this.openBillModal.cart.length === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Keranjang Kosong',
                            text: 'Silakan pilih minimal 1 menu untuk pesanan open bill.',
                            confirmButtonColor: '#df5826'
                        });
                        return;
                    }

                    // For new order (not updating), require table or customer name for Dine In
                    if (!this.openBillModal.recalledOrderId && this.openBillModal.fulfillmentType === 'DINE_IN' && !this.openBillModal.selectedTable && !this.openBillModal.customerName) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Tentukan Meja / Pelanggan',
                            text: 'Harap tentukan nomor meja atau nama pelanggan untuk pesanan Dine-in.',
                            confirmButtonColor: '#df5826'
                        });
                        return;
                    }

                    if (this.openBillModal.isSaving) return;
                    this.openBillModal.isSaving = true;

                    const effectiveCustomerName = (this.openBillModal.customerName || '').trim() || (this.openBillModal.selectedTable ? 'Pelanggan Meja ' + this.openBillModal.selectedTable : 'Walk-in Customer');

                    const payload = {
                        items: this.openBillModal.cart.map(i => ({
                            id: parseInt(i.id || i.product_id),
                            qty: parseInt(i.qty || 1),
                            variant_id: i.variant_id ? parseInt(i.variant_id) : null,
                            modifiers: (i.modifiers || []).map(m => typeof m === 'object' && m !== null ? m.id : parseInt(m)).filter(m => !isNaN(m) && m > 0),
                            notes: (i.notes || '').trim() || null,
                            serving_type: i.serving_type || 'DINE_IN',
                        })),
                        table: this.openBillModal.fulfillmentType === 'DINE_IN' ? (this.openBillModal.selectedTable || null) : null,
                        fulfillment_type: this.openBillModal.fulfillmentType || 'DINE_IN',
                        customer_name: effectiveCustomerName,
                        recalled_order_id: this.openBillModal.recalledOrderId || null,
                        append_batch: Boolean(this.openBillModal.recalledOrderId),
                        batch_request_id: this.openBillModal.batchRequestId ??= window.newRequestId(),
                    };

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || getCsrfToken();
                        const res = await window.oqariFetch('/admin/pos/orders/hold', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();

                        if (res.ok && data.success) {
                            this.openBillModal.batchRequestId = null;
                            this.openBillModal.show = false;
                            await this.fetchLiveOrders(false);

                            Swal.fire({
                                icon: 'success',
                                title: data.updated ? 'Open Bill Diperbarui!' : 'Open Bill Tersimpan!',
                                html: `<div class="text-[13px] text-gray-600 mt-1">
                                        <p>Pesanan <strong>#${data.order_id}</strong> (${data.table}) berhasil disimpan.</p>
                                        <p class="mt-2 text-[18px] font-bold text-[#df5826]">Rp ${Number(data.total).toLocaleString('id-ID')}</p>
                                       </div>`,
                                showCancelButton: true,
                                confirmButtonText: '<i class="fas fa-utensils mr-1.5"></i> Cetak Tiket Dapur',
                                cancelButtonText: 'Selesai',
                                confirmButtonColor: '#059669',
                                cancelButtonColor: '#6b7280',
                            }).then((result) => {
                                const orderId = Number(data.order_id);
                                if (result.isConfirmed && Number.isInteger(orderId) && orderId > 0) {
                                    this.printReceiptSilently(`/admin/api/orders/${orderId}/print?type=kitchen`);
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menyimpan Open Bill',
                                text: data.message || 'Terjadi kesalahan saat memproses open bill.',
                                confirmButtonColor: '#df5826'
                            });
                        }
                    } catch (e) {
                        console.error('submitOpenBill error:', e);
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Sistem',
                            text: 'Gagal menghubungi server.',
                            confirmButtonColor: '#df5826'
                        });
                    } finally {
                        this.openBillModal.isSaving = false;
                    }
                },
                printReceiptSilently(url) {
                    let iframe = document.getElementById('receipt-print-iframe');
                    if (!iframe) {
                        iframe = document.createElement('iframe');
                        iframe.id = 'receipt-print-iframe';
                        iframe.style.position = 'fixed';
                        iframe.style.right = '0';
                        iframe.style.bottom = '0';
                        iframe.style.width = '1px';
                        iframe.style.height = '1px';
                        iframe.style.opacity = '0.01';
                        iframe.style.border = '0';
                        iframe.style.pointerEvents = 'none';
                        iframe.style.zIndex = '-9999';
                        document.body.appendChild(iframe);
                    }
                    iframe.src = window.oqariBranchUrl(url);
                },
                updateStatus(id, newStatus) {
                    return window.oqariFetch(`/admin/api/orders/${id}/status`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({ status: newStatus })
                    }).then(res => {
                        if (!res.ok) throw new Error('Status update failed');
                        return res.json();
                    }).then(() => {
                        const order = this.orders.find(o => o.id === id);
                        if (order) order.status = newStatus;
                    });
                },
                logout() {
                    // Redirect to actual laravel logout
                    fetch(window.INITIAL_DATA?.routes?.logout || '/logout', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
                    }).then(() => window.location.href = '/');
                },
                toggleSoldOut(id) {
                    window.oqariFetch(`/admin/api/menu/${id}/toggle`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
                    }).then(res => res.json()).then(data => {
                        const item = this.menuItems.find(m => m.id === id);
                        if (item) {
                            item.is_sold_out = data.is_sold_out;
                            if (data.is_branch_mode) {
                                item.has_branch_override = true;
                            }
                            this.addToast(data.is_sold_out ? 'Menu ditandai Sold Out' : 'Menu tersedia kembali', 'success');
                        }
                    }).catch(err => {
                        this.addToast('Gagal mengubah status menu', 'error');
                    });
                },
                async toggleMenuDiscount(item) {
                    try {
                        const res = await window.oqariFetch(`/admin/api/menu/${item.id}/toggle-discount`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            item.is_discount_active = data.is_discount_active;
                            item.effective_price = data.effective_price;
                            item.discount_percentage = data.discount_percentage;
                            item.has_active_discount = data.has_active_discount;
                            if (this.isBranchMode) {
                                item.has_branch_override = true;
                            }
                            this.addToast(
                                data.is_discount_active ? 'Harga diskon promo diaktifkan' : 'Harga promo dinonaktifkan',
                                'success'
                            );
                        } else {
                            this.addToast(data.message || 'Gagal mengubah status promo', 'error');
                        }
                    } catch(err) {
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    }
                },
                openBranchOverrideModal(item) {
                    const ov = item.branch_override || {};
                    this.branchOverrideModal = {
                        show: true,
                        isSaving: false,
                        isResetting: false,
                        item: item,
                        is_available: item.is_available !== undefined ? Boolean(item.is_available) : true,
                        price_override: ov.price_override !== undefined && ov.price_override !== null ? Number(ov.price_override) : '',
                        discount_price_override: ov.discount_price_override !== undefined && ov.discount_price_override !== null ? Number(ov.discount_price_override) : '',
                        is_discount_active_override: ov.is_discount_active_override !== undefined ? ov.is_discount_active_override : null,
                    };
                },
                syncMenuItemFromServer(serverProduct) {
                    if (!serverProduct) return;
                    const idx = this.menuItems.findIndex(m => m.id === serverProduct.id);
                    if (idx === -1) return;
                    const current = this.menuItems[idx];
                    this.menuItems[idx] = {
                        ...current,
                        price: serverProduct.price,
                        discount_price: serverProduct.discount_price,
                        is_discount_active: Boolean(serverProduct.is_discount_active),
                        is_sold_out: Boolean(serverProduct.is_sold_out),
                        is_available: serverProduct.is_available !== undefined ? Boolean(serverProduct.is_available) : true,
                        has_branch_override: Boolean(serverProduct.has_branch_override),
                        branch_override: serverProduct.branch_override || null,
                        master_price: serverProduct.master_price ?? current.master_price ?? serverProduct.price,
                        master_discount_price: serverProduct.master_discount_price ?? current.master_discount_price ?? null,
                    };
                },
                async saveBranchOverride() {
                    const modal = this.branchOverrideModal;
                    if (!modal.item || modal.isSaving) return;
                    modal.isSaving = true;
                    try {
                        const payload = {
                            is_available: Boolean(modal.is_available),
                            is_sold_out: modal.item.branch_override ? modal.item.branch_override.is_sold_out : null,
                            price_override: modal.price_override === '' || modal.price_override === null ? null : Number(modal.price_override),
                            discount_price_override: modal.discount_price_override === '' || modal.discount_price_override === null ? null : Number(modal.discount_price_override),
                            is_discount_active_override: modal.is_discount_active_override,
                        };
                        const res = await window.oqariFetch(`/admin/api/menu/${modal.item.id}/branch-override`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.syncMenuItemFromServer(data.product);
                            this.branchOverrideModal.show = false;
                            this.addToast('Pengaturan menu cabang berhasil disimpan', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal menyimpan pengaturan menu cabang', 'error');
                        }
                    } catch (err) {
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    } finally {
                        this.branchOverrideModal.isSaving = false;
                    }
                },
                async resetBranchOverride() {
                    const modal = this.branchOverrideModal;
                    if (!modal.item || modal.isResetting) return;
                    modal.isResetting = true;
                    try {
                        const res = await window.oqariFetch(`/admin/api/menu/${modal.item.id}/branch-override`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.syncMenuItemFromServer(data.product);
                            this.branchOverrideModal.show = false;
                            this.addToast('Menu cabang dikembalikan ke pengaturan Master Pusat', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal mereset pengaturan cabang', 'error');
                        }
                    } catch (err) {
                        this.addToast('Terjadi kesalahan jaringan', 'error');
                    } finally {
                        this.branchOverrideModal.isResetting = false;
                    }
                },
                processIncomingQueue() {
                    if (!this.activeIncomingOrder && this.incomingOrderQueue.length > 0) {
                        this.activeIncomingOrder = this.incomingOrderQueue.shift();
                        this.incomingOrderState = 'new';
                        this.incomingTimer = 30;
                        clearInterval(this.incomingTimerInterval);
                        
                        this.incomingTimerInterval = setInterval(() => {
                            if (['new', 'reject_confirm'].includes(this.incomingOrderState)) {
                                this.incomingTimer--;
                                if (this.incomingTimer <= 0) {
                                    this.autoCloseOrder();
                                }
                            }
                        }, 1000);
                    }
                },
                playNotification() {
                    const chime = document.getElementById('chime-sound');
                    if (chime) {
                        chime.currentTime = 0;
                        chime.loopCount = 0;
                        chime.onended = () => {
                            if (chime.loopCount < 4) {
                                chime.loopCount++;
                                chime.currentTime = 0;
                                chime.play().catch(e => console.log('Audio error', e));
                            }
                        };
                        chime.play().catch(e => {
                            console.log('Audio autoplay blocked', e);
                            if (typeof this.addToast === 'function') {
                                this.addToast('?? Pesanan Baru! (Klik layar untuk izinkan suara otomatis)', 'info');
                            }
                        });
                    }
                },
                stopNotification() {
                    try {
                        const chime = document.getElementById('chime-sound');
                        if (chime) {
                            chime.loopCount = 5;
                            const pausePromise = chime.pause();
                            if (pausePromise !== undefined && typeof pausePromise.then === 'function') {
                                pausePromise.catch(() => {});
                            }
                            chime.currentTime = 0;
                        }
                    } catch (e) {
                        console.warn('stopNotification error', e);
                    }
                },
                async acceptOrder() {
                    if (!this.activeIncomingOrder || this.incomingOrderState !== 'new') return;
                    this.stopNotification();
                    clearInterval(this.incomingTimerInterval);
                    const orderId = this.activeIncomingOrder.id;

                    this.incomingOrderState = 'accepting';
                    try {
                        await this.updateStatus(orderId, 'In Progress');
                        this.incomingOrderState = 'accepted';
                        this.addToast(`Pesanan #${orderId} diterima & sedang disiapkan!`, 'success');
                        setTimeout(() => this.closeActiveOrder(), 1200);
                    } catch (e) {
                        console.error('acceptOrder error:', e);
                        this.incomingOrderState = 'new';
                        this.addToast('Gagal memproses pesanan, silakan coba lagi', 'error');
                    }
                },
                autoCloseOrder() {
                    if (!this.activeIncomingOrder) return;
                    this.stopNotification();
                    clearInterval(this.incomingTimerInterval);
                    const orderId = this.activeIncomingOrder.id;
                    this.addToast(`Pop-up ditutup. Pesanan #${orderId} tetap tersimpan di antrean pesanan.`, 'info');
                    this.closeActiveOrder();
                },
                async confirmRejectOrder(isAuto = false) {
                    if (!this.activeIncomingOrder) return;
                    this.stopNotification();
                    clearInterval(this.incomingTimerInterval);
                    const orderId = this.activeIncomingOrder.id;

                    this.incomingOrderState = 'rejected';
                    try {
                        await this.updateStatus(orderId, 'Dibatalkan');
                        if (isAuto) {
                            this.addToast(`Pesanan #${orderId} telah kedaluwarsa.`, 'error');
                        } else {
                            this.addToast(`Pesanan #${orderId} telah ditolak.`, 'error');
                        }
                    } catch (e) {
                        console.error('rejectOrder error:', e);
                    }
                    setTimeout(() => this.closeActiveOrder(), 1200);
                },
                handleNewOrderFromSocket(newOrder) {
                    const mappedOrder = {
                        id: newOrder.id,
                        customer: newOrder.customer_name || ('Meja ' + (newOrder.table ? (newOrder.table.name || newOrder.table) : '-')),
                        table: newOrder.table ? (newOrder.table.name || newOrder.table) : 'TA',
                        type: newOrder.fulfillment_type === 'DINE_IN' ? 'Dine In' : (newOrder.fulfillment_type === 'TAKEAWAY' ? 'Takeaway' : 'Delivery'),
                        status: newOrder.order_status || newOrder.status,
                        total: parseFloat(newOrder.total || newOrder.grand_total || newOrder.total_price || 0),
                        time: newOrder.created_at,
                        items: (newOrder.items || []).map(i => ({
                            id: i.product_id || (i.product ? i.product.id : i.id),
                            order_item_id: i.id,
                            name: i.product_name || i.product?.name || i.name || 'Produk',
                            qty: parseInt(i.quantity || i.qty || 1),
                            price: parseFloat(i.unit_price ?? i.price ?? i.product?.price ?? 0),
                            notes: i.notes || '',
                            variant_id: i.variant_id || null,
                            variant_name: i.variant_name || (i.variant ? i.variant.name : null),
                            modifiers: (i.modifiers || []).map(m => typeof m === 'object' && m !== null ? m.id : parseInt(m)).filter(m => !isNaN(m) && m > 0),
                            image: i.product?.image_url ? (i.product.image_url) : (i.image || null),
                            desc: i.product?.description || ''
                        }))
                    };

                    // Add to beginning of orders
                    this.orders.unshift(mappedOrder);

                    // Add to incoming queue
                    this.playNotification();
                    this.incomingOrderQueue.push(mappedOrder);
                    this.processIncomingQueue();
                },
                closeActiveOrder() {
                    this.activeIncomingOrder = null;
                    clearInterval(this.incomingTimerInterval);
                    setTimeout(() => this.processIncomingQueue(), 400);
                },
                async initSummary() {
    this.isLoadingSummary = true;
    try {
        const res = await window.oqariFetch('/admin/api/dashboard/summary');
        if (res.ok) {
            const data = await res.json();
            this.categories = data.categories || [];
            this.users = data.users || [];
            this.tables = (data.tables || []).map(t => ({
                id: t.name,
                qr: t.qr_code_url || this.getQRUrl(t.name)
            }));
        }
    } catch(e) {}
    this.isLoadingSummary = false;
},
async initAnalytics() {
    if (!this.can('view-reports')) { this.isLoadingAnalytics = false; return; }
    this.isLoadingAnalytics = true;
    try {
        const res = await window.oqariFetch('/admin/api/dashboard/analytics?t=' + new Date().getTime(), {
            headers: { 'Cache-Control': 'no-cache', 'Pragma': 'no-cache' }
        });
        if (res.ok) {
            this.analytics = await res.json();
        }
    } catch(e) {}
    this.isLoadingAnalytics = false;
},
async fetchLiveOrders(isInit = false) {
    if (!this.can('view-orders')) { return; }
    try {
        let sourceOrders = [];
        if (true) {
                            try {
                                const res = await window.oqariFetch('/admin/api/dashboard/orders?per_page=150&t=' + new Date().getTime(), {
    headers: { 'Cache-Control': 'no-cache', 'Pragma': 'no-cache' }
});
if (res.ok) {
    const json = await res.json();
    sourceOrders = json.data;
                                } else {
                                    return;
                                }
                            } catch (err) {
                                return;
                            }
                        }

                        if (!Array.isArray(sourceOrders)) {
                            return;
                        }

                        const dbOrders = sourceOrders.map(o => ({
                            id: o.id,
                            customer: o.customer_name || ('Meja ' + (o.table ? o.table.name : '-')),
                            raw_customer_name: o.customer_name || '',
                            table: o.table ? o.table.name : 'TA',
                            raw_table: o.table ? o.table.name : '',
                            type: o.fulfillment_type === 'DINE_IN' ? 'Dine In' : (o.fulfillment_type === 'TAKEAWAY' ? 'Takeaway' : 'Delivery'),
                            fulfillment_type: o.fulfillment_type || 'DINE_IN',
                            order_channel: (o.order_channel || o.fulfillment_type || 'DINE_IN').toUpperCase(),
                            merchant_order_code: o.merchant_order_code || null,
                            status: o.order_status || o.status,
                            order_status: o.order_status || o.status,
                            payment_status: o.payment_status || 'UNPAID',
                            payment_channel: o.payment_channel || null,
                            is_open_bill: !isAwaitingStaticQris(o) && (o.order_status === 'HOLD' || o.status === 'HOLD' || ((o.payment_status || 'UNPAID') === 'UNPAID' && !['COMPLETED', 'CANCELLED'].includes(o.order_status || o.status))),
                            total: parseFloat(o.grand_total || o.total_price),
                            payment_method: o.payment_method || 'Tunai',
                            total_cogs: parseFloat(o.total_cogs || 0),
                            time: o.created_at,
                            items: (o.items || []).map(i => ({
                                id: i.product_id || (i.product ? i.product.id : i.id),
                                order_item_id: i.id,
                                name: i.product_name || i.product?.name || i.name || 'Produk',
                                qty: parseInt(i.quantity || 1),
                                price: parseFloat(i.unit_price ?? i.price ?? i.product?.price ?? 0),
                                notes: i.notes || '',
                                batch_no: parseInt(i.batch_no || 1),
                                status: i.status || 'new',
                                created_at: i.created_at || o.created_at,
                                variant_id: i.variant_id || null,
                                variant_name: i.variant_name || (i.variant ? i.variant.name : null),
                                serving_type: i.serving_type || (o.fulfillment_type === 'TAKEAWAY' ? 'TAKEAWAY' : 'DINE_IN'),
                                modifiers: (i.modifiers || []).map(m => typeof m === 'object' && m !== null ? m.id : parseInt(m)).filter(m => !isNaN(m) && m > 0),
                                image: i.product?.image_url ? (i.product.image_url) : null,
                                desc: i.product?.description || ''
                            })),
                            rawOrder: o
                        }));

                        const newIncomingOrders = dbOrders.filter(o => (o.status === 'Masuk' || o.order_status === 'CONFIRMED' || o.status === 'CONFIRMED') && !this.orders.find(old => old.id == o.id));

                        if (!isInit && newIncomingOrders.length > 0) {
                            this.playNotification();

                            newIncomingOrders.forEach(o => this.incomingOrderQueue.push(o));
                            this.processIncomingQueue();
                        }

                        this.orders = dbOrders;

                        if (isInit) {
                            const urlOrderParam = new URLSearchParams(window.location.search).get('order');
                            if (urlOrderParam && this.currentTab === 'orders') {
                                const target = this.orders.find(o => String(o.id) === String(urlOrderParam));
                                if (target) {
                                    if (this.isOpenBillOrder(target)) {
                                        this.activeOrderFilter = 'open_bill';
                                    } else {
                                        this.activeOrderFilter = 'all';
                                    }
                                    this.$nextTick(() => this.viewOrderDetails(target));
                                }
                            }
                        }
                    } catch (e) {
                        console.error('fetchLiveOrders error:', e);
                    }
                },
                shifts: [],
                shiftSubTab: (new URLSearchParams(window.location.search).get('sub') === 'my') ? 'my' : 'team',
                shiftViewMode: 'matrix', // 'matrix' (default), 'timeline', 'table'
                currentMatrixMonth: window.INITIAL_DATA?.shiftDefaults?.currentMatrixMonth || '',
                currentMatrixMonthLabel: window.INITIAL_DATA?.shiftDefaults?.currentMatrixMonthLabel || '',
                matrixActiveTool: 'auto', // 'auto', '1', '2', '3', '4', 'delete'
                matrixSaveStatus: 'idle', // 'idle' | 'saving' | 'saved' | 'error'
                matrixPendingSaves: 0,
                shiftTemplates: [
                    { code: '1', name: 'Shift 1', start_time: '07:00', end_time: '15:00', color: 'blue' },
                    { code: '2', name: 'Shift 2', start_time: '11:00', end_time: '19:00', color: 'emerald' },
                    { code: '3', name: 'Shift 3', start_time: '15:00', end_time: '23:00', color: 'purple' },
                    { code: '4', name: 'Shift 4', start_time: '08:00', end_time: '17:00', color: 'amber' }
                ],
                draftShiftTemplates: [],
                shiftTemplateSaving: false,
                shiftTemplateError: '',
                replicateShiftLoading: false,
                replicateShiftError: '',
                replicateSourceMonth: '',
                replicateSourceMonthLabel: '',
                replicateStrategy: 'date',
                replicateOverwrite: false,
                replicateTargetMonths: [],
                replicateAvailableMonths: [],
                shiftPresets: {
                    '1': { code: '1', name: 'Shift 1', start_time: '07:00', end_time: '15:00', duration_minutes: 480, label: 'Shift 1', color: 'blue', badgeClass: 'bg-blue-600 text-white' },
                    '2': { code: '2', name: 'Shift 2', start_time: '11:00', end_time: '19:00', duration_minutes: 480, label: 'Shift 2', color: 'emerald', badgeClass: 'bg-emerald-600 text-white' },
                    '3': { code: '3', name: 'Shift 3', start_time: '15:00', end_time: '23:00', duration_minutes: 480, label: 'Shift 3', color: 'purple', badgeClass: 'bg-purple-600 text-white' },
                    '4': { code: '4', name: 'Shift 4', start_time: '08:00', end_time: '17:00', duration_minutes: 540, label: 'Shift 4', color: 'amber', badgeClass: 'bg-amber-600 text-white' }
                },
                getShiftToolClasses(code, color) {
                    const isSelected = this.matrixActiveTool === code;
                    const colorMaps = {
                        blue: isSelected ? 'bg-blue-600 text-white shadow-xs ring-2 ring-blue-300' : 'bg-blue-50 text-blue-700 hover:bg-blue-100',
                        emerald: isSelected ? 'bg-emerald-600 text-white shadow-xs ring-2 ring-emerald-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100',
                        purple: isSelected ? 'bg-purple-600 text-white shadow-xs ring-2 ring-purple-300' : 'bg-purple-50 text-purple-700 hover:bg-purple-100',
                        amber: isSelected ? 'bg-amber-600 text-white shadow-xs ring-2 ring-amber-300' : 'bg-amber-50 text-amber-700 hover:bg-amber-100',
                        rose: isSelected ? 'bg-rose-600 text-white shadow-xs ring-2 ring-rose-300' : 'bg-rose-50 text-rose-700 hover:bg-rose-100',
                        cyan: isSelected ? 'bg-cyan-600 text-white shadow-xs ring-2 ring-cyan-300' : 'bg-cyan-50 text-cyan-700 hover:bg-cyan-100',
                        indigo: isSelected ? 'bg-indigo-600 text-white shadow-xs ring-2 ring-indigo-300' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100',
                    };
                    return colorMaps[color] || (isSelected ? 'bg-blue-600 text-white shadow-xs ring-2 ring-blue-300' : 'bg-blue-50 text-blue-700 hover:bg-blue-100');
                },
                getShiftBadgeColorClasses(color) {
                    const badgeMaps = {
                        blue: 'bg-blue-600 text-white',
                        emerald: 'bg-emerald-600 text-white',
                        purple: 'bg-purple-600 text-white',
                        amber: 'bg-amber-600 text-white',
                        rose: 'bg-rose-600 text-white',
                        cyan: 'bg-cyan-600 text-white',
                        indigo: 'bg-indigo-600 text-white',
                    };
                    return badgeMaps[color] || 'bg-blue-600 text-white';
                },
                getShiftTextColorClass(color) {
                    const textMaps = {
                        blue: 'text-blue-600',
                        emerald: 'text-emerald-600',
                        purple: 'text-purple-600',
                        amber: 'text-amber-600',
                        rose: 'text-rose-600',
                        cyan: 'text-cyan-600',
                        indigo: 'text-indigo-600',
                    };
                    return textMaps[color] || 'text-blue-600';
                },
                getShiftBadgeClassByCode(code) {
                    const preset = this.shiftPresets[code];
                    const color = preset ? preset.color : 'blue';
                    return this.getShiftBadgeColorClasses(color);
                },
                getMatrixCellClass(code) {
                    const preset = this.shiftPresets[code];
                    const color = preset ? preset.color : 'blue';
                    const cellMaps = {
                        blue: 'bg-blue-600 text-white hover:bg-blue-700',
                        emerald: 'bg-emerald-600 text-white hover:bg-emerald-700',
                        purple: 'bg-purple-600 text-white hover:bg-purple-700',
                        amber: 'bg-amber-600 text-white hover:bg-amber-700',
                        rose: 'bg-rose-600 text-white hover:bg-rose-700',
                        cyan: 'bg-cyan-600 text-white hover:bg-cyan-700',
                        indigo: 'bg-indigo-600 text-white hover:bg-indigo-700',
                    };
                    return cellMaps[color] || 'bg-blue-600 text-white hover:bg-blue-700';
                },
                updateShiftPresetsFromTemplates() {
                    const presets = {};
                    (this.shiftTemplates || []).forEach((tmpl, idx) => {
                        const code = String(idx + 1);
                        const [sh, sm] = (tmpl.start_time || '08:00').split(':').map(Number);
                        const [eh, em] = (tmpl.end_time || '16:00').split(':').map(Number);
                        let startMin = (isNaN(sh) ? 8 : sh) * 60 + (isNaN(sm) ? 0 : sm);
                        let endMin = (isNaN(eh) ? 16 : eh) * 60 + (isNaN(em) ? 0 : em);
                        if (endMin <= startMin) endMin += 24 * 60;
                        const duration_minutes = endMin - startMin;

                        presets[code] = {
                            id: tmpl.id,
                            code: code,
                            name: tmpl.name,
                            start_time: tmpl.start_time,
                            end_time: tmpl.end_time,
                            duration_minutes: duration_minutes,
                            label: tmpl.name,
                            color: tmpl.color || 'blue',
                            badgeClass: this.getShiftBadgeColorClasses(tmpl.color || 'blue')
                        };
                    });
                    this.shiftPresets = presets;
                },
                openShiftTemplateModal() {
                    this.shiftTemplateError = '';
                    if (this.shiftTemplates && this.shiftTemplates.length > 0) {
                        this.draftShiftTemplates = JSON.parse(JSON.stringify(this.shiftTemplates));
                    } else {
                        this.draftShiftTemplates = [
                            { name: 'Shift 1', start_time: '07:00', end_time: '15:00', color: 'blue' },
                            { name: 'Shift 2', start_time: '11:00', end_time: '19:00', color: 'emerald' },
                            { name: 'Shift 3', start_time: '15:00', end_time: '23:00', color: 'purple' },
                            { name: 'Shift 4', start_time: '08:00', end_time: '17:00', color: 'amber' }
                        ];
                    }
                    this.$refs.shiftTemplateDialog.showModal();
                },
                closeShiftTemplateModal() {
                    if (this.shiftTemplateSaving) return;
                    this.$refs.shiftTemplateDialog.close();
                },
                openReplicateShiftModal() {
                    this.replicateShiftError = '';
                    this.replicateShiftLoading = false;
                    this.replicateSourceMonth = this.currentMatrixMonth;
                    this.replicateSourceMonthLabel = this.currentMatrixMonthLabel;
                    this.replicateStrategy = 'date';
                    this.replicateOverwrite = false;
                    this.replicateTargetMonths = [];

                    // Generate list of available target months (current year + next year)
                    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    const [srcYear, srcMonth] = (this.currentMatrixMonth || '').split('-').map(Number);
                    const validYear = isNaN(srcYear) ? new Date().getFullYear() : srcYear;
                    const validMonth = isNaN(srcMonth) ? (new Date().getMonth() + 1) : srcMonth;

                    const list = [];
                    // All 12 months of current year (except source month)
                    for (let m = 1; m <= 12; m++) {
                        const val = `${validYear}-${String(m).padStart(2, '0')}`;
                        if (val !== this.currentMatrixMonth) {
                            list.push({ value: val, label: `${months[m - 1]} ${validYear}` });
                        }
                    }
                    // All 12 months of next year
                    const nextYear = validYear + 1;
                    for (let m = 1; m <= 12; m++) {
                        const val = `${nextYear}-${String(m).padStart(2, '0')}`;
                        list.push({ value: val, label: `${months[m - 1]} ${nextYear}` });
                    }
                    this.replicateAvailableMonths = list;

                    // Default preset: rest of current year if any, otherwise next 3 months
                    this.setReplicatePreset('rest_of_year');
                    if (this.replicateTargetMonths.length === 0) {
                        this.setReplicatePreset('next_3');
                    }

                    if (this.$refs.replicateShiftDialog) {
                        this.$refs.replicateShiftDialog.showModal();
                    }
                },
                closeReplicateShiftModal() {
                    if (this.replicateShiftLoading) return;
                    if (this.$refs.replicateShiftDialog) {
                        this.$refs.replicateShiftDialog.close();
                    }
                },
                setReplicatePreset(type) {
                    const [srcYear, srcMonth] = (this.currentMatrixMonth || '').split('-').map(Number);
                    const validYear = isNaN(srcYear) ? new Date().getFullYear() : srcYear;
                    const validMonth = isNaN(srcMonth) ? (new Date().getMonth() + 1) : srcMonth;

                    if (type === 'clear') {
                        this.replicateTargetMonths = [];
                        return;
                    }
                    if (type === 'rest_of_year') {
                        const targets = [];
                        for (let m = validMonth + 1; m <= 12; m++) {
                            targets.push(`${validYear}-${String(m).padStart(2, '0')}`);
                        }
                        this.replicateTargetMonths = targets;
                        return;
                    }
                    if (type === 'all_year') {
                        const targets = [];
                        for (let m = 1; m <= 12; m++) {
                            const val = `${validYear}-${String(m).padStart(2, '0')}`;
                            if (val !== this.currentMatrixMonth) {
                                targets.push(val);
                            }
                        }
                        this.replicateTargetMonths = targets;
                        return;
                    }
                    if (type === 'next_3' || type === 'next_6') {
                        const count = type === 'next_3' ? 3 : 6;
                        const targets = [];
                        let curYear = validYear;
                        let curMonth = validMonth;
                        for (let i = 0; i < count; i++) {
                            curMonth++;
                            if (curMonth > 12) {
                                curMonth = 1;
                                curYear++;
                            }
                            targets.push(`${curYear}-${String(curMonth).padStart(2, '0')}`);
                        }
                        this.replicateTargetMonths = targets;
                    }
                },
                toggleTargetMonth(monthValue) {
                    const idx = this.replicateTargetMonths.indexOf(monthValue);
                    if (idx > -1) {
                        this.replicateTargetMonths.splice(idx, 1);
                    } else {
                        this.replicateTargetMonths.push(monthValue);
                    }
                },
                async executeReplicateShifts() {
                    if (this.replicateShiftLoading) return;
                    this.replicateShiftError = '';

                    if (!this.replicateTargetMonths || this.replicateTargetMonths.length === 0) {
                        this.replicateShiftError = 'Silakan pilih minimal satu bulan target.';
                        return;
                    }

                    this.replicateShiftLoading = true;
                    try {
                        const payload = {
                            source_month: this.replicateSourceMonth || this.currentMatrixMonth,
                            target_months: this.replicateTargetMonths,
                            strategy: this.replicateStrategy || 'date',
                            overwrite: this.replicateOverwrite || false
                        };

                        const res = await fetch(window.INITIAL_DATA?.routes?.shiftsReplicate || '/admin/api/shifts/replicate-months', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();
                        if (!res.ok) {
                            this.replicateShiftError = Object.values(data.errors || {}).flat().join(' ') || data.message || 'Gagal menerapkan jadwal ke bulan lain.';
                            return;
                        }

                        this.closeReplicateShiftModal();

                        if (data.created_count === 0 && (data.skipped_count > 0 || data.all_skipped)) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Tidak Ada Shift yang Diterapkan',
                                    html: `<div class="text-left text-xs space-y-3">
                                        <p class="text-gray-700 leading-relaxed font-medium">${data.message}</p>
                                        <div class="rounded-xl bg-orange-50/80 border border-orange-200 p-3 text-orange-900 text-[11px] leading-relaxed">
                                            <strong class="font-bold">💡 Kenapa semua shift dilewati?</strong><br>
                                            Bulan target yang dipilih sudah memiliki jadwal shift sebelumnya. Karena opsi <em>"Gantikan / Timpa jadwal yang sudah ada (Overwrite)"</em> tidak dicentang, sistem melindungi jadwal lama agar tidak terhapus.
                                        </div>
                                    </div>`,
                                    showCancelButton: true,
                                    confirmButtonText: 'Centang Timpa & Buka Kembali',
                                    cancelButtonText: 'Tutup',
                                    confirmButtonColor: '#ea580c'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        this.replicateOverwrite = true;
                                        if (this.$refs.replicateShiftDialog) {
                                            this.$refs.replicateShiftDialog.showModal();
                                        }
                                    }
                                });
                            } else {
                                this.addToast(data.message, 'warning');
                            }
                        } else {
                            const firstTarget = this.replicateTargetMonths[0];
                            const formatTargetLabel = (mStr) => {
                                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                const parts = (mStr || '').split('-');
                                if (parts.length === 2) {
                                    const m = parseInt(parts[1], 10) - 1;
                                    return `${months[m] || ''} ${parts[0]}`;
                                }
                                return mStr;
                            };

                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil Diterapkan!',
                                    text: data.message || `Jadwal shift berhasil diterapkan ke ${this.replicateTargetMonths.length} bulan target.`,
                                    showCancelButton: true,
                                    confirmButtonText: firstTarget ? `Lihat Bulan Target (${formatTargetLabel(firstTarget)})` : 'OK',
                                    cancelButtonText: 'Tetap di Bulan Ini',
                                    confirmButtonColor: '#ea580c'
                                }).then((result) => {
                                    if (result.isConfirmed && firstTarget) {
                                        this.currentMatrixMonth = firstTarget;
                                        this.fetchShifts();
                                    }
                                });
                            } else {
                                this.addToast(data.message || 'Jadwal shift berhasil diterapkan.', 'success');
                            }
                        }

                        await this.fetchShifts();
                    } catch (err) {
                        console.error('executeReplicateShifts error:', err);
                        this.replicateShiftError = 'Terjadi kesalahan sistem saat menerapkan jadwal. Silakan periksa koneksi internet Anda.';
                    } finally {
                        this.replicateShiftLoading = false;
                    }
                },
                addShiftTemplate() {
                    const palette = ['blue', 'emerald', 'purple', 'amber', 'rose', 'cyan', 'indigo'];
                    const nextIndex = this.draftShiftTemplates.length + 1;
                    const color = palette[(nextIndex - 1) % palette.length];
                    this.draftShiftTemplates.push({
                        id: null,
                        name: 'Shift ' + nextIndex,
                        start_time: '09:00',
                        end_time: '17:00',
                        color: color
                    });
                },
                removeShiftTemplate(index) {
                    if (this.draftShiftTemplates.length <= 1) {
                        this.shiftTemplateError = 'Minimal harus memiliki 1 template shift.';
                        return;
                    }
                    this.shiftTemplateError = '';
                    this.draftShiftTemplates.splice(index, 1);
                },
                async saveShiftTemplates() {
                    if (this.shiftTemplateSaving) return;
                    this.shiftTemplateError = '';

                    if (!this.draftShiftTemplates || this.draftShiftTemplates.length === 0) {
                        this.shiftTemplateError = 'Minimal harus ada 1 template shift.';
                        return;
                    }

                    const timeRegex = /^([01]\d|2[0-3]):[0-5]\d$/;
                    for (let i = 0; i < this.draftShiftTemplates.length; i++) {
                        const item = this.draftShiftTemplates[i];
                        if (!item.name || !item.name.trim()) {
                            this.shiftTemplateError = `Nama template baris ke-${i + 1} tidak boleh kosong.`;
                            return;
                        }
                        const start = (item.start_time || '').substring(0, 5);
                        const end = (item.end_time || '').substring(0, 5);
                        if (!timeRegex.test(start)) {
                            this.shiftTemplateError = `Jam mulai baris ke-${i + 1} tidak valid (format JJ:MM).`;
                            return;
                        }
                        if (!timeRegex.test(end)) {
                            this.shiftTemplateError = `Jam selesai baris ke-${i + 1} tidak valid (format JJ:MM).`;
                            return;
                        }
                        if (start === end) {
                            this.shiftTemplateError = `Jam mulai dan selesai baris ke-${i + 1} tidak boleh sama.`;
                            return;
                        }
                    }

                    this.shiftTemplateSaving = true;
                    try {
                        const res = await window.oqariFetch('/admin/api/shift-templates', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ templates: this.draftShiftTemplates })
                        });
                        const resJson = await res.json();
                        if (!res.ok) {
                            this.shiftTemplateError = resJson.message || 'Gagal menyimpan template shift.';
                            return;
                        }
                        this.shiftTemplates = resJson.data || [];
                        this.updateShiftPresetsFromTemplates();
                        if (this.matrixActiveTool !== 'auto' && this.matrixActiveTool !== 'delete') {
                            if (!this.shiftTemplates.some(t => t.code === this.matrixActiveTool)) {
                                this.matrixActiveTool = 'auto';
                            }
                        }
                        this.addToast('Template shift berhasil diperbarui', 'success');
                        this.closeShiftTemplateModal();
                        await this.fetchShifts();
                    } catch (e) {
                        this.shiftTemplateError = 'Terjadi kesalahan saat menyimpan template shift.';
                    } finally {
                        this.shiftTemplateSaving = false;
                    }
                },
                shiftSearchStaff: '',
                shiftsLoading: false,
                shiftsError: '',
                shiftSaving: false,
                shiftDeletingId: null,
                shiftFormError: '',
                shiftDate: window.INITIAL_DATA?.shiftDefaults?.shiftDate || '',
                shiftTodayDate: window.INITIAL_DATA?.shiftDefaults?.shiftTodayDate || '',
                shiftDateRangeLabel: '',
                shiftSearch: '',
                shiftEmployees: [],
                shiftTimezone: window.INITIAL_DATA?.shiftDefaults?.shiftTimezone || 'Asia/Jakarta',
                currentUserId: window.INITIAL_DATA?.currentUserId ?? 0,
                newShift: { id: null, user_id: '', date: '', start_time: '', end_time: '', position: '', notes: '' },
                get filteredShifts() {
                    const term = this.shiftSearch.trim().toLowerCase();
                    const staffFilter = this.shiftSearchStaff ? String(this.shiftSearchStaff) : '';
                    return this.shifts.filter(shift => {
                        const matchTerm = ((shift.user_name || '') + ' ' + (shift.position || '') + ' ' + (shift.notes || '')).toLowerCase().includes(term);
                        const matchStaff = !staffFilter || String(shift.user_id) === staffFilter;
                        return matchTerm && matchStaff;
                    });
                },
                get matrixDays() {
                    const parts = (this.currentMatrixMonth || window.INITIAL_DATA?.shiftDefaults?.currentMatrixMonth || '').split('-');
                    const year = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10);
                    const daysInMonth = new Date(year, month, 0).getDate();
                    const result = [];
                    const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

                    for (let day = 1; day <= daysInMonth; day++) {
                        const d = new Date(year, month - 1, day);
                        const dayNum = String(day).padStart(2, '0');
                        const monthNum = String(month).padStart(2, '0');
                        const dateStr = `${year}-${monthNum}-${dayNum}`;
                        const dayOfWeek = d.getDay();
                        const isWeekend = (dayOfWeek === 0 || dayOfWeek === 6);
                        const isToday = (dateStr === this.shiftTodayDate);

                        result.push({
                            day: day,
                            dayNum: dayNum,
                            dateStr: dateStr,
                            dayName: dayNames[dayOfWeek],
                            isWeekend: isWeekend,
                            isToday: isToday
                        });
                    }
                    return result;
                },
                get shiftMatrixMap() {
                    const map = {};
                    for (const shift of this.shifts) {
                        const key = `${shift.user_id}_${shift.date}`;
                        map[key] = shift;
                    }
                    return map;
                },
                get currentMonthShortName() {
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const parts = (this.currentMatrixMonth || '2026-11').split('-');
                    const m = parseInt(parts[1], 10) - 1;
                    return monthNames[m] || '';
                },
                countWorkersForDate(dateStr) {
                    return this.shifts.filter(s => s.date === dateStr).length;
                },
                countWorkerMonthShifts(userId) {
                    return this.shifts.filter(s => Number(s.user_id) === Number(userId)).length;
                },
                calcWorkerMonthHours(userId) {
                    const totalMin = this.shifts.filter(s => Number(s.user_id) === Number(userId)).reduce((acc, s) => acc + (s.duration_minutes || 0), 0);
                    const h = Math.floor(totalMin / 60);
                    return `${h} jam`;
                },
                prevMonth() {
                    const parts = this.currentMatrixMonth.split('-');
                    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 2, 1);
                    this.currentMatrixMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                    this.fetchShifts();
                },
                nextMonth() {
                    const parts = this.currentMatrixMonth.split('-');
                    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10), 1);
                    this.currentMatrixMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                    this.fetchShifts();
                },
                thisMonth() {
                    this.currentMatrixMonth = window.INITIAL_DATA?.shiftDefaults?.currentMatrixMonth || '';
                    this.fetchShifts();
                },
                async onMatrixCellClick(employee, day) {
                    const key = `${employee.id}_${day.dateStr}`;
                    const existing = this.shiftMatrixMap[key];

                    const availableCodes = (this.shiftTemplates && this.shiftTemplates.length > 0)
                        ? this.shiftTemplates.map(t => t.code)
                        : Object.keys(this.shiftPresets);

                    let targetCode = availableCodes[0] || '1';
                    if (this.matrixActiveTool === 'auto') {
                        if (!existing) {
                            targetCode = availableCodes[0] || '1';
                        } else {
                            const curIdx = availableCodes.indexOf(existing.code);
                            if (curIdx !== -1 && curIdx < availableCodes.length - 1) {
                                targetCode = availableCodes[curIdx + 1];
                            } else {
                                targetCode = 'delete';
                            }
                        }
                    } else if (this.matrixActiveTool === 'delete') {
                        targetCode = 'delete';
                    } else {
                        if (existing && existing.code === this.matrixActiveTool) {
                            targetCode = 'delete';
                        } else {
                            targetCode = this.matrixActiveTool;
                        }
                    }

                    if (targetCode === 'delete') {
                        if (!existing) return;
                        const shiftId = existing.id;
                        const oldShifts = [...this.shifts];
                        this.shifts = this.shifts.filter(s => s.id !== shiftId);

                        this.matrixPendingSaves++;
                        this.matrixSaveStatus = 'saving';

                        try {
                            const res = await window.oqariFetch(`/admin/api/shifts/${shiftId}`, {
                                method: 'DELETE',
                                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() }
                            });
                            if (!res.ok) throw new Error('delete failed');
                            this.matrixPendingSaves = Math.max(0, this.matrixPendingSaves - 1);
                            if (this.matrixPendingSaves === 0) {
                                this.matrixSaveStatus = 'saved';
                            }
                        } catch (e) {
                            this.matrixPendingSaves = Math.max(0, this.matrixPendingSaves - 1);
                            this.shifts = oldShifts;
                            this.matrixSaveStatus = 'error';
                            this.addToast('Gagal menghapus shift', 'error');
                        }
                    } else {
                        const preset = this.shiftPresets[targetCode] || (this.shiftTemplates && this.shiftTemplates[0] ? {
                            start_time: this.shiftTemplates[0].start_time,
                            end_time: this.shiftTemplates[0].end_time,
                            name: this.shiftTemplates[0].name,
                            duration_minutes: 480
                        } : {
                            start_time: '07:00',
                            end_time: '15:00',
                            name: 'Shift 1',
                            duration_minutes: 480
                        });
                        const payload = {
                            id: existing ? existing.id : null,
                            user_id: employee.id,
                            date: day.dateStr,
                            start_time: preset.start_time,
                            end_time: preset.end_time,
                            position: employee.role || preset.position || 'Barista',
                            notes: preset.name
                        };

                        const tempId = existing ? existing.id : 'temp_' + Date.now();
                        const optimisticShift = {
                            id: tempId,
                            user_id: employee.id,
                            user_name: employee.name,
                            user_role: employee.role,
                            user_initials: employee.initials,
                            date: day.dateStr,
                            date_label: `${day.day} ${this.currentMonthShortName}`,
                            day_name: day.dayName,
                            start_time: preset.start_time,
                            end_time: preset.end_time,
                            overnight: preset.start_time > preset.end_time,
                            position: payload.position,
                            notes: payload.notes,
                            code: targetCode,
                            duration_minutes: preset.duration_minutes
                        };

                        const oldShifts = [...this.shifts];
                        if (existing) {
                            this.shifts = this.shifts.map(s => s.id === existing.id ? optimisticShift : s);
                        } else {
                            this.shifts.push(optimisticShift);
                        }

                        this.matrixPendingSaves++;
                        this.matrixSaveStatus = 'saving';

                        try {
                            const res = await window.oqariFetch('/admin/api/shifts', {
                                method: 'POST',
                                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                                body: JSON.stringify(payload)
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                this.matrixPendingSaves = Math.max(0, this.matrixPendingSaves - 1);
                                this.shifts = oldShifts;
                                this.matrixSaveStatus = 'error';
                                this.addToast(data.message || 'Gagal menyimpan shift', 'error');
                                return;
                            }
                            if (data.shift && data.shift.id) {
                                this.shifts = this.shifts.map(s => s.id === tempId ? { ...s, id: data.shift.id } : s);
                            }
                            this.matrixPendingSaves = Math.max(0, this.matrixPendingSaves - 1);
                            if (this.matrixPendingSaves === 0) {
                                this.matrixSaveStatus = 'saved';
                            }
                        } catch (e) {
                            this.matrixPendingSaves = Math.max(0, this.matrixPendingSaves - 1);
                            this.shifts = oldShifts;
                            this.matrixSaveStatus = 'error';
                            this.addToast('Gagal menyimpan shift', 'error');
                        }
                    }
                },
                get groupedShiftsByDay() {
                    if (!this.shiftDate) return [];
                    const result = [];
                    const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

                    const parts = this.shiftDate.split('-');
                    if (parts.length !== 3) return [];
                    const baseDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));

                    for (let i = 0; i < 7; i++) {
                        const d = new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + i);
                        const year = d.getFullYear();
                        const month = String(d.getMonth() + 1).padStart(2, '0');
                        const dateNum = String(d.getDate()).padStart(2, '0');
                        const dateStr = `${year}-${month}-${dateNum}`;

                        const isToday = (dateStr === this.shiftTodayDate);
                        const todayParts = this.shiftTodayDate.split('-');
                        const dToday = new Date(parseInt(todayParts[0], 10), parseInt(todayParts[1], 10) - 1, parseInt(todayParts[2], 10));
                        const isPast = d < dToday;

                        const dayShifts = this.filteredShifts.filter(s => s.date === dateStr);

                        result.push({
                            date: dateStr,
                            dateNum: dateNum,
                            dayName: dayNames[d.getDay()],
                            monthName: monthNames[d.getMonth()],
                            dateLabel: `${dateNum} ${monthNames[d.getMonth()]} ${year}`,
                            isToday: isToday,
                            isPast: isPast,
                            shifts: dayShifts
                        });
                    }
                    return result;
                },
                get myShifts() {
                    return this.shifts.filter(s => Number(s.user_id) === Number(this.currentUserId));
                },
                get myTodayShift() {
                    return this.myShifts.find(s => s.date === this.shiftTodayDate);
                },
                get todayOnDutyShifts() {
                    return this.shifts.filter(s => s.date === this.shiftTodayDate);
                },
                get teamTotalDurationText() {
                    const totalMin = this.filteredShifts.reduce((acc, s) => acc + (s.duration_minutes || 0), 0);
                    const h = Math.floor(totalMin / 60);
                    const m = totalMin % 60;
                    return m > 0 ? `${h} jam ${m} mnt` : `${h} jam`;
                },
                get myTotalDurationText() {
                    const totalMin = this.myShifts.reduce((acc, s) => acc + (s.duration_minutes || 0), 0);
                    const h = Math.floor(totalMin / 60);
                    const m = totalMin % 60;
                    return m > 0 ? `${h} jam ${m} mnt` : `${h} jam`;
                },
                shiftDurationCalc(startTime, endTime) {
                    if (!startTime || !endTime) return '—';
                    const [sh, sm] = startTime.split(':').map(Number);
                    const [eh, em] = endTime.split(':').map(Number);
                    if (isNaN(sh) || isNaN(sm) || isNaN(eh) || isNaN(em)) return '—';
                    let startMin = sh * 60 + sm;
                    let endMin = eh * 60 + em;
                    if (endMin <= startMin) endMin += 24 * 60;
                    const diff = endMin - startMin;
                    const h = Math.floor(diff / 60);
                    const m = diff % 60;
                    return m > 0 ? `${h} jam ${m} menit` : `${h} jam`;
                },
                isShiftLive(shift) {
                    if (!shift || shift.date !== this.shiftTodayDate) return false;
                    const now = new Date();
                    const currentHours = now.getHours();
                    const currentMinutes = now.getMinutes();
                    const currentTotal = currentHours * 60 + currentMinutes;

                    const [sh, sm] = (shift.start_time || '00:00').split(':').map(Number);
                    const [eh, em] = (shift.end_time || '00:00').split(':').map(Number);
                    const startTotal = sh * 60 + sm;
                    let endTotal = eh * 60 + em;
                    if (endTotal <= startTotal) {
                        return currentTotal >= startTotal || currentTotal < endTotal;
                    }
                    return currentTotal >= startTotal && currentTotal <= endTotal;
                },
                prevWeek() {
                    const parts = this.shiftDate.split('-');
                    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                    d.setDate(d.getDate() - 7);
                    this.shiftDate = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                    this.fetchShifts();
                },
                nextWeek() {
                    const parts = this.shiftDate.split('-');
                    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                    d.setDate(d.getDate() + 7);
                    this.shiftDate = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                    this.fetchShifts();
                },
                todayWeek() {
                    this.shiftDate = this.shiftTodayDate;
                    this.fetchShifts();
                },
                openShift(shift = null, targetDate = null) {
                    this.shiftFormError = '';
                    if (shift) {
                        this.newShift = { ...shift };
                    } else {
                        this.newShift = {
                            id: null,
                            user_id: this.shiftEmployees.length > 0 ? this.shiftEmployees[0].id : '',
                            date: targetDate || this.shiftDate || this.shiftTodayDate,
                            start_time: '08:00',
                            end_time: '16:00',
                            position: 'Barista',
                            notes: ''
                        };
                    }
                    this.$refs.shiftDialog.showModal();
                },
                applyShiftPreset(startTime, endTime, defaultPosition = '') {
                    this.newShift.start_time = startTime;
                    this.newShift.end_time = endTime;
                    if (defaultPosition && (!this.newShift.position || this.newShift.position === 'Barista' || this.newShift.position === 'Kasir')) {
                        this.newShift.position = defaultPosition;
                    }
                },
                async fetchShifts() {
                    if (!this.can('manage-crew') || this.shiftsLoading) return;
                    this.shiftsLoading = true;
                    this.shiftsError = '';
                    try {
                        const params = this.shiftViewMode === 'matrix'
                            ? { month: this.currentMatrixMonth }
                            : { month: this.currentMatrixMonth, date: this.shiftDate };
                        const res = await window.oqariFetch('/admin/api/shifts?' + new URLSearchParams(params), { headers: { Accept: 'application/json' } });
                        if (!res.ok) throw new Error('shifts');
                        const data = await res.json();
                        this.shifts = data.data;
                        this.shiftEmployees = data.employees;
                        this.shiftTimezone = data.timezone;
                        this.shiftDateRangeLabel = data.date_range_label || '';
                        if (data.month_label) this.currentMatrixMonthLabel = data.month_label;
                        if (data.templates && data.templates.length) {
                            this.shiftTemplates = data.templates;
                            this.updateShiftPresetsFromTemplates();
                        }
                    } catch (e) {
                        this.shiftsError = 'Jadwal gagal dimuat. Silakan coba lagi.';
                    } finally {
                        this.shiftsLoading = false;
                    }
                },
                logs: [],
                logsLoading: false,
                logsError: '',
                logSearch: '',
                logDate: '',
                logPage: 1,
                logLastPage: 1,
                logTotal: 0,
                async fetchLogs(page = 1) {
                    if (!this.can('view-reports') || this.logsLoading) return;
                    this.logsLoading = true;
                    this.logsError = '';
                    try {
                        const params = new URLSearchParams({ page, search: this.logSearch, date: this.logDate });
                        const res = await fetch((window.INITIAL_DATA?.routes?.logsIndex || '/admin/api/logs') + '?' + params, { headers: { Accept: 'application/json' } });
                        if (!res.ok) throw new Error('logs');
                        const data = await res.json();
                        this.logs = data.data;
                        this.logPage = data.current_page;
                        this.logLastPage = data.last_page;
                        this.logTotal = data.total;
                    } catch (e) {
                        this.logsError = 'Riwayat aktivitas gagal dimuat. Silakan coba lagi.';
                    } finally {
                        this.logsLoading = false;
                    }
                },
                async saveShift() {
                    if (this.shiftSaving) return;
                    this.shiftSaving = true;
                    this.shiftFormError = '';
                    try {
                        const res = await window.oqariFetch('/admin/api/shifts', {
                            method: 'POST',
                            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                            body: JSON.stringify(this.newShift)
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.shiftFormError = Object.values(data.errors || {}).flat().join(' ') || data.message || 'Gagal menyimpan jadwal.';
                            return;
                        }
                        this.addToast('Jadwal shift berhasil disimpan', 'success');
                        this.$refs.shiftDialog.close();
                        this.shiftDate = this.newShift.date;
                        await this.fetchShifts();
                    } catch (e) {
                        this.shiftFormError = 'Jadwal gagal disimpan. Periksa koneksi dan coba lagi.';
                    } finally {
                        this.shiftSaving = false;
                    }
                },
                async deleteShift(id) {
                    if (this.shiftDeletingId) return;
                    const result = await Swal.fire({ title: 'Hapus jadwal shift?', text: 'Jadwal ini akan dihapus. Riwayat absensi tetap tersimpan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ea580c', confirmButtonText: 'Hapus jadwal', cancelButtonText: 'Batal' });
                    if (!result.isConfirmed) return;
                    this.shiftDeletingId = id;
                    try {
                        const res = await window.oqariFetch(`/admin/api/shifts/${id}`, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() } });
                        if (!res.ok) throw new Error('delete');
                        this.addToast('Jadwal dihapus', 'success');
                        await this.fetchShifts();
                    } catch (e) {
                        this.addToast('Jadwal gagal dihapus. Silakan coba lagi.', 'error');
                    } finally {
                        this.shiftDeletingId = null;
                    }
                },
                addTableFromModal() {
                    if (!this.newTableId.trim()) {
                        this.addToast('Silakan masukkan nama/nomor meja!', 'error');
                        return;
                    }
                    
                    const tableName = this.newTableId.trim();
                    
                    window.oqariFetch('/admin/api/table', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({ name: tableName })
                    })
                    .then(async res => {
                        const data = await res.json();
                        if (!res.ok) throw data;
                        return data;
                    })
                    .then(data => {
                        this.isAddingTable = false;
                        if(data.success) {
                            this.tables.push({
                                id: data.table.name,
                                qr: data.table.qr_code_url
                            });
                            this.showAddTableModal = false;
                            this.newTableId = '';
                        }
                    })
                    .catch(err => {
                        this.addToast(err.message || 'Gagal menyimpan meja', 'error');
                    });
                },
                printQR(table) {
                    const shopName = this.settings.name || 'Bitten Coffee';
                    const printWindow = window.open('', '_blank', 'width=800,height=600');
                    if (!printWindow) {
                        this.addToast('Mohon izinkan popup browser untuk mencetak QR.', 'error');
                        return;
                    }
                    
                    const html = "<!DOCTYPE html>\n<html" + ">\n<he" + "ad>\n" +
                        "    <title>Print QR - " + table.id + "</title>\n" +
                        "    <style>\n" +
                        "        @page { margin: 0; size: auto; }\n" +
                        "        body { font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background-color: #fff; text-align: center; }\n" +
                        "        .card { border: 2px dashed #ccc; padding: 40px; border-radius: 20px; max-width: 300px; margin: 20px auto; }\n" +
                        "        h1 { color: var(--oq-primary); margin-bottom: 10px; font-size: 28px; font-weight: 800; }\n" +
                        "        h2 { color: var(--oq-ink); font-size: 44px; margin: 0 0 20px 0; font-weight: 900; }\n" +
                        "        img { width: 220px; height: 220px; margin-bottom: 20px; display: block; margin-left: auto; margin-right: auto; mix-blend-mode: multiply; }\n" +
                        "        p { color: var(--oq-muted); font-size: 15px; margin: 0; font-weight: 500; }\n" +
                        "        @media print {\n" +
                        "            body { display: block; height: auto; align-items: flex-start; margin-top: 2cm; }\n" +
                        "            .card { border: none; padding: 20px; max-width: 100%; margin: 0 auto; border-radius: 0; }\n" +
                        "        }\n" +
                        "    </style>\n" +
                        "</he" + "ad>\n<bo" + "dy>\n" +
                        "    <div class=\"card\">\n" +
                        "        <h1>" + shopName + "</h1>\n" +
                        "        <h2>" + table.id.toUpperCase() + "</h2>\n" +
                        "        <img src=\"" + table.qr + "\" alt=\"QR Code\" onload=\"setTimeout(() => { window.print(); }, 500)\" onafterprint=\"window.close()\">\n" +
                        "        <p>Scan untuk melihat menu<br>dan memesan langsung dari mejamu!</p>\n" +
                        "    </div>\n" +
                        "</bo" + "dy>\n</ht" + "ml>";
                    
                    printWindow.document.open();
                    printWindow.document.write(html);
                    printWindow.document.close();
                },
                resetQR(table) {
                    this.qrTableToReset = table;
                    this.showResetQRModal = true;
                },
                confirmResetQR() {
                    if (!this.qrTableToReset) return;
                    this.isResettingQR = true;
                    const table = this.qrTableToReset;
                    
                    window.oqariFetch('/admin/api/table', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({ name: table.id })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isResettingQR = false;
                        if(data.success) {
                            table.qr = data.table.qr_code_url;
                            this.showConfirmQRReset = false;
                            this.addToast('QR Code berhasil di-reset', 'success');
                        } else {
                            this.addToast(data.message || 'Gagal reset QR Code', 'error');
                        }
                    })
                    .catch(err => {
                        this.isResettingQR = false;
                        this.addToast('Kesalahan jaringan', 'error');
                    });
                },
                handleLogoUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    
                    if (file.size > 2 * 1024 * 1024) {
                        this.addToast('Ukuran file maksimal 2MB', 'error');
                        return;
                    }
                    
                    this.settings.logoFile = file;
                    
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.settings.logoPreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                // ── Vouchers & POS Discount Presets ────────────────
                vouchers: [],
                isLoadingVouchers: false,
                isSavingVoucher: false,
                voucherModal: {
                    show: false,
                    isEdit: false,
                    id: null,
                    code: '',
                    name: '',
                    discount_type: 'percentage',
                    discount_value: '',
                    min_spend: '',
                    max_discount: '',
                    usage_limit: '',
                    expires_at: '',
                    is_active: true
                },
                newPreset: {
                    name: '',
                    type: 'percentage',
                    value: ''
                },
                addDiscountPreset() {
                    if (!this.newPreset.name || !this.newPreset.value) {
                        this.addToast('Nama dan nilai preset harus diisi!', 'error');
                        return;
                    }
                    if (!this.settings.discount_settings) {
                        this.settings.discount_settings = { is_enabled: true, allow_custom: true, presets: [] };
                    }
                    if (!Array.isArray(this.settings.discount_settings.presets)) {
                        this.settings.discount_settings.presets = [];
                    }
                    this.settings.discount_settings.presets.push({
                        id: 'preset_' + Date.now(),
                        name: this.newPreset.name.trim(),
                        type: this.newPreset.type,
                        value: Number(this.newPreset.value)
                    });
                    this.newPreset = { name: '', type: 'percentage', value: '' };
                    this.addToast('Preset shortcut ditambahkan! Klik "Simpan Perubahan" untuk menyimpan.', 'info');
                },
                removeDiscountPreset(index) {
                    if (this.settings.discount_settings?.presets) {
                        this.settings.discount_settings.presets.splice(index, 1);
                    }
                },
                async loadVouchers() {
                    this.isLoadingVouchers = true;
                    try {
                        const res = await window.oqariFetch('/admin/api/vouchers', {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.vouchers = data.vouchers || [];
                            if (data.can_manage_vouchers !== undefined) {
                                this.canManageVouchers = Boolean(data.can_manage_vouchers);
                            }
                        }
                    } catch (e) {
                        console.error('Failed to load vouchers', e);
                    } finally {
                        this.isLoadingVouchers = false;
                    }
                },
                openCreateVoucherModal() {
                    if (!this.canManageVouchers) return;
                    this.voucherModal = {
                        show: true,
                        isEdit: false,
                        id: null,
                        branch_id: '',
                        code: '',
                        name: '',
                        discount_type: 'percentage',
                        discount_value: '',
                        min_spend: '',
                        max_discount: '',
                        usage_limit: '',
                        expires_at: '',
                        is_active: true
                    };
                },
                openEditVoucherModal(v) {
                    if (!this.canManageVouchers) return;
                    this.voucherModal = {
                        show: true,
                        isEdit: true,
                        id: v.id,
                        branch_id: v.branch_id ? String(v.branch_id) : '',
                        code: v.code,
                        name: v.name,
                        discount_type: v.discount_type,
                        discount_value: v.discount_value,
                        min_spend: v.min_spend || '',
                        max_discount: v.max_discount || '',
                        usage_limit: v.usage_limit || '',
                        expires_at: v.expires_at ? v.expires_at.substring(0, 10) : '',
                        is_active: Boolean(v.is_active)
                    };
                },
                async saveVoucher() {
                    if (!this.canManageVouchers) return;
                    if (!this.voucherModal.code || !this.voucherModal.name || !this.voucherModal.discount_value) {
                        this.addToast('Kode voucher, nama promo, dan nilai diskon wajib diisi!', 'error');
                        return;
                    }
                    this.isSavingVoucher = true;
                    const url = this.voucherModal.isEdit
                        ? `/admin/api/vouchers/${this.voucherModal.id}`
                        : '/admin/api/vouchers';
                    const method = this.voucherModal.isEdit ? 'PUT' : 'POST';
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    try {
                        const res = await window.oqariFetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token || ''
                            },
                            body: JSON.stringify({
                                branch_id: this.voucherModal.branch_id ? Number(this.voucherModal.branch_id) : null,
                                code: this.voucherModal.code,
                                name: this.voucherModal.name,
                                discount_type: this.voucherModal.discount_type,
                                discount_value: Number(this.voucherModal.discount_value),
                                min_spend: this.voucherModal.min_spend ? Number(this.voucherModal.min_spend) : 0,
                                max_discount: this.voucherModal.max_discount ? Number(this.voucherModal.max_discount) : null,
                                usage_limit: this.voucherModal.usage_limit ? Number(this.voucherModal.usage_limit) : null,
                                expires_at: this.voucherModal.expires_at || null,
                                is_active: this.voucherModal.is_active
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.addToast(data.message || 'Voucher berhasil disimpan!', 'success');
                            this.voucherModal.show = false;
                            this.loadVouchers();
                    this.loadAddons();
                        } else {
                            this.addToast(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Gagal menyimpan voucher'), 'error');
                        }
                    } catch (e) {
                        this.addToast('Terjadi kesalahan saat menyimpan voucher', 'error');
                    } finally {
                        this.isSavingVoucher = false;
                    }
                },
                async toggleVoucher(v) {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    try {
                        const res = await window.oqariFetch(`/admin/api/vouchers/${v.id}/toggle`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token || ''
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            v.is_active = !v.is_active;
                            this.addToast(data.message, 'success');
                        }
                    } catch (e) {
                        this.addToast('Gagal mengubah status voucher', 'error');
                    }
                },
                async deleteVoucher(v) {
                    if (!confirm(`Hapus voucher "${v.code}"?`)) return;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    try {
                        const res = await window.oqariFetch(`/admin/api/vouchers/${v.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token || ''
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.vouchers = this.vouchers.filter(item => item.id !== v.id);
                            this.addToast('Voucher berhasil dihapus!', 'success');
                        }
                    } catch (e) {
                        this.addToast('Gagal menghapus voucher', 'error');
                    }
                },
                // ── Addons & Modifiers ──────────────────────────────
                modifierGroups: window.INITIAL_DATA.modifierGroups || [],
                isLoadingAddons: false,
                isSavingAddon: false,
                addonFilter: 'all',
                addonSearch: '',
                addonModal: {
                    show: false,
                    id: null,
                    name: '',
                    selection_type: 'SINGLE',
                    category_target: 'all',
                    is_required: false,
                    is_active: true,
                    items: [],
                    product_ids: []
                },
                get filteredModifierGroups() {
                    let list = this.modifierGroups || [];
                    if (this.addonFilter === 'SINGLE') {
                        list = list.filter(g => g.selection_type === 'SINGLE');
                    } else if (this.addonFilter === 'MULTIPLE') {
                        list = list.filter(g => g.selection_type === 'MULTIPLE');
                    }
                    if (this.addonSearch && this.addonSearch.trim()) {
                        const q = this.addonSearch.toLowerCase().trim();
                        list = list.filter(g => 
                            g.name.toLowerCase().includes(q) || 
                            (g.modifiers || []).some(m => m.name.toLowerCase().includes(q))
                        );
                    }
                    return list;
                },
                async loadAddons() {
                    this.isLoadingAddons = true;
                    try {
                        const res = await window.oqariFetch('/admin/api/addons', {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.modifierGroups = data.groups || [];
                        }
                    } catch (e) {
                        console.error('Failed to load addons', e);
                    } finally {
                        this.isLoadingAddons = false;
                    }
                },
                async ensureShopProductsLoaded() {
                    if (this.shopProducts && this.shopProducts.length > 0) return;
                    try {
                        const res = await window.oqariFetch('/admin/api/dashboard/products?per_page=150', {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            const list = data.data || data || [];
                            if (Array.isArray(list) && list.length > 0) {
                                this.shopProducts = list.map(p => ({
                                    id: Number(p.id),
                                    name: p.name,
                                    price: Number(p.price || 0),
                                    category_id: p.category_id || (p.category ? p.category.id : null),
                                    category_name: p.category ? p.category.name : (p.category_name || '')
                                }));
                            }
                        }
                    } catch (e) {
                        console.error('Failed to load shop products', e);
                    }
                },
                openCreateAddonModal() {
                    this.ensureShopProductsLoaded();
                    this.addonModal = {
                        show: true,
                        id: null,
                        name: '',
                        selection_type: 'SINGLE',
                        category_target: 'all',
                        is_required: false,
                        is_active: true,
                        items: [
                            { name: 'Normal Ice', price_adjustment: 0, is_merchant_price_active: false, merchant_prices: this.defaultMerchantPrices(), cogs_adjustment: 0, is_active: true },
                            { name: 'Less Ice', price_adjustment: 0, is_merchant_price_active: false, merchant_prices: this.defaultMerchantPrices(), cogs_adjustment: 0, is_active: true },
                            { name: 'No Ice', price_adjustment: 0, is_merchant_price_active: false, merchant_prices: this.defaultMerchantPrices(), cogs_adjustment: 0, is_active: true },
                        ],
                        product_ids: []
                    };
                },
                editAddonGroup(group) {
                    this.ensureShopProductsLoaded();
                    this.addonModal = {
                        show: true,
                        id: group.id,
                        name: group.name,
                        selection_type: group.selection_type || 'MULTIPLE',
                        category_target: group.category_target || 'all',
                        is_required: Boolean(group.is_required),
                        is_active: Boolean(group.is_active),
                        items: (group.modifiers || []).map(m => ({
                            id: m.id,
                            name: m.name,
                            price_adjustment: Number(m.price_adjustment) || 0,
                            is_merchant_price_active: Boolean(m.is_merchant_price_active),
                            merchant_prices: this.defaultMerchantPrices(m.merchant_prices),
                            cogs_adjustment: Number(m.cogs_adjustment) || 0,
                            is_active: Boolean(m.is_active)
                        })),
                        product_ids: (group.products || []).map(p => Number(p.id))
                    };
                    if (this.addonModal.items.length === 0) {
                        this.addAddonItemRow();
                    }
                },
                addAddonItemRow() {
                    this.addonModal.items.push({
                        name: '',
                        price_adjustment: 0,
                        is_merchant_price_active: false,
                        merchant_prices: this.defaultMerchantPrices(),
                        cogs_adjustment: 0,
                        is_active: true
                    });
                },
                addonMerchantPreviewPrice(item, code) {
                    const cfg = item?.merchant_prices?.[code];
                    const val = Number(cfg?.value || 0);
                    if (!val || val <= 0) return null;
                    if (cfg.type === 'percent') {
                        const base = Number(item?.price_adjustment || 0);
                        return base > 0 ? Math.round(base * (1 + (val / 100))) : null;
                    }
                    return val;
                },
                addonMerchantEffectivePosPrice(item, code) {
                    const custom = this.addonMerchantPreviewPrice(item, code);
                    if (custom !== null) return custom;
                    const base = Number(item?.price_adjustment || 0);
                    return base > 0 ? base : 0;
                },
                addonMerchantFeeAmount(item, code) {
                    const cfg = item?.merchant_prices?.[code];
                    const feeVal = Number(cfg?.fee_value || 0);
                    const posPrice = this.addonMerchantEffectivePosPrice(item, code);
                    if (!feeVal || feeVal <= 0 || posPrice <= 0) return 0;
                    if (cfg?.fee_type === 'nominal') {
                        return Math.min(posPrice, feeVal);
                    }
                    return Math.round(posPrice * (feeVal / 100));
                },
                addonMerchantNetPrice(item, code) {
                    const posPrice = this.addonMerchantEffectivePosPrice(item, code);
                    if (posPrice <= 0) return 0;
                    return Math.max(0, posPrice - this.addonMerchantFeeAmount(item, code));
                },
                removeAddonItemRow(index) {
                    if (this.addonModal.items.length > 1) {
                        this.addonModal.items.splice(index, 1);
                    } else {
                        this.addToast('Minimal harus ada 1 opsi addon.', 'error');
                    }
                },
                async saveAddonGroup() {
                    if (!this.addonModal.name || !this.addonModal.name.trim()) {
                        this.addToast('Nama grup addon wajib diisi!', 'error');
                        return;
                    }
                    const validItems = this.addonModal.items.filter(i => i.name && i.name.trim());
                    if (validItems.length === 0) {
                        this.addToast('Minimal harus ada 1 nama opsi addon!', 'error');
                        return;
                    }
                    this.isSavingAddon = true;
                    try {
                        const payload = {
                            name: this.addonModal.name.trim(),
                            selection_type: this.addonModal.selection_type,
                            category_target: this.addonModal.category_target,
                            is_required: this.addonModal.is_required,
                            is_active: this.addonModal.is_active,
                            items: validItems,
                            product_ids: this.addonModal.product_ids
                        };
                        const url = this.addonModal.id ? `/admin/api/addons/${this.addonModal.id}` : '/admin/api/addons';
                        const method = this.addonModal.id ? 'PUT' : 'POST';

                        const res = await window.oqariFetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            throw new Error(data.message || 'Gagal menyimpan grup addon');
                        }
                        this.addToast(data.message || 'Grup addon berhasil disimpan!', 'success');
                        this.addonModal.show = false;
                        await this.loadAddons();
                        if (typeof this.loadMenu === 'function') {
                            this.loadMenu();
                        }
                    } catch (e) {
                        this.addToast(e.message || 'Terjadi kesalahan sistem', 'error');
                    } finally {
                        this.isSavingAddon = false;
                    }
                },
                async toggleAddonStatus(group) {
                    try {
                        const res = await window.oqariFetch(`/admin/api/addons/${group.id}/toggle`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            group.is_active = data.is_active;
                            this.addToast(data.message || 'Status addon berhasil diperbarui', 'success');
                        }
                    } catch (e) {
                        this.addToast('Gagal mengubah status addon', 'error');
                    }
                },
                async deleteAddonGroup(group) {
                    if (!confirm(`Hapus grup addon "${group.name}"? Pilihan ini akan dilepas dari seluruh menu terkait.`)) return;
                    try {
                        const res = await window.oqariFetch(`/admin/api/addons/${group.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.addToast(data.message || 'Grup addon berhasil dihapus', 'success');
                            await this.loadAddons();
                        } else {
                            throw new Error(data.message || 'Gagal menghapus');
                        }
                    } catch (e) {
                        this.addToast(e.message || 'Gagal menghapus grup addon', 'error');
                    }
                },
                toggleSalesMode(mode) {
                    const current = Array.isArray(this.settings.sales_modes) ? [...this.settings.sales_modes] : ['TAKEAWAY', 'DELIVERY'];
                    const idx = current.indexOf(mode);
                    if (idx !== -1) {
                        if (current.length <= 1) {
                            this.addToast('Minimal satu layanan penjualan harus aktif.', 'error');
                            return;
                        }
                        current.splice(idx, 1);
                    } else {
                        current.push(mode);
                    }
                    this.settings.sales_modes = current;
                },
                saveSettings() {
                    if (!this.settings.name || !this.settings.slug) {
                        this.addToast('Nama dan Slug toko wajib diisi!', 'error');
                        return;
                    }
                    
                    this.isSavingSettings = true;
                    
                    const formData = new FormData();
                    formData.append('name', this.settings.name || '');
                    formData.append('slug', this.settings.slug || '');
                    formData.append('primary_color', this.settings.primary_color || '');
                    formData.append('slogan', this.settings.slogan || '');
                    formData.append('is_open', this.settings.is_open ? 1 : 0);
                    formData.append('allow_negative_stock', this.settings.allow_negative_stock ? 1 : 0);
                    formData.append('theme_style', this.settings.theme_style || '');
                    formData.append('ordering_mode', this.settings.ordering_mode || 'qr_menu');
                    formData.append('sales_modes', JSON.stringify(this.settings.sales_modes || ['TAKEAWAY', 'DELIVERY']));
                    formData.append('font_family', this.settings.font_family || '');
                    formData.append('title_font_family', this.settings.title_font_family || '');
                    formData.append('receipt_header', this.settings.receipt_header || '');
                    formData.append('receipt_footer', this.settings.receipt_footer || '');
                    formData.append('receipt_settings', JSON.stringify(this.settings.receipt_settings || {}));
                    formData.append('printers', JSON.stringify(this.settings.printers || []));
                    formData.append('discount_settings', JSON.stringify(this.settings.discount_settings || {}));
                    formData.append('instagram_link', this.settings.instagram_link || '');
                    formData.append('tiktok_link', this.settings.tiktok_link || '');
                    formData.append('social_settings', JSON.stringify(this.settings.social_settings));
                    formData.append('landing_page_settings', JSON.stringify(this.settings.landing_page_settings || {}));
                    formData.append('whatsapp_number', this.settings.whatsapp_number || '');
                    formData.append('maps_link', this.settings.maps_link || '');
                    
                    formData.append('background_type', this.settings.background_type || 'pattern');
                    formData.append('background_pattern', this.settings.background_pattern || 'dots');
                    formData.append('background_color', this.settings.background_color || '#fdfbf7');
                    formData.append('background_overlay_opacity', this.settings.background_overlay_opacity ?? 85);

                    if (this.settings.removeBackgroundImage) {
                        formData.append('remove_background_image', 1);
                    } else if (this.settings.backgroundImageFile) {
                        formData.append('background_image', this.settings.backgroundImageFile);
                    }

                    formData.append('best_seller_ids', JSON.stringify(this.settings.best_seller_ids || []));
                    
                    if (this.settings.logoFile && this.$refs.logoInput && this.$refs.logoInput.files.length > 0) {
                        formData.append('logo', this.$refs.logoInput.files[0]);
                    }
                    formData.append('is_banner_active', this.settings.is_banner_active ? 1 : 0);
                    for (let i = 0; i < 5; i++) {
                        const bInput = document.getElementById('bannerInput' + i);
                        if (this.settings.bannerFiles[i] && bInput && bInput.files.length > 0) {
                            formData.append(`banner_${i}`, bInput.files[0]);
                        } else if (this.settings.bannerPaths[i]) {
                            formData.append(`existing_banner_${i}`, this.settings.bannerPaths[i]);
                        }
                    }
                    formData.append('operating_hours', JSON.stringify(this.settings.operating_hours));
                    
                    window.oqariFetch('/admin/api/settings', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingSettings = false;
                        if (data.success) {
                            this.addToast('Pengaturan berhasil disimpan!', 'success');
                            if (data.shop && data.shop.logo_url) {
                                this.settings.logoPreview = data.shop.logo_url;
                                this.settings.logoFile = null;
                            }
                            
                            // Perbarui elemen UI lain
                            const favicon = document.getElementById('favicon');
                            const sidebarLogo = document.getElementById('sidebar-logo');
                            const sidebarShopName = document.getElementById('sidebar-shop-name');
                            if (data.shop) {
                                const newLogoUrl = data.shop.logo_url || favicon?.dataset.fallbackUrl;
                                if (favicon) favicon.href = newLogoUrl;
                                if (sidebarLogo) sidebarLogo.src = newLogoUrl;
                                if (data.shop.name) {
                                    this.settings.name = data.shop.name;
                                    if (window.INITIAL_DATA?.shop) {
                                        window.INITIAL_DATA.shop.name = data.shop.name;
                                    }
                                    if (sidebarShopName) {
                                        sidebarShopName.textContent = data.shop.name;
                                    }
                                }
                            }
                            
                            if (data.shop && data.shop.banners) {
                                this.settings.bannerPaths = data.shop.banners.concat([null, null, null, null, null]).slice(0, 5);
                                this.settings.banners = data.shop.banners.map(b => b ? (b.startsWith('http') || b.startsWith('/') ? b : (b.startsWith('uploads/') ? '/' + b : '/uploads/' + b)) : null).concat([null, null, null, null, null]).slice(0, 5);
                                this.settings.bannerFiles = [null, null, null, null, null];
                            }

                            if (data.shop) {
                                this.settings.backgroundImagePreview = data.shop.background_image_url || null;
                                this.settings.backgroundImageFile = null;
                                this.settings.removeBackgroundImage = false;
                                if (data.shop.background_type) {
                                    this.settings.background_type = data.shop.background_type;
                                }
                            }
                        } else {
                            this.addToast('Gagal menyimpan pengaturan: ' + (data.message || 'Error tidak diketahui'), 'error');
                        }
                    })
                    .catch(err => {
                        this.isSavingSettings = false;
                        this.addToast('Terjadi kesalahan jaringan.', 'error');
                        console.error(err);
                    });
                }
            });
        }

        if (typeof document !== 'undefined') {
            document.addEventListener('alpine:init', () => {
                if (typeof Alpine !== 'undefined') {
                    Alpine.data('dashboardApp', createDashboardApp);
                }
            });
        }
