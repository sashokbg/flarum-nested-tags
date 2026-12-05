<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Api\Rule;

use Closure;
use Flarum\Api\Context;
use Flarum\Locale\TranslatorInterface;
use Flarum\Tags\Tag;
use Kirilov\NestedTags\TagTree;

/**
 * Validates the `parent` of a tag created or edited through the API: the tag,
 * with its whole subtree, must still fit within the maximum depth, and it
 * can't be moved under itself or one of its own descendants.
 */
class TagParentRule
{
    public function __construct(
        protected TagTree $tree,
        protected TranslatorInterface $translator
    ) {
    }

    public function __invoke(Context $context, ?Tag $tag): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($tag) {
            $parentId = RelationshipValue::ids($value)[0] ?? null;

            if ($parentId === null || ! $this->tree->exists($parentId)) {
                return;
            }

            if ($tag?->exists && ($parentId === $tag->id || $this->tree->isAncestorOf($tag->id, $parentId))) {
                $fail($this->translator->trans('kirilov-nested-tags.api.parent_is_descendant_message'));

                return;
            }

            $height = $tag?->exists ? $this->tree->height($tag->id) : 1;

            if ($this->tree->depth($parentId) + $height > $this->tree->maxDepth()) {
                $fail($this->translator->trans('kirilov-nested-tags.api.too_deep_message', ['max' => $this->tree->maxDepth()]));
            }
        };
    }
}
