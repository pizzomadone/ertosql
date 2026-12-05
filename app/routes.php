<?php
/** @var App\Router $router */

use App\Controllers\AccountController;
use App\Controllers\AdminArticlesController;
use App\Controllers\AdminController;
use App\Controllers\ArticlesController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EditorController;
use App\Controllers\InstallController;
use App\Controllers\LegalController;
use App\Controllers\PagesController;
use App\Controllers\ProjectApiController;
use App\Controllers\ShareController;

// Installazione guidata
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install', [InstallController::class, 'run']);

// Pagine pubbliche
$router->get('/', [PagesController::class, 'home'], ['name' => 'home', 'track' => true]);
$router->get('/guide', [PagesController::class, 'guide'], ['name' => 'guide', 'track' => true]);
$router->get('/examples', [PagesController::class, 'examples'], ['name' => 'examples', 'track' => true]);
$router->get('/sql-to-er-diagram', [PagesController::class, 'sqlImport'], ['name' => 'sql_import', 'track' => true]);
// Pagine legali (non indicizzate); i dati del titolare arrivano solo con il pulsante
$router->get('/privacy', [LegalController::class, 'privacy'], ['name' => 'privacy', 'track' => true]);
$router->post('/privacy/contact', [LegalController::class, 'contact']);
$router->get('/cookies', [LegalController::class, 'cookies'], ['name' => 'cookies', 'track' => true]);
$router->post('/cookies/statistics', [LegalController::class, 'statsPreference']);
$router->get('/terms', [LegalController::class, 'terms'], ['name' => 'terms', 'track' => true]);
// Elenco di tutti gli articoli (categorie e articoli sono in fondo al file)
$router->get('/articles', [ArticlesController::class, 'index'], ['name' => 'articles', 'track' => true]);
$router->get('/sitemap.xml', [PagesController::class, 'sitemap']);
$router->get('/robots.txt', [PagesController::class, 'robots']);

// Editor
$router->get('/editor', [EditorController::class, 'create'], ['name' => 'editor_new', 'track' => true]);
$router->get('/editor/{id}', [EditorController::class, 'edit'], ['name' => 'editor_edit', 'track' => true]);

// Progetti condivisi
$router->get('/p/{token}', [ShareController::class, 'show'], ['name' => 'share', 'track' => true]);
// Diagramma incorporato in altri siti (iframe): non è una visita, si conta a parte per sito
$router->get('/embed/{token}', [ShareController::class, 'embed'], ['name' => 'embed']);
$router->get('/thumb/{id}.svg', [ShareController::class, 'thumb']);

// Account
$router->get('/login', [AuthController::class, 'showLogin'], ['name' => 'login', 'track' => true]);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister'], ['name' => 'register', 'track' => true]);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/verify-email', [AuthController::class, 'showVerifySent'], ['name' => 'verify_sent']);
$router->post('/verify-email', [AuthController::class, 'resendVerification']);
$router->get('/verify-email/{token}', [AuthController::class, 'showVerify'], ['name' => 'verify']);
$router->post('/verify-email/{token}', [AuthController::class, 'verify']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['name' => 'forgot', 'track' => true]);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset'], ['name' => 'reset']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset']);

$router->get('/projects', [DashboardController::class, 'index'], ['name' => 'dashboard', 'track' => true]);
$router->get('/account', [AccountController::class, 'show'], ['name' => 'account']);
$router->post('/account/profile', [AccountController::class, 'updateProfile']);
$router->post('/account/password', [AccountController::class, 'updatePassword']);
$router->post('/account/delete', [AccountController::class, 'delete']);

