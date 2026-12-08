<?php

declare(strict_types=1);

namespace Eira\Models;

use Eira\Core\Model;

/** 友情链接：访客可前台申请，后台审核后展示 */
final class Link extends Model
{
    protected static string $table = 'links';
}
