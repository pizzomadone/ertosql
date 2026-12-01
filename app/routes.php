<?php
/** @var App\Router $router */

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EditorController;
use App\Controllers\InstallController;
use App\Controllers\PagesController;
use App\Controllers\ProjectApiController;
use App\Controllers\ShareController;

// Installazione guidata
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install', [InstallController::class, 'run']);

// Pagine pubbliche
$router->get('/', [PagesController::class, 'home'], ['name' => 'home', 'track' => true]);
$router->get('/guida', [PagesController::class, 'guide'], ['name' => 'guide', 'track' => true]);
$router->get('/esempi', [PagesController::class, 'examples'], ['name' => 'examples', 'track' => true]);
$router->get('/privacy', [PagesController::class, 'privacy'], ['name' => 'privacy', 'track' => true]);
$router->get('/sitemap.xml', [PagesController::class, 'sitemap']);
$router->get('/robots.txt', [PagesController::class, 'robots']);

// Editor
$router->get('/editor', [EditorController::class, 'create'], ['name' => 'editor_new', 'track' => true]);
$router->get('/editor/{id}', [EditorController::class, 'edit'], ['name' => 'editor_edit', 'track' => true]);

// Progetti condivisi
$router->get('/p/{token}', [ShareController::class, 'show'], ['name' => 'share', 'track' => true]);
$router->get('/thumb/{id}.svg', [ShareController::class, 'thumb']);

// Account
$router->get('/login', [AuthController::class, 'showLogin'], ['name' => 'login', 'track' => true]);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/registrati', [AuthController::class, 'showRegister'], ['name' => 'register', 'track' => true]);
$router->post('/registrati', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/password-dimenticata', [AuthController::class, 'showForgot'], ['name' => 'forgot', 'track' => true]);
$router->post('/password-dimenticata', [AuthController::class, 'forgot']);
$router->get('/reimposta-password/{token}', [AuthController::class, 'showReset'], ['name' => 'reset']);
$router->post('/reimposta-password/{token}', [AuthController::class, 'reset']);

$router->get('/progetti', [DashboardController::class, 'index'], ['name' => 'dashboard', 'track' => true]);
$router->get('/account', [AccountController::class, 'show'], ['name' => 'account']);
$router->post('/account/profilo', [AccountController::class, 'updateProfile']);
$router->post('/account/password', [AccountController::class, 'updatePassword']);
$router->post('/account/elimina', [AccountController::class, 'delete']);

// API progetti (JSON)
$router->get('/api/projects', [ProjectApiController::class, 'index']);
$router->post('/api/projects', [ProjectApiController::class, 'store']);
$router->get('/api/projects/{id}', [ProjectApiController::class, 'show']);
$router->post('/api/projects/{id}', [ProjectApiController::class, 'update']);
$router->post('/api/projects/{id}/delete', [ProjectApiController::class, 'destroy']);
$router->post('/api/projects/{id}/duplicate', [ProjectApiController::class, 'duplicate']);
$router->post('/api/projects/{id}/share', [ProjectApiController::class, 'share']);
$router->post('/api/event', [ProjectApiController::class, 'event']);

// Amministrazione
$router->get('/admin', [AdminController::class, 'stats']);
$router->get('/admin/utenti', [AdminController::class, 'users']);
$router->post('/admin/utenti/{id}/ruolo', [AdminController::class, 'toggleRole']);
$router->post('/admin/utenti/{id}/elimina', [AdminController::class, 'deleteUser']);
$router->get('/admin/progetti', [AdminController::class, 'projects']);
$router->post('/admin/progetti/{id}/elimina', [AdminController::class, 'deleteProject']);
$router->post('/admin/manutenzione', [AdminController::class, 'maintenance']);
