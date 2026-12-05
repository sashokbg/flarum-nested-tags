import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import { ancestors, sortTagsTree } from '../common/utils/tagTree';

/** The tags plus all their ancestors, each once, in tree order. */
export function withAncestors(tags: Tag[]): Tag[] {
  const all = new Set<Tag>();

  tags.forEach((tag) => {
    all.add(tag);
    ancestors(tag).forEach((ancestor) => all.add(ancestor));
  });

  return sortTagsTree([...all]);
}

/**
 * A discussion with a tag below the second level needs all of that tag's
 * ancestors (the backend refuses it otherwise). flarum/tags prefills the
 * composer with the current tag and its parent only.
 */
export default function addTagChainToComposer() {
  // Runs after flarum/tags' own handler on the same promise, so this
  // replaces the [parent, tag] it set.
  extend(IndexSidebar.prototype, 'newDiscussionAction', function (promise: Promise<any>) {
    const tag = app.currentTag() as Tag | undefined;

    if (!tag) return;

    promise.then(
      (composer) => (composer.fields.tags = withAncestors([tag])),
      () => {}
    );
  });

  // Whichever way the tags were chosen, send their ancestors along.
  extend('flarum/forum/components/DiscussionComposer', 'data', function (this: any, data: any) {
    if (Array.isArray(data.relationships?.tags)) {
      data.relationships.tags = withAncestors(data.relationships.tags);
    }
  });
}
