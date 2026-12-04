<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CmsArticle;
use App\Models\CmsPage;
use App\Models\SystemSetting;

class CmsController extends Controller
{
    private function cmsEnabled(): bool
    {
        try {
            return SystemSetting::getBool('cms_enabled', true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** GET /halaman/{slug} */
    public function page(string $slug)
    {
        abort_unless($this->cmsEnabled(), 404);

        $page = CmsPage::where('slug', $slug)->published()->firstOrFail();

        return view('pages.cms-page', ['page' => $page]);
    }

    /** GET /artikel/{slug} */
    public function article(string $slug)
    {
        abort_unless($this->cmsEnabled(), 404);

        $article = CmsArticle::with('category')->where('slug', $slug)->published()->firstOrFail();
        $related = CmsArticle::with('category')
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->published()->orderByDesc('published_at')->limit(3)->get();

        return view('pages.cms-article', ['article' => $article, 'related' => $related]);
    }
}
