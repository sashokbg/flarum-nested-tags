<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags\Tests\integration;

use PHPUnit\Framework\Attributes\Test;

/**
 * Documents the flarum/tags behaviour this extension exists to fix. If this
 * starts failing after a flarum/tags update, upstream has started checking
 * ancestors above the parent, and the visibility scopes here may be redundant.
 */
class BaselineTest extends NestedTagsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Only flarum/tags, without this extension.
        $this->extensions = ['flarum-lang-english', 'flarum-tags'];
    }

    #[Test]
    public function flarum_tags_alone_shows_a_grandchild_of_a_hidden_tag(): void
    {
        $response = $this->send($this->request('GET', '/api/tags', ['authenticatedAs' => 2]));

        $this->assertContains(3, $this->ids($this->json($response)['data']));
    }
}
