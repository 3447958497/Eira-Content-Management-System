<?php

declare(strict_types=1);

use Eira\Core\Router;
use Eira\Http\Admin\AuthController;
use Eira\Http\Admin\CategoryController;
use Eira\Http\Admin\CommentController;
use Eira\Http\Admin\DashboardController;
use Eira\Http\Admin\ImportController;
use Eira\Http\Admin\MediaController;
use Eira\Http\Admin\PageController;
use Eira\Http\Admin\PluginController;
use Eira\Http\Admin\PostController;
use Eira\Http\Admin\SettingController;
use Eira\Http\Admin\UserController;
use Eira\Http\Admin\ThemeController;

// 前台
use Eira\Http\Front\AuthController as FrontAuthController;
use Eira\Http\Front\CommentController as FrontCommentController;
use Eira\Http\Front\FeedController;
use Eira\Http\Front\LikeController;
use Eira\Http\Front\LinkController as FrontLinkController;
use Eira\Http\Front\MediaController as FrontMediaController;
use Eira\Http\Front\PageController as FrontPageController;
use Eira\Http\Front\PostController as FrontPostController;

Router::get('/', [FrontPostController::class, 'home']);
Router::get('/posts/{slug}', [FrontPostController::class, 'show']);
Router::get('/archives', [FrontPostController::class, 'archives']);
Router::get('/links', [FrontPageController::class, 'links']);
Router::post('/links/apply', [FrontLinkController::class, 'apply']);
Router::get('/pages/{slug}', [FrontPageController::class, 'show']);
Router::post('/comments', [FrontCommentController::class, 'store']);
Router::get('/uploads/{year}/{month}/{file}', [FrontMediaController::class, 'show']);
Router::get('/feed.xml', [FeedController::class, 'index']);
Router::post('/like', [LikeController::class, 'toggle']);

// 前台注册/登录
Router::get('/register', [FrontAuthController::class, 'register']);
Router::post('/register', [FrontAuthController::class, 'storeRegister']);
Router::get('/login', [FrontAuthController::class, 'login']);
Router::post('/login', [FrontAuthController::class, 'storeLogin']);
Router::get('/logout', [FrontAuthController::class, 'logout']);

// 后台登录
Router::get('/admin/login', [\Eira\Http\Admin\AuthController::class, 'login']);
Router::post('/admin/login', [\Eira\Http\Admin\AuthController::class, 'authenticate']);
Router::get('/admin/logout', [\Eira\Http\Admin\AuthController::class, 'logout']);
Router::get('/admin', [DashboardController::class, 'index']);
Router::post('/admin/quick-draft', [DashboardController::class, 'quickDraft']);

// 文章
Router::get('/admin/posts', [PostController::class, 'index']);
Router::get('/admin/posts/write', [PostController::class, 'create']);
Router::post('/admin/posts/preview', [PostController::class, 'preview']);
Router::post('/admin/posts/store', [PostController::class, 'store']);
Router::post('/admin/posts/bulk-delete', [PostController::class, 'bulkDelete']);
Router::post('/admin/posts/{id}/pin', [PostController::class, 'togglePin']);
Router::post('/admin/posts/{id}/delete', [PostController::class, 'delete']);
Router::get('/admin/posts/{id}/edit', [PostController::class, 'edit']);

// 独立页面
Router::get('/admin/pages', [PageController::class, 'index']);
Router::post('/admin/pages/store', [PageController::class, 'store']);
Router::post('/admin/pages/{id}/delete', [PageController::class, 'delete']);

// 分类与标签
Router::get('/admin/taxonomies', [CategoryController::class, 'index']);
Router::post('/admin/categories/store', [CategoryController::class, 'store']);
Router::post('/admin/categories/{id}/delete', [CategoryController::class, 'delete']);
Router::post('/admin/tags/{id}/delete', [CategoryController::class, 'deleteTag']);

// 评论与头衔
Router::get('/admin/comments', [CommentController::class, 'index']);
Router::post('/admin/comments/bulk', [CommentController::class, 'bulk']);
Router::post('/admin/comments/{id}/approve', [CommentController::class, 'approve']);
Router::post('/admin/comments/{id}/spam', [CommentController::class, 'markSpam']);
Router::post('/admin/comments/{id}/reply', [CommentController::class, 'reply']);
Router::post('/admin/comments/{id}/delete', [CommentController::class, 'delete']);
Router::post('/admin/badges/store', [CommentController::class, 'storeBadge']);
Router::post('/admin/badges/{id}/delete', [CommentController::class, 'deleteBadge']);

// 附件库
Router::get('/admin/media', [MediaController::class, 'index']);
Router::post('/admin/media/upload', [MediaController::class, 'upload']);
Router::post('/admin/media/{id}/delete', [MediaController::class, 'delete']);
Router::post('/admin/media/batch-delete', [MediaController::class, 'batchDelete']);
Router::post('/admin/media/batch-compress', [MediaController::class, 'batchCompress']);
Router::post('/admin/media/batch-convert-webp', [MediaController::class, 'batchConvertWebp']);
Router::post('/admin/media/settings', [MediaController::class, 'saveSettings']);

// 友情链接
Router::get('/admin/links', [\Eira\Http\Admin\LinkController::class, 'index']);
Router::post('/admin/links/store', [\Eira\Http\Admin\LinkController::class, 'store']);
Router::post('/admin/links/{id}/update', [\Eira\Http\Admin\LinkController::class, 'update']);
Router::post('/admin/links/{id}/status', [\Eira\Http\Admin\LinkController::class, 'updateStatus']);
Router::post('/admin/links/{id}/delete', [\Eira\Http\Admin\LinkController::class, 'delete']);

// 外观、插件、系统设置
Router::get('/admin/themes', [ThemeController::class, 'index']);
Router::post('/admin/themes/{name}/activate', [ThemeController::class, 'activate']);
Router::post('/admin/themes/{name}/options', [ThemeController::class, 'saveOptions']);
Router::post('/admin/themes/upload', [ThemeController::class, 'upload']);
Router::get('/admin/plugins', [PluginController::class, 'index']);
Router::post('/admin/plugins/{name}/toggle', [PluginController::class, 'toggle']);
Router::post('/admin/plugins/{name}/options', [PluginController::class, 'saveOptions']);
Router::get('/admin/settings', [SettingController::class, 'index']);
Router::post('/admin/settings', [SettingController::class, 'save']);
Router::post('/admin/settings/profile', [SettingController::class, 'saveProfile']);

// 数据导入
Router::get('/admin/import', [ImportController::class, 'index']);
Router::post('/admin/import/upload', [ImportController::class, 'upload']);

// 用户管理
Router::get('/admin/users', [UserController::class, 'index']);
Router::post('/admin/users/{id}/role', [UserController::class, 'updateRole']);
Router::post('/admin/users/{id}/delete', [UserController::class, 'delete']);
