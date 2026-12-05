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
use Illuminate\Support\Str;

/**
 * Leaves out discussions with a tag whose ancestors don't all grant the
 * ability.
 *
 * It mirrors flarum/tags' `ScopeDiscussionVisibilityForAbility` (which
 * requires the ability in every tag of the discussion and in each tag's
 * parent), applies to the same abilities and keeps the same
 * `{permission}InRestrictedTags` escape hatch for other extensions. It only
 * adds the ancestors above the parent.
 */
class ScopeDiscussionVisibility
{
    public function __construct(
        protected TagPermissions $permissions
    ) {
    }

    public function __invoke(User $actor, Builder $query, string $ability): void
    {
        if (Str::startsWith($ability, 'view') && $ability !== 'view') {
            return;
        }

        if (Str::endsWith($ability, 'InRestrictedTags')) {
            return;
        }

        $permission = $ability === 'view' ? 'viewForum' : $ability;

        $forbiddenTagIds = $this->permissions->idsWithForbiddingAncestor($actor, $permission);

        if (! $forbiddenTagIds) {
            return;
        }

        $query->where(function ($query) use ($actor, $permission, $forbiddenTagIds) {
            $query
                ->whereNotIn('discussions.id', function ($query) use ($forbiddenTagIds) {
                    $query->select('discussion_id')
                        ->from('discussion_tag')
                        ->whereIn('tag_id', $forbiddenTagIds);
                })
                ->orWhere(function ($query) use ($actor, $permission) {
                    $query->whereVisibleTo($actor, "{$permission}InRestrictedTags");
                });
        });
    }
}
