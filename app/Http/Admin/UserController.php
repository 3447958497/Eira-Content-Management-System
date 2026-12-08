<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Pager;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\User;

/** 用户管理：注册用户列表、编辑角色、删除 */
final class UserController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        $table = Database::table('users');

        // 分页
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . $table . '`');
        $perPage = 20;
        $currentPage = max(1, (int) Request::query('page'));
        $pager = Pager::make($total, $perPage, $currentPage);

        $users = Database::fetchAll(
            'SELECT `id`, `username`, `email`, `display_name`, `role`, `created_at` FROM `' . $table . '`'
            . ' ORDER BY `id` DESC LIMIT ' . $perPage . ' OFFSET ' . $pager->offset()
        );

        return View::render('admin/users/index', [
            'users' => $users,
            'pager' => $pager,
        ]);
    }

    /**
     * 更新用户角色
     *
     * @param array<string, string> $params
     */
    public function updateRole(array $params): never
    {
        $this->guard();
        $id = (int) $params['id'];
        $role = Request::post('role');

        // 角色白名单
        if (!in_array($role, ['admin', 'contributor', 'subscriber'], true)) {
            $this->redirectBack('无效的角色', '/admin/users', 'error');
        }

        // 不能修改自己的角色
        $currentUser = Auth::user();
        if ((int) $currentUser['id'] === $id) {
            $this->redirectBack('不能修改自己的角色', '/admin/users', 'error');
        }

        // 至少保留一个管理员
        if ($role !== 'admin') {
            $adminCount = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . Database::table('users') . '` WHERE `role` = ?', ['admin']);
            if ($adminCount <= 1) {
                $this->redirectBack('系统至少需要保留一个管理员', '/admin/users', 'error');
            }
        }

        Database::update(Database::table('users'), ['role' => $role], '`id` = :w_id', ['w_id' => $id]);

        $roleLabels = ['admin' => '管理员', 'contributor' => '贡献者', 'subscriber' => '订阅者'];
        $this->redirectBack('用户角色已更新为：' . $roleLabels[$role], '/admin/users');
    }

    /**
     * 删除用户
     *
     * @param array<string, string> $params
     */
    public function delete(array $params): never
    {
        $this->guard();
        $id = (int) $params['id'];

        // 不能删除自己
        $currentUser = Auth::user();
        if ((int) $currentUser['id'] === $id) {
            $this->redirectBack('不能删除自己的账号', '/admin/users', 'error');
        }

        // 不能删除最后一个管理员
        $user = Database::fetch('SELECT * FROM `' . Database::table('users') . '` WHERE `id` = ?', [$id]);
        if ($user === null) {
            $this->redirectBack('用户不存在', '/admin/users', 'error');
        }
        if ($user['role'] === 'admin') {
            $adminCount = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . Database::table('users') . '` WHERE `role` = ?', ['admin']);
            if ($adminCount <= 1) {
                $this->redirectBack('不能删除最后一个管理员', '/admin/users', 'error');
            }
        }

        Database::delete(Database::table('users'), '`id` = ?', [$id]);

        $this->redirectBack('用户已删除', '/admin/users');
    }
}
