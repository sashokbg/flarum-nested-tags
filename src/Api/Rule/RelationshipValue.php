<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Api\Rule;

use Illuminate\Database\Eloquent\Model;

/**
 * The IDs in a relationship value as a validation rule receives it.
 *
 * Flarum validates relationships after resolving them, so the value is
 * usually the related model (to-one) or a list of models (to-many). The raw
 * JSON:API linkage (`{data: {type, id}}`) is accepted too.
 */
final class RelationshipValue
{
    /**
     * @return int[]
     */
    public static function ids(mixed $value): array
    {
        if (is_array($value) && array_key_exists('data', $value)) {
            $value = $value['data'];
        }

        if ($value === null) {
            return [];
        }

        if ($value instanceof Model || (is_array($value) && array_key_exists('id', $value))) {
            $value = [$value];
        }

        if (! is_iterable($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $item) {
            $id = $item instanceof Model ? $item->getKey() : (is_array($item) ? ($item['id'] ?? null) : null);

            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }
}
