<?php

/*
 * This file is part of kirilov/flarum-nested-tags.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace Kirilov\NestedTags;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Tags\Tag;

class NestedTagsServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(TagTree::class);
    }

    public function boot(): void
    {
        // The hierarchy is loaded once per request: forget it whenever a tag
        // changes, so that checks later in the same request see the change.
        $flush = fn () => $this->container->make(TagTree::class)->flush();

        Tag::saved($flush);
        Tag::deleted($flush);
    }
}
