/**
 * Splits one translation bundle file into a single language, so the build can ship each language as its own chunk.
 * The bundle files keep their format: `const en: D = {...}; const fr: D = {...}; ... export default { en, fr, rw, sw };`
 * Used by the Vite plugin in vite.config.ts and covered by slice.test.ts.
 */
export type LangCode = 'en' | 'fr' | 'rw' | 'sw';

export function sliceLanguage(source: string, lang: LangCode): string | null {
  const re = new RegExp(`const ${lang}: D = ([\\s\\S]*?);\\s*(?=(?:const (?:en|fr|rw|sw): D|export default))`);
  const hit = re.exec(source);
  return hit ? hit[1] : null;
}
