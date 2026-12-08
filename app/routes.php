<?php

declare(strict_types=1);

use Eira\Core\Router;
use Eira\Core\View;
use Eira\Http\Admin\AuthController;
use Eira\Http\Admin\DashboardController;

Router::get('/', fn (): string => View::render('front/home'));

Router::get('/admin/login', [AuthController::class, 'login']);
Router::post('/admin/login', [AuthController::class, 'authenticate']);
Router::get('/admin/logout', [AuthController::class, 'logout']);
Router::get('/admin', [DashboardController::class, 'index']);
