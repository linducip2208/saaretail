<?php

namespace App\Http\Controllers;

use App\Services\Docs\DocsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function __construct(private DocsService $docs) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $sections = $this->docs->grouped();
        $articles = $this->docs->articles();
        $results = $query !== '' ? $this->docs->search($query) : [];
        $demoAccounts = $this->demoAccounts();
        $screenshots = $this->docs->screenshotCount();

        return view('docs.index', [
            'navSections' => $sections,
            'sections' => $sections,
            'articles' => $articles,
            'results' => $results,
            'query' => $query,
            'demoAccounts' => $demoAccounts,
            'stats' => [
                'articles' => count($articles),
                'screenshots' => $screenshots,
                'sections' => count($sections),
                'demo' => count($demoAccounts),
            ],
            'featured' => config('docs.featured', []),
            'pageTitle' => config('docs.title', 'Dokumentasi SAARetail'),
            'pageDescription' => config('docs.description', ''),
            'canonical' => route('docs'),
            'currentSection' => null,
            'currentPath' => null,
            'toc' => [],
        ]);
    }

    public function section(string $section): View
    {
        $meta = $this->docs->section($section);
        abort_if($meta === null, 404);

        return view('docs.section', [
            'navSections' => $this->docs->grouped(),
            'section' => $meta,
            'pageTitle' => $meta['title'].' — Dokumentasi SAARetail',
            'pageDescription' => $meta['description'] ?? '',
            'canonical' => route('docs.section', [$section]),
            'currentSection' => $section,
            'currentPath' => null,
            'toc' => [],
        ]);
    }

    public function show(string $section, string $slug): View
    {
        $article = $this->docs->find($section, $slug);
        abort_if($article === null, 404);

        return view('docs.article', [
            'navSections' => $this->docs->grouped(),
            'article' => $article,
            'neighbors' => $this->docs->neighbors($section, $slug),
            'pageTitle' => $article['title'].' — Dokumentasi SAARetail',
            'pageDescription' => $article['description'] ?: config('docs.description', ''),
            'canonical' => route('docs.show', [$section, $slug]),
            'currentSection' => $section,
            'currentPath' => $section.'/'.$slug,
            'toc' => $article['toc'],
        ]);
    }

    /**
     * Kredensial demo hanya tampil di instance demo/local/testing.
     *
     * @return array<int,array<string,string>>
     */
    protected function demoAccounts(): array
    {
        if (! \App\Support\DemoMode::enabled()) {
            return [];
        }

        return [
            [
                'role' => 'Owner',
                'email' => 'owner@pos-retail.test',
                'password' => 'password',
                'scope' => 'Akses penuh — semua outlet, semua laporan, pengaturan sistem, approval transaksi',
            ],
            [
                'role' => 'Manager',
                'email' => 'manager@pos-retail.test',
                'password' => 'password',
                'scope' => 'Kelola data master, laporan, approval transaksi, manajemen tim',
            ],
            [
                'role' => 'Admin',
                'email' => 'admin@pos-retail.test',
                'password' => 'password',
                'scope' => 'Kelola data master, transaksi, inventori, laporan harian',
            ],
            [
                'role' => 'Kasir',
                'email' => 'kasir@pos-retail.test',
                'password' => 'password',
                'scope' => 'Transaksi penjualan, scan barcode, cetak struk, lihat produk & stok',
            ],
            [
                'role' => 'Gudang',
                'email' => 'gudang@pos-retail.test',
                'password' => 'password',
                'scope' => 'Kelola stok, stock opname, purchase order, transfer stok, mutasi',
            ],
        ];
    }
}
