# Baseline

`cops-pre-lasabro.json` is the fingerprint of COPS taken before the LASABRO refactor (see bundle 00, `BASELINE.md`).
Put it here and note below the reference test counts. Never edit it by hand.

| Suite | Result at baseline |
|---|---|
| API `php artisan test` | (fill in: tests / assertions) |
| Web `npm test` | 128 passed |
| Web first-load JavaScript | about 325 KB gzipped (budget 400) |

## Reference files for the navigation work (1.1)

* `after-v1.0.0.json`: the fingerprint of LASABRO v1.0.0 taken by the repository's own command (`php artisan lasabro:fingerprint`, class
  `LasabroFingerprint`), before the navigation bundles. It is the reference the `menu` section of later fingerprints is compared with when a
  plugin moves its rows to `resources/navigation.php`. Never edit it by hand.
* `plugins/core/tests/fixtures/menu-legacy.v1.0.0.json`: the structure `GET /api/v1/menu` returned in 1.0.0 on a freshly seeded database
  with every plugin booted (for each parent, the set of children; the order only where the siblings' `sort_order` values are distinct).
  The legacy-parity test compares the 1.1 adapter with it.
