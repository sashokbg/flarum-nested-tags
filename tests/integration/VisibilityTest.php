<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Tests\integration;

use PHPUnit\Framework\Attributes\Test;

class VisibilityTest extends NestedTagsTestCase
{
    #[Test]
    public function a_grandchild_of_a_hidden_tag_is_hidden(): void
    {
        $response = $this->send($this->request('GET', '/api/tags', ['authenticatedAs' => 2]));

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals([4, 5, 6, 7], $this->ids($this->json($response)['data']));
    }

    #[Test]
    public function a_discussion_in_a_grandchild_of_a_hidden_tag_is_hidden(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions', ['authenticatedAs' => 2]));

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals([2], $this->ids($this->json($response)['data']));
    }

    #[Test]
    public function a_discussion_in_a_grandchild_of_a_hidden_tag_cannot_be_opened(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions/1', ['authenticatedAs' => 2]));

        $this->assertEquals(404, $response->getStatusCode());
    }

    #[Test]
    public function guests_get_the_same_restriction(): void
    {
        $response = $this->send($this->request('GET', '/api/tags'));

        $this->assertEquals([4, 5, 6, 7], $this->ids($this->json($response)['data']));
    }

    #[Test]
    public function the_permission_in_the_top_level_tag_shows_the_whole_branch(): void
    {
        $this->prepareDatabase([
            'group_permission' => [['group_id' => 3, 'permission' => 'tag1.viewForum']],
        ]);

        $tags = $this->send($this->request('GET', '/api/tags', ['authenticatedAs' => 2]));
        $discussions = $this->send($this->request('GET', '/api/discussions', ['authenticatedAs' => 2]));

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $this->ids($this->json($tags)['data']));
        $this->assertEquals([1, 2, 3], $this->ids($this->json($discussions)['data']));
    }

    #[Test]
    public function admins_see_everything(): void
    {
        $tags = $this->send($this->request('GET', '/api/tags', ['authenticatedAs' => 1]));
        $discussions = $this->send($this->request('GET', '/api/discussions', ['authenticatedAs' => 1]));

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $this->ids($this->json($tags)['data']));
        $this->assertEquals([1, 2, 3], $this->ids($this->json($discussions)['data']));
    }

    #[Test]
    public function a_discussion_includes_its_tags_ancestors(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions/2', ['authenticatedAs' => 2]));
        $document = $this->json($response);

        $this->assertEquals(200, $response->getStatusCode());

        $included = array_filter($document['included'], fn (array $resource) => $resource['type'] === 'tags');
        $parents = [];

        foreach ($included as $tag) {
            $parents[(int) $tag['id']] = $tag['relationships']['parent']['data']['id'] ?? null;
        }

        $this->assertEquals('5', $parents[6]);
        $this->assertEquals('4', $parents[5]);
    }
}
