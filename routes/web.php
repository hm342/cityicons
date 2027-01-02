<?php

use App\Http\Controllers\Admin\AdBannerController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\CitySectionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomepageSectionController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\MagazineEditionController;
use App\Http\Controllers\Admin\MediaKitController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\NominationController;
use App\Http\Controllers\Admin\NominationFieldController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PersonController;
use App\Http\Controllers\Admin\PolicyController as AdminPolicyController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleFrontendController;
use App\Http\Controllers\BrandFrontendController;
use App\Http\Controllers\CityFrontendController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MagazineFrontendController;
use App\Http\Controllers\PageFrontendController;
use App\Http\Controllers\PublicAdController;
use App\Http\Controllers\PublicInquiryController;
use App\Http\Controllers\PublicNewsletterController;
use App\Http\Controllers\PublicNominationController;
use App\Http\Controllers\SearchFrontendController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ── 0. SEO DISCOVERY & PUBLIC STORAGE FALLBACK ──────────────────
Route::get('/sitemap.xml', [SitemapController::class, 'xml'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Fallback for /storage/* when webroot symlink is unavailable (e.g. Hostinger flat public_html)
Route::get('/storage/{path}', function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
        abort(404);
    }

    $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'pdf', 'mp3', 'mp4'];
    if ($ext === '' || !in_array($ext, $allowedExtensions, true)) {
        abort(404);
    }

    $disk = Storage::disk('public');
    $baseRoot = realpath($disk->path(''));
    $fullPath = $baseRoot ? realpath($disk->path($clean)) : false;
    if ($baseRoot === false || $fullPath === false || !str_starts_with($fullPath, $baseRoot . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
        abort(404);
    }

    $headers = [
        'Cache-Control' => 'public, max-age=2592000',
        'X-Content-Type-Options' => 'nosniff',
    ];
    if ($ext === 'pdf') {
        $headers['Content-Security-Policy'] = "sandbox; default-src 'none'";
    }

    return response()->file($fullPath, $headers);
})->where('path', '.*')->name('storage.public');

// ── 1. MAIN HOMEPAGE: ALL-INDIA CITYICONS PORTAL ────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// ── 2. GLOBAL / MAIN SITE INFORMATION & INTERACTION ─────────────
Route::get('/about', [PageFrontendController::class, 'about'])->name('about');
Route::get('/contact', [PageFrontendController::class, 'contact'])->name('contact');

Route::post('/contact', [PublicInquiryController::class, 'storeContact'])->name('contact.submit')->middleware('throttle:10,1');
Route::get('/advertise', [PublicInquiryController::class, 'advertise'])->name('advertise');
Route::get('/advertise-with-us', [PublicInquiryController::class, 'advertise'])->name('advertise.alias');
Route::post('/advertise', [PublicInquiryController::class, 'storeAdvertise'])->name('advertise.submit')->middleware('throttle:10,1');
Route::get('/media-kit/{id}/download', [PublicInquiryController::class, 'downloadMediaKit'])->whereNumber('id')->middleware('throttle:30,1')->name('media-kit.download');
Route::get('/ad/{id}', [PublicAdController::class, 'redirect'])->whereNumber('id')->middleware('throttle:60,1')->name('ad.redirect');

Route::get('/search', [SearchFrontendController::class, 'search'])->middleware('throttle:60,1')->name('search');

Route::get('/policies/{slug?}', [PageFrontendController::class, 'policy'])->name('policy.show');

// National Editorial Archives & Portals
Route::get('/nominate', [PublicNominationController::class, 'cityNominate'])->name('nominate');
Route::get('/stories', [ArticleFrontendController::class, 'stories'])->name('stories');
Route::get('/category/{slug}', [ArticleFrontendController::class, 'category'])->name('category.show');
Route::get('/icons', [DirectoryController::class, 'icons'])->name('icons');
Route::get('/rising', [DirectoryController::class, 'rising'])->name('rising');
Route::get('/the-list', [DirectoryController::class, 'theList'])->name('the-list');
Route::get('/magazine', [MagazineFrontendController::class, 'index'])->name('magazine');
Route::get('/featured-brands', [BrandFrontendController::class, 'index'])->name('brands');
Route::get('/p/{slug}', [PageFrontendController::class, 'show'])->name('custom-page.show');
Route::get('/page/{slug}', [PageFrontendController::class, 'show'])->name('custom-page.alias');

Route::post('/nominate', [PublicNominationController::class, 'store'])->name('nominate.submit')->middleware('throttle:5,1');
Route::post('/newsletter', [PublicNewsletterController::class, 'store'])->name('newsletter.submit')->middleware('throttle:10,1');
Route::post('/subscribe', [PublicNewsletterController::class, 'store'])->name('subscribe.submit')->middleware('throttle:10,1');
Route::get('/unsubscribe/{token}', [PublicNewsletterController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('newsletter.unsubscribe');

// ── 3. UNIVERSAL READERS (PERSON PROFILES & ARTICLES) ───────────
Route::get('/person/{slug}', [DirectoryController::class, 'showPerson'])->name('person.show');
Route::get('/icon/{slug}', [DirectoryController::class, 'showPerson'])->name('icon.show');
Route::get('/article', [ArticleFrontendController::class, 'show'])->name('article.show.query');
Route::get('/article/{id}', [ArticleFrontendController::class, 'show'])->name('article.show');

// ── 4. ADMIN PANEL ROUTES (Registered before dynamic /{city} wildcard) ──
Route::prefix('admin')->name('admin.')->group(function (): void {
    // Guest Auth
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Protected Admin Routes
    Route::middleware(['admin'])->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // City Switcher Workspace (Restricted internally to user's allowed cities)
        Route::match(['get', 'post'], '/switch-city/{id?}', [CityController::class, 'switchCity'])->middleware('throttle:30,1')->name('switch-city');

        // Articles & Stories (Granular permission checks per operation)
        Route::middleware(['permission:articles.view'])->get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::middleware(['permission:articles.create'])->group(function (): void {
            Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
            Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        });
        Route::middleware(['permission:articles.edit'])->group(function (): void {
            Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show');
            Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
            Route::put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
            Route::patch('/articles/{article}', [ArticleController::class, 'update']);
        });
        Route::middleware(['permission:articles.delete'])->group(function (): void {
            Route::post('/articles/{id}/restore', [ArticleController::class, 'restore'])->name('articles.restore');
            Route::delete('/articles/{id}/force', [ArticleController::class, 'forceDestroy'])->name('articles.force-destroy');
            Route::delete('/articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
        });
        Route::middleware(['permission:articles.publish,articles.delete'])->post('/articles/bulk', [ArticleController::class, 'bulkAction'])->name('articles.bulk');

        // People Directory (Granular permission checks per operation)
        Route::middleware(['permission:people.view'])->get('/people', [PersonController::class, 'index'])->name('people.index');
        Route::middleware(['permission:people.create'])->group(function (): void {
            Route::get('/people/create', [PersonController::class, 'create'])->name('people.create');
            Route::post('/people', [PersonController::class, 'store'])->name('people.store');
        });
        Route::middleware(['permission:people.edit'])->group(function (): void {
            Route::get('/people/{person}', [PersonController::class, 'show'])->name('people.show');
            Route::get('/people/{person}/edit', [PersonController::class, 'edit'])->name('people.edit');
            Route::put('/people/{person}', [PersonController::class, 'update'])->name('people.update');
            Route::patch('/people/{person}', [PersonController::class, 'update']);
        });
        Route::middleware(['permission:people.delete'])->group(function (): void {
            Route::post('/people/{id}/restore', [PersonController::class, 'restore'])->name('people.restore');
            Route::delete('/people/{id}/force', [PersonController::class, 'forceDestroy'])->name('people.force-destroy');
            Route::delete('/people/{person}', [PersonController::class, 'destroy'])->name('people.destroy');
        });
        Route::middleware(['permission:people.publish,people.delete'])->post('/people/bulk', [PersonController::class, 'bulkAction'])->name('people.bulk');

        // Nominations (Full CRUD + Editorial Workflow)
        Route::middleware(['permission:nominations.manage'])->group(function (): void {
            Route::get('/nominations/create', [NominationController::class, 'create'])->name('nominations.create');
            Route::post('/nominations', [NominationController::class, 'store'])->name('nominations.store');
            Route::get('/nominations/{id}/edit', [NominationController::class, 'edit'])->whereNumber('id')->name('nominations.edit');
            Route::put('/nominations/{id}', [NominationController::class, 'update'])->whereNumber('id')->name('nominations.update');
            Route::patch('/nominations/{id}', [NominationController::class, 'update'])->whereNumber('id');
            Route::post('/nominations/{id}/status', [NominationController::class, 'updateStatus'])->whereNumber('id')->name('nominations.status');
            Route::post('/nominations/{id}/convert', [NominationController::class, 'convertToPerson'])->whereNumber('id')->name('nominations.convert');
            Route::delete('/nominations/{id}', [NominationController::class, 'destroy'])->whereNumber('id')->name('nominations.destroy');
        });
        Route::middleware(['permission:nominations.view'])->group(function (): void {
            Route::get('/nominations', [NominationController::class, 'index'])->name('nominations.index');
            Route::get('/nominations/{id}', [NominationController::class, 'show'])->whereNumber('id')->name('nominations.show');
            Route::get('/nominations/{id}/document', [NominationController::class, 'downloadDocument'])->whereNumber('id')->name('nominations.document');
            Route::get('/nomination-fields', [NominationFieldController::class, 'index'])->name('nomination-fields.index');
        });
        Route::middleware(['permission:nominations.manage'])->group(function (): void {
            Route::post('/nomination-fields', [NominationFieldController::class, 'store'])->name('nomination-fields.store');
            Route::put('/nomination-fields/{id}', [NominationFieldController::class, 'update'])->whereNumber('id')->name('nomination-fields.update');
            Route::post('/nomination-fields/{id}/toggle', [NominationFieldController::class, 'toggle'])->whereNumber('id')->name('nomination-fields.toggle');
            Route::post('/nomination-fields/{id}/move', [NominationFieldController::class, 'move'])->whereNumber('id')->name('nomination-fields.move');
            Route::delete('/nomination-fields/{id}', [NominationFieldController::class, 'destroy'])->whereNumber('id')->name('nomination-fields.destroy');
        });

        Route::middleware(['permission:nominations.view,brands.view,settings.manage'])->group(function (): void {
            Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('inquiries.index');
            Route::get('/inquiries/{id}', [AdminInquiryController::class, 'show'])->whereNumber('id')->name('inquiries.show');
        });
        Route::middleware(['permission:nominations.manage,brands.manage,settings.manage'])->group(function (): void {
            Route::put('/inquiries/{id}', [AdminInquiryController::class, 'update'])->whereNumber('id')->name('inquiries.update');
            Route::delete('/inquiries/{id}', [AdminInquiryController::class, 'destroy'])->whereNumber('id')->name('inquiries.destroy');
        });

        // Categories & Tags
        Route::middleware(['permission:categories.view'])->get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::middleware(['permission:categories.manage'])->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
            Route::post('/categories/{id}/toggle-menu', [CategoryController::class, 'toggleMenu'])->whereNumber('id')->name('categories.toggle-menu');
            Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');
        });

        Route::middleware(['permission:tags.view'])->get('/tags', [TagController::class, 'index'])->name('tags.index');
        Route::middleware(['permission:tags.manage'])->group(function (): void {
            Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
            Route::put('/tags/{id}', [TagController::class, 'update'])->whereNumber('id')->name('tags.update');
            Route::delete('/tags/{id}', [TagController::class, 'destroy'])->whereNumber('id')->name('tags.destroy');
        });

        // Brands (Featured Partners), Ad Banners & Media Kits
        Route::middleware(['permission:brands.view'])->group(function (): void {
            Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
            Route::get('/ad-banners', [AdBannerController::class, 'index'])->name('ad-banners.index');
            Route::get('/media-kits', [MediaKitController::class, 'index'])->name('media-kits.index');
        });
        Route::middleware(['permission:brands.manage'])->group(function (): void {
            Route::resource('brands', BrandController::class)->except(['index'])->where(['brand' => '[0-9]+']);
            Route::resource('ad-banners', AdBannerController::class)->except(['index', 'show'])->where(['ad_banner' => '[0-9]+']);
            Route::post('/ad-banners/{id}/toggle', [AdBannerController::class, 'toggle'])->whereNumber('id')->name('ad-banners.toggle');
            Route::resource('media-kits', MediaKitController::class)->except(['index', 'show'])->where(['media_kit' => '[0-9]+']);
            Route::post('/media-kits/{id}/toggle', [MediaKitController::class, 'toggle'])->whereNumber('id')->name('media-kits.toggle');
        });

        // Magazine Editions
        Route::middleware(['permission:magazine.view'])->get('/magazine-editions', [MagazineEditionController::class, 'index'])->name('magazine-editions.index');
        Route::middleware(['permission:magazine.manage'])->group(function (): void {
            Route::resource('magazine-editions', MagazineEditionController::class)->except(['index'])->where(['magazine_edition' => '[0-9]+']);
        });

        // Subscribers (Full CRUD + Export + Toggle)
        Route::middleware(['permission:subscribers.view'])->group(function (): void {
            Route::get('/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get('/subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
        });
        Route::middleware(['permission:subscribers.manage'])->group(function (): void {
            Route::get('/subscribers/create', [SubscriberController::class, 'create'])->name('subscribers.create');
            Route::post('/subscribers', [SubscriberController::class, 'store'])->name('subscribers.store');
            Route::get('/subscribers/{id}/edit', [SubscriberController::class, 'edit'])->whereNumber('id')->name('subscribers.edit');
            Route::put('/subscribers/{id}', [SubscriberController::class, 'update'])->whereNumber('id')->name('subscribers.update');
            Route::patch('/subscribers/{id}', [SubscriberController::class, 'update'])->whereNumber('id');
            Route::post('/subscribers/{id}/toggle', [SubscriberController::class, 'toggle'])->whereNumber('id')->name('subscribers.toggle');
            Route::delete('/subscribers/{id}', [SubscriberController::class, 'destroy'])->whereNumber('id')->name('subscribers.destroy');
        });

        // Cities Management (Add, Edit & Delete Cities)
        Route::middleware(['permission:cities.manage'])->group(function (): void {
            Route::get('/cities', [CityController::class, 'index'])->name('cities.index');
            Route::get('/cities/create', [CityController::class, 'create'])->name('cities.create');
            Route::post('/cities', [CityController::class, 'store'])->name('cities.store');
            Route::get('/cities/{id}/edit', [CityController::class, 'edit'])->whereNumber('id')->name('cities.edit');
            Route::put('/cities/{id}', [CityController::class, 'update'])->whereNumber('id')->name('cities.update');
            Route::delete('/cities/{id}', [CityController::class, 'destroy'])->whereNumber('id')->name('cities.destroy');
        });

        // Navigation & Menus
        Route::middleware(['permission:navigation.manage'])->group(function (): void {
            Route::get('/navigation', [NavigationController::class, 'index'])->name('navigation.index');
            Route::post('/navigation', [NavigationController::class, 'store'])->name('navigation.store');
            Route::put('/navigation/{id}', [NavigationController::class, 'update'])->whereNumber('id')->name('navigation.update');
            Route::post('/navigation/{id}/toggle', [NavigationController::class, 'toggle'])->whereNumber('id')->name('navigation.toggle');
            Route::post('/navigation/{id}/move', [NavigationController::class, 'move'])->whereNumber('id')->name('navigation.move');
            Route::delete('/navigation/{id}', [NavigationController::class, 'destroy'])->whereNumber('id')->name('navigation.destroy');
            Route::post('/navigation/menu-categories', [NavigationController::class, 'updateMenuCategories'])->name('navigation.menu-categories');
            Route::post('/navigation/cities-box', [NavigationController::class, 'updateCitiesBox'])->name('navigation.cities-box');
        });

        // National Homepage Builder & Custom Pages Builders
        Route::middleware(['permission:settings.manage'])->group(function (): void {
            Route::get('/homepage', [HomepageSectionController::class, 'index'])->name('homepage.index');
            Route::post('/homepage', [HomepageSectionController::class, 'store'])->name('homepage.store');
            Route::put('/homepage/{id}', [HomepageSectionController::class, 'update'])->whereNumber('id')->name('homepage.update');
            Route::post('/homepage/{id}/toggle', [HomepageSectionController::class, 'toggle'])->whereNumber('id')->name('homepage.toggle');
            Route::post('/homepage/{id}/move', [HomepageSectionController::class, 'move'])->whereNumber('id')->name('homepage.move');
            Route::delete('/homepage/{id}', [HomepageSectionController::class, 'destroy'])->whereNumber('id')->name('homepage.destroy');
        });
        Route::middleware(['permission:pages.manage'])->group(function (): void {
            Route::resource('pages', PageController::class)->except(['show'])->where(['page' => '[0-9]+']);
            Route::post('/pages/{id}/sections', [PageController::class, 'storeSection'])->whereNumber('id')->name('pages.sections.store');
            Route::put('/pages/{id}/sections/{sectionId}', [PageController::class, 'updateSection'])->whereNumber('id')->whereNumber('sectionId')->name('pages.sections.update');
            Route::post('/pages/{id}/sections/{sectionId}/toggle', [PageController::class, 'toggleSection'])->whereNumber('id')->whereNumber('sectionId')->name('pages.sections.toggle');
            Route::post('/pages/{id}/sections/{sectionId}/move', [PageController::class, 'moveSection'])->whereNumber('id')->whereNumber('sectionId')->name('pages.sections.move');
            Route::delete('/pages/{id}/sections/{sectionId}', [PageController::class, 'destroySection'])->whereNumber('id')->whereNumber('sectionId')->name('pages.sections.destroy');
        });
        Route::middleware(['permission:city_sections.manage'])->group(function (): void {
            Route::get('/city-sections', [CitySectionController::class, 'index'])->name('city-sections.index');
            Route::post('/city-sections/{cityId}', [CitySectionController::class, 'update'])->whereNumber('cityId')->name('city-sections.update');
        });

        // Roles & Team Access Controls
        Route::middleware(['permission:roles.manage'])->group(function (): void {
            Route::resource('roles', RoleController::class)->except(['show'])->where(['role' => '[0-9]+']);
        });
        Route::middleware(['permission:roles.manage,users.manage'])->group(function (): void {
            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
        Route::middleware(['permission:users.manage'])->group(function (): void {
            Route::resource('users', UserController::class)->except(['show'])->where(['user' => '[0-9]+']);
        });

        // Site & Design Settings
        Route::middleware(['permission:settings.manage'])->group(function (): void {
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

            Route::get('/policies', [AdminPolicyController::class, 'index'])->name('policies.index');
            Route::get('/policies/{slug}/edit', [AdminPolicyController::class, 'edit'])->where('slug', '[a-z0-9-]+')->name('policies.edit');
            Route::put('/policies/{slug}', [AdminPolicyController::class, 'update'])->where('slug', '[a-z0-9-]+')->name('policies.update');
            Route::post('/policies/{slug}/reset', [AdminPolicyController::class, 'reset'])->where('slug', '[a-z0-9-]+')->name('policies.reset');
        });
    });
});

// ── 5. CITY-SCOPED ARCHIVES (e.g. /bhavnagar/icons, /mumbai/rising, etc.) ──
Route::pattern('city', '[a-zA-Z0-9\-]+');

Route::get('/{city}/icons', [DirectoryController::class, 'cityIcons'])->name('city.icons');
Route::get('/{city}/rising', [DirectoryController::class, 'cityRising'])->name('city.rising');
Route::get('/{city}/stories', [ArticleFrontendController::class, 'cityStories'])->name('city.stories');
Route::get('/{city}/category/{slug}', [ArticleFrontendController::class, 'cityCategory'])->name('city.category.show');
Route::get('/{city}/the-list', [DirectoryController::class, 'cityTheList'])->name('city.the-list');
Route::get('/{city}/magazine', [MagazineFrontendController::class, 'cityMagazine'])->name('city.magazine');
Route::get('/{city}/nominate', [PublicNominationController::class, 'cityNominate'])->name('city.nominate');
Route::get('/{city}/advertise', [PublicInquiryController::class, 'advertise'])->name('city.advertise');
Route::get('/{city}/featured-brands', [BrandFrontendController::class, 'cityBrands'])->name('city.brands');
Route::get('/{city}/p/{slug}', [PageFrontendController::class, 'cityShow'])->name('city.custom-page.show');
Route::get('/{city}/contact', [PageFrontendController::class, 'contact'])->name('city.contact');
Route::get('/{city}/policies/{slug?}', [PageFrontendController::class, 'cityPolicy'])->name('city.policy.show');
Route::get('/{city}/dispatch', [ArticleFrontendController::class, 'cityInCity'])->name('city.dispatch');
Route::get('/{city}/in-{targetCity}', [ArticleFrontendController::class, 'cityInCity'])
    ->where('targetCity', '[a-zA-Z0-9\-]+')
    ->name('city.in-city');

// ── 6. DIRECT ROOT-LEVEL CITY EDITIONS (e.g. /bhavnagar, /mumbai, /surat, /ahmedabad) ──
Route::get('/{city}', [CityFrontendController::class, 'show'])
    ->where('city', '[a-zA-Z0-9\-]+')
    ->name('city.show');
