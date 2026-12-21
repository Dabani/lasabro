import { describe, expect, it } from 'vitest';
import { resolvePlugins, type KitManifest } from '@lasabro/kit';
import { plugins } from '@/plugins.generated';
import snapshot from './enterprise.routes.snapshot.json';

/**
 * Guard for the split into web plugins: with every plugin active, the screens a signed-in user can reach (path and required
 * permission) are exactly the ones captured from the original hand-written router, whatever package now holds them.
 */
const manifest = (ids: string[]): KitManifest => ({
  authenticated: true,
  edition: { id: 'enterprise', name: 'LASABRO Enterprise' },
  plugins: ids.map((id) => ({ id, version: '1.0.0', tier: 'domain', active: true })),
  theme: { preset: 'lasabro', overrides: {} },
});
const all = manifest(plugins.map((p) => p.id as string));

describe('web plugins', () => {
  const resolved = resolvePlugins(plugins, all);
  const actual = resolved.routes.map((r) => ({ path: r.path, permission: r.permission === undefined ? null : [r.permission].flat() }));
  const byPath = (a: { path: string }, b: { path: string }) => a.path.localeCompare(b.path);

  it('serve exactly the screens of the original router (paths and permissions)', () => {
    expect([...actual].sort(byPath)).toEqual(snapshot.map((s) => ({ path: s.path, permission: s.permission })).sort(byPath));
  });

  it('serves Navigation Studio at /admin/navigation, only to those who may view navigation (T-43)', () => {
    const studio = resolved.routes.filter((r) => r.path === '/admin/navigation');
    expect(studio).toHaveLength(1);
    expect([studio[0].permission].flat()).toEqual(['navigation.view']);
    const without = resolvePlugins(plugins, manifest(plugins.map((p) => p.id as string).filter((id) => id !== 'Lasabro.Core')));
    expect(without.routes.some((r) => r.path === '/admin/navigation')).toBe(false);   // it belongs to Core and goes when Core does not serve screens
  });

  it('every route has one owner (no path declared twice)', () => {
    const paths = resolved.routes.map((r) => r.path);
    expect(new Set(paths).size).toBe(paths.length);
  });

  it('every screen except the profile page requires a permission', () => {
    expect(resolved.routes.filter((r) => r.permission === undefined).map((r) => r.path)).toEqual(['/profile']);
  });

  it('a plugin that is not active contributes no route', () => {
    const without = resolvePlugins(plugins, manifest(plugins.map((p) => p.id as string).filter((id) => id !== 'Lasabro.Procurement')));
    expect(without.routes.some((r) => r.path.startsWith('/suppliers'))).toBe(false);
    expect(without.routes.some((r) => r.path === '/cases')).toBe(true);
  });
});
