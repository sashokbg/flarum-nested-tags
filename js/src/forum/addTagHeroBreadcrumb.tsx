import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Link from 'flarum/common/components/Link';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import tagIcon from 'ext:flarum/tags/common/helpers/tagIcon';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import { ancestors } from '../common/utils/tagTree';

/**
 * On a child tag's page, the hero title shows the path to it,
 * "level1 / level2 / level3", each ancestor linking to its own page and the
 * current tag emphasised. Top-level tags keep flarum/tags' title.
 */
export default function addTagHeroBreadcrumb() {
  extend('ext:flarum/tags/forum/components/TagHero', 'contentItems', function (this: any, items: ItemList<Mithril.Children>) {
    const tag = this.attrs.model as Tag;
    const path = ancestors(tag).reverse();

    if (!path.length || !items.has('tag-title')) return;

    items.setContent(
      'tag-title',
      <h1 className="Hero-title NestedTagsBreadcrumb">
        {path.map((ancestor) => [
          <Link className="NestedTagsBreadcrumb-ancestor" href={app.route('tag', { tags: ancestor.slug() })}>
            {ancestor.name()}
          </Link>,
          <span className="NestedTagsBreadcrumb-separator">/</span>,
        ])}
        <span className="NestedTagsBreadcrumb-current">
          {tag.icon() && tagIcon(tag, {}, { useColor: false })} {tag.name()}
        </span>
      </h1>
    );
  });
}
