# LASABRO contracts

Language-neutral descriptions of what a plugin or a frontend must agree on. Nothing here is PHP or React.

| File | Describes | Enforced by |
|---|---|---|
| `manifest.schema.json` | `extra.lasabro` in every plugin's `composer.json` | `node kit/tools/check-contracts.mjs` (CI), and at run time `Lasabro\Framework\Plugin\Manifest` |
| `theme-tokens.schema.json` | the theme tokens a frontend receives and may override | `node kit/tools/check-contracts.mjs` checks the presets of `@lasabro/kit` |
| `openapi/kit.yaml` | `GET /api/v1/kit/manifest`, the one endpoint every frontend (React, Vue, Flutter...) needs to boot | read by humans and client generators |

The run-time classes remain the authority. When one of them changes, change the schema in the same commit; the check fails when a plugin in `plugins/` no longer satisfies the schema.
