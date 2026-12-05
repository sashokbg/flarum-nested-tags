import { extend } from 'flarum/common/extend';
import DiscussionListItem from 'flarum/forum/components/DiscussionListItem';
import DiscussionHero from 'flarum/forum/components/DiscussionHero';
import textContrastClass from 'flarum/common/helpers/textContrastClass';
import classList from 'flarum/common/utils/classList';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import nestedTagsLabel from '../common/helpers/nestedTagsLabel';
import { sortTagsTree } from '../common/utils/tagTree';

/**
 * Re-renders the tag labels flarum/tags adds (discussion list, discussion
 * hero, composer) in tree order. Each extend runs after flarum/tags' own and
 * only replaces the content of the item it added.
 */
export default function addNestedTagLabels() {
  extend(DiscussionListItem.prototype, 'infoItems', function (this: any, items: ItemList<Mithril.Children>) {
    const tags = this.attrs.discussion.tags() as Tag[] | false;

    if (tags && tags.length && items.has('tags')) {
      items.setContent('tags', nestedTagsLabel(tags));
    }
  });

  extend(DiscussionHero.prototype, 'items', function (this: any, items: ItemList<Mithril.Children>) {
    const tags = this.attrs.discussion.tags() as Tag[] | false;

    if (tags && tags.length && items.has('tags')) {
      items.setContent('tags', nestedTagsLabel(tags, { link: true }));
    }
  });

  // The hero takes its colour from the first tag: the top of the tree.
  extend(DiscussionHero.prototype, 'view', function (this: any, view: any) {
    const tags = this.attrs.discussion.tags() as Tag[] | false;
    const color = tags && tags.length ? sortTagsTree(tags)[0].color() : null;

    if (color) {
      const className = String(view.attrs.className || '')
        .split(' ')
        .filter((name) => name && !name.startsWith('text-contrast--'))
        .join(' ');

      view.attrs.style = { '--hero-bg': color };
      view.attrs.className = classList(className, 'DiscussionHero--colored', textContrastClass(color));
    }
  });

  // The composer's tag button: replace the label inside it, keep the button.
  extend('flarum/forum/components/DiscussionComposer', 'headerItems', function (this: any, items: ItemList<any>) {
    const tags = (this.composer.fields.tags || []) as Tag[];

    if (tags.length && items.has('tags')) {
      const button = items.get('tags');
      button.children = [nestedTagsLabel(tags)];
    }
  });
}
