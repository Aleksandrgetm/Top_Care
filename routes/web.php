<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\BeforeAfterItemController;
use App\Http\Controllers\Admin\CalculatorController;
use App\Http\Controllers\Admin\GalleryImageController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\CalculatorRequestController;
use App\Http\Controllers\ContactController;
use App\Models\BeforeAfterItem;
use App\Models\GalleryImage;
use App\Models\Page;
use App\Support\Calculator;
use App\Support\Seo;
use App\Support\SoroBlog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

Route::get('/sitemap.xml', function (SoroBlog $blog) {
    $urls = collect(config('seo.pages'))
        ->map(fn (array $meta, string $path) => [
            'loc' => Seo::url($path),
            'lastmod' => null,
            'changefreq' => $meta['changefreq'] ?? 'monthly',
            'priority' => $meta['priority'] ?? '0.5',
        ])
        ->values();

    foreach ($blog->articles() ?? [] as $article) {
        $urls->push([
            'loc' => Seo::url('/blogs').'?post='.$article['slug'],
            'lastmod' => isset($article['isoDate']) ? substr((string) $article['isoDate'], 0, 10) : null,
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ]);
    }

    return response()
        ->view('sitemap', ['urls' => $urls])
        ->header('Content-Type', 'application/xml');
})->name('sitemap');

foreach (config('seo.pages') as $path => $meta) {
    Route::get($path, function (Request $request, SoroBlog $blog) use ($path, $meta) {
        $pageSlug = $meta['page_slug'] ?? null;
        $defaults = $pageSlug ? (config("site_pages.pages.{$pageSlug}.defaults") ?? []) : [];
        $page = $pageSlug && Schema::hasTable('pages')
            ? Page::query()->where('slug', $pageSlug)->first()
            : null;
        $galleryImages = $pageSlug === 'galerija' && Schema::hasTable('gallery_images')
            ? GalleryImage::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('created_at')
                ->get(['title', 'category', 'image'])
                ->map(fn (GalleryImage $image) => [
                    'title' => $image->title,
                    'category' => $image->category,
                    'image' => $image->image,
                ])
                ->values()
                ->all()
            : [];
        $beforeAfterItems = $pageSlug === 'pirms-pec' && Schema::hasTable('before_after_items')
            ? BeforeAfterItem::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (BeforeAfterItem $item) => [
                    'title' => $item->title,
                    'description' => $item->description,
                    'image' => $item->image ?: $item->before_image,
                ])
                ->values()
                ->all()
            : [];

        $seo = Seo::forPage($path, $meta);

        if ($path === '/blogs' && $request->query->has('post')) {
            $slug = $request->query('post');
            $article = is_string($slug) ? $blog->article($slug) : false;

            abort_if($article === false, 404);

            // Soro unreachable: keep the list metadata, and let Soro's script
            // set the article canonical in the browser.
            $seo = $article === null
                ? [...$seo, 'canonicalUrl' => null]
                : Seo::forArticle($article);
        }

        $isCalculator = $path === '/kalkulators';

        return view('welcome', [
            ...$seo,
            'calculator' => $isCalculator ? [
                'settings' => Calculator::settings(),
                'categories' => Calculator::publicData(),
            ] : null,
            'pageSlug' => $pageSlug,
            'pageContent' => array_replace($defaults, $page?->content ?? []),
            'galleryImages' => $galleryImages,
            'beforeAfterItems' => $beforeAfterItems,
        ]);
    });
}

Route::post('/contact', [ContactController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');

Route::post('/kalkulators/pieprasijums', [CalculatorRequestController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('calculator.request');

Route::post('/kalkulators/pdf', [CalculatorRequestController::class, 'pdf'])
    ->middleware('throttle:20,1')
    ->name('calculator.pdf');

Route::get('/dev/test-mail', [ContactController::class, 'testMail'])
    ->name('dev.test-mail');

Route::get('/media/{path}', function (string $path) {
    abort_unless(
        str_starts_with($path, 'pages/')
        || str_starts_with($path, 'gallery/')
        || str_starts_with($path, 'before-after/')
        || str_starts_with($path, 'pricelist/'),
        404
    );
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('media.public');

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::redirect('/', '/admin/pages')->name('admin.dashboard');
        Route::get('/pages', [PageController::class, 'index'])->name('admin.pages.index');
        Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('admin.pages.edit');
        Route::put('/pages/{page}', [PageController::class, 'update'])->name('admin.pages.update');
        Route::get('/gallery-images', [GalleryImageController::class, 'index'])->name('admin.gallery-images.index');
        Route::post('/gallery-images', [GalleryImageController::class, 'store'])->name('admin.gallery-images.store');
        Route::put('/gallery-images/{galleryImage}', [GalleryImageController::class, 'update'])->name('admin.gallery-images.update');
        Route::delete('/gallery-images/{galleryImage}', [GalleryImageController::class, 'destroy'])->name('admin.gallery-images.destroy');
        Route::get('/before-after-items', [BeforeAfterItemController::class, 'index'])->name('admin.before-after-items.index');
        Route::post('/before-after-items', [BeforeAfterItemController::class, 'store'])->name('admin.before-after-items.store');
        Route::put('/before-after-items/{beforeAfterItem}', [BeforeAfterItemController::class, 'update'])->name('admin.before-after-items.update');
        Route::delete('/before-after-items/{beforeAfterItem}', [BeforeAfterItemController::class, 'destroy'])->name('admin.before-after-items.destroy');
        Route::get('/calculator', [CalculatorController::class, 'index'])->name('admin.calculator.index');
        Route::put('/calculator/settings', [CalculatorController::class, 'updateSettings'])->name('admin.calculator.settings.update');
        Route::post('/calculator/prices/adjust', [CalculatorController::class, 'adjustPrices'])->name('admin.calculator.prices.adjust');
        Route::post('/calculator/categories', [CalculatorController::class, 'storeCategory'])->name('admin.calculator.categories.store');
        Route::get('/calculator/categories/{category}', [CalculatorController::class, 'editCategory'])->name('admin.calculator.categories.edit');
        Route::put('/calculator/categories/{category}', [CalculatorController::class, 'updateCategory'])->name('admin.calculator.categories.update');
        Route::delete('/calculator/categories/{category}', [CalculatorController::class, 'destroyCategory'])->name('admin.calculator.categories.destroy');
        Route::post('/calculator/categories/{category}/sections', [CalculatorController::class, 'storeSection'])->name('admin.calculator.sections.store');
        Route::delete('/calculator/sections/{section}', [CalculatorController::class, 'destroySection'])->name('admin.calculator.sections.destroy');
        Route::post('/calculator/sections/{section}/items', [CalculatorController::class, 'storeItem'])->name('admin.calculator.items.store');
        Route::delete('/calculator/items/{item}', [CalculatorController::class, 'destroyItem'])->name('admin.calculator.items.destroy');
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');
    });
});
