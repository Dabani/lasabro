import { describe, expect, it } from 'vitest';
import texts from './common';

/** Keys built at run time that must never go missing (see the plugins' own required.test.ts). */
const required = [
  "meet.download"
];

describe('shared translations', () => {
  it('define every key the screens need, in English', () => {
    for (const k of required) expect(texts.en[k], k).toBeTruthy();
  });
});
