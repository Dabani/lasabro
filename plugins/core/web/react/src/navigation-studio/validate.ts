/** Hints for custom items. The server (`Safe::*`) stays the authority; these only help the person early. */

/** Whether `route` is one of the application's screens; a route with `:param` parts matches any value there. */
export function isKnownRoute(route: string, registered: readonly string[]): boolean {
  const path = route.split(/[?#]/)[0].replace(/\/+$/, '') || '/';
  return registered.some((r) => {
    const pattern = r.replace(/\/+$/, '') || '/';
    if (pattern === path) return true;
    if (!pattern.includes(':') && !pattern.includes('*')) return false;
    const re = new RegExp(`^${pattern.split('/').map((s) => (s.startsWith(':') ? '[^/]+' : s === '*' ? '.*' : s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))).join('/')}$`);
    return re.test(path);
  });
}

/** The host of an address, or null when it is not a web address. */
export function hostOf(url: string): string | null {
  try { const u = new URL(url); return u.protocol === 'https:' || u.protocol === 'http:' ? u.host : null; } catch { return null; }
}
