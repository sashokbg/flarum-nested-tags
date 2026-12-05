<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Tests\integration;

use PHPUnit\Framework\Attributes\Test;

class ValidationTest extends NestedTagsTestCase
{
    /**
     * flarum/tags makes `parent` writable only when the request body has a
     * top-level `attributes.isPrimary` (outside `data`, which its admin page
     * never sends), so the API can set a parent only with that in the body.
     * The validation must hold for such requests too.
     */
    protected function createTag(?int $parentId)
    {
        return $this->send($this->request('POST', '/api/tags', [
            'authenticatedAs' => 1,
            'json' => [
                'attributes' => ['isPrimary' => true],
                'data' => [
                    'type' => 'tags',
                    'attributes' => ['name' => 'New', 'slug' => 'new', 'isPrimary' => true],
                    'relationships' => ['parent' => ['data' => $parentId ? ['type' => 'tags', 'id' => (string) $parentId] : null]],
                ],
            ],
        ]));
    }

    protected function moveTag(int $id, int $parentId)
    {
        return $this->send($this->request('PATCH', "/api/tags/$id", [
            'authenticatedAs' => 1,
            'json' => [
                'attributes' => ['isPrimary' => true],
                'data' => [
                    'type' => 'tags',
                    'id' => (string) $id,
                    'attributes' => ['isPrimary' => true],
                    'relationships' => ['parent' => ['data' => ['type' => 'tags', 'id' => (string) $parentId]]],
                ],
            ],
        ]));
    }

    protected function startDiscussion(array $tagIds)
    {
        return $this->send($this->request('POST', '/api/discussions', [
            'authenticatedAs' => 2,
            'json' => ['data' => [
                'type' => 'discussions',
                'attributes' => ['title' => 'A new discussion', 'content' => 'Some content for it.'],
                'relationships' => ['tags' => ['data' => array_map(fn (int $id) => ['type' => 'tags', 'id' => (string) $id], $tagIds)]],
            ]],
        ]));
    }

    #[Test]
    public function a_tag_can_be_created_at_the_third_level(): void
    {
        $response = $this->createTag(5);

        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getBody());
        $this->assertEquals('5', $this->json($response)['data']['relationships']['parent']['data']['id']);
    }

    #[Test]
    public function a_tag_cannot_be_created_below_the_maximum_depth(): void
    {
        $response = $this->createTag(6);

        $this->assertEquals(422, $response->getStatusCode());
    }

    #[Test]
    public function a_tag_cannot_be_moved_under_its_own_descendant(): void
    {
        $response = $this->moveTag(4, 6);

        $this->assertEquals(422, $response->getStatusCode());
    }

    #[Test]
    public function a_tag_cannot_be_moved_where_its_subtree_would_be_too_deep(): void
    {
        // Tag 5 has a child, so under tag 2 the child would be at level 4.
        $response = $this->moveTag(5, 2);

        $this->assertEquals(422, $response->getStatusCode());
    }

    #[Test]
    public function a_discussion_can_have_a_full_branch(): void
    {
        $response = $this->startDiscussion([4, 5, 6]);

        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getBody());
    }

    #[Test]
    public function a_discussion_cannot_have_a_third_level_tag_without_its_ancestors(): void
    {
        $response = $this->startDiscussion([4, 6]);

        $this->assertEquals(422, $response->getStatusCode());

        // Extension translations aren't loaded in flarum/testing's app (neither
        // are flarum/tags' own), so the detail is the translation key.
        $error = $this->json($response)['errors'][0];
        $this->assertEquals('/data/relationships/tags', $error['source']['pointer']);
        $this->assertStringContainsString('missing_ancestor_tags_message', $error['detail']);
    }
}
