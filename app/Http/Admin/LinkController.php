<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\Link;

/** 后台友链管理：列表、审核、驳回、删除、手动新增 */
final class LinkController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        $status = Request::query('status');
        $conditions = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $conditions['status'] = $status;
        }

        $links = Link::where($conditions, '`status` ASC, `sort_order` ASC, `id` DESC');
        $counts = [
            'pending' => Link::count(['status' => 'pending']),
            'approved' => Link::count(['status' => 'approved']),
            'rejected' => Link::count(['status' => 'rejected']),
            'all' => Link::count(),
        ];

        return View::render('admin/links/index', [
            'links' => $links,
            'counts' => $counts,
            'status' => $status,
        ]);
    }

    /** 手动新增一条友链（默认直接通过） */
    public function store(): never
    {
        $this->guard();

        $name = trim(Request::post('name'));
        $url = trim(Request::post('url'));
        $email = trim(Request::post('email', ''));
        $description = trim(Request::post('description'));

        if ($name === '' || $url === '') {
            $this->redirectBack('请填写站点名称与地址', '/admin/links', 'error');
        }
        if (!preg_match('#^https?://#i', $url)) {
            $this->redirectBack('站点地址必须以 http:// 或 https:// 开头', '/admin/links', 'error');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectBack('站长邮箱格式不正确', '/admin/links', 'error');
        }

        Link::create([
            'name' => mb_substr($name, 0, 60),
            'url' => mb_substr($url, 0, 255),
            'description' => $description !== '' ? mb_substr($description, 0, 200) : null,
            'email' => $email !== '' ? mb_substr($email, 0, 255) : null,
            'status' => 'approved',
            'sort_order' => (int) Request::post('sort_order'),
            'created_at' => time(),
        ]);

        $this->redirectWith('友链已添加', '/admin/links');
    }

    /** 编辑一条友链（修改 name/url/email/description/sort_order） */
    public function update(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        $link = Link::find($id);
        if ($link === null) {
            $this->redirectBack('友链不存在', '/admin/links', 'error');
        }

        $name = trim(Request::post('name'));
        $url = trim(Request::post('url'));
        $email = trim(Request::post('email', ''));
        $description = trim(Request::post('description'));

        if ($name === '' || $url === '') {
            $this->redirectBack('请填写站点名称与地址', '/admin/links', 'error');
        }
        if (!preg_match('#^https?://#i', $url)) {
            $this->redirectBack('站点地址必须以 http:// 或 https:// 开头', '/admin/links', 'error');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectBack('站长邮箱格式不正确', '/admin/links', 'error');
        }

        Link::update($id, [
            'name' => mb_substr($name, 0, 60),
            'url' => mb_substr($url, 0, 255),
            'description' => $description !== '' ? mb_substr($description, 0, 200) : null,
            'email' => $email !== '' ? mb_substr($email, 0, 255) : null,
            'sort_order' => (int) Request::post('sort_order'),
        ]);

        $this->redirectWith('友链已更新', '/admin/links');
    }

    /** 修改状态：approved / rejected / pending */
    public function updateStatus(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        $status = Request::post('status');
        if (!in_array($status, ['approved', 'rejected', 'pending'], true)) {
            $this->redirectBack('无效的状态', '/admin/links', 'error');
        }

        $link = Link::find($id);
        if ($link === null) {
            $this->redirectBack('友链不存在', '/admin/links', 'error');
        }

        Link::update($id, ['status' => $status]);
        $label = ['approved' => '已通过', 'rejected' => '已驳回', 'pending' => '已重置为待审'][$status];
        $this->redirectWith('友链' . $label, '/admin/links');
    }

    public function delete(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        $link = Link::find($id);
        if ($link === null) {
            $this->redirectBack('友链不存在', '/admin/links', 'error');
        }

        Link::delete($id);
        $this->redirectWith('友链已删除', '/admin/links');
    }
}
