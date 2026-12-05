/**
 * Finds the first vnode whose `className` contains `className`, in a tree a
 * component method returned (before Mithril renders it). Lets an override
 * change one element of flarum/tags' output and keep the rest.
 */
export default function findVnode(vnode: any, className: string): any {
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
