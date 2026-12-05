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
use Kirilov\NestedTags\TagTree;

/**
 * Requires a discussion tagged with a tag below the second level to carry
 * that tag's ancestors too, as the composer's tag picker already does.
 *
 * flarum/tags counts and checks tags one by one, so a discussion with only a
 * third-level tag would skip its top-level tag's settings. Tags at the first
 * two levels keep flarum/tags' behaviour unchanged.
 */
class DiscussionTagAncestorsRule
{
    public function __construct(
        protected TagTree $tree,
        protected TranslatorInterface $translator
    ) {
    }

    public function __invoke(Context $context): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $ids = RelationshipValue::ids($value);

            foreach ($ids as $id) {
                $ancestors = $this->tree->ancestors($id);

                if (count($ancestors) >= 2 && array_diff($ancestors, $ids)) {
                    $fail($this->translator->trans('kirilov-nested-tags.api.missing_ancestor_tags_message'));

                    return;
                }
            }
        };
    }
}
