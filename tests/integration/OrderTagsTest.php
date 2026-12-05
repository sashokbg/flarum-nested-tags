<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Tests\integration;

use PHPUnit\Framework\Attributes\Test;

class OrderTagsTest extends NestedTagsTestCase
{
    protected function order(array $order, int $as = 1)
    {
        return $this->send($this->request('POST', '/api/tags/order', [
            'authenticatedAs' => $as,
            'json' => ['order' => $order],
        ]));
    }

    /**
     * @return array<int, array{parent_id: int|null, position: int|null, is_primary: bool}>
     */
    protected function stored(): array
    {
        return $this->database()->table('tags')->orderBy('id')->get()
            ->mapWithKeys(fn ($tag) => [(int) $tag->id => [
                'parent_id' => $tag->parent_id === null ? null : (int) $tag->parent_id,
                'position' => $tag->position === null ? null : (int) $tag->position,
                'is_primary' => (bool) $tag->is_primary,
            ]])->all();
    }

    #[Test]
    public function it_saves_three_levels(): void
    {
        $response = $this->order([
            ['id' => 4, 'children' => [
                ['id' => 6, 'children' => [3, 2]],
                ['id' => 5, 'children' => []],
            ]],
            ['id' => 1, 'children' => []],
        ]);

        $this->assertEquals(204, $response->getStatusCode());

        $this->assertEquals([
            1 => ['parent_id' => null, 'position' => 1, 'is_primary' => true],
            2 => ['parent_id' => 6, 'position' => 1, 'is_primary' => true],
            3 => ['parent_id' => 6, 'position' => 0, 'is_primary' => true],
            4 => ['parent_id' => null, 'position' => 0, 'is_primary' => true],
            5 => ['parent_id' => 4, 'position' => 1, 'is_primary' => true],
            6 => ['parent_id' => 4, 'position' => 0, 'is_primary' => true],
            7 => ['parent_id' => null, 'position' => null, 'is_primary' => false],
        ], $this->stored());
    }

    #[Test]
    public function it_accepts_the_two_level_body_flarum_tags_sends(): void
    {
        $response = $this->order([
            ['id' => 1, 'children' => [2, 3]],
            ['id' => 4, 'children' => [5]],
        ]);

        $this->assertEquals(204, $response->getStatusCode());

        $stored = $this->stored();
        $this->assertEquals(['parent_id' => 1, 'position' => 1, 'is_primary' => true], $stored[3]);
        $this->assertEquals(['parent_id' => null, 'position' => null, 'is_primary' => false], $stored[6]);
    }

    #[Test]
    public function it_refuses_a_level_deeper_than_the_maximum(): void
    {
        $response = $this->order([
            ['id' => 1, 'children' => [
                ['id' => 2, 'children' => [
                    ['id' => 3, 'children' => [6]],
                ]],
            ]],
        ]);

        $this->assertEquals(422, $response->getStatusCode());
        // Nothing was saved.
        $this->assertEquals(2, $this->stored()[3]['parent_id']);
    }

    #[Test]
    public function the_maximum_follows_the_setting(): void
    {
        $this->setting('kirilov-nested-tags.max_depth', 4);

        $response = $this->order([
            ['id' => 1, 'children' => [
                ['id' => 2, 'children' => [
                    ['id' => 3, 'children' => [6]],
                ]],
            ]],
        ]);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals(3, $this->stored()[6]['parent_id']);
    }

    #[Test]
    public function it_refuses_a_tag_listed_twice(): void
    {
        $response = $this->order([
            ['id' => 1, 'children' => [2]],
            ['id' => 4, 'children' => [2]],
        ]);

        $this->assertEquals(422, $response->getStatusCode());
    }

    #[Test]
    public function only_admins_can_order_tags(): void
    {
        $response = $this->order([['id' => 4, 'children' => []]], 2);

        $this->assertEquals(403, $response->getStatusCode());
    }
}
