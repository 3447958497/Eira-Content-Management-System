<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\View;

/** 后台首页（控制台） */
final class DashboardController
{
    public function index(): string
    {
        Auth::requireLogin();

        return View::render('admin/dashboard', [
            'layout' => 'admin/layout',
            'nav' => 'dashboard',
            'pageTitle' => '控制台',
            'pageSubtitle' => '站点运行概览与草稿便签',
        ]);
    }
}
