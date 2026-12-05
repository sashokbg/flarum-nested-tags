import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import type ItemList from 'flarum/common/utils/ItemList';
import classList from 'flarum/common/utils/classList';
import type Mithril from 'mithril';
import TagLinkButton from 'ext:flarum/tags/forum/components/TagLinkButton';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import { ancestors, depth, primaryChildren } from '../common/utils/tagTree';

let requestedAllTags = false;

/**
 * Rebuilds the primary tags in the index sidebar as a tree.
 *
 * flarum/tags lists top-level tags, plus the current tag's children and
 * siblings, all with the same "child" indent. Here every level on the way to
 * the current tag is opened, each tag is indented by its depth, and the whole
 * path to the current tag is highlighted. Secondary tags and the "More..."
 * link are left as flarum/tags adds them.
 */
export default function addNestedTagList() {
  extend(IndexSidebar.prototype, 'navItems', function (items: ItemList<Mithril.Children>) {
    if (app.current.get('noTagsList')) return;

    const tags = app.store.all<Tag>('tags');
    const currentTag = app.currentTag() as Tag | undefined;
    const path = currentTag ? [currentTag, ...ancestors(currentTag)] : [];

    // Below the second level, the current tag's ancestors and their siblings
    // may not have been loaded with it: load every tag once.
    if (currentTag && currentTag.isChild() && !requestedAllTags) {
      requestedAllTags = true;
      app.tagList.load(['parent']).then(() => m.redraw());
    }

    tags.filter((tag) => tag.position() !== null).forEach((tag) => items.remove('tag' + tag.id()));

    const params = app.search.state.stickyParams();

    const add = (tag: Tag) => {
      const level = depth(tag);

      // Between flarum/tags' separator (-12) and its secondary tags (-14).
      items.add(
        'tag' + tag.id(),
        <TagLinkButton
          model={tag}
          params={params}
          // Only the current tag is "active": on phones the sidebar becomes a
          // dropdown labelled with the first active item. Its ancestors look
          // active through a class instead (forum.less).
          active={tag === currentTag}
          className={classList('NestedTagLink', `NestedTagLink--depth${level}`, { 'NestedTagLink--ancestor': tag !== currentTag && path.includes(tag) })}
        >
          {tag.name()}
        </TagLinkButton>,
        -13
      );

      if (path.includes(tag)) {
        primaryChildren(tag, tags).forEach(add);
      }
    };

    primaryChildren(null, tags).forEach(add);
  });
}
