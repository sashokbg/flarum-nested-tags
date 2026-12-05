import { extend, override } from 'flarum/common/extend';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import findVnode from './utils/findVnode';
import { depth, sortTagsTree } from './utils/tagTree';

/**
 * The tag selection modal (composer, admin settings) lists tags in
 * flarum/tags' two-level order and indents every child the same. Sort its
 * list as a tree and mark each item with its depth.
 *
 * Picking a tag below the second level already works: the modal only offers
 * a child once its parent is selected, which applies at every level.
 *
 * flarum/tags loads the modal lazily (and bundles a copy of it into
 * TagDiscussionModal's chunk), so it's extended by module path: Flarum applies
 * the change to each copy when its chunk loads.
 */
const MODAL = 'ext:flarum/tags/common/components/TagSelectionModal';

export default function extendTagSelectionModal() {
  override(MODAL, 'getFilteredTags', function (this: any, original: () => Tag[]) {
    // `tags` is set once, sorted by flarum/tags, when the tag list loads.
    // Re-sort it once, so filtering keeps tree order (and the keyboard
    // navigation, which follows the same list, too).
    if (this.tags && this.tags !== this.nestedTagsSorted) {
      this.tags = this.nestedTagsSorted = sortTagsTree(this.tags);
    }

    return original();
  });

  extend(MODAL, 'content', function (this: any, content: any) {
    const list = findVnode(content, 'SelectTagList');

    (list?.children || []).forEach((item: any) => {
      const tag = this.tags?.find((t: Tag) => t.id() === String(item?.attrs?.['data-index']));

      if (tag && tag.position() !== null) {
        item.attrs.className = `${item.attrs.className || ''} NestedTagsSelect--depth${depth(tag)}`;
      }
    });
  });
}
