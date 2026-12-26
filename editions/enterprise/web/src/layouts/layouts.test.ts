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
  it('makes `rail` the default of both presets (N-15)', () => {
    expect(pick('lasabro', {})).toBe(RailLayout);
    expect(pick('cops-classic', {})).toBe(RailLayout);
  });
  it('keeps `sidebar` one setting away: appearance.layout = sidebar is the documented rollback', () => {
    expect(pick('lasabro', { layout: 'sidebar' })).toBe(AppLayout);
    expect(pick('cops-classic', { layout: 'sidebar' })).toBe(AppLayout);
  });
  it('selects the rail explicitly as well', () => {
    expect(pick('lasabro', { layout: 'rail' })).toBe(RailLayout);
    expect(pick('cops-classic', { layout: 'rail' })).toBe(RailLayout);
  });
  it('falls back to the sidebar for an id nobody registered (a typo must not break the menu)', () => {
    expect(pick('lasabro', { layout: 'hologram' })).toBe(AppLayout);
  });
  it('ignores an unsafe id and uses the preset default', () => {
    expect(pick('lasabro', { layout: '../rail' })).toBe(RailLayout);
    expect(pick('lasabro', { layout: 42 })).toBe(RailLayout);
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
