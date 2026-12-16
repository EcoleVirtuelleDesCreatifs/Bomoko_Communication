<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Site servi depuis la racine du projet (ex. XAMPP /web/BOMOKO/bomoko-site/) : la base des URL est ce dossier, pas public/.
$publicDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$uri = $_SERVER['REQUEST_URI'] ?? '/';
if (basename($publicDir) === 'public' && $uri !== $publicDir && ! str_starts_with($uri, $publicDir.'/')) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = rtrim(dirname($publicDir), '/').'/index.php';
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
