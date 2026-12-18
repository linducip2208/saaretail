<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Single UI Tillora: semua halaman GET /admin/* diarahkan ke padanan
 * Tillora di /app/*. Panel admin lama tidak lagi menjadi navigasi pengguna.
 *
 * - Hanya GET/HEAD yang dialihkan (halaman). Aksi POST/PUT/DELETE
 *   (logout, unduhan) tetap lolos agar tidak merusak aksi
 *   yang sudah berjalan.
 * - Akun nonaktif tetap ditolak 403 (paritas dengan gate sebelumnya).
 * - Query string tidak diteruskan; target Tillora memuat ulang datanya
 *   sendiri dari database.
 */
class RedirectAdminToTillora
{
    /** @return array<string,string> segmen admin -> target /app */
    public static function map(): array
    {
        return [
            '' => '/app',
            'login' => '/login',
            // Katalog & inventori
            'products' => '/app/products-list',
            'products/create' => '/app/product-create',
            // Penjualan
            'orders' => '/app/sales-list',
            // People
            'customers' => '/app/customers-list',
            'customers/create' => '/app/customer-create',
            'suppliers' => '/app/suppliers-list',
            // Pembelian
            'purchase-orders' => '/app/purchase-orders',
            'purchase-orders/create' => '/app/purchase-create',
            // Master data (fungsional penuh di Tillora)
            'categories' => '/app/master/categories',
            'brands' => '/app/master/brands',
            'units' => '/app/master/units',
            'payment-methods' => '/app/master/payment-methods',
            // Finance (CRUD Tillora di /app/finance/*)
            'accounts' => '/app/accounts',
            'journal-entries' => '/app/journal-entries',
            'expenses' => '/app/expenses',
            'budgets' => '/app/budgets',
            'assets/company-assets' => '/app/company-assets',
            'bank-statements' => '/app/bank-statements',
            'exchange-rates' => '/app/exchange-rates',
            'installments' => '/app/installments',
            'customer-deposits' => '/app/customer-deposits',
            // Supply & produksi (CRUD Tillora di /app/supply/*)
            'purchase-requisitions' => '/app/purchase-requisitions',
            'supplier-contracts' => '/app/supplier-contracts',
            'supplier-ratings' => '/app/supplier-ratings',
            'consignments' => '/app/consignments',
            'raw-materials' => '/app/raw-materials',
            'assembly-orders' => '/app/assembly-orders',
            'bin-locations' => '/app/bin-locations',
            'serial-numbers' => '/app/serial-numbers',
            'unit-conversions' => '/app/unit-conversions',
            'write-offs' => '/app/stock-adjustments',
            // Promo & loyalitas (CRUD Tillora di /app/promo/*)
            'discount-templates' => '/app/discounts',
            'volume-pricings' => '/app/discounts',
            'gift-cards' => '/app/coupons',
            'bundles' => '/app/promotions',
            'product-variants' => '/app/product-variants',
            'membership-tiers' => '/app/loyalty-program',
            'loyalty-rewards' => '/app/loyalty-program',
            // Retur (CRUD Tillora di /app/sales/*)
            'returs' => '/app/sales-returns',
            'supplier-returns' => '/app/supplier-returns',
            // Operasional & sistem (CRUD Tillora di /app/ops/*)
            'attendances' => '/app/attendances',
            'providers' => '/app/providers',
            'outlets' => '/app/stores-list',
            'customer-groups' => '/app/customer-groups',
            // Tim & hak akses
            'users' => '/app/team/users',
            'roles' => '/app/team/roles',
            'permissions' => '/app/team/roles',
            // Website & brand (CMS penuh di Tillora)
            'blog-posts' => '/app/blog-posts',
            'blog-categories' => '/app/blog-posts',
            'cms-pages' => '/app/website/pages',
            'cms-articles' => '/app/website/articles',
            'cms-categories' => '/app/website/articles',
            'cms-banners' => '/app/website/banners',
            'cms-menus' => '/app/website/menus',
            'cms-media' => '/app/website/media',
            'brand-identity' => '/app/website/brand',
            'website-settings' => '/app/website/site',
            'license-status' => '/app/website/license',
            // Toko & utilitas
            'image-progress' => '/app/image-progress',
        ];
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin*')) {
            return $next($request);
        }

        if (! $request->isMethodCacheable()) {
            return $next($request);
        }

        if (auth()->check() && auth()->user()?->active === false) {
            abort(403, 'Akun nonaktif.');
        }

        $path = trim($request->path(), '/');

        // Alias Admin Platform SaaS: /admin/platform/* -> /saas/*.
        if ($path === 'admin/platform' || str_starts_with($path, 'admin/platform/')) {
            $rest = ltrim(substr($path, strlen('admin/platform')), '/');

            return redirect('/saas'.($rest !== '' ? '/'.$rest : ''));
        }

        $rest = $path === 'admin' ? '' : substr($path, strlen('admin/'));
        $segments = $rest === '' ? [] : explode('/', $rest);
        $key = $segments[0] ?? '';
        if (($segments[1] ?? null) === 'create') {
            $key .= '/create';
        }

        // Kompatibilitas: struk lama /admin/orders/{id}/receipt (+ query
        // ?size=..&reprint=..) -> kanonis /app/... dengan query utuh.
        if ($key === 'orders' && ($segments[2] ?? null) === 'receipt' && isset($segments[1])) {
            $qs = $request->getQueryString();

            return redirect()->to('/app/orders/'.$segments[1].'/receipt'.($qs ? '?'.$qs : ''));
        }

        $target = self::map()[$key] ?? self::map()[$rest] ?? '/app';

        return redirect($target);
    }
}
