<?php
/**
 * Front controller: semua request masuk lewat file ini.
 * Contoh URL: index.php?r=records/create
 */

declare(strict_types=1);

$config = require __DIR__ . '/init.php';

use App\Core\App;
use App\Core\Request;
use App\Core\Session;

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

$app = new App($config, new Session($_SESSION));
$app->handle(Request::fromGlobals())->send();
