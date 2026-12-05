<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags;

use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Tags\Tag;

/**
 * The tag hierarchy as a whole: every tag's parent and restriction, loaded in
 * one small query and kept for the rest of the request.
 *
 * Depths count from 1: a top-level primary tag is at depth 1, its children at
 * depth 2 (as far as flarum/tags goes alone), their children at depth 3.
 */
class TagTree
{
    /**
     * The deepest level the setting may allow. Also how many `parent` levels
     * the API includes with a discussion's tags.
     */
    public const MAX_SUPPORTED_DEPTH = 5;

    public const DEFAULT_MAX_DEPTH = 3;

    /**
     * @var array<int, array{parent_id: int|null, is_restricted: bool}>|null
     */
    protected ?array $tags = null;

    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    /**
     * @return array<int, array{parent_id: int|null, is_restricted: bool}>
     */
    public function all(): array
    {
        if ($this->tags === null) {
            $this->tags = Tag::query()
                ->toBase()
                ->get(['id', 'parent_id', 'is_restricted'])
                ->mapWithKeys(fn (object $row) => [
                    (int) $row->id => [
                        'parent_id' => $row->parent_id === null ? null : (int) $row->parent_id,
                        'is_restricted' => (bool) $row->is_restricted,
                    ],
                ])
                ->all();
        }

        return $this->tags;
    }

    /**
     * Forget the loaded hierarchy, after tags were moved, added or deleted.
     */
    public function flush(): void
    {
        $this->tags = null;
    }

    public function exists(int $id): bool
    {
        return isset($this->all()[$id]);
    }

    public function isRestricted(int $id): bool
    {
        return $this->all()[$id]['is_restricted'] ?? false;
    }

    /**
     * The tag's ancestors, nearest first. Stops at a cycle rather than
     * looping, should the stored hierarchy contain one.
     *
     * @return int[]
     */
    public function ancestors(int $id): array
    {
        $tags = $this->all();
        $ancestors = [];
        $seen = [$id => true];

        while (($parentId = $tags[$id]['parent_id'] ?? null) !== null && ! isset($seen[$parentId])) {
            $ancestors[] = $parentId;
            $seen[$parentId] = true;
            $id = $parentId;
        }

        return $ancestors;
    }

    public function depth(int $id): int
    {
        return count($this->ancestors($id)) + 1;
    }

    /**
     * How many levels the tag's subtree spans: 1 for a tag without children.
     */
    public function height(int $id): int
    {
        $children = [];

        foreach ($this->all() as $tagId => $tag) {
            if ($tag['parent_id'] !== null) {
                $children[$tag['parent_id']][] = $tagId;
            }
        }

        $height = function (int $id, array $seen) use (&$height, $children): int {
            $max = 0;

            foreach ($children[$id] ?? [] as $childId) {
                if (! isset($seen[$childId])) {
                    $max = max($max, $height($childId, $seen + [$childId => true]));
                }
            }

            return $max + 1;
        };

        return $height($id, [$id => true]);
    }

    public function isAncestorOf(int $ancestorId, int $id): bool
    {
        return in_array($ancestorId, $this->ancestors($id), true);
    }

    /**
     * The deepest level allowed, from the setting, kept between the two
     * levels flarum/tags supports alone and what this extension supports.
     */
    public function maxDepth(): int
    {
        $value = (int) ($this->settings->get('kirilov-nested-tags.max_depth') ?: self::DEFAULT_MAX_DEPTH);

        return max(2, min(self::MAX_SUPPORTED_DEPTH, $value));
    }
}
