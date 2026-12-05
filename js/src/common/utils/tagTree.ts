import app from 'flarum/common/app';
import type Tag from 'ext:flarum/tags/common/models/Tag';

/**
 * Helpers over the tags in the store, for any depth. flarum/tags' own
 * `sortTags()` compares a tag with its parent's position only, which orders
 * a third level wrongly.
 */

/** The tag's loaded ancestors, nearest first. */
export function ancestors(tag: Tag): Tag[] {
  const result: Tag[] = [];
  let parent = tag.parent();

  while (parent && !result.includes(parent)) {
    result.push(parent);
    parent = parent.parent();
  }

  return result;
}

/** 1 for a top-level tag. */
export function depth(tag: Tag): number {
  return ancestors(tag).length + 1;
}

/** The primary tags directly under `parent` (top-level ones for `null`), in order. */
export function primaryChildren(parent: Tag | null, tags: Tag[] = app.store.all<Tag>('tags')): Tag[] {
  return tags
    .filter((tag) => tag.position() !== null && (parent ? tag.parent() === parent : !tag.isChild()))
    .sort((a, b) => a.position()! - b.position()!);
}

/**
 * Primary tags in tree order (each followed by its subtree), then secondary
 * tags by discussion count, as flarum/tags lists them.
 */
export function sortTagsTree(tags: Tag[]): Tag[] {
  const result: Tag[] = [];
  const visit = (parent: Tag | null) => {
    primaryChildren(parent, tags).forEach((tag) => {
      if (!result.includes(tag)) {
        result.push(tag);
        visit(tag);
      }
    });
  };

  visit(null);

  // Primary tags whose parent isn't loaded go after the tree rather than
  // disappearing.
  tags.filter((tag) => tag.position() !== null && !result.includes(tag)).forEach((tag) => result.push(tag));

  return result.concat(tags.filter((tag) => tag.position() === null).sort((a, b) => b.discussionCount() - a.discussionCount()));
}
