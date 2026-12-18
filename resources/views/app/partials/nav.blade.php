<nav class="topbar-nav" aria-label="Main navigation">
                <div class="app-container">
                    <ul class="nav-menu">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-current="true"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a>
                            <ul class="dropdown-menu nav-dropdown">
                                <li class="dd-heading">Overview</li>
                                <li><a class="dropdown-item nav-dd-item active" href="/app" aria-current="page"><span class="dd-icon"><i class="bi bi-speedometer2"></i></span><span><strong>Retail dashboard</strong><small>Today's sales, orders and alerts</small></span></a></li>
<li><a class="dropdown-item nav-dd-item" href="/app/workspace"><span class="dd-icon"><i class="bi bi-buildings"></i></span><span><strong>Tenant Dashboard</strong><small>Company, branches, products &amp; subscription</small></span></a></li>
                                @if(auth()->user() && auth()->user()->hasPermission('view-laporan'))
                                <li><a class="dropdown-item nav-dd-item" href="/app/sales-overview"><span class="dd-icon"><i class="bi bi-graph-up-arrow"></i></span><span><strong>Sales overview</strong><small>Revenue, channels and basket size</small></span></a></li>
                                <li><a class="dropdown-item nav-dd-item" href="/app/store-performance"><span class="dd-icon"><i class="bi bi-shop"></i></span><span><strong>Store performance</strong><small>Branch targets and comparisons</small></span></a></li>
                                <li><a class="dropdown-item nav-dd-item" href="/app/business-overview"><span class="dd-icon"><i class="bi bi-briefcase"></i></span><span><strong>Business overview</strong><small>Executive KPIs and outlook</small></span></a></li>
                                @endif
                            </ul>
                        </li>
                        @if(auth()->user() && auth()->user()->hasPermission('pos-access'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-upc-scan"></i><span>POS</span></a>
                            <div class="dropdown-menu mega-menu has-feature">
                                <div class="mega-grid" style="--mega-cols: 2;">
                                <div class="mega-col">
                                    <div class="mega-title">Checkout</div>
                                    <a class="mega-link" href="/app/pos">
                                        <span class="mega-icon"><i class="bi bi-upc-scan"></i></span>
                                        <span class="mega-text"><strong>Checkout terminal</strong><span>Sell, scan and take payment</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/pos-product-search">
                                        <span class="mega-icon"><i class="bi bi-search"></i></span>
                                        <span class="mega-text"><strong>Product lookup</strong><span>Find items by name or barcode</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/pos-cart">
                                        <span class="mega-icon"><i class="bi bi-cart3"></i></span>
                                        <span class="mega-text"><strong>Cart & order</strong><span>Review and edit the active order</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/pos-payment">
                                        <span class="mega-icon"><i class="bi bi-credit-card-2-front"></i></span>
                                        <span class="mega-text"><strong>Payment</strong><span>Tender and checkout summary</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">After sale</div>
                                    <a class="mega-link" href="/app/pos-receipt">
                                        <span class="mega-icon"><i class="bi bi-receipt-cutoff"></i></span>
                                        <span class="mega-text"><strong>Receipt</strong><span>Preview and print receipts</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/pos-refunds">
                                        <span class="mega-icon"><i class="bi bi-arrow-return-left"></i></span>
                                        <span class="mega-text"><strong>Refunds & returns</strong><span>Process returns at the till</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/pos-hold-orders">
                                        <span class="mega-icon"><i class="bi bi-pause-circle"></i></span>
                                        <span class="mega-text"><strong>Held orders</strong><span>Suspended and parked sales</span></span>
                                    </a>
                                </div>
                                <a class="mega-feature" href="/app/pos">
                                    <span class="mega-feature-icon"><i class="bi bi-lightning-charge"></i></span>
                                    <span class="mega-feature-title">Open the checkout</span>
                                    <span class="mega-feature-text">Scan, sell and take payment in seconds. Shortcuts: F2 search, F4 scan, F9 pay.</span>
                                    <span class="mega-feature-cta">Start selling <i class="bi bi-arrow-right"></i></span>
                                </a>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasPermission('view-transaksi'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-receipt"></i><span>Sales</span></a>
                            <div class="dropdown-menu mega-menu">
                                <div class="mega-grid" style="--mega-cols: 2;">
                                <div class="mega-col">
                                    <div class="mega-title">Transactions</div>
                                    <a class="mega-link" href="/app/sales-list">
                                        <span class="mega-icon"><i class="bi bi-list-ul"></i></span>
                                        <span class="mega-text"><strong>Transactions</strong><span>All sales across stores</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/sale-details">
                                        <span class="mega-icon"><i class="bi bi-file-earmark-text"></i></span>
                                        <span class="mega-text"><strong>Sale details</strong><span>A single transaction</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/sales-create">
                                        <span class="mega-icon"><i class="bi bi-plus-square"></i></span>
                                        <span class="mega-text"><strong>New sales order</strong><span>Create a manual order</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Billing</div>
                                    <a class="mega-link" href="/app/sales-returns">
                                        <span class="mega-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
                                        <span class="mega-text"><strong>Returns</strong><span>Return requests and RMAs</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/sales-invoices">
                                        <span class="mega-icon"><i class="bi bi-file-earmark-ruled"></i></span>
                                        <span class="mega-text"><strong>Invoices</strong><span>B2B and account invoices</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/sales-payments">
                                        <span class="mega-icon"><i class="bi bi-wallet2"></i></span>
                                        <span class="mega-text"><strong>Payments</strong><span>Settlements and statuses</span></span>
                                    </a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasAnyPermission(['view-inventori', 'view-master-data']))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-box-seam"></i><span>Catalog</span></a>
                            <div class="dropdown-menu mega-menu has-feature">
                                <div class="mega-grid" style="--mega-cols: 3;">
                                <div class="mega-col">
                                    <div class="mega-title">Products</div>
                                    <a class="mega-link" href="/app/products-list">
                                        <span class="mega-icon"><i class="bi bi-box-seam"></i></span>
                                        <span class="mega-text"><strong>All products</strong><span>Catalog with stock and pricing</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-details">
                                        <span class="mega-icon"><i class="bi bi-card-text"></i></span>
                                        <span class="mega-text"><strong>Product details</strong><span>Single product view</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-create">
                                        <span class="mega-icon"><i class="bi bi-plus-circle"></i></span>
                                        <span class="mega-text"><strong>Add product</strong><span>Create a new catalog item</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-categories">
                                        <span class="mega-icon"><i class="bi bi-tags"></i></span>
                                        <span class="mega-text"><strong>Categories</strong><span>Organise departments</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-variants">
                                        <span class="mega-icon"><i class="bi bi-palette"></i></span>
                                        <span class="mega-text"><strong>Variants</strong><span>Sizes, colours and options</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-pricing">
                                        <span class="mega-icon"><i class="bi bi-currency-dollar"></i></span>
                                        <span class="mega-text"><strong>Pricing</strong><span>Price lists and margins</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Inventory</div>
                                    <a class="mega-link" href="/app/inventory-overview">
                                        <span class="mega-icon"><i class="bi bi-boxes"></i></span>
                                        <span class="mega-text"><strong>Inventory overview</strong><span>Value, health and turnover</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/stock-levels">
                                        <span class="mega-icon"><i class="bi bi-bar-chart-steps"></i></span>
                                        <span class="mega-text"><strong>Stock levels</strong><span>On-hand quantity by store</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/stock-adjustments">
                                        <span class="mega-icon"><i class="bi bi-sliders"></i></span>
                                        <span class="mega-text"><strong>Adjustments</strong><span>Counts, damages and corrections</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/stock-transfers">
                                        <span class="mega-icon"><i class="bi bi-arrow-left-right"></i></span>
                                        <span class="mega-text"><strong>Transfers</strong><span>Move stock between stores</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/low-stock-alerts">
                                        <span class="mega-icon"><i class="bi bi-exclamation-triangle"></i></span>
                                        <span class="mega-text"><strong>Low-stock alerts</strong><span>Items to reorder now</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/inventory-history">
                                        <span class="mega-icon"><i class="bi bi-clock-history"></i></span>
                                        <span class="mega-text"><strong>Movement history</strong><span>Every stock movement</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Master data</div>
                                    <a class="mega-link" href="/app/master/categories">
                                        <span class="mega-icon"><i class="bi bi-tags"></i></span>
                                        <span class="mega-text"><strong>Kategori</strong><span>Kelola kategori</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/brands">
                                        <span class="mega-icon"><i class="bi bi-award"></i></span>
                                        <span class="mega-text"><strong>Brand</strong><span>Kelola brand</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/units">
                                        <span class="mega-icon"><i class="bi bi-rulers"></i></span>
                                        <span class="mega-text"><strong>Satuan</strong><span>Kelola unit</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/payment-methods">
                                        <span class="mega-icon"><i class="bi bi-credit-card"></i></span>
                                        <span class="mega-text"><strong>Pembayaran</strong><span>Metode bayar</span></span>
                                    </a>
                                </div>
                                <a class="mega-feature" href="/app/low-stock-alerts">
                                    <span class="mega-feature-icon"><i class="bi bi-exclamation-triangle"></i></span>
                                    <span class="mega-feature-title">{{ \App\Models\Product::whereColumn('current_stock', '<=', 'min_stock')->count() }} items need reordering</span>
                                    <span class="mega-feature-text">Low-stock alerts are ready to turn into a purchase order.</span>
                                    <span class="mega-feature-cta">Review alerts <i class="bi bi-arrow-right"></i></span>
                                </a>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasPermission('view-pembelian'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-truck"></i><span>Purchasing</span></a>
                            <div class="dropdown-menu mega-menu">
                                <div class="mega-grid" style="--mega-cols: 2;">
                                <div class="mega-col">
                                    <div class="mega-title">Purchase orders</div>
                                    <a class="mega-link" href="/app/purchase-orders">
                                        <span class="mega-icon"><i class="bi bi-clipboard-check"></i></span>
                                        <span class="mega-text"><strong>Purchase orders</strong><span>Open and received POs</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/purchase-order-details">
                                        <span class="mega-icon"><i class="bi bi-clipboard-data"></i></span>
                                        <span class="mega-text"><strong>PO details</strong><span>Lines, receiving and payment</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/purchase-create">
                                        <span class="mega-icon"><i class="bi bi-clipboard-plus"></i></span>
                                        <span class="mega-text"><strong>Create PO</strong><span>Order stock from suppliers</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Suppliers</div>
                                    <a class="mega-link" href="/app/suppliers-list">
                                        <span class="mega-icon"><i class="bi bi-buildings"></i></span>
                                        <span class="mega-text"><strong>Supplier directory</strong><span>Vendors and terms</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/supplier-details">
                                        <span class="mega-icon"><i class="bi bi-building"></i></span>
                                        <span class="mega-text"><strong>Supplier profile</strong><span>History and performance</span></span>
                                    </a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasAnyPermission(['view-master-data', 'view-loyalitas', 'view-operasional', 'view-sistem', 'view-finance']))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-people"></i><span>People</span></a>
                            <div class="dropdown-menu mega-menu has-feature">
                                <div class="mega-grid" style="--mega-cols: 2;">
                                <div class="mega-col">
                                    <div class="mega-title">Customers</div>
                                    <a class="mega-link" href="/app/customers-list">
                                        <span class="mega-icon"><i class="bi bi-person-lines-fill"></i></span>
                                        <span class="mega-text"><strong>Customers</strong><span>Directory and lifetime value</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/customer-details">
                                        <span class="mega-icon"><i class="bi bi-person-badge"></i></span>
                                        <span class="mega-text"><strong>Customer profile</strong><span>History and loyalty</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/customer-create">
                                        <span class="mega-icon"><i class="bi bi-person-plus"></i></span>
                                        <span class="mega-text"><strong>Add customer</strong><span>Register a new customer</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/loyalty-program">
                                        <span class="mega-icon"><i class="bi bi-gem"></i></span>
                                        <span class="mega-text"><strong>Loyalty program</strong><span>Tiers, points and rewards</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/customer-groups">
                                        <span class="mega-icon"><i class="bi bi-diagram-3"></i></span>
                                        <span class="mega-text"><strong>Customer groups</strong><span>Segments and audiences</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Team & registers</div>
                                    <a class="mega-link" href="/app/employees-list">
                                        <span class="mega-icon"><i class="bi bi-person-workspace"></i></span>
                                        <span class="mega-text"><strong>Employees</strong><span>Staff directory</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/employee-details">
                                        <span class="mega-icon"><i class="bi bi-person-vcard"></i></span>
                                        <span class="mega-text"><strong>Employee profile</strong><span>Activity and performance</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/registers-list">
                                        <span class="mega-icon"><i class="bi bi-pc-display"></i></span>
                                        <span class="mega-text"><strong>Registers</strong><span>POS terminals and drawers</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/cash-management">
                                        <span class="mega-icon"><i class="bi bi-cash-stack"></i></span>
                                        <span class="mega-text"><strong>Cash management</strong><span>Drawer counts and movements</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/shift-management">
                                        <span class="mega-icon"><i class="bi bi-calendar-week"></i></span>
                                        <span class="mega-text"><strong>Shifts</strong><span>Rotas and register closing</span></span>
                                    </a>
                                </div>
                                <a class="mega-feature" href="/app/loyalty-program">
                                    <span class="mega-feature-icon"><i class="bi bi-gem"></i></span>
                                    <span class="mega-feature-title">Loyalty Rewards</span>
                                    <span class="mega-feature-text">{{ number_format(\App\Models\Customer::where('active', true)->count(), 0, ',', '.') }} loyalty members · grow repeat revenue.</span>
                                    <span class="mega-feature-cta">Open program <i class="bi bi-arrow-right"></i></span>
                                </a>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasPermission('view-laporan'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-pie-chart"></i><span>Reports</span></a>
                            <div class="dropdown-menu mega-menu mega-sm">
                                <div class="mega-grid" style="--mega-cols: 2;">
                                <div class="mega-col">
                                    <div class="mega-title">Analytics</div>
                                    <a class="mega-link" href="/app/reports-overview">
                                        <span class="mega-icon"><i class="bi bi-pie-chart"></i></span>
                                        <span class="mega-text"><strong>Reports overview</strong><span>All reports at a glance</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/sales-reports">
                                        <span class="mega-icon"><i class="bi bi-graph-up"></i></span>
                                        <span class="mega-text"><strong>Sales reports</strong><span>Daily, monthly and by channel</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/product-performance">
                                        <span class="mega-icon"><i class="bi bi-trophy"></i></span>
                                        <span class="mega-text"><strong>Product performance</strong><span>Best sellers and slow movers</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title" aria-hidden="true">&nbsp;</div>
                                    <a class="mega-link" href="/app/inventory-reports">
                                        <span class="mega-icon"><i class="bi bi-clipboard-pulse"></i></span>
                                        <span class="mega-text"><strong>Inventory reports</strong><span>Valuation and turnover</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/profit-margins">
                                        <span class="mega-icon"><i class="bi bi-percent"></i></span>
                                        <span class="mega-text"><strong>Profit & margins</strong><span>Gross profit analysis</span></span>
                                    </a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasAnyPermission(['view-marketing', 'view-loyalitas']))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"><i class="bi bi-megaphone"></i><span>Marketing</span></a>
                            <ul class="dropdown-menu nav-dropdown">
                                <li class="dd-heading">Promotions</li>
                                <li><a class="dropdown-item nav-dd-item" href="/app/discounts"><span class="dd-icon"><i class="bi bi-percent"></i></span><span><strong>Discounts</strong><small>Automatic discount rules</small></span></a></li>
                                <li><a class="dropdown-item nav-dd-item" href="/app/coupons"><span class="dd-icon"><i class="bi bi-ticket-perforated"></i></span><span><strong>Coupons</strong><small>Codes and redemptions</small></span></a></li>
                                <li><a class="dropdown-item nav-dd-item" href="/app/promotions"><span class="dd-icon"><i class="bi bi-megaphone"></i></span><span><strong>Campaigns</strong><small>Seasonal promotions</small></span></a></li>
                            </ul>
                        </li>
                        @endif
                        @if(auth()->user() && (auth()->user()->hasPermission('brand-manage') || auth()->user()->hasPermission('view-website')))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-globe"></i><span>Website</span></a>
                            <div class="dropdown-menu mega-menu">
                                <div class="mega-grid" style="--mega-cols: 3;">
                                <div class="mega-col">
                                    <div class="mega-title">Langkah 1 · Fondasi</div>
                                    <a class="mega-link" href="/app/website"><span class="mega-icon"><i class="bi bi-speedometer2"></i></span><span class="mega-text"><strong>Mulai di sini</strong><span>Dashboard + status website</span></span></a>
                                    <a class="mega-link" href="/app/website/brand"><span class="mega-icon"><i class="bi bi-palette"></i></span><span class="mega-text"><strong>1. Identitas brand</strong><span>Logo, warna, kontak</span></span></a>
                                    <a class="mega-link" href="/app/website/license"><span class="mega-icon"><i class="bi bi-key"></i></span><span class="mega-text"><strong>2. Status lisensi</strong><span>Aktivasi &amp; domain</span></span></a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Langkah 2 · Homepage</div>
                                    <a class="mega-link" href="/app/website/site"><span class="mega-icon"><i class="bi bi-sliders"></i></span><span class="mega-text"><strong>3. Builder homepage</strong><span>Hero, CTA, section, statistik</span></span></a>
                                    <a class="mega-link" href="/app/website/banners"><span class="mega-icon"><i class="bi bi-image"></i></span><span class="mega-text"><strong>4. Banner &amp; promo</strong><span>Hero, sidebar, popup</span></span></a>
                                    <a class="mega-link" href="/app/website/menus"><span class="mega-icon"><i class="bi bi-menu-button-wide"></i></span><span class="mega-text"><strong>5. Menu navigasi</strong><span>Header &amp; footer publik</span></span></a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Langkah 3 · Konten rutin</div>
                                    <a class="mega-link" href="/app/website/pages"><span class="mega-icon"><i class="bi bi-file-earmark-text"></i></span><span class="mega-text"><strong>6. Halaman</strong><span>Profil, syarat, promo</span></span></a>
                                    <a class="mega-link" href="/app/website/articles"><span class="mega-icon"><i class="bi bi-newspaper"></i></span><span class="mega-text"><strong>7. Artikel &amp; berita</strong><span>Blog &amp; pengumuman</span></span></a>
                                    <a class="mega-link" href="/app/website/media"><span class="mega-icon"><i class="bi bi-images"></i></span><span class="mega-text"><strong>8. Pustaka media</strong><span>Stok gambar &amp; file</span></span></a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasAnyPermission(['view-transaksi', 'view-finance', 'view-inventori', 'view-pembelian', 'view-master-data', 'view-operasional', 'view-sistem', 'view-integrasi', 'view-loyalitas', 'view-marketing']))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-tools"></i><span>Tools</span></a>
                            <div class="dropdown-menu mega-menu">
                                <div class="mega-grid" style="--mega-cols: 3;">
                                <div class="mega-col">
                                    <div class="mega-title">Penjualan &amp; Kasir</div>
                                    <a class="mega-link" href="/app/marketplace-orders"><span class="mega-icon"><i class="bi bi-bag"></i></span><span class="mega-text"><strong>Marketplace orders</strong><span>Pesanan marketplace</span></span></a>
                                    <a class="mega-link" href="/app/installments"><span class="mega-icon"><i class="bi bi-credit-card-2-front"></i></span><span class="mega-text"><strong>Cicilan</strong><span>Penjualan cicilan</span></span></a>
                                    <a class="mega-link" href="/app/customer-deposits"><span class="mega-icon"><i class="bi bi-piggy-bank"></i></span><span class="mega-text"><strong>Deposit pelanggan</strong><span>Saldo deposit</span></span></a>
                                    <a class="mega-link" href="/app/attendances"><span class="mega-icon"><i class="bi bi-fingerprint"></i></span><span class="mega-text"><strong>Absensi</strong><span>Kehadiran tim</span></span></a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Keuangan &amp; Akuntansi</div>
                                    <a class="mega-link" href="/app/accounts"><span class="mega-icon"><i class="bi bi-journal-bookmark"></i></span><span class="mega-text"><strong>Akun perkiraan</strong><span>Chart of accounts</span></span></a>
                                    <a class="mega-link" href="/app/journal-entries"><span class="mega-icon"><i class="bi bi-journal-text"></i></span><span class="mega-text"><strong>Jurnal umum</strong><span>Journal entries</span></span></a>
                                    <a class="mega-link" href="/app/expenses"><span class="mega-icon"><i class="bi bi-wallet2"></i></span><span class="mega-text"><strong>Pengeluaran</strong><span>Expenses</span></span></a>
                                    <a class="mega-link" href="/app/budgets"><span class="mega-icon"><i class="bi bi-pie-chart"></i></span><span class="mega-text"><strong>Anggaran</strong><span>Budgets</span></span></a>
                                    <a class="mega-link" href="/app/company-assets"><span class="mega-icon"><i class="bi bi-building"></i></span><span class="mega-text"><strong>Aset perusahaan</strong><span>Fixed assets</span></span></a>
                                    <a class="mega-link" href="/app/bank-statements"><span class="mega-icon"><i class="bi bi-bank"></i></span><span class="mega-text"><strong>Rekonsiliasi bank</strong><span>Bank statements</span></span></a>
                                    <a class="mega-link" href="/app/exchange-rates"><span class="mega-icon"><i class="bi bi-currency-exchange"></i></span><span class="mega-text"><strong>Kurs mata uang</strong><span>Exchange rates</span></span></a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Produksi &amp; Utilitas</div>
                                    <a class="mega-link" href="/app/consignments"><span class="mega-icon"><i class="bi bi-boxes"></i></span><span class="mega-text"><strong>Konsinyasi</strong><span>Consignment stock</span></span></a>
                                    <a class="mega-link" href="/app/purchase-requisitions"><span class="mega-icon"><i class="bi bi-clipboard-plus"></i></span><span class="mega-text"><strong>Permintaan pembelian</strong><span>Purchase requests</span></span></a>
                                    <a class="mega-link" href="/app/supplier-contracts"><span class="mega-icon"><i class="bi bi-file-earmark-text"></i></span><span class="mega-text"><strong>Kontrak supplier</strong><span>Supplier contracts</span></span></a>
                                    <a class="mega-link" href="/app/supplier-ratings"><span class="mega-icon"><i class="bi bi-star"></i></span><span class="mega-text"><strong>Rating supplier</strong><span>Supplier ratings</span></span></a>
                                    <a class="mega-link" href="/app/raw-materials"><span class="mega-icon"><i class="bi bi-basket"></i></span><span class="mega-text"><strong>Bahan baku</strong><span>Raw materials</span></span></a>
                                    <a class="mega-link" href="/app/assembly-orders"><span class="mega-icon"><i class="bi bi-tools"></i></span><span class="mega-text"><strong>Perakitan</strong><span>Assembly orders</span></span></a>
                                    <a class="mega-link" href="/app/bin-locations"><span class="mega-icon"><i class="bi bi-grid-1x2"></i></span><span class="mega-text"><strong>Lokasi bin</strong><span>Bin locations</span></span></a>
                                    <a class="mega-link" href="/app/serial-numbers"><span class="mega-icon"><i class="bi bi-upc"></i></span><span class="mega-text"><strong>Nomor seri</strong><span>Serial / IMEI</span></span></a>
                                    <a class="mega-link" href="/app/unit-conversions"><span class="mega-icon"><i class="bi bi-arrow-left-right"></i></span><span class="mega-text"><strong>Konversi satuan</strong><span>Unit conversions</span></span></a>
                                    <a class="mega-link" href="/app/providers"><span class="mega-icon"><i class="bi bi-plug"></i></span><span class="mega-text"><strong>Payment gateway</strong><span>Provider config</span></span></a>
                                    <a class="mega-link" href="/app/cetak-label"><span class="mega-icon"><i class="bi bi-printer"></i></span><span class="mega-text"><strong>Cetak label</strong><span>Barcode labels</span></span></a>
                                    <a class="mega-link" href="/app/stock-take-mobile"><span class="mega-icon"><i class="bi bi-phone"></i></span><span class="mega-text"><strong>Stok opname HP</strong><span>Mobile stock count</span></span></a>
                                    <a class="mega-link" href="/app/broadcast-wa"><span class="mega-icon"><i class="bi bi-whatsapp"></i></span><span class="mega-text"><strong>Broadcast WA</strong><span>WhatsApp blast</span></span></a>
                                    <a class="mega-link" href="/app/notifications"><span class="mega-icon"><i class="bi bi-bell"></i></span><span class="mega-text"><strong>Notifikasi</strong><span>System notifications</span></span></a>
                                    <a class="mega-link" href="/app/blog-posts"><span class="mega-icon"><i class="bi bi-newspaper"></i></span><span class="mega-text"><strong>Artikel blog</strong><span>Website content</span></span></a>
                                    <a class="mega-link" href="/app/audit-logs"><span class="mega-icon"><i class="bi bi-shield-check"></i></span><span class="mega-text"><strong>Audit log</strong><span>Activity trail</span></span></a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && auth()->user()->hasAnyPermission(['view-master-data', 'view-sistem', 'brand-manage', 'view-website', 'license-manage']))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-auto-close="outside" aria-expanded="false"><i class="bi bi-gear"></i><span>Admin</span></a>
                            <div class="dropdown-menu mega-menu">
                                <div class="mega-grid" style="--mega-cols: 3;">
                                <div class="mega-col">
                                    <div class="mega-title">Administration</div>
                                    <a class="mega-link" href="/app/stores-list">
                                        <span class="mega-icon"><i class="bi bi-shop-window"></i></span>
                                        <span class="mega-text"><strong>Stores & branches</strong><span>Locations and hours</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/team/users">
                                        <span class="mega-icon"><i class="bi bi-person-gear"></i></span>
                                        <span class="mega-text"><strong>Users & tim</strong><span>Kelola pengguna & akses</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/team/undangan">
                                        <span class="mega-icon"><i class="bi bi-envelope-plus"></i></span>
                                        <span class="mega-text"><strong>Undangan tim</strong><span>Undang via email</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/team/roles">
                                        <span class="mega-icon"><i class="bi bi-key"></i></span>
                                        <span class="mega-text"><strong>Hak akses role</strong><span>Matriks permission</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Master data</div>
                                    <a class="mega-link" href="/app/master/categories">
                                        <span class="mega-icon"><i class="bi bi-tags"></i></span>
                                        <span class="mega-text"><strong>Kategori</strong><span>Kelola kategori</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/brands">
                                        <span class="mega-icon"><i class="bi bi-award"></i></span>
                                        <span class="mega-text"><strong>Brand</strong><span>Kelola brand</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/units">
                                        <span class="mega-icon"><i class="bi bi-rulers"></i></span>
                                        <span class="mega-text"><strong>Satuan</strong><span>Kelola unit</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/master/payment-methods">
                                        <span class="mega-icon"><i class="bi bi-credit-card"></i></span>
                                        <span class="mega-text"><strong>Pembayaran</strong><span>Metode bayar</span></span>
                                    </a>
                                </div>
                                <div class="mega-col">
                                    <div class="mega-title">Settings</div>
                                    <a class="mega-link" href="/app/settings-general">
                                        <span class="mega-icon"><i class="bi bi-sliders2"></i></span>
                                        <span class="mega-text"><strong>General settings</strong><span>Business, tax and receipts</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/settings-appearance">
                                        <span class="mega-icon"><i class="bi bi-palette2"></i></span>
                                        <span class="mega-text"><strong>Appearance</strong><span>Theme and layout</span></span>
                                    </a>
                                    <a class="mega-link" href="/app/profile">
                                        <span class="mega-icon"><i class="bi bi-person-circle"></i></span>
                                        <span class="mega-text"><strong>My profile</strong><span>Account and preferences</span></span>
                                    </a>
                                </div>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if(auth()->user() && (auth()->user()->hasPermission('brand-manage') || auth()->user()->hasPermission('view-website') || auth()->user()->hasPermission('view-sistem')))
                        <li class="nav-item">
                            <a class="nav-link" href="/app/master/categories"><i class="bi bi-grid"></i><span>Master Data</span></a>
                        </li>
                        @endif
                    </ul>
                </div>
            </nav>
