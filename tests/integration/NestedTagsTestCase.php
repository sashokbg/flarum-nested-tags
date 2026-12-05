<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Tests\integration;

use Carbon\Carbon;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Psr\Http\Message\ResponseInterface;

/**
 * Fixture tree:
 *
 *   1 Restricted (restricted)      4 Open
 *   └─ 2 Restricted › Child        └─ 5 Open › Child
 *      └─ 3 Restricted › Grandchild   └─ 6 Open › Grandchild
 *   7 Secondary
 *
 * Discussions: 1 tagged [3] only, 2 tagged [4, 5, 6], 3 tagged [1, 2, 3].
 * User 2 is a member with no permission in tag 1.
 */
abstract class NestedTagsTestCase extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-lang-english', 'flarum-tags', 'kirilov-nested-tags');

        $this->prepareDatabase([
            'users' => [$this->normalUser()],
            'group_user' => [['user_id' => 2, 'group_id' => 3]],
            'tags' => [
                ['id' => 1, 'name' => 'Restricted', 'slug' => 'restricted', 'is_primary' => true, 'position' => 0, 'parent_id' => null, 'is_restricted' => true],
                ['id' => 2, 'name' => 'Restricted › Child', 'slug' => 'restricted-child', 'is_primary' => true, 'position' => 0, 'parent_id' => 1],
                ['id' => 3, 'name' => 'Restricted › Grandchild', 'slug' => 'restricted-grandchild', 'is_primary' => true, 'position' => 0, 'parent_id' => 2],
                ['id' => 4, 'name' => 'Open', 'slug' => 'open', 'is_primary' => true, 'position' => 1, 'parent_id' => null],
                ['id' => 5, 'name' => 'Open › Child', 'slug' => 'open-child', 'is_primary' => true, 'position' => 0, 'parent_id' => 4],
                ['id' => 6, 'name' => 'Open › Grandchild', 'slug' => 'open-grandchild', 'is_primary' => true, 'position' => 0, 'parent_id' => 5],
                ['id' => 7, 'name' => 'Secondary', 'slug' => 'secondary', 'is_primary' => false, 'position' => null, 'parent_id' => null],
            ],
            'discussions' => [
                $this->discussion(1),
                $this->discussion(2),
                $this->discussion(3),
            ],
            'posts' => [
                $this->post(1),
                $this->post(2),
                $this->post(3),
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 3],
                ['discussion_id' => 2, 'tag_id' => 4],
                ['discussion_id' => 2, 'tag_id' => 5],
                ['discussion_id' => 2, 'tag_id' => 6],
                ['discussion_id' => 3, 'tag_id' => 1],
                ['discussion_id' => 3, 'tag_id' => 2],
                ['discussion_id' => 3, 'tag_id' => 3],
            ],
        ]);
    }

    protected function discussion(int $id): array
    {
        return [
            'id' => $id, 'title' => "Discussion $id", 'created_at' => Carbon::now(), 'last_posted_at' => Carbon::now(),
            'user_id' => 1, 'first_post_id' => $id, 'last_post_id' => $id, 'comment_count' => 1, 'last_post_number' => 1,
        ];
    }

    protected function post(int $id): array
    {
        return [
            'id' => $id, 'discussion_id' => $id, 'number' => 1, 'created_at' => Carbon::now(),
            'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Text</p></t>',
        ];
    }

    protected function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true);
    }

    /**
     * @return int[]
     */
    protected function ids(array $resources): array
    {
        $ids = array_map(fn (array $resource) => (int) $resource['id'], $resources);
        sort($ids);

        return $ids;
    }
}
