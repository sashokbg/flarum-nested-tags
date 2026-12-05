<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Access;

use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Hides a tag when any of its ancestors is hidden, in addition to flarum/tags'
 * own scope, which checks only the tag and its parent.
 */
class ScopeTagVisibility
{
    public function __construct(
        protected TagPermissions $permissions
    ) {
    }

    public function __invoke(User $actor, Builder $query): void
    {
        $hidden = $this->permissions->idsWithForbiddingAncestor($actor, 'viewForum');

        if ($hidden) {
            $query->whereNotIn($query->getModel()->getQualifiedKeyName(), $hidden);
        }
    }
}
