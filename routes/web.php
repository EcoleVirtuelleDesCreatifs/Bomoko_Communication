<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Site\ArticleController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site public
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
foreach (['agence', 'expertises', 'references', 'equipe', 'contact', 'mentions-legales', 'confidentialite', 'plan-du-site'] as $page) {
    Route::get('/' . $page, [PageController::class, 'show'])->defaults('key', $page)->name($page);
}
Route::get('/expertises/{slug}', [PageController::class, 'expertise'])
    ->whereIn('slug', array_keys(PageController::EXPERTISES))->name('expertises.show');

Route::get('/analyses', [ArticleController::class, 'index'])->name('analyses.index');
Route::get('/analyses/rubrique/{category:slug}', [ArticleController::class, 'index'])->name('analyses.category');
Route::get('/analyses/{article:slug}', [ArticleController::class, 'show'])->name('analyses.show');

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:6,1,contact')->name('contact.store');
Route::post('/rendez-vous', [ContactController::class, 'meeting'])->middleware('throttle:6,1,rendez-vous')->name('contact.meeting');
Route::post('/newsletter', [ContactController::class, 'subscribe'])->middleware('throttle:6,1,newsletter')->name('newsletter.subscribe');
Route::get('/newsletter/desinscription/{token}', [ContactController::class, 'confirmUnsubscribe'])->name('newsletter.unsubscribe');
Route::post('/newsletter/desinscription/{token}', [ContactController::class, 'unsubscribe'])->middleware('throttle:10,1,desinscription')->name('newsletter.unsubscribe.confirm');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/feed', [SeoController::class, 'feed'])->name('feed');
// Planificateur de l'hébergeur : ni session, ni statistiques
Route::get('/radar/passage', \App\Http\Controllers\RadarPassageController::class)->withoutMiddleware('web')->middleware('throttle:10,1')->name('radar.passage');

