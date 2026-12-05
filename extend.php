<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\Tags\Api\Resource\TagResource;
use Flarum\Tags\Tag;

/*
 * This extension only adds to flarum/tags through extenders. It never edits
 * that package's code: anything that assumes two levels is replaced (a route)
 * or tightened (visibility scopes, validation), never patched.
 */

/**
 * `relation.parent`, `relation.parent.parent`, ... down to the deepest
 * supported level, so that a tag's permission checks (which walk up its
 * ancestors) and the frontend find them loaded.
 */
$ancestorPaths = function (string $relation, int $from = 1): array {
    $paths = [];

    for ($levels = $from; $levels < TagTree::MAX_SUPPORTED_DEPTH; $levels++) {
        $paths[] = ltrim($relation.str_repeat('.parent', $levels), '.');
    }

    return $paths;
};

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider())
        ->register(NestedTagsServiceProvider::class),

    (new Extend\Settings())
        // The deepest level a tag may sit at: 1 is a top-level primary tag,
        // flarum/tags alone allows 2.
        ->default('kirilov-nested-tags.max_depth', TagTree::DEFAULT_MAX_DEPTH)
        ->serializeToForum('nestedTagsMaxDepth', 'kirilov-nested-tags.max_depth', 'intval'),

    // flarum/tags' order endpoint saves two levels only.
    (new Extend\Routes('api'))
        ->remove('tags.order')
        ->post('/tags/order', 'tags.order', Api\Controller\OrderTagsController::class),

    // flarum/tags checks a tag's permission in the tag and its parent only.
    (new Extend\ModelVisibility(Tag::class))
        ->scope(Access\ScopeTagVisibility::class),

    (new Extend\ModelVisibility(Discussion::class))
        ->scopeAll(Access\ScopeDiscussionVisibility::class),

    (new Extend\ApiResource(TagResource::class))
        ->field('parent', fn (Schema\Relationship\ToOne $field) => $field->rule(resolve(Api\Rule\TagParentRule::class)))
        ->endpoint([Endpoint\Index::class, Endpoint\Show::class], fn (Endpoint\Index|Endpoint\Show $endpoint) => $endpoint->eagerLoad($ancestorPaths('parent', 2))),

    (new Extend\ApiResource(DiscussionResource::class))
        ->field('tags', fn (Schema\Relationship\ToMany $field) => $field->rule(resolve(Api\Rule\DiscussionTagAncestorsRule::class)))
        ->endpoint(
            [Endpoint\Index::class, Endpoint\Show::class, Endpoint\Create::class],
            fn (Endpoint\Index|Endpoint\Show|Endpoint\Create $endpoint) => $endpoint->addDefaultInclude($ancestorPaths('tags', 2))
        ),
];
