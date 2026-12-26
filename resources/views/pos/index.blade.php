<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/pwa/apple-touch-icon.png">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>POS — Point of Sale</title>
    @fonts
    @vite('resources/css/portal.css')
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; margin: 0; padding: 0; }
        body { height: 100vh; height: 100dvh; overflow: hidden; overscroll-behavior: none; }
        #mainLayout { min-height: 0; }
        #cartPanel { overflow: hidden !important; display: flex !important; flex-direction: column !important; }
        #cartItems { overflow-y: auto !important; flex: 1 1 0% !important; min-height: 0; -webkit-overflow-scrolling: touch; }
        #cartSummary { flex-shrink: 0 !important; padding-bottom: max(1rem, env(safe-area-inset-bottom)); }
        #productGrid { padding-bottom: 5.5rem; }
        @media (min-width: 768px) {
            #productGrid { padding-bottom: 0.75rem; }
        }
        @media (max-width: 767px) {
            #topbar { flex-wrap: nowrap !important; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
            #topbar::-webkit-scrollbar { display: none; }
            #topbar > * { flex-shrink: 0; }
            .btn-text { display: none; }
        }
        .cart-item-enter { animation: slideIn 0.2s ease; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-overlay { animation: fadeIn 0.2s ease; }
        .barcode-scanner { position: relative; }
        #barcodeInput { position: absolute; left: -9999px; opacity: 0; }
        .product-card { cursor: pointer; transition: all 0.15s; }
        .product-card:active { transform: scale(0.97); }
        /* Dropdown option tetap terbaca di semua browser (popup native putih). */
        #topbar select option { color: #0f172a; background: #fff; }
    </style>
</head>
<body class="font-sans bg-gray-50" style="display:flex;flex-direction:column;height:100vh;height:100dvh;overflow:hidden">
    {{-- Hidden barcode input for USB scanner --}}
    <input type="text" id="barcodeInput" autocomplete="off">

    {{-- TOP BAR — navy khas Tillora --}}
    <header id="topbar" class="px-3 sm:px-4 py-2 flex items-center flex-wrap gap-2 sm:gap-3 border-b shadow-sm z-10" style="flex-shrink:0;padding-top:max(0.5rem, env(safe-area-inset-top));background:#0B1530;border-color:#0B1530;color:#fff">
        <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-[#4F46E5] text-white flex items-center justify-center font-extrabold">P</span>
            <div class="font-extrabold text-lg tracking-tight text-white">POS <span class="text-[10px] font-semibold align-middle rounded px-1.5 py-0.5" style="background:rgba(255,255,255,.12);color:#C7D2FE;letter-spacing:.08em">RETAIL OS</span></div>
        </div>
        <div class="flex items-center gap-2 text-sm">
            <select id="orderType" class="rounded-lg px-2 py-1.5 text-sm border outline-none" style="background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.14)">
                @foreach($orderTypes as $type)
                <option value="{{ $type['value'] }}">{{ $type['label'] }}</option>
                @endforeach
            </select>
            <select id="outletId" class="rounded-lg px-2 py-1.5 text-sm border outline-none" style="background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.14)">
                @forelse($outlets as $o)
                <option value="{{ $o->id }}">{{ $o->name }}</option>
                @empty
                <option value="">-- Tidak ada outlet --</option>
                @endforelse
            </select>
            <span id="queueDisplay" class="bg-[#2fb344] text-white px-2 py-0.5 rounded-md font-bold text-xs hidden">#001</span>
        </div>
        <div class="flex-1"></div>
        <span id="syncQueueBadge" class="bg-[#f59f00] text-white px-2 py-0.5 rounded-full text-xs font-bold mr-1 hidden" title="Transaksi offline pending sync">0</span>
        <button data-call="openCustomerDisplay" aria-label="Buka customer display" class="px-3 py-1.5 rounded-lg text-sm font-medium flex items-center gap-1.5 mr-1 border min-h-[40px]" style="background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.14)" title="Customer Display">
            <x-ti name="device-desktop" class="w-4 h-4" />
            <span class="btn-text">Display</span>
        </button>
        @auth
        <span class="text-xs flex items-center gap-1.5" style="color:rgba(255,255,255,.7)"><x-ti name="user" class="w-4 h-4" />{{ auth()->user()->name }}</span>
        @else
        <a href="/login" class="bg-[#d63939] hover:bg-[#c22f2f] text-white px-3 py-1.5 rounded-lg text-sm font-bold">LOGIN DULU</a>
        @endauth
        <button data-call="toggleScanner" aria-label="Scan barcode kamera" class="px-3 py-1.5 rounded-lg text-sm font-medium flex items-center gap-1.5 border min-h-[40px]" style="background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.14)">
            <x-ti name="barcode" class="w-4 h-4" />
            <span class="btn-text">Scan</span>
        </button>
        <button data-call="connectPrinter" aria-label="Hubungkan printer" class="px-3 py-1.5 rounded-lg text-sm font-medium flex items-center gap-1.5 border min-h-[40px]" style="background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.14)">
            <x-ti name="printer" class="w-4 h-4" />
            <span class="btn-text">Print</span>
        </button>
        <a href="/app" class="bg-[#4F46E5] hover:bg-[#4338CA] text-white px-3 py-1.5 rounded-lg text-sm font-semibold">Dashboard</a>
    </header>

    {{-- MAIN LAYOUT --}}
    <div id="mainLayout" style="display:flex;flex:1;min-height:0;overflow:hidden">
        {{-- CATEGORY RAIL (LEFT) --}}
        <aside id="categoryRail" class="hidden md:flex flex-col bg-white border-r border-slate-200 py-2 px-2 gap-1 overflow-y-auto" style="flex-shrink:0;width:11rem" aria-label="Kategori produk">
            <button data-call="filterCategory" data-cat="" class="cat-btn flex items-center gap-2 px-3 py-2.5 rounded-lg text-[13px] font-semibold text-left bg-[#EEF2FF] text-[#4F46E5]">
                <x-ti name="layout-grid" class="w-4 h-4 shrink-0" />Semua
            </button>
            @foreach($categories as $c)
            <button data-call="filterCategory" data-call-arg="{{ $c->id }}" data-cat="{{ $c->id }}" class="cat-btn flex items-center gap-2 px-3 py-2.5 rounded-lg text-[13px] font-medium text-left text-slate-600 hover:bg-slate-100">
                <x-ti name="tag" class="w-4 h-4 shrink-0 text-slate-400" />{{ $c->name }}
            </button>
            @endforeach
        </aside>
        <div id="productPanel" style="display:flex;flex-direction:column;flex:1;min-width:0;overflow:hidden">
            {{-- Search + Category --}}
            <div class="p-3 bg-white border-b border-slate-200" style="flex-shrink:0">
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <x-ti name="search" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input type="text" id="searchInput" placeholder="Cari produk atau scan barcode... (F1)" aria-label="Cari produk" class="w-full pl-10 pr-4 py-2.5 border border-slate-200 rounded-lg focus:ring-2 focus:ring-[#4F46E5]/30 focus:border-[#4F46E5] outline-none text-sm bg-white">
                    </div>
                    <select id="categoryFilter" aria-label="Filter kategori"  class="md:hidden border border-slate-200 rounded-lg px-3 py-2.5 text-sm bg-white text-slate-700 outline-none focus:border-[#4F46E5] max-w-[10rem]">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hidden lg:flex items-center gap-3 mt-2 text-[11px] text-slate-400" aria-hidden="true">
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">F1</kbd> Cari</span>
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">F2</kbd> Bayar</span>
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">F3</kbd> Scan</span>
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">F4</kbd> Bersihkan</span>
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">F5</kbd> Hold</span>
                    <span><kbd class="px-1 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono">Esc</kbd> Tutup</span>
                </div>
            </div>

            {{-- Product Grid --}}
            <div id="productGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-2 content-start" style="flex:1;overflow-y:auto;overflow-x:hidden;min-height:0;padding:0.75rem">
                <div class="col-span-full text-center text-gray-400 py-20">Memuat produk...</div>
            </div>

            {{-- Pagination --}}
            <div id="pagination" class="p-2 bg-white border-t flex justify-center gap-1" style="flex-shrink:0"></div>
        </div>

        {{-- CART DRAWER BACKDROP (mobile) --}}
        <div id="cartBackdrop" data-call="closeCart" class="fixed inset-0 bg-black/50 z-30 hidden md:hidden"></div>

        {{-- CART PANEL --}}
        <div id="cartPanel" class="fixed md:static inset-y-0 right-0 z-40 w-[88vw] max-w-sm md:w-[380px] md:max-w-[380px] bg-white border-l shadow-2xl md:shadow-lg translate-x-full md:translate-x-0 transition-transform duration-300" style="display:flex;flex-direction:column;overflow:hidden;flex-shrink:0">
            <div class="p-4 border-b bg-gray-50" style="flex-shrink:0">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-lg">Keranjang</h2>
                    <div class="flex items-center gap-2">
                        <span id="cartCount" class="bg-[#4F46E5]/10 text-[#4F46E5] px-2 py-0.5 rounded-full text-xs font-bold">0</span>
                        <button data-call="closeCart" class="md:hidden text-gray-400 hover:text-[#d63939] text-2xl leading-none">&times;</button>
                    </div>
                </div>
                <div id="cartCustomer" class="mt-2 text-xs text-gray-500">
                    <select id="customerSelect" class="w-full border border-gray-200 rounded px-2 py-1 text-xs" data-change-call="updateCustomer">
                        <option value="">Walk-in Customer</option>
                    </select>
                </div>
            </div>

            {{-- Cart Items --}}
            <div id="cartItems" style="flex:1;overflow-y:auto;padding:0.5rem;min-height:0">
                <div class="text-center text-gray-400 py-10 text-sm">Keranjang kosong</div>
            </div>

            {{-- Cart Summary --}}
            <div id="cartSummary" class="border-t bg-gray-50 p-4 hidden" style="flex-shrink:0">
                <div class="flex gap-2 mb-2">
                    <input type="text" id="voucherInput" placeholder="Kode voucher" class="flex-1 border border-gray-200 rounded px-2 py-1.5 text-sm uppercase" data-enter-click="#applyVoucherBtn">
                    <button id="applyVoucherBtn" data-call="applyVoucher" class="bg-gray-800 text-white px-3 py-1.5 rounded text-sm font-semibold hover:bg-gray-700">Pakai</button>
                </div>
                <div id="voucherStatus" class="hidden text-xs mb-2"></div>
                <div class="space-y-1 text-sm">
                    <div class="flex justify-between"><span>Subtotal</span><span id="subtotal" class="font-mono font-semibold">Rp 0</span></div>
                    <div class="flex justify-between"><span>Diskon</span><span id="discount" class="font-mono text-[#d63939]">Rp 0</span></div>
                    <div class="flex justify-between items-center">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" id="useTax" checked data-change-call="updateSummary" class="w-4 h-4 rounded border-gray-300 text-[#4F46E5] focus:ring-[#4F46E5]">
                            <span>Pajak (<span id="taxRateLabel">{{ $taxPercent }}</span>%)</span>
                        </span>
                        <span id="tax" class="font-mono">Rp 0</span>
                    </div>
                    <div class="flex justify-between items-center font-bold text-lg border-t-2 border-[#4F46E5] bg-[#4F46E5]/5 -mx-4 px-4 pt-2 pb-1 mt-2"><span>TOTAL</span><span id="total" class="font-mono text-[#4338CA] text-xl">Rp 0</span></div>
                </div>
                <div class="flex gap-2 mt-3">
                    <button data-call="showPayment" id="payBtn" class="flex-1 bg-[#4F46E5] text-white py-3 rounded-lg font-bold hover:bg-[#4338CA] active:scale-[0.98] transition-all shadow-sm">Bayar</button>
                    <button data-call="holdCart" class="bg-[#f59f00] text-white px-4 py-3 rounded-lg font-bold hover:bg-[#e89400] active:scale-[0.98] transition-all text-sm shadow-sm" title="Tahan Transaksi">Hold</button>
                </div>
                <button data-call="showHeldCarts" id="heldBadge" class="w-full mt-1.5 text-xs text-[#4F46E5] hover:text-[#4338CA] py-1 hidden">0 transaksi ditahan</button>
                <button data-call="clearCart" class="w-full mt-1.5 text-xs text-gray-500 hover:text-[#d63939] py-1">Kosongkan Keranjang</button>
            </div>
        </div>
    </div>

    {{-- MOBILE CART FAB --}}
    <button id="cartFab" data-call="openCart" style="bottom:calc(1rem + env(safe-area-inset-bottom))" class="md:hidden fixed right-4 z-30 bg-[#4F46E5] text-white rounded-full shadow-xl px-5 py-3 flex items-center gap-2 font-bold hover:bg-[#4338CA] active:scale-95 transition">
        <x-ti name="shopping-cart" class="w-6 h-6" />
        <span id="cartFabCount" class="bg-white text-[#4338CA] rounded-full w-6 h-6 flex items-center justify-center text-xs">0</span>
        <span id="cartFabTotal" class="font-mono text-sm">Rp 0</span>
    </button>
    <div id="scannerOverlay" class="fixed inset-0 bg-black/70 z-50 flex flex-col items-center justify-center hidden">
        <div class="bg-white rounded-2xl p-6 max-w-md w-full mx-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-lg">Scan Barcode</h3>
                <button data-call="stopScanner" class="text-gray-500 hover:text-[#d63939] text-2xl">&times;</button>
            </div>
            <div id="scannerView" class="bg-black rounded-xl overflow-hidden" style="height: 250px;">
                <video id="scannerVideo" class="w-full h-full object-cover"></video>
            </div>
            <p class="text-xs text-gray-500 mt-3 text-center">Arahkan kamera ke barcode produk</p>
            <p class="text-xs text-gray-400 mt-1 text-center">atau gunakan USB barcode scanner — langsung scan tanpa klik apa pun</p>
        </div>
    </div>

    {{-- PAYMENT MODAL --}}
    <div id="paymentModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden modal-overlay" data-call="hidePayment">
        <div class="bg-white rounded-2xl p-6 max-w-sm w-full mx-4" data-stop-propagation="1">
            <h3 class="font-bold text-xl mb-4">Pembayaran</h3>
            <div id="paymentTotal" class="text-3xl font-extrabold text-[#4338CA] mb-4 font-mono">Rp 0</div>

            <label class="block text-sm font-semibold text-gray-700 mb-1">Metode Bayar</label>
            <select id="paymentMethod" class="w-full border border-gray-300 rounded-lg px-3 py-2 mb-4 text-sm">
                @foreach($paymentMethods as $pm)
                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                @endforeach
            </select>

            <label class="block text-sm font-semibold text-gray-700 mb-1">Mata Uang</label>
            <select id="payCurrency" class="w-full border border-gray-300 rounded-lg px-3 py-2 mb-4 text-sm" data-change-call="onCurrencyChange">
                <option value="IDR" data-rate="1">IDR (Rupiah)</option>
                @foreach(($currencies ?? []) as $cur)
                <option value="{{ $cur['currency'] }}" data-rate="{{ $cur['rate'] }}">{{ $cur['currency'] }} (1 {{ $cur['currency'] }} = Rp {{ number_format((float) $cur['rate'], 0, ',', '.') }})</option>
                @endforeach
            </select>

            <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Dibayar</label>
            <input type="number" id="paidAmount" class="w-full border border-gray-300 rounded-lg px-3 py-2 mb-2 text-lg font-mono" placeholder="Rp 0" data-input-call="calculateChange" data-enter-click="#processPayBtn" inputmode="numeric">
            <div id="changeDisplay" class="text-sm font-semibold text-[#2fb344] mb-4 hidden">Kembalian: <span id="changeAmount" class="font-mono">Rp 0</span></div>

            <div class="flex gap-2">
                <button data-call="hidePayment" class="flex-1 border border-gray-300 py-2.5 rounded-lg font-semibold hover:bg-gray-50">Batal</button>
                <button data-call="processPayment" id="processPayBtn" class="flex-1 bg-[#4F46E5] text-white py-2.5 rounded-lg font-bold hover:bg-[#4338CA] disabled:opacity-60">Proses</button>
            </div>
        </div>
    </div>

    {{-- HELD CARTS MODAL --}}
    <div id="heldModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden modal-overlay" data-call="hideHeldCarts">
        <div class="bg-white rounded-2xl p-6 max-w-lg w-full mx-4 max-h-[80vh] overflow-y-auto" data-stop-propagation="1">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-xl">Transaksi Ditahan</h3>
                <button data-call="hideHeldCarts" class="text-gray-400 hover:text-[#d63939] text-2xl">&times;</button>
            </div>
            <div id="heldList" class="space-y-2">
                <div class="text-center text-gray-400 py-6">Tidak ada transaksi ditahan</div>
            </div>
        </div>
    </div>

    {{-- SERIAL / IMEI MODAL --}}
    <div id="serialModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden modal-overlay" data-call="cancelSerials">
        <div class="bg-white rounded-2xl p-6 max-w-md w-full mx-4" data-stop-propagation="1">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-bold text-lg">Input IMEI / Serial</h3>
                <button data-call="cancelSerials" class="text-gray-500 hover:text-[#d63939] text-2xl">&times;</button>
            </div>
            <p class="text-sm text-gray-600 mb-3">Produk: <span id="serialProductName" class="font-semibold text-gray-900"></span></p>
            <textarea id="serialInput" rows="5" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono" placeholder="Satu IMEI per baris.&#10;Contoh:&#10;356789012345678&#10;356789012345679"></textarea>
            <p class="text-xs text-gray-400 mt-1 mb-4">Scan barcode IMEI langsung atau paste dari Excel.</p>
            <div class="flex gap-2">
                <button data-call="cancelSerials" class="flex-1 border border-gray-300 py-2.5 rounded-lg font-semibold hover:bg-gray-50">Batal</button>
                <button id="serialSkip" data-call="skipSerials" class="border border-gray-300 py-2.5 px-3 rounded-lg font-semibold hover:bg-gray-50 text-gray-600" style="display:none">Lewati</button>
                <button data-call="confirmSerials" class="flex-1 bg-[#4F46E5] text-white py-2.5 rounded-lg font-bold hover:bg-[#4338CA]">Simpan</button>
            </div>
        </div>
    </div>

    {{-- RECEIPT PRINT IFRAME — menghindari popup blocker --}}
    <iframe id="printFrame" name="printFrame" style="display:none" title="Print Receipt"></iframe>
    <script nonce="{{ csp_nonce() }}">
        const API = '/api/pos';
        let cart = [];
        let heldCarts = [];
        let currentPage = 1;
        let scanning = false;
        let stream = null;
        let printerDevice = null;
        let voucherDiscount = 0;
        let voucherCode = '';
        let isProcessing = false;
        let paymentUuid = null;

        function newPaymentUuid() {
            if (typeof crypto !== 'undefined' && crypto.randomUUID) return crypto.randomUUID();
            return 'web-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        }

        const RECEIPT = {
            appName: @json($appName),
            appLogo: @json($appLogo),
            footer: @json($receiptFooter),
            receiptFooter: @json($receiptFooter),
            storeAddress: @json($storeAddress),
            storePhone: @json($storePhone),
            showLogo: @json($receiptShowLogo),
            showName: @json($receiptShowName),
            showAddress: @json($receiptShowAddress),
            showPhone: @json($receiptShowPhone),
            showFooter: @json($receiptShowFooter),
        };

        if (typeof PosPrinter !== 'undefined') {
            PosPrinter.setConfig(RECEIPT);
        }

        // === USB BARCODE SCANNER ===
        const barcodeInput = document.getElementById('barcodeInput');
        let barcodeBuffer = '';
        let barcodeTimer = null;

        document.addEventListener('keydown', function(e) {
            // Don't capture barcode when payment modal is open
            if (!document.getElementById('paymentModal').classList.contains('hidden')) return;
            // Don't capture when typing in search or other inputs
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return;
            if (e.key === 'Enter' && barcodeBuffer.length > 3) {
                e.preventDefault();
                scanBarcode(barcodeBuffer);
                barcodeBuffer = '';
                return;
            }
            if (e.key.length === 1) {
                barcodeBuffer += e.key;
                if (barcodeTimer) clearTimeout(barcodeTimer);
                barcodeTimer = setTimeout(() => { barcodeBuffer = ''; }, 50);
            }
        });
        // Only auto-focus barcode input when clicking on body (not modals/inputs)
        document.addEventListener('click', function(e) {
            if (!e.target.closest('[data-stop-propagation]') && document.getElementById('paymentModal').classList.contains('hidden') &&
                e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA' &&
                e.target.tagName !== 'SELECT' && e.target.tagName !== 'BUTTON') {
                barcodeInput.focus();
            }
        });

        // === LOAD PRODUCTS ===
        function setCategoryRailActive(id) {
            document.querySelectorAll('#categoryRail .cat-btn').forEach(b => {
                const on = (b.dataset.cat || '') === String(id || '');
                b.className = 'cat-btn flex items-center gap-2 px-3 py-2.5 rounded-lg text-[13px] text-left min-h-[42px] ' +
                    (on ? 'font-semibold bg-[#EEF2FF] text-[#4F46E5]' : 'font-medium text-slate-600 hover:bg-slate-100');
            });
        }
        function filterCategory(id) {
            const sel = document.getElementById('categoryFilter');
            if (sel) sel.value = id || '';
            setCategoryRailActive(id);
            loadProducts(1);
        }
        function syncCategoryRail(id) {
            setCategoryRailActive(id);
        }
        async function loadProducts(page = 1) {
            const search = document.getElementById('searchInput').value;
            const catId = document.getElementById('categoryFilter')?.value || '';
            const grid = document.getElementById('productGrid');

            grid.innerHTML = Array.from({length: 12}).map(() =>
                '<div class="bg-white rounded-lg border border-slate-200 overflow-hidden animate-pulse"><div class="h-24 bg-slate-200"></div><div class="p-2 space-y-2"><div class="h-3 w-4/5 bg-slate-200 rounded"></div><div class="h-3 w-2/5 bg-slate-200 rounded"></div></div></div>'
            ).join('');

            let url = `${API}/products?page=${page}&per_page=48`;
            if (search) url += `&search=${encodeURIComponent(search)}`;
            if (catId) url += `&category_id=${catId}`;

            try {
                const res = await fetch(url);
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();

                renderProducts(data.data);
                renderPagination(data);
                currentPage = page;
            } catch (e) {
                grid.innerHTML = '<div class="col-span-full text-center py-16 px-4"><div class="mx-auto w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><path d="M12 19.5h.01"/></svg></div><div class="font-bold text-slate-700 mb-1">Gagal memuat produk</div><div class="text-sm text-slate-500 mb-4">Periksa koneksi lalu coba lagi.</div><button data-retry-page="' + page + '" class="bg-[#4F46E5] hover:bg-[#4338CA] text-white font-semibold text-sm px-5 py-2.5 rounded-lg min-h-[42px]">Coba Lagi</button></div>';
            }
        }

        function renderProducts(products) {
            const grid = document.getElementById('productGrid');
            if (!products || products.length === 0) {
                grid.innerHTML = '<div class="col-span-full text-center py-16 px-4"><div class="mx-auto w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6 -6"/></svg></div><div class="font-bold text-slate-700 mb-1">Produk tidak ditemukan</div><div class="text-sm text-slate-500">Coba kata kunci atau kategori lain.</div></div>';
                return;
            }

            grid.innerHTML = products.map(p => {
                const out = Number(p.current_stock) <= 0;
                const stockClass = out ? 'text-[#d63939]' : (p.current_stock > 10 ? 'text-[#2fb344]' : 'text-[#fd7e14]');
                const stockLabel = out ? 'Stok 0' : p.current_stock;
                const cardClass = out
                    ? 'bg-white rounded-lg border border-slate-200 overflow-hidden relative opacity-60 grayscale'
                    : 'product-card bg-white rounded-lg border border-slate-200 overflow-hidden hover:border-[#4F46E5] hover:shadow-md relative';
                const clickAttr = out
                    ? 'style="cursor:not-allowed" data-out-of-stock="1"'
                    : `data-add-product="${p.id}" data-add-name="${escAttr(p.name)}" data-add-price="${p.selling_price}" data-add-serial="${escAttr(p.serial_tracking || 'none')}"`;
                const badge = out ? '<div class="absolute top-1 right-1 bg-[#d63939] text-white text-[9px] font-bold px-1.5 py-0.5 rounded z-10">HABIS</div>'
                    : ((p.variants && p.variants.length > 0) ? '<div class="absolute top-1 right-1 bg-[#4F46E5] text-white text-[9px] font-bold px-1.5 py-0.5 rounded z-10">' + p.variants.length + ' VARIAN</div>' : '');
                return `
                <div class="${cardClass}" ${clickAttr}>
                    ${badge}
                    <div class="h-24 bg-gray-100 flex items-center justify-center overflow-hidden">
                        <img src="${p.image_url || p.image || '/marketing/screens/default-product.png'}" alt="${escapeHtml(p.name)}" class="w-full h-full object-cover" data-fallback-src="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22><rect fill=%22%23e2e8f0%22 width=%22100%22 height=%22100%22/><text x=%2250%22 y=%2255%22 text-anchor=%22middle%22 fill=%22%2394a3b8%22 font-size=%2212%22>No Image</text></svg>">
                    </div>
                    <div class="p-2">
                        <div class="text-xs font-semibold text-gray-800 line-clamp-2 leading-tight">${escapeHtml(p.name)}</div>
                        <div class="text-[#4338CA] font-bold text-xs font-mono mt-1">${formatRupiah(p.selling_price)}</div>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-[10px] text-gray-400 truncate max-w-[60px]">${p.sku || '-'}</span>
                            <span class="text-[10px] ${stockClass} font-semibold">${stockLabel}</span>
                        </div>
                    </div>
                </div>`;
            }).join('');
        }

        function renderPagination(data) {
            const container = document.getElementById('pagination');
            if (!data.last_page || data.last_page <= 1) {
                container.innerHTML = '';
                return;
            }
            let html = '';
            for (let i = 1; i <= data.last_page; i++) {
                html += `<button data-load-page="${i}" class="px-3 py-1 rounded-md text-sm font-medium ${i === currentPage ? 'bg-[#4F46E5] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}">${i}</button>`;
            }
            container.innerHTML = html;
        }

        // === SCAN BARCODE ===
        async function scanBarcode(code) {
            try {
                const res = await fetch(`${API}/barcode/${encodeURIComponent(code)}`);
                if (!res.ok) {
                    alert('Produk dengan barcode ' + code + ' tidak ditemukan');
                    return;
                }
                const product = await res.json();
                addToCart(product.id, product.name, product.selling_price, product.serial_tracking || 'none');
                document.getElementById('searchInput').value = '';
            } catch (e) {
                alert('Gagal mencari barcode');
            }
        }

        // === CAMERA SCANNER ===
        async function toggleScanner() {
            if (scanning) { stopScanner(); return; }
            const overlay = document.getElementById('scannerOverlay');
            overlay.classList.remove('hidden');
            scanning = true;

            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                const video = document.getElementById('scannerVideo');
                video.srcObject = stream;
                video.play();
                scanLoop();
            } catch (e) {
                alert('Tidak bisa mengakses kamera. Gunakan USB barcode scanner.');
                stopScanner();
            }
        }

        function stopScanner() {
            scanning = false;
            document.getElementById('scannerOverlay').classList.add('hidden');
            if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
        }

        // Simple camera-based barcode detection (uses BarcodeDetector API if available)
        async function scanLoop() {
            if (!scanning || !stream) return;
            if ('BarcodeDetector' in window) {
                try {
                    const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a'] });
                    const video = document.getElementById('scannerVideo');
                    const barcodes = await detector.detect(video);
                    if (barcodes.length > 0) {
                        scanBarcode(barcodes[0].rawValue);
                        stopScanner();
                        return;
                    }
                } catch (e) {}
            }
            setTimeout(() => requestAnimationFrame(scanLoop), 500);
        }

        // === CART ===
        function addToCart(id, name, price, serialTracking) {
            const tracking = serialTracking || 'none';
            if (tracking === 'required') {
                promptSerials(name, false).then(serials => {
                    if (!serials) return;
                    if (!serials.length) { alert('IMEI wajib diisi untuk produk ini.'); return; }
                    addSerializedToCart(id, name, price, tracking, serials);
                });
                return;
            }
            if (tracking === 'optional') {
                promptSerials(name, true).then(serials => {
                    if (serials === null) return;
                    addSerializedToCart(id, name, price, tracking, serials);
                });
                return;
            }
            const existing = cart.find(i => i.id === id);
            if (existing) existing.qty++;
            else cart.push({ id, name, price, qty: 1, discount: 0, serials: [], serialTracking: 'none' });
            renderCart();
        }

        function addSerializedToCart(id, name, price, tracking, serials) {
            const existing = cart.find(i => i.id === id);
            if (existing) {
                if (serials.length) {
                    existing.qty += serials.length;
                    existing.serials = existing.serials || [];
                    existing.serials.push(...serials);
                }
            } else {
                cart.push({ id, name, price, qty: serials.length || 1, discount: 0, serials: serials, serialTracking: tracking });
            }
            renderCart();
        }

        function addImeiToItem(index) {
            const item = cart[index];
            promptSerials(item.name, false).then(serials => {
                if (!serials || !serials.length) return;
                if (serials.length !== item.qty) { alert('Jumlah IMEI harus sama dengan qty (' + item.qty + ').'); return; }
                item.serials = serials;
                renderCart();
            });
        }

        function promptSerials(name, allowSkip) {
            return new Promise((resolve) => {
                document.getElementById('serialProductName').textContent = name;
                document.getElementById('serialInput').value = '';
                document.getElementById('serialSkip').style.display = allowSkip ? 'inline-block' : 'none';
                document.getElementById('serialModal').classList.remove('hidden');
                window._serialResolve = resolve;
            });
        }

        function confirmSerials() {
            const raw = document.getElementById('serialInput').value;
            const serials = raw.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
            if (!serials.length) { alert('Masukkan minimal 1 IMEI'); return; }
            document.getElementById('serialModal').classList.add('hidden');
            window._serialResolve(serials);
        }

        function cancelSerials() {
            document.getElementById('serialModal').classList.add('hidden');
            window._serialResolve(null);
        }

        function skipSerials() {
            document.getElementById('serialModal').classList.add('hidden');
            window._serialResolve([]);
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            renderCart();
        }

        function updateQty(index, delta) {
            const item = cart[index];
            const hasSerials = item.serialTracking === 'required' || (item.serials && item.serials.length > 0);
            if (hasSerials) {
                if (delta < 0) {
                    item.serials.pop();
                    item.qty = item.serials.length;
                    if (item.qty <= 0) cart.splice(index, 1);
                    renderCart();
                } else {
                    promptSerials(item.name, item.serialTracking !== 'required').then(serials => {
                        if (!serials || !serials.length) return;
                        item.serials.push(...serials);
                        item.qty = item.serials.length;
                        renderCart();
                    });
                }
                return;
            }
            cart[index].qty += delta;
            if (cart[index].qty <= 0) cart.splice(index, 1);
            renderCart();
        }

        function clearCart() {
            if (cart.length === 0) return;
            if (!confirm('Kosongkan keranjang?')) return;
            cart = [];
            clearVoucher();
            renderCart();
        }

        function renderCart() {
            const container = document.getElementById('cartItems');
            const summary = document.getElementById('cartSummary');
            const count = document.getElementById('cartCount');

            count.textContent = cart.length;
            const fabCount = document.getElementById('cartFabCount');
            if (fabCount) fabCount.textContent = cart.reduce((s, i) => s + i.qty, 0);

            if (cart.length === 0) {
                container.innerHTML = '<div class="text-center text-gray-400 py-10 text-sm">Keranjang kosong</div>';
                summary.classList.add('hidden');
                return;
            }

            summary.classList.remove('hidden');

            container.innerHTML = cart.map((item, i) => `
                <div class="cart-item-enter bg-gray-50 rounded-lg p-2 mb-2 border border-gray-100">
                    <div class="flex items-start justify-between">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-gray-800 truncate">${escapeHtml(item.name)}</div>
                            <div class="text-xs text-gray-500 font-mono">${formatRupiah(item.price)}</div>
                        </div>
                        <button data-cart-remove="${i}" class="text-[#e57373] hover:text-[#d63939] ml-1">
                            <x-ti name="x" class="w-4 h-4" />
                        </button>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <div class="flex items-center gap-1">
                            <button data-cart-index="${i}" data-cart-delta="-1" class="w-6 h-6 rounded bg-gray-200 hover:bg-gray-300 flex items-center justify-center text-sm font-bold">-</button>
                            <span class="w-8 text-center font-mono text-sm">${item.qty}</span>
                            <button data-cart-index="${i}" data-cart-delta="1" class="w-6 h-6 rounded bg-gray-200 hover:bg-gray-300 flex items-center justify-center text-sm font-bold">+</button>
                        </div>
                        <span class="font-mono font-bold text-sm text-[#4338CA]">${formatRupiah(item.price * item.qty)}</span>
                    </div>
                    ${(item.serials && item.serials.length)
                        ? `<div class="mt-1 text-[10px] text-gray-500 font-mono truncate">IMEI: ${item.serials.map(s => escapeHtml(s)).join(', ')}</div>`
                        : (item.serialTracking === 'optional'
                            ? `<div class="mt-1"><button data-cart-imei="${i}" class="text-[10px] text-[#4F46E5] hover:text-[#4338CA] font-semibold">+ Tambah IMEI</button></div>`
                            : '')}
                </div>
            `).join('');

            updateSummary();
        }

        function updateSummary() {
            const subtotal = cart.reduce((s, i) => s + (i.price * i.qty), 0);
            const discount = voucherDiscount;
            const useTax = document.getElementById('useTax').checked;
            const taxRate = parseFloat(document.getElementById('taxRateLabel').textContent);
            const tax = useTax ? (subtotal - discount) * taxRate / 100 : 0;
            const total = subtotal - discount + tax;

            document.getElementById('subtotal').textContent = formatRupiah(subtotal);
            document.getElementById('discount').textContent = formatRupiah(discount);
            document.getElementById('tax').textContent = formatRupiah(tax);
            document.getElementById('total').textContent = formatRupiah(total);
            document.getElementById('payBtn').textContent = 'Bayar ' + formatRupiah(total);
            const fabTotal = document.getElementById('cartFabTotal');
            if (fabTotal) fabTotal.textContent = formatRupiah(total);
        }

        // === MOBILE CART DRAWER ===
        function openCart() {
            document.getElementById('cartPanel').classList.remove('translate-x-full');
            document.getElementById('cartBackdrop').classList.remove('hidden');
        }
        function closeCart() {
            document.getElementById('cartPanel').classList.add('translate-x-full');
            document.getElementById('cartBackdrop').classList.add('hidden');
        }

        function updateCustomer() {
            // Customer assignment handled server-side
        }

        function getTotal() {
            const subtotal = cart.reduce((s, i) => s + (i.price * i.qty), 0);
            const useTax = document.getElementById('useTax').checked;
            const taxRate = parseFloat(document.getElementById('taxRateLabel').textContent);
            return useTax ? (subtotal - voucherDiscount) * (1 + taxRate / 100) : (subtotal - voucherDiscount);
        }

        async function applyVoucher() {
            const code = document.getElementById('voucherInput').value.trim().toUpperCase();
            const statusEl = document.getElementById('voucherStatus');
            const subtotal = cart.reduce((s, i) => s + (i.price * i.qty), 0);

            if (!code) { alert('Masukkan kode voucher terlebih dahulu.'); return; }
            if (subtotal <= 0) { alert('Keranjang masih kosong.'); return; }

            try {
                const res = await fetch('/api/pos/validate-voucher', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify({ code: code, subtotal: subtotal }),
                });
                const data = await res.json();
                if (!res.ok) {
                    voucherDiscount = 0;
                    voucherCode = '';
                    statusEl.className = 'text-xs mb-2 text-[#d63939] font-semibold';
                    statusEl.textContent = (data.message || 'Voucher tidak valid.');
                    statusEl.classList.remove('hidden');
                    updateSummary();
                    return;
                }
                voucherDiscount = parseFloat(data.discount) || 0;
                voucherCode = code;
                statusEl.className = 'text-xs mb-2 text-[#2fb344] font-semibold';
                statusEl.textContent = 'Voucher ' + code + ' — diskon ' + formatRupiah(voucherDiscount);
                statusEl.classList.remove('hidden');
                updateSummary();
            } catch (e) {
                alert('Gagal memvalidasi voucher.');
            }
        }

        function clearVoucher() {
            voucherDiscount = 0;
            voucherCode = '';
            document.getElementById('voucherInput').value = '';
            document.getElementById('voucherStatus').classList.add('hidden');
            updateSummary();
        }

        // === PAYMENT ===
        function showPayment() {
            if (cart.length === 0) return;
            // Satu sesi bayar = satu UUID. Stabil untuk retry 419 / timeout,
            // supaya server mengenali pengulangan sebagai duplikat, bukan order baru.
            paymentUuid = newPaymentUuid();
            const total = getTotal();
            document.getElementById('paymentTotal').textContent = formatRupiah(total);
            const payCurrency = document.getElementById('payCurrency');
            if (payCurrency) payCurrency.value = 'IDR';
            document.getElementById('paymentModal').classList.remove('hidden');
            const paidInput = document.getElementById('paidAmount');
            paidInput.step = '1';
            paidInput.value = Math.ceil(total / 1000) * 1000;
            setTimeout(() => { paidInput.focus(); paidInput.select(); }, 100);
            calculateChange();
        }

        function hidePayment() {
            document.getElementById('paymentModal').classList.add('hidden');
            document.getElementById('changeDisplay').classList.add('hidden');
        }

        function payCurrencyInfo() {
            const sel = document.getElementById('payCurrency');
            const opt = sel && sel.options[sel.selectedIndex];
            return { code: sel ? sel.value : 'IDR', rate: opt ? (parseFloat(opt.dataset.rate) || 1) : 1 };
        }

        function onCurrencyChange() {
            const { code, rate } = payCurrencyInfo();
            const total = getTotal();
            const paidInput = document.getElementById('paidAmount');
            paidInput.step = code === 'IDR' ? '1' : '0.01';
            paidInput.placeholder = code === 'IDR' ? 'Rp 0' : code + ' 0';
            paidInput.value = code === 'IDR' ? Math.ceil(total / 1000) * 1000 : Math.ceil((total / rate) * 100) / 100;
            calculateChange();
        }

        function calculateChange() {
            const total = getTotal();
            const { code, rate } = payCurrencyInfo();
            const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
            const paidBase = paid * rate;
            const changeBase = paidBase - total;

            const display = document.getElementById('changeDisplay');
            if (paid > 0) {
                display.classList.remove('hidden');
                document.getElementById('changeAmount').textContent = code === 'IDR'
                    ? formatRupiah(changeBase)
                    : code + ' ' + (changeBase / rate).toFixed(2) + ' (Rp ' + Math.round(changeBase).toLocaleString('id-ID') + ')';
                display.className = `text-sm font-semibold mb-4 ${changeBase >= 0 ? 'text-[#2fb344]' : 'text-[#d63939]'}`;
            } else {
                display.classList.add('hidden');
            }
        }

        async function processPayment() {
            // Kunci double-submit: klik 2x / double-tap HP / Enter 2x.
            if (isProcessing) return;
            const subtotal = cart.reduce((s, i) => s + (i.price * i.qty), 0);
            const total = getTotal();
            const { code: payCode, rate: payRate } = payCurrencyInfo();
            const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
            if (paid * payRate < total) { alert('Jumlah dibayar kurang!'); return; }

            const outletId = document.getElementById('outletId').value;
            if (!outletId) { alert('Anda belum memiliki akses outlet. Hubungi admin.'); return; }

            isProcessing = true;
            const processBtn = document.getElementById('processPayBtn');
            const processBtnLabel = processBtn ? processBtn.textContent : '';
            if (processBtn) { processBtn.disabled = true; processBtn.textContent = 'Memproses...'; }

            const payload = {
                client_uuid: paymentUuid || newPaymentUuid(),
                outlet_id: outletId,
                order_type: document.getElementById('orderType').value,
                customer_id: parseInt(document.getElementById('customerSelect').value) || null,
                items: cart.map(i => ({ id: i.id, qty: i.qty, price: i.price, serial_numbers: i.serials || [] })),
                payment_method_id: document.getElementById('paymentMethod').value,
                paid_amount: paid,
                currency: payCode,
                use_tax: document.getElementById('useTax').checked,
                voucher_code: voucherCode || null,
            };

            // Token di meta bisa basi kalau halaman lama terbuka di HP (419).
            // Refresh sekali + retry sebelum menyerah ke halaman login.
            async function refreshCsrfToken() {
                try {
                    const r = await fetch('/pos/csrf', { headers: { 'Accept': 'application/json' } });
                    if (!r.ok) return false;
                    const j = await r.json();
                    if (j.token) {
                        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', j.token);
                        return true;
                    }
                } catch (e) { /* abaikan, anggap sesi habis */ }
                return false;
            }

            async function postCheckout(payload, retried) {
                const res = await fetch('/pos/checkout', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify(payload),
                });
                if (res.status === 419 && !retried && await refreshCsrfToken()) {
                    return postCheckout(payload, true);
                }
                return res;
            }

            try {
                const res = await postCheckout(payload, false);

                if (res.status === 401 || res.status === 419) {
                    alert('Sesi habis. Silakan login dulu.');
                    window.location.href = '/login';
                    return;
                }

                const text = await res.text();
                if (!res.ok && (text.startsWith('<!DOCTYPE') || text.startsWith('<html'))) {
                    alert('Terjadi kesalahan server. Silakan coba lagi.');
                    return;
                }

                const data = JSON.parse(text);

                if (data.success) {
                    hidePayment();
                    paymentUuid = null;
                    const orderNumber = data.order_number;
                    const queueNumber = data.queue_number;
                    if (queueNumber) {
                        document.getElementById('queueDisplay').textContent = '#' + queueNumber;
                        document.getElementById('queueDisplay').classList.remove('hidden');
                    }
                    const cartSnapshot = [...cart];
                    cart = [];
                    clearVoucher();
                    renderCart();

                    printToIframe(cartSnapshot, orderNumber, paid, data.change || (paid - data.total));
                } else {
                    alert('Gagal: ' + (data.message || 'Unknown error'));
                }
            } catch (e) {
                alert('Gagal memproses pembayaran: ' + e.message);
            } finally {
                isProcessing = false;
                if (processBtn) { processBtn.disabled = false; processBtn.textContent = processBtnLabel; }
            }
        }

        // === PRINT via IFRAME (tidak kena popup blocker) ===
        function printToIframe(cartItems, orderNumber, paid, change) {
            const iframe = document.getElementById('printFrame');
            if (!iframe) return;
            const subtotal = cartItems.reduce((s, i) => s + (i.price * i.qty), 0);
            const useTax = document.getElementById('useTax').checked;
            const taxRate = parseFloat(document.getElementById('taxRateLabel').textContent);
            const total = useTax ? subtotal * (1 + taxRate / 100) : subtotal;
            const now = new Date();
            const dateStr = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

            let itemsHtml = cartItems.map(i =>
                `<tr><td>${escapeHtml(i.name).substring(0,16)}</td><td class="r">${i.qty}</td><td class="r">${formatRupiah(i.price)}</td><td class="r">${formatRupiah(i.price * i.qty)}</td></tr>`
            ).join('');

            let headerHtml = '';
            if (RECEIPT.showLogo && RECEIPT.appLogo) {
                headerHtml += `<div class="c" style="margin-bottom:2mm"><img src="${RECEIPT.appLogo}" style="max-width:60mm; max-height:20mm; display:block; margin:0 auto;" data-hide-on-error="1"></div>`;
            }
            if (RECEIPT.showName) {
                headerHtml += `<div class="c b">${escapeHtml(RECEIPT.appName)}</div>`;
            }
            if (RECEIPT.showAddress && RECEIPT.storeAddress) {
                headerHtml += `<div class="c" style="font-size:10px">${escapeHtml(RECEIPT.storeAddress)}</div>`;
            }
            if (RECEIPT.showPhone && RECEIPT.storePhone) {
                headerHtml += `<div class="c" style="font-size:10px">Telp: ${escapeHtml(RECEIPT.storePhone)}</div>`;
            }
            headerHtml += `<div class="c" style="font-size:10px">${document.getElementById('outletId').options[document.getElementById('outletId').selectedIndex]?.text || ''}</div>`;

            const receiptHtml = `
                <!DOCTYPE html>
                <html><head><meta charset="UTF-8"><script src="${location.origin}/app-assets/js/safe-ui.js"></script><style>
                    @page { margin: 0; size: 80mm auto; }
                    body { font-family: 'Courier New', monospace; font-size: 12px; width: 72mm; margin: 4mm auto; -webkit-print-color-adjust: exact; }
                    .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
                    hr { border: none; border-top: 1px dashed #000; }
                    table { width: 100%; } td { padding: 1px 0; }
                </style></head><body>
                    ${headerHtml}
                    <hr>
                    <div>No: ${orderNumber}<span style="float:right">${dateStr}</span></div>
                    <hr>
                    <table>
                        <tr class="b" style="font-size:10px"><td>Item</td><td class="r">Qty</td><td class="r">Harga</td><td class="r">Sub</td></tr>
                        ${itemsHtml}
                    </table>
                    <hr>
                    <div class="b" style="font-size:14px">TOTAL<span style="float:right">${formatRupiah(total)}</span></div>
                    <hr>
                    <div>Dibayar<span style="float:right">${formatRupiah(paid)}</span></div>
                    <div>Kembali<span style="float:right">${formatRupiah(change)}</span></div>
                    <hr>
                    ${RECEIPT.showFooter ? `<div class="c" style="font-size:10px">${escapeHtml(RECEIPT.footer)}</div>` : ''}
                </body></html>
            `;

            const doc = iframe.contentDocument || iframe.contentWindow.document;

            iframe.onload = function() {
                setTimeout(function() {
                    iframe.contentWindow.print();
                }, 300);
            };

            doc.open();
            doc.write(receiptHtml);
            doc.close();
        }

        async function connectPrinter() {
            if (!('bluetooth' in navigator)) { alert('Browser tidak mendukung Bluetooth'); return; }
            try {
                const device = await navigator.bluetooth.requestDevice({
                    acceptAllDevices: true,
                    optionalServices: ['000018f0-0000-1000-8000-00805f9b34fb']
                });
                printerDevice = device;
                alert('Printer terhubung: ' + device.name);
            } catch (e) {
                alert('Gagal menghubungkan printer Bluetooth');
            }
        }

        // === HELPERS ===
        function formatRupiah(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));
        }
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function escAttr(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function openCustomerDisplay() {
            const id = document.getElementById('outletId')?.value || '';
            window.open('/pos/display?outlet_id=' + encodeURIComponent(id), '_blank', 'width=1024,height=768');
        }

        // === HOLD & RECALL ===
        function holdCart() {
            if (cart.length === 0) return;
            const label = prompt('Label transaksi (opsional):', 'Transaksi #' + (heldCarts.length + 1));
            heldCarts.push({
                id: Date.now(),
                label: label || ('Transaksi #' + (heldCarts.length + 1)),
                items: JSON.parse(JSON.stringify(cart)),
                time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
            });
            cart = [];
            renderCart();
            updateHeldBadge();
        }

        function recallHeld(id) {
            const held = heldCarts.find(h => h.id === id);
            if (!held) return;
            cart = JSON.parse(JSON.stringify(held.items));
            heldCarts = heldCarts.filter(h => h.id !== id);
            renderCart();
            updateHeldBadge();
            hideHeldCarts();
        }

        function removeHeld(id) {
            if (!confirm('Hapus transaksi ditahan?')) return;
            heldCarts = heldCarts.filter(h => h.id !== id);
            updateHeldBadge();
            showHeldCarts();
        }

        function showHeldCarts() {
            const modal = document.getElementById('heldModal');
            const list = document.getElementById('heldList');

            if (heldCarts.length === 0) {
                list.innerHTML = '<div class="text-center text-gray-400 py-6">Tidak ada transaksi ditahan</div>';
            } else {
                list.innerHTML = heldCarts.map(h => {
                    const total = h.items.reduce((s, i) => s + (i.price * i.qty), 0) * 1.11;
                    return `<div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-gray-800">${escapeHtml(h.label)}</span>
                            <span class="text-xs text-gray-400">${h.time}</span>
                        </div>
                        <div class="text-sm text-gray-500 mb-2">${h.items.length} item &bull; ${h.items.map(i=>i.qty).reduce((a,b)=>a+b,0)} pcs</div>
                        <div class="font-mono font-bold text-[#4F46E5] mb-3">${formatRupiah(total)}</div>
                        <div class="flex gap-2">
                            <button data-held-recall="${h.id}" class="bg-[#4F46E5] text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-[#4338CA]">Lanjutkan</button>
                            <button data-held-remove="${h.id}" class="border border-[#e8a3a3] text-[#d63939] px-4 py-1.5 rounded-lg text-sm hover:bg-[#d63939]/8">Hapus</button>
                        </div>
                    </div>`;
                }).join('');
            }
            modal.classList.remove('hidden');
        }

        function hideHeldCarts() {
            document.getElementById('heldModal').classList.add('hidden');
        }

        function updateHeldBadge() {
            const badge = document.getElementById('heldBadge');
            if (heldCarts.length > 0) {
                badge.textContent = heldCarts.length + ' transaksi ditahan — klik untuk lihat';
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        // === INIT ===
        document.getElementById('productGrid').addEventListener('click', function (e) {
            const retry = e.target.closest('[data-retry-page]');
            if (retry) { loadProducts(parseInt(retry.dataset.retryPage, 10) || 1); return; }
            const out = e.target.closest('[data-out-of-stock]');
            if (out) { alert('Stok habis — tidak bisa ditambahkan'); return; }
            const card = e.target.closest('[data-add-product]');
            if (card) {
                addToCart(
                    parseInt(card.dataset.addProduct, 10),
                    card.dataset.addName || '',
                    parseFloat(card.dataset.addPrice) || 0,
                    card.dataset.addSerial || 'none'
                );
            }
        });
        document.getElementById('pagination').addEventListener('click', function (e) {
            const btn = e.target.closest('[data-load-page]');
            if (btn) loadProducts(parseInt(btn.dataset.loadPage, 10) || 1);
        });
        document.getElementById('cartItems').addEventListener('click', function (e) {
            const rm = e.target.closest('[data-cart-remove]');
            if (rm) { removeFromCart(parseInt(rm.dataset.cartRemove, 10)); return; }
            const qty = e.target.closest('[data-cart-delta]');
            if (qty) { updateQty(parseInt(qty.dataset.cartIndex, 10), parseInt(qty.dataset.cartDelta, 10)); return; }
            const imei = e.target.closest('[data-cart-imei]');
            if (imei) addImeiToItem(parseInt(imei.dataset.cartImei, 10));
        });
        document.getElementById('heldList').addEventListener('click', function (e) {
            const rec = e.target.closest('[data-held-recall]');
            if (rec) { recallHeld(parseInt(rec.dataset.heldRecall, 10)); return; }
            const rem = e.target.closest('[data-held-remove]');
            if (rem) removeHeld(parseInt(rem.dataset.heldRemove, 10));
        });
        const categoryFilterEl = document.getElementById('categoryFilter');
        if (categoryFilterEl) {
            categoryFilterEl.addEventListener('change', function () {
                syncCategoryRail(this.value);
                loadProducts(1);
            });
        }
        document.getElementById('searchInput').addEventListener('input', function() {
            loadProducts(1);
        });
        loadProducts();

        // Keep session alive — ping every 4 minutes
        setInterval(async function() {
            try {
                await fetch('/api/pos/products?per_page=1&search=__ping__', {
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
                });
            } catch(e) {}
        }, 4 * 60 * 1000);

        // Offline mode (pos-offline.js dimuat di bawah; guard agar tidak fatal bila gagal load)
        (function() {
            if (typeof PosOffline === 'undefined') return;
            const indicator = document.createElement('div');
            indicator.id = 'offlineIndicator';
            indicator.style.cssText = 'display:none;position:fixed;top:0;left:0;right:0;background:#ef4444;color:white;text-align:center;padding:4px;font-size:12px;font-weight:600;z-index:9999';
            indicator.textContent = 'OFFLINE — Transaksi akan disimpan & otomatis sync saat online';
            document.body.prepend(indicator);

            function updateStatus() {
                const offline = !navigator.onLine;
                indicator.style.display = offline ? 'block' : 'none';
                const syncBadge = document.getElementById('syncQueueBadge');
                if (syncBadge) {
                    const count = PosOffline.getQueueCount();
                    syncBadge.textContent = count;
                    syncBadge.style.display = count > 0 ? 'inline-block' : 'none';
                }
            }

            window.addEventListener('online', async () => {
                updateStatus();
                if (typeof PosOffline === 'undefined') return;
                const result = await PosOffline.syncQueue('/pos/checkout');
                if (result.synced > 0) {
                    alert('Sync: ' + result.synced + ' transaksi offline berhasil dikirim.' + (result.failed > 0 ? ' ' + result.failed + ' gagal.' : ''));
                }
                updateStatus();
            });

            window.addEventListener('offline', updateStatus);
            updateStatus();

            // Pre-cache products on load
            PosOffline.cacheProducts('/api/pos/products');
        })();

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') {
                if (e.key === 'Escape') e.target.blur();
                return;
            }
            switch(e.key) {
                case 'F1': document.getElementById('searchInput')?.focus(); e.preventDefault(); break;
                case 'F2':
                    document.getElementById('paymentModal')?.classList.remove('hidden');
                    document.getElementById('paidAmount')?.focus();
                    e.preventDefault();
                    break;
                case 'F3':
                    if (typeof toggleScanner === 'function') toggleScanner();
                    e.preventDefault();
                    break;
                case 'F4':
                    if (typeof clearCart === 'function') {
                        if (cart.length > 0 && confirm('Hapus semua item dari keranjang?')) clearCart();
                    }
                    e.preventDefault();
                    break;
                case 'F5':
                    if (typeof heldCart === 'function' && cart.length > 0) heldCart();
                    e.preventDefault();
                    break;
                case 'F8':
                    if (typeof connectPrinter === 'function') connectPrinter();
                    e.preventDefault();
                    break;
                case 'Escape':
                    document.getElementById('paymentModal')?.classList.add('hidden');
                    document.getElementById('scannerOverlay')?.classList.add('hidden');
                    e.preventDefault();
                    break;
            }
        });

        // Show shortcuts hint
        console.log('POS Shortcuts: F1=Search F2=Bayar F3=Scan F4=Clear F5=Hold F8=Print Esc=Tutup');
    </script>
    <script nonce="{{ csp_nonce() }}" src="{{ asset('js/pos-offline.js') }}"></script>
    <script nonce="{{ csp_nonce() }}" src="{{ asset('js/pos-printer.js') }}"></script>
    <script nonce="{{ csp_nonce() }}">
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(function(err) {
                console.log('PWA Service Worker failed:', err);
            });
        }
    </script>
    <script nonce="{{ csp_nonce() }}">
        /* Handoff keranjang dari Katalog Tillora (/app/pos): tawarkan muat sekali klik. */
        (function () {
            try {
                var KEY = 'posretail_app_cart';
                var raw = null;
                try { raw = localStorage.getItem(KEY); } catch (e) { return; }
                if (!raw) return;
                var data = null;
                try { data = JSON.parse(raw); } catch (e) { return; }
                var items = (data && data.items) || [];
                if (!items.length || typeof addToCart !== 'function') return;
                var bar = document.createElement('div');
                bar.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:18px;z-index:9999;background:#0B1530;color:#fff;border:1px solid #26355c;border-radius:12px;padding:10px 14px;display:flex;gap:10px;align-items:center;box-shadow:0 12px 32px rgba(0,0,0,.35);font-size:13px;';
                bar.innerHTML = '<span><strong>' + items.length + ' item</strong> dari Katalog siap dimuat ke keranjang.</span>' +
                    '<button id="tilloraLoadCart" style="background:#4F46E5;border:0;color:#fff;border-radius:8px;padding:6px 12px;font-weight:600;cursor:pointer;">Muat</button>' +
                    '<button id="tilloraDropCart" style="background:transparent;border:1px solid #3b4a73;color:#cbd5e1;border-radius:8px;padding:6px 12px;cursor:pointer;">Abaikan</button>';
                document.body.appendChild(bar);
                document.getElementById('tilloraDropCart').onclick = function () { try { localStorage.removeItem(KEY); } catch (e) {} bar.remove(); };
                document.getElementById('tilloraLoadCart').onclick = function () {
                    var skipped = 0;
                    items.forEach(function (it) {
                        try {
                            if (it.tracking && it.tracking !== 'none') { skipped++; return; }
                            for (var k = 0; k < (it.qty || 1); k++) addToCart(it.id, it.name, it.price, 'none');
                        } catch (e) {}
                    });
                    try { localStorage.removeItem(KEY); } catch (e) {}
                    bar.remove();
                    if (skipped) alert(skipped + ' item butuh IMEI/nomor seri — tambahkan manual di kasir.');
                };
            } catch (e) {}
        })();
    </script>
</body>
</html>