// API progetti (JSON)
$router->get('/api/projects', [ProjectApiController::class, 'index']);
$router->post('/api/projects', [ProjectApiController::class, 'store']);
$router->get('/api/projects/{id}', [ProjectApiController::class, 'show']);
$router->post('/api/projects/{id}', [ProjectApiController::class, 'update']);
$router->post('/api/projects/{id}/delete', [ProjectApiController::class, 'destroy']);
$router->post('/api/projects/{id}/duplicate', [ProjectApiController::class, 'duplicate']);
$router->post('/api/projects/{id}/share', [ProjectApiController::class, 'share']);
$router->post('/api/event', [ProjectApiController::class, 'event']);
$router->post('/api/hit', [ProjectApiController::class, 'hit']);

// Amministrazione
$router->get('/admin', [AdminController::class, 'stats']);
$router->get('/admin/visits', [AdminController::class, 'visits']);
$router->get('/admin/visits.csv', [AdminController::class, 'visitsCsv']);
$router->post('/admin/visits/delete', [AdminController::class, 'deleteVisit']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/{id}/role', [AdminController::class, 'toggleRole']);
$router->post('/admin/users/{id}/verify', [AdminController::class, 'verifyUser']);
$router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/projects', [AdminController::class, 'projects']);
$router->post('/admin/projects/{id}/delete', [AdminController::class, 'deleteProject']);
$router->post('/admin/maintenance', [AdminController::class, 'maintenance']);
$router->get('/admin/legal', [AdminController::class, 'legal']);
$router->post('/admin/legal', [AdminController::class, 'saveLegal']);
$router->get('/admin/email', [AdminController::class, 'email']);
$router->post('/admin/email', [AdminController::class, 'saveEmail']);
$router->post('/admin/email/test', [AdminController::class, 'testEmail']);

// Articoli, categorie e immagini (pannello)
$router->get('/admin/articles', [AdminArticlesController::class, 'index']);
$router->get('/admin/articles/new', [AdminArticlesController::class, 'create']);
$router->get('/admin/articles/{id}/edit/{lang}', [AdminArticlesController::class, 'edit']);
$router->post('/admin/articles/save', [AdminArticlesController::class, 'save']);
$router->post('/admin/articles/preview', [AdminArticlesController::class, 'preview']);
$router->post('/admin/articles/{id}/delete', [AdminArticlesController::class, 'delete']);
$router->post('/admin/articles/{id}/delete/{lang}', [AdminArticlesController::class, 'deleteTranslation']);
$router->get('/admin/articles/categories', [AdminArticlesController::class, 'categories']);
$router->post('/admin/articles/categories', [AdminArticlesController::class, 'saveCategory']);
$router->post('/admin/articles/categories/{id}/delete', [AdminArticlesController::class, 'deleteCategory']);
$router->get('/admin/articles/projects.json', [AdminArticlesController::class, 'projectsJson']);
$router->get('/admin/articles/project/{id}.json', [AdminArticlesController::class, 'projectJson']);
$router->get('/admin/media', [AdminArticlesController::class, 'media']);
$router->post('/admin/media', [AdminArticlesController::class, 'upload']);
$router->get('/admin/media.json', [AdminArticlesController::class, 'mediaJson']);
$router->post('/admin/media/{id}/delete', [AdminArticlesController::class, 'deleteMedia']);
$router->post('/admin/media/{id}/rename', [AdminArticlesController::class, 'renameMedia']);

// Categorie e articoli: /esercizi-svolti e /esercizi-svolti/la-biblioteca.
// Devono restare in fondo: le pagine fisse (/editor, /guide, /p/..., ...) hanno la precedenza.
// L'indirizzo cambia da una lingua all'altra, quindi niente passaggio automatico alla lingua
// preferita (auto_lang); la visita si registra solo se la pagina esiste (track_manual).
$router->get('/{category}', [ArticlesController::class, 'category'], ['name' => 'article_category', 'track' => true, 'track_manual' => true, 'auto_lang' => false]);
$router->get('/{category}/{slug}', [ArticlesController::class, 'show'], ['name' => 'article', 'track' => true, 'track_manual' => true, 'auto_lang' => false]);
