<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Api\Controller;

use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Flarum\Locale\TranslatorInterface;
use Flarum\Tags\Tag;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Arr;
use Kirilov\NestedTags\TagTree;
use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Replaces flarum/tags' `POST /api/tags/order`, which saves only primary tags
 * and their direct children, with one that saves the whole tree.
 *
 * It takes the same body, `{order: [{id, children: [...]}]}`, where a child
 * is either a tag ID, as flarum/tags' admin page sends it, or itself an
 * `{id, children}` node. Like the original, every tag left out of the order
 * becomes a secondary tag.
 */
class OrderTagsController implements RequestHandlerInterface
{
    public function __construct(
        protected TagTree $tree,
        protected ConnectionInterface $db,
        protected TranslatorInterface $translator
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();

        $order = Arr::get($request->getParsedBody(), 'order');

        if (! is_array($order)) {
            return new EmptyResponse(422);
        }

        $seen = [];
        $nodes = $this->parse($order, 1, $seen);

        $this->db->transaction(function () use ($nodes) {
            Tag::query()->update([
                'position' => null,
                'parent_id' => null,
                'is_primary' => false,
            ]);

            $this->save($this->flatten($nodes, null));
        });

        $this->tree->flush();

        return new EmptyResponse(204);
    }

    /**
     * @return array<int, array{id: int, children: array}>
     * @throws ValidationException
     */
    protected function parse(array $nodes, int $depth, array &$seen): array
    {
        if ($nodes && $depth > $this->tree->maxDepth()) {
            throw new ValidationException([
                'order' => $this->translator->trans('kirilov-nested-tags.api.too_deep_message', ['max' => $this->tree->maxDepth()]),
            ]);
        }

        $parsed = [];

        foreach (array_values($nodes) as $node) {
            $id = is_array($node) ? ($node['id'] ?? null) : $node;
            $children = is_array($node) ? ($node['children'] ?? []) : [];

            if (! is_numeric($id) || ! is_array($children)) {
                throw new ValidationException(['order' => 'Each tag in the order needs a numeric id, and its children must be a list.']);
            }

            $id = (int) $id;

            if (isset($seen[$id])) {
                throw new ValidationException(['order' => "Tag $id appears more than once in the order."]);
            }

            $seen[$id] = true;

            $parsed[] = ['id' => $id, 'children' => $this->parse($children, $depth + 1, $seen)];
        }

        return $parsed;
    }

    /**
     * @return array<int, array{position: int, parent_id: int|null}> keyed by tag ID
     */
    protected function flatten(array $nodes, ?int $parentId): array
    {
        $rows = [];

        foreach ($nodes as $position => $node) {
            $rows[$node['id']] = ['position' => $position, 'parent_id' => $parentId];
            $rows += $this->flatten($node['children'], $node['id']);
        }

        return $rows;
    }

    /**
     * Saves every position and parent in a single query. The values are all
     * integers cast above, so they are safe to write into the CASE expression.
     *
     * @param array<int, array{position: int, parent_id: int|null}> $rows
     */
    protected function save(array $rows): void
    {
        if (! $rows) {
            return;
        }

        $id = $this->db->getQueryGrammar()->wrap('id');
        $case = function (string $column) use ($rows, $id) {
            $sql = "CASE $id";

            foreach ($rows as $tagId => $row) {
                $sql .= sprintf(' WHEN %d THEN %s', $tagId, $row[$column] === null ? 'NULL' : (int) $row[$column]);
            }

            return $this->db->raw("$sql END");
        };

        Tag::query()->whereIn('id', array_keys($rows))->update([
            'position' => $case('position'),
            'parent_id' => $case('parent_id'),
            'is_primary' => true,
        ]);
    }
}
