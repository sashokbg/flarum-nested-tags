import app from 'flarum/admin/app';
import { override } from 'flarum/common/extend';
import Button from 'flarum/common/components/Button';
import type Mithril from 'mithril';
import TagsPage from 'ext:flarum/tags/admin/components/TagsPage';
import EditTagModal from 'ext:flarum/tags/admin/components/EditTagModal';
import tagIcon from 'ext:flarum/tags/common/helpers/tagIcon';
import type Tag from 'ext:flarum/tags/common/models/Tag';

import { primaryChildren } from '../common/utils/tagTree';

type OrderNode = { id: string; children: OrderNode[] };

export function maxDepth(): number {
  return Number(app.forum.attribute('nestedTagsMaxDepth')) || 3;
}

/**
 * One tag and, while there is room below it, a list its children can be
 * dragged into. flarum/tags' own `tagItem()` stops after the second level.
 */
function tagItem(tag: Tag, level: number): Mithril.Children {
  return (
    <li data-id={tag.id()} style={{ color: tag.color() }} className={`NestedTagsItem NestedTagsItem--depth${level}`}>
      <div className="TagListItem-info">
        {tagIcon(tag)}
        <span className="TagListItem-name">{tag.name()}</span>
        <Button
          className="Button Button--link"
          icon="fas fa-pencil-alt"
          aria-label={app.translator.trans('flarum-tags.admin.tags.edit_tag_label', { tag: tag.name() })}
          onclick={() => app.modal.show(EditTagModal, { model: tag })}
        />
      </div>
      {level < maxDepth() && <ol className="TagListItem-children TagList">{primaryChildren(tag).map((child) => tagItem(child, level + 1))}</ol>}
    </li>
  );
}

/** Finds a vnode by class in the tree `content()` returns. */
function findVnode(vnode: any, className: string): any {
  if (!vnode || typeof vnode !== 'object') return null;
  if (Array.isArray(vnode)) {
    for (const child of vnode) {
      const found = findVnode(child, className);
      if (found) return found;
    }
    return null;
  }
  if (typeof vnode.attrs?.className === 'string' && vnode.attrs.className.split(' ').includes(className)) return vnode;

  return findVnode(vnode.children, className);
}

/** Reads the (nested) order back from the DOM after a drag. */
function readOrder(list: Element): OrderNode[] {
  return Array.from(list.children)
    .filter((li) => li.tagName === 'LI')
    .map((li) => {
      const children = Array.from(li.children).find((child) => child.tagName === 'OL');

      return { id: li.getAttribute('data-id')!, children: children ? readOrder(children) : [] };
    });
}

function orderDepth(nodes: OrderNode[]): number {
  return nodes.length ? 1 + Math.max(...nodes.map((node) => orderDepth(node.children))) : 0;
}

/** Mirrors a saved order in the store, so the page redraws from it. */
function pushOrder(nodes: OrderNode[], parent: Tag | null) {
  nodes.forEach((node, position) => {
    const tag = app.store.getById<Tag>('tags', node.id)!;

    tag.pushData({ attributes: { position, isChild: !!parent }, relationships: { parent } } as any);
    pushOrder(node.children, tag);
  });
}

export default function nestedTagsPage() {
  override(TagsPage.prototype, 'content', function (this: any, original: () => Mithril.Children) {
    const content = original();
    const list = findVnode(content, 'TagList--primary');

    if (list) {
      // Replace flarum/tags' two-level list with the full tree. Everything
      // else on the page (secondary tags, settings) stays as it renders it.
      list.children = (<ol>{primaryChildren(null).map((tag) => tagItem(tag, 1))}</ol>).children;
    }

    return content;
  });

  override(TagsPage.prototype, 'onSortUpdate', function (this: any, original: unknown, e: any) {
    // A tag dragged from the primary tree to the secondary list.
    if (e.from instanceof HTMLOListElement && e.to instanceof HTMLUListElement) {
      app.store
        .getById<Tag>('tags', e.item.getAttribute('data-id'))!
        .pushData({ attributes: { position: null, isChild: false }, relationships: { parent: null } } as any);
    }

    const order = readOrder(this.$('.TagList--primary')[0]);

    const refresh = () => {
      this.forcedRefreshKey++;
      m.redraw();
    };

    // Only levels below the maximum get a drop zone, but a tag dragged with
    // its own children can still end up too deep.
    if (orderDepth(order) > maxDepth()) {
      app.alerts.show({ type: 'error' }, app.translator.trans('kirilov-nested-tags.admin.tags.too_deep_message', { max: maxDepth() }));
      refresh();
      return;
    }

    pushOrder(order, null);

    app
      .request({
        url: app.forum.attribute('apiUrl') + '/tags/order',
        method: 'POST',
        body: { order },
      })
      .catch(() => app.tagList.query(['parent']).then(refresh));

    refresh();
  });
}

