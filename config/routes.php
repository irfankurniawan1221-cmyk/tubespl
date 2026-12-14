<?php
/**
 * Daftar route aplikasi: [HTTP method, nama route, [Controller, action]].
 * URL dibentuk sebagai index.php?r=<nama route>, sehingga tidak membutuhkan mod_rewrite.
 */

use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\RecordController;
use App\Controllers\UserController;

return [
    ['GET',  'dashboard',          [DashboardController::class, 'index']],

    ['GET',  'records/create',     [RecordController::class, 'create']],
    ['POST', 'records/store',      [RecordController::class, 'store']],
    ['GET',  'records/show',       [RecordController::class, 'show']],
    ['GET',  'records/edit',       [RecordController::class, 'edit']],
    ['POST', 'records/update',     [RecordController::class, 'update']],
    ['POST', 'records/delete',     [RecordController::class, 'destroy']],
    ['GET',  'records/export',     [RecordController::class, 'export']],

    ['GET',  'users',              [UserController::class, 'index']],
    ['GET',  'users/create',       [UserController::class, 'create']],
    ['POST', 'users/store',        [UserController::class, 'store']],
    ['GET',  'users/edit',         [UserController::class, 'edit']],
    ['POST', 'users/update',       [UserController::class, 'update']],
    ['POST', 'users/delete',       [UserController::class, 'destroy']],
    ['POST', 'users/switch',       [UserController::class, 'switch']],

    ['GET',  'categories',         [CategoryController::class, 'index']],
    ['POST', 'categories/store',   [CategoryController::class, 'store']],
    ['POST', 'categories/update',  [CategoryController::class, 'update']],
    ['POST', 'categories/toggle',  [CategoryController::class, 'toggle']],
    ['POST', 'categories/delete',  [CategoryController::class, 'destroy']],
];
