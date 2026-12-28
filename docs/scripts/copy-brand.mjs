import { cp, mkdir } from 'node:fs/promises'
import { fileURLToPath } from 'node:url'
import { dirname, resolve } from 'node:path'

const here = dirname(fileURLToPath(import.meta.url))
const root = resolve(here, '../..')
const source = resolve(root, 'brand')
const target = resolve(here, '../public/brand')

await mkdir(target, { recursive: true })
for (const name of ['logo-horizontal-light.svg', 'logo-horizontal-dark.svg', 'favicon.svg', 'icon.svg']) {
  await cp(resolve(source, name), resolve(target, name))
}
console.log('LASABRO brand assets copied to docs/public/brand')
