<?php

use App\Http\Controllers\Admin\AdminStateController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteAssetController;
use App\Http\Middleware\EnsureActiveMember;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [FrontController::class, 'home'])->name('home');
Route::get('/rubrique/{slug}', [FrontController::class, 'rubrique'])->name('rubrique');
Route::get('/afriques/{region?}', [FrontController::class, 'afriques'])->name('afriques');
Route::get('/article/{slug}', [FrontController::class, 'article'])->name('article.show');
Route::get('/portraits', [FrontController::class, 'portraits'])->name('portraits');
Route::get('/agendas', [FrontController::class, 'agendas'])->name('agendas');
Route::get('/recherche', [FrontController::class, 'recherche'])->name('recherche');
Route::get('/contact', [FrontController::class, 'contact'])->name('contact');
Route::get('/auteur/{slug}', [FrontController::class, 'author'])->where('slug', '[a-z0-9-]+')->name('author');
Route::get('/mentions-legales', [FrontController::class, 'legal'])->defaults('page', 'mentions-legales')->name('legal.mentions');
Route::get('/confidentialite', [FrontController::class, 'legal'])->defaults('page', 'confidentialite')->name('legal.confidentialite');
Route::get('/cookies', [FrontController::class, 'legal'])->defaults('page', 'cookies')->name('legal.cookies');

// Le 3e paramètre de throttle donne à chaque route son propre compteur : sans lui, Laravel
// partage un seul compteur par IP et les mesures d'audience bloquaient la connexion (429).
Route::post('/contact', [FormController::class, 'contact'])->middleware('throttle:5,1,contact')->name('contact.send');
Route::post('/newsletter', [FormController::class, 'newsletter'])->middleware('throttle:10,1,newsletter')->name('newsletter');
Route::get('/desinscription', [FormController::class, 'unsubscribe'])->middleware('signed')->name('unsubscribe');
Route::post('/debat/{debate}/vote', [FormController::class, 'vote'])->middleware('throttle:10,1,vote')->name('debate.vote');

// Mesures d'audience et état du vote : appelées après affichage d'une page servie depuis le cache.
// Sans session ni jeton CSRF (aucune donnée de compte), pour ne pas ouvrir une session par visiteur.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, HandleInertiaRequests::class])
    ->group(function () {
        Route::post('/ad-event', [FormController::class, 'adEvent'])->middleware('throttle:120,1,ad-event')->name('ad.event');
        Route::post('/flash-event', [FormController::class, 'flashEvent'])->middleware('throttle:120,1,flash-event')->name('flash.event');
        Route::post('/article/{slug}/vue', [FrontController::class, 'view'])->middleware('throttle:120,1,article-view')->name('article.view');
        Route::get('/debat/{debate}/mon-vote', [FormController::class, 'myVote'])->middleware('throttle:60,1,debate-state')->name('debate.mine');
        // CSS, scripts et logos versionnés : fichiers immuables, sans cookie pour rester en cache
        Route::get('/site-assets/{version}/{file}/content', [SiteAssetController::class, 'show'])
            ->where(['version' => '[a-f0-9]{20}', 'file' => '[a-zA-Z0-9_.-]+'])->name('site.asset');
    });
Route::get('/session/csrf', [FormController::class, 'csrf'])->middleware('throttle:30,1,csrf')->name('csrf');
Route::post('/article/{article}/commentaire', [FormController::class, 'comment'])
    ->middleware('throttle:5,1,comment')->name('article.comment');

Route::get('/sitemaps/pages.xml', [SeoController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemaps/articles-{page}.xml', [SeoController::class, 'articles'])->whereNumber('page')->name('sitemap.articles');
Route::get('/rss.xml', [SeoController::class, 'rss'])->name('rss');
Route::get('/feed', [SeoController::class, 'rss']);
Route::get('/sitemaps/news.xml', [SeoController::class, 'news'])->name('sitemap.news');
Route::get('/news-sitemap.xml', fn () => redirect()->route('sitemap.news', status: 301));
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Anciennes pages de la maquette : redirections 301 vers les URLs canoniques
Route::get('/article.html', function () {
    $id = request('id');

    return redirect()->to(is_string($id) && $id !== '' ? '/article/'.rawurlencode($id) : '/', 301);
});
Route::get('/rubrique.html', function () {
    $r = request('r');

    return redirect()->to(is_string($r) && $r !== '' ? '/rubrique/'.rawurlencode($r) : '/', 301);
});
Route::get('/afriques.html', fn () => redirect('/afriques', 301));
Route::get('/portraits.html', fn () => redirect('/portraits', 301));
Route::get('/agendas.html', fn () => redirect('/agendas', 301));
Route::get('/contact.html', fn () => redirect('/contact', 301));
Route::get('/recherche.html', function () {
    $q = request('q');

    return redirect()->to('/recherche'.(is_string($q) && $q !== '' ? '?q='.rawurlencode($q) : ''), 301);
});
Route::get('/communique.html', fn () => redirect('/', 301));
Route::get('/index.html', fn () => redirect('/', 301));
Route::get('/rss.xsl', fn () => redirect('/assets/rss.xsl', 301));
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/login', [AuthController::class, 'authenticate'])
            ->middleware('throttle:admin-login')->name('login.post');
        Route::get('/invitation/{user}', [AuthController::class, 'acceptForm'])
            ->middleware('signed')->name('invitation.accept');
        Route::post('/invitation/{user}', [AuthController::class, 'acceptInvite'])
            ->middleware('signed');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
    Route::middleware(['auth', EnsureActiveMember::class])->group(function () {
        Route::get('/', [AdminStateController::class, 'app'])->name('dashboard');
        Route::get('/api/state', [AdminStateController::class, 'show'])->name('state.show');
        Route::get('/api/article/{slug}', [AdminStateController::class, 'article'])->name('state.article');
        Route::get('/api/articles', [AdminStateController::class, 'articles'])->name('state.articles');
        Route::get('/api/ga-stats', [AdminStateController::class, 'gaStats'])->name('state.ga');
        Route::post('/api/state', [AdminStateController::class, 'save'])->name('state.save');
        Route::get('/api/newsletter/campaigns', [NewsletterController::class, 'index'])->name('newsletter.index');
        Route::post('/api/newsletter/campaigns', [NewsletterController::class, 'store'])->middleware('throttle:10,1,campaign')->name('newsletter.store');
        Route::post('/api/newsletter/test', [NewsletterController::class, 'test'])->middleware('throttle:3,1,campaign-test')->name('newsletter.test');
    });
});

// Ancien format d'URL /{rubrique}/{slug} → redirection permanente vers /article/{slug}
Route::get('/{rubrique}/{slug}', [FrontController::class, 'legacyArticle'])
    ->where(['rubrique' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])
    ->name('article.legacy');

// Toute autre adresse : page introuvable dans la mise en page du site (statut 404)
Route::fallback([FrontController::class, 'notFound']);
