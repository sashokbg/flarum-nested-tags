import classList from 'flarum/common/utils/classList';
import tagLabel from 'ext:flarum/tags/common/helpers/tagLabel';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import { sortTagsTree } from '../utils/tagTree';

/**
 * flarum/tags' `tagsLabel()`, with the tags in tree order: its `sortTags()`
 * mixes up a third-level tag with its ancestors.
 */
export default function nestedTagsLabel(tags: Tag[], attrs: { link?: boolean; className?: string } = {}) {
  const { link, ...otherAttrs } = attrs;

  return <span {...otherAttrs} className={classList('TagsLabel', otherAttrs.className)}>{sortTagsTree(tags.filter(Boolean)).map((tag) => tagLabel(tag, { link }))}</span>;
}
