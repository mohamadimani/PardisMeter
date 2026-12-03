<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Support\Locales;
use App\Support\Seo;
use App\Support\SiteSettings;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /** Articles per list page: five full rows of the three-column grid. */
    protected const PER_PAGE = 15;

    public function index(Request $request, string $locale)
    {
        $articles = Article::query()->published()->translatedIn()
            ->with('category')
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $seo = Seo::make()
            ->title(__('site.articles.index_title'))
            ->description(__('site.articles.index_sub'))
            ->alternatesForRoute('articles.index');

        return view('pages.articles.index', compact('articles', 'seo'));
    }

    public function show(string $locale, string $slug)
    {
        $article = Article::query()->published()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        // Fast view counter that bypasses model events.
        Article::whereKey($article->getKey())->increment('views');

        $related = Article::query()->published()->translatedIn()
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->latest('published_at')->take(3)->get();

        $seo = $this->buildArticleSeo($article, $locale);

        return view('pages.articles.show', compact('article', 'related', 'seo'));
    }

    public function category(string $locale, string $slug)
    {
        $category = Category::query()->type('article')->active()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        $articles = $category->articles()->published()->translatedIn()
            ->with('category')
            ->latest('published_at')->paginate(self::PER_PAGE)->withQueryString();

        $seo = Seo::make()
            ->title($category->getTranslation('meta_title', $locale, false) ?: $category->getTranslation('name', $locale))
            ->description($category->getTranslation('meta_description', $locale, false) ?: $category->getTranslation('description', $locale, false))
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $category->getUrl($l)])->all());

        return view('pages.articles.category', compact('category', 'articles', 'seo'));
    }

    public function tag(string $locale, string $slug)
    {
        $tag = Tag::query()->where("slug->{$locale}", $slug)->firstOrFail();

        $articles = $tag->articles()->published()->translatedIn()
            ->with('category')
            ->latest('published_at')->paginate(self::PER_PAGE)->withQueryString();

        $seo = Seo::make()
            ->title($tag->getTranslation('name', $locale))
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $tag->getUrl($l)])->all());

        return view('pages.articles.tag', compact('tag', 'articles', 'seo'));
    }

    protected function buildArticleSeo(Article $article, string $locale): Seo
    {
        $title = $article->getTranslation('meta_title', $locale, false) ?: $article->getTranslation('title', $locale);
        $description = $article->getTranslation('meta_description', $locale, false) ?: $article->excerptOrTrimmedBody(30);
        $image = $article->og_image ?: $article->featured_image;
        $siteName = SiteSettings::get('site_name', config('app.name'));

        $seo = Seo::make()
            ->title($title)
            ->description($description)
            ->keywords($article->getTranslation('meta_keywords', $locale, false))
            ->image($image)
            ->type('article')
            ->noindex(! $article->is_indexable)
            ->canonical($article->canonical_url ?: null)
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $article->getUrl($l)])->all());

        // Article structured data
        $seo->schema([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article->getTranslation('title', $locale),
            'description' => $description,
            'image' => $seo->resolvedImage() ? [$seo->resolvedImage()] : [],
            'datePublished' => optional($article->published_at)->toIso8601String(),
            'dateModified' => optional($article->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $article->author?->name ?: $siteName,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => SiteSettings::get('logo') ? [
                    '@type' => 'ImageObject',
                    'url' => \Illuminate\Support\Facades\Storage::disk('public')->url(SiteSettings::get('logo')),
                ] : null,
            ],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $article->getUrl($locale)],
        ]);

        // Breadcrumb structured data
        $crumbs = [
            ['name' => __('site.nav.home'), 'url' => route('home', ['locale' => $locale])],
            ['name' => __('site.nav.articles'), 'url' => route('articles.index', ['locale' => $locale])],
        ];
        if ($article->category) {
            $crumbs[] = ['name' => $article->category->getTranslation('name', $locale), 'url' => $article->category->getUrl($locale)];
        }
        $crumbs[] = ['name' => $article->getTranslation('title', $locale), 'url' => $article->getUrl($locale)];

        $seo->schema([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->map(fn ($c, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['name'],
                'item' => $c['url'],
            ])->all(),
        ]);

        return $seo;
    }
}
