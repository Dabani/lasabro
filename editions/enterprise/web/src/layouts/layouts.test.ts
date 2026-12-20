// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import { resolveTheme } from '@lasabro/kit';
import { AppLayout } from './AppLayout';
import { RailLayout } from './RailLayout';
import { layouts } from './index';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

/** App.tsx picks `layouts[theme.tokens.layout] ?? layouts.sidebar`; this is that expression. */
const pick = (preset: string, overrides: unknown) => layouts[resolveTheme(preset, overrides).tokens.layout] ?? layouts.sidebar;

describe('layout registry (T-46)', () => {
  it('has the accordion sidebar and the rail', () => {
    expect(layouts.sidebar).toBe(AppLayout);
    expect(layouts.rail).toBe(RailLayout);
  });
  it('keeps `sidebar` as the default of both presets', () => {
    expect(pick('lasabro', {})).toBe(AppLayout);
    expect(pick('cops-classic', {})).toBe(AppLayout);
  });
  it('selects the rail when the manifest says layout: rail', () => {
    expect(pick('lasabro', { layout: 'rail' })).toBe(RailLayout);
    expect(pick('cops-classic', { layout: 'rail' })).toBe(RailLayout);
  });
  it('falls back to the sidebar for an id nobody registered, and for an unsafe one', () => {
    expect(pick('lasabro', { layout: 'hologram' })).toBe(AppLayout);
    expect(pick('lasabro', { layout: '../rail' })).toBe(AppLayout);
  });
});

describe('print rule (T-36)', () => {
  const css = readFileSync(resolve(process.cwd(), 'src/styles.css'), 'utf8');   // tests run from the package folder
  it('still hides nav, aside and the AppShell navbar and header when printing, which covers the rail shell', () => {
    const rule = /@media print\s*\{[^}]*\}/.exec(css)![0];
    for (const sel of ['nav', 'aside', 'header', '.mantine-AppShell-navbar', '.mantine-AppShell-header']) expect(rule).toContain(sel);
  });
  it('hides the skip link when printing', () => {
    expect(css).toMatch(/@media print \{ \.lasabro-skip \{ display: none !important; \} \}/);
  });
});
