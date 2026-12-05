<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Access;

use Flarum\User\User;
use Kirilov\NestedTags\TagTree;

/**
 * Which tags have an ancestor that doesn't grant a permission.
 *
 * flarum/tags (`Tag::scopeWhereHasPermission`) grants a permission in a tag
 * when it is granted in the tag itself and in its direct parent. That covered
 * the whole chain while tags had two levels. A third level has a grandparent
 * it never looks at: a restricted top-level tag would not hide the tags two
 * levels below it. This class finds those tags, so that the visibility scopes
 * can leave them out as well.
 */
class TagPermissions
{
    public function __construct(
        protected TagTree $tree
    ) {
    }

    /**
     * Whether the tag itself grants the permission, by the rule of flarum/tags'
     * `Tag::buildPermissionSubquery()`: an unrestricted tag follows the global
     * permission, a restricted one its own `tag{id}.{permission}`.
     */
    public function grants(User $actor, string $permission, int $tagId): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if (! $this->tree->isRestricted($tagId)) {
            return $actor->hasPermission($permission);
        }

        return $actor->hasPermission("tag$tagId.$permission")
            || $actor->hasPermission("tag$tagId.discussion.$permission");
    }

    /**
     * The IDs of tags with at least one ancestor that doesn't grant the
     * permission.
     *
     * @return int[]
     */
    public function idsWithForbiddingAncestor(User $actor, string $permission): array
    {
        if ($actor->isAdmin()) {
            return [];
        }

        $granted = [];
        $ids = [];

        foreach (array_keys($this->tree->all()) as $tagId) {
            foreach ($this->tree->ancestors($tagId) as $ancestorId) {
                $granted[$ancestorId] ??= $this->grants($actor, $permission, $ancestorId);

                if (! $granted[$ancestorId]) {
                    $ids[] = $tagId;
                    break;
                }
            }
        }

        return $ids;
    }
}