/*
|--------------------------------------------------------------------------
| Tableau de bord (/admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/connexion', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('/connexion', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1,connexion')->name('login.attempt');
    });

    Route::get('/invitation/{user}/{token}', [Admin\InvitationController::class, 'show'])->middleware('throttle:20,1,invitation')->name('invitation');
    Route::post('/invitation/{user}/{token}', [Admin\InvitationController::class, 'accept'])->middleware('throttle:10,1,invitation-choix')->name('invitation.accept');

    Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
        Route::post('/deconnexion', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/statistiques', [Admin\DashboardController::class, 'stats'])->name('stats');

        Route::get('/profil', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [Admin\ProfileController::class, 'update'])->name('profile.update');

        Route::resource('articles', Admin\ArticleController::class)->except('show');
        Route::post('articles/{article}/dupliquer', [Admin\ArticleController::class, 'duplicate'])->name('articles.duplicate');
        Route::post('articles/analyse-seo', [Admin\ArticleController::class, 'analyze'])->name('articles.analyze');
        Route::post('medias/televerser', [Admin\MediaController::class, 'upload'])->name('media.upload');

        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('clients', Admin\ClientController::class)->except('show');
        Route::post('clients/ordre', [Admin\ClientController::class, 'reorder'])->name('clients.reorder');
        Route::resource('secteurs', Admin\SectorController::class)->except('show')->parameters(['secteurs' => 'sector']);
        Route::resource('equipe', Admin\TeamController::class)->except('show')->parameters(['equipe' => 'member']);

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/export', [Admin\MessageController::class, 'export'])->name('messages.export');
        Route::delete('messages', [Admin\MessageController::class, 'clear'])->middleware('admin')->name('messages.clear');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::put('messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('newsletter', [Admin\NewsletterController::class, 'index'])->name('newsletter.index');
        Route::get('newsletter/export', [Admin\NewsletterController::class, 'export'])->name('newsletter.export');
        Route::post('newsletter', [Admin\NewsletterController::class, 'store'])->name('newsletter.store');
        Route::delete('newsletter/{subscriber}', [Admin\NewsletterController::class, 'destroy'])->name('newsletter.destroy');

        Route::prefix('appels-d-offres')->name('veille.')->middleware('can:radar.view')->group(function () {
            Route::get('/', [Admin\TenderController::class, 'index'])->name('index');
            Route::get('export', [Admin\TenderController::class, 'export'])->name('export');
            Route::get('pays', [Admin\TenderController::class, 'countries'])->name('countries');
            Route::get('pays/annuaire', [Admin\TenderController::class, 'directory'])->name('directory');
            Route::get('emetteurs', [Admin\TenderController::class, 'buyers'])->name('buyers');
            Route::get('emetteurs/export', [Admin\TenderController::class, 'buyersExport'])->name('buyers.export');
            Route::get('synthese', [Admin\TenderController::class, 'dashboard'])->name('dashboard');
            Route::post('vues', [Admin\TenderController::class, 'saveView'])->name('views.save');
            Route::delete('vues/{index}', [Admin\TenderController::class, 'deleteView'])->whereNumber('index')->name('views.delete');
            Route::get('candidatures', [Admin\QualificationController::class, 'bids'])->name('bids');
            Route::get('offres/{tender}', [Admin\QualificationController::class, 'show'])->whereNumber('tender')->name('show');
            Route::post('offres/{tender}/commentaires', [Admin\QualificationController::class, 'comment'])->name('comment');
            Route::post('taches/{task}/bascule', [Admin\QualificationController::class, 'toggleTask'])->name('tasks.toggle');
            Route::get('referentiel', [Admin\RadarAssetController::class, 'index'])->name('assets.index');
            Route::get('referentiel/{asset}/fichier', [Admin\RadarAssetController::class, 'download'])->whereNumber('asset')->name('assets.download');
            Route::middleware('can:radar.sort')->group(function () {
                Route::put('offres/{tender}', [Admin\TenderController::class, 'update'])->name('update');
                Route::get('offres/ajouter', [Admin\QualificationController::class, 'create'])->name('create');
                Route::post('offres', [Admin\QualificationController::class, 'store'])->name('store');
                Route::put('offres/{tender}/classement', [Admin\QualificationController::class, 'classify'])->name('classify');
                Route::put('offres/{tender}/statut-officiel', [Admin\QualificationController::class, 'official'])->name('official');
                Route::put('offres/{tender}/eligibilite', [Admin\QualificationController::class, 'checks'])->name('checks');
                Route::put('offres/{tender}/evaluation', [Admin\QualificationController::class, 'bid'])->name('bid');
                Route::put('offres/{tender}/etape', [Admin\QualificationController::class, 'stage'])->name('stage');
                Route::put('offres/{tender}/pieces', [Admin\QualificationController::class, 'assets'])->name('bid.assets');
                Route::post('offres/{tender}/taches', [Admin\QualificationController::class, 'task'])->name('tasks.store');
                Route::delete('taches/{task}', [Admin\QualificationController::class, 'deleteTask'])->name('tasks.destroy');
                Route::post('offres/{tender}/reunir', [Admin\QualificationController::class, 'merge'])->name('merge');
                Route::post('offres/{tender}/separer', [Admin\QualificationController::class, 'split'])->name('split');
            });
            Route::middleware('can:radar.documents')->group(function () {
                Route::get('referentiel/ajouter', [Admin\RadarAssetController::class, 'create'])->name('assets.create');
                Route::post('referentiel', [Admin\RadarAssetController::class, 'save'])->name('assets.store');
                Route::get('referentiel/{asset}', [Admin\RadarAssetController::class, 'edit'])->whereNumber('asset')->name('assets.edit');
                Route::put('referentiel/{asset}', [Admin\RadarAssetController::class, 'save'])->name('assets.update');
                Route::delete('referentiel/{asset}', [Admin\RadarAssetController::class, 'destroy'])->name('assets.destroy');
            });
            Route::middleware('can:radar.decide')->group(function () {
                Route::put('offres/{tender}/decision', [Admin\QualificationController::class, 'decide'])->name('decide');
                Route::get('catalogue', [Admin\RadarCatalogueController::class, 'index'])->name('catalogue');
                Route::put('catalogue', [Admin\RadarCatalogueController::class, 'update'])->name('catalogue.update');
                Route::get('catalogue/ajouter', [Admin\RadarCatalogueController::class, 'create'])->name('services.create');
                Route::post('catalogue', [Admin\RadarCatalogueController::class, 'save'])->name('services.store');
                Route::get('catalogue/{service}', [Admin\RadarCatalogueController::class, 'edit'])->name('services.edit');
                Route::put('catalogue/{service}', [Admin\RadarCatalogueController::class, 'save'])->name('services.update');
                Route::delete('catalogue/{service}', [Admin\RadarCatalogueController::class, 'destroy'])->name('services.destroy');
            });
            Route::middleware('admin')->group(function () {
                Route::post('etape', [Admin\TenderController::class, 'step'])->name('step');
                Route::post('envoyer', [Admin\TenderController::class, 'send'])->middleware('throttle:5,1,veille-envoi')->name('send');
                Route::get('reglages', [Admin\TenderController::class, 'settings'])->name('settings');
                Route::put('reglages', [Admin\TenderController::class, 'saveSettings'])->name('settings.save');
                Route::post('sources/essai', [Admin\TenderSourceController::class, 'test'])->middleware('throttle:15,1,veille-essai')->name('sources.test');
                Route::post('sources/{source}/bascule', [Admin\TenderSourceController::class, 'toggle'])->name('sources.toggle');
                Route::resource('sources', Admin\TenderSourceController::class)->except('show')->parameters(['sources' => 'source']);
            });
        });

        Route::get('version-anglaise', [Admin\TranslationController::class, 'index'])->name('translations.index');
        Route::post('version-anglaise/automatique', [Admin\TranslationController::class, 'auto'])->name('translations.auto');
        Route::put('version-anglaise/{hash}', [Admin\TranslationController::class, 'update'])->where('hash', '[0-9a-f]{40}')->name('translations.update');
        Route::delete('version-anglaise/{hash}', [Admin\TranslationController::class, 'destroy'])->where('hash', '[0-9a-f]{40}')->name('translations.destroy');

        Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
        Route::get('seo/pages/{seoPage}', [Admin\SeoController::class, 'edit'])->name('seo.edit');
        Route::put('seo/pages/{seoPage}', [Admin\SeoController::class, 'update'])->name('seo.update');
        Route::get('seo/audit', [Admin\SeoController::class, 'audit'])->name('seo.audit');
        Route::get('seo/erreurs-404', [Admin\SeoController::class, 'notFound'])->name('seo.404');
        Route::delete('seo/erreurs-404/{log}', [Admin\SeoController::class, 'destroyNotFound'])->name('seo.404.destroy');
        Route::post('seo/vider-cache', [Admin\SeoController::class, 'clearCache'])->name('seo.cache');

        Route::middleware('admin')->group(function () {
            Route::resource('redirections', Admin\RedirectController::class)->except('show')->parameters(['redirections' => 'redirect']);
            Route::get('parametres', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('parametres', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::post('parametres/essai-email', [Admin\SettingController::class, 'testMail'])->middleware('throttle:5,1,essai-email')->name('settings.mail');
            Route::resource('utilisateurs', Admin\UserController::class)->except('show')->parameters(['utilisateurs' => 'user']);
            Route::post('utilisateurs/{user}/invitation', [Admin\InvitationController::class, 'resend'])->name('utilisateurs.invite');
        });
    });
});
