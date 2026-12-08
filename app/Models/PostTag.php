<?php

declare(strict_types=1);

namespace Eira\Models;

use Eira\Core\Model;

/** 文章与标签的对应关系 */
final class PostTag extends Model
{
    protected static string $table = 'post_tags';
}
