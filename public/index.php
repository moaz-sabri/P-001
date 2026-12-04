<?php
declare(strict_types=1);

use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\AuthController;
use App\Controllers\SiteController;
use App\Core\{Env, Logger, Request, Response, Router, Session, View};
use App\Middleware\AdminOnly;
use App\Services\{AuthService, InstallService};

require __DIR__ . '/../app/autoload.php';
require __DIR__ . '/../app/helpers.php';

Env::load(base_path('.env'));
date_default_timezone_set((string) env('APP_TIMEZONE', 'UTC'));
$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src https://www.google.com https://maps.google.com; form-action 'self'");

try {
    Session::start();
    (new InstallService())->ensureSchema();
    $req = Request::capture();

    if (!(new AuthService())->isSetUp() && !str_starts_with($req->path, '/admin/setup')) {
        Response::redirect('/admin/setup')->send();
        exit;
    }

    if (str_starts_with($req->path, '/admin')) {
        header('X-Robots-Tag: noindex, nofollow');
    }

    $router = new Router();
    $site = new SiteController();
    $auth = new AuthController();
    $adm = new AdminController();
    $guard = [new AdminOnly()];

    $router->get('/', [$site, 'home']);
    $router->get('/items', [$site, 'items']);
    $router->get('/items/{id}', [$site, 'item']);
    $router->post('/inquire', [$site, 'inquire']);
    $router->get('/robots.txt', [$site, 'robots']);
    $router->get('/sitemap.xml', [$site, 'sitemap']);
    $router->get('/manifest.webmanifest', [$site, 'manifest']);
    $router->get('/assets/icons/icon-{size}.png', [$site, 'icon']);

    $router->get('/admin/setup', [$auth, 'setupForm']);
    $router->post('/admin/setup', [$auth, 'setup']);
    $router->get('/admin/login', [$auth, 'loginForm']);
    $router->post('/admin/login', [$auth, 'login']);
    $router->post('/admin/logout', [$auth, 'logout'], $guard);

    $router->get('/admin', [$adm, 'dashboard'], $guard);
    $router->get('/admin/help', [$adm, 'help'], $guard);
    $router->get('/admin/settings', [$adm, 'settingsForm'], $guard);
    $router->post('/admin/settings', [$adm, 'settingsSave'], $guard);
    $router->post('/admin/password', [$adm, 'password'], $guard);

    $router->get('/admin/sections', [$adm, 'sections'], $guard);
    $router->post('/admin/sections/add', [$adm, 'sectionAdd'], $guard);
    $router->get('/admin/sections/{id}', [$adm, 'sectionEdit'], $guard);
    $router->post('/admin/sections/{id}', [$adm, 'sectionSave'], $guard);
    $router->post('/admin/sections/{id}/move', [$adm, 'sectionMove'], $guard);
    $router->post('/admin/sections/{id}/delete', [$adm, 'sectionDelete'], $guard);

    $router->get('/admin/items', [$adm, 'items'], $guard);
    $router->post('/admin/items', [$adm, 'itemSave'], $guard);
    $router->get('/admin/items/{id}', [$adm, 'itemForm'], $guard);
    $router->post('/admin/items/{id}/delete', [$adm, 'itemDelete'], $guard);

    $router->get('/admin/categories', [$adm, 'categories'], $guard);
    $router->post('/admin/categories', [$adm, 'categoryAdd'], $guard);
    $router->post('/admin/categories/{id}', [$adm, 'categoryRename'], $guard);
    $router->post('/admin/categories/{id}/delete', [$adm, 'categoryDelete'], $guard);

    $router->get('/admin/inquiries', [$adm, 'inquiries'], $guard);
    $router->post('/admin/inquiries/{id}', [$adm, 'inquiryStatus'], $guard);
    $router->post('/admin/inquiries/{id}/delete', [$adm, 'inquiryDelete'], $guard);

    $router->dispatch($req)->send();
} catch (Throwable $e) {
    Logger::error($e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo $e->getMessage();
    echo $debug ? '<pre>' . e((string) $e) . '</pre>' : '<h1>حدث خطأ غير متوقع</h1>';
}
