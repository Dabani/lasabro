# Releasing

A release is a tag `vX.Y.Z` on `main`. The tag starts `.github/workflows/release.yml`, which verifies, splits, publishes and creates the GitHub release.

## Once

1. Create one empty repository per Composer package in the owner named in `kit/tools/release.config.json` (`lasabro-framework`, `lasabro-core`, `lasabro-hr` ... `node kit/tools/release.mjs plan` lists them) and register each on Packagist.
2. Add the secrets `SPLIT_TOKEN` (push access to those repositories) and `NPM_TOKEN` (publish access to the `@lasabro` scope and `create-lasabro`).

## Every release

```bash
node kit/tools/release.mjs plan                  # what will be split and published; must end with "versions and ranges agree"
node kit/tools/release.mjs set-version 1.0.0     # npm versions and the ^1.0.0 ranges between packages
# edit CHANGELOG.md: rename "Unreleased" to the date, add the section "## [1.0.0]"
npm install                                      # refresh package-lock.json
git commit -am "Release 1.0.0" && git tag v1.0.0 && git push origin main v1.0.0
```

The workflow stops before publishing when the tag, the package versions and the changelog disagree, or when typecheck, web tests or the build fail. Composer versions come from the tags of the split repositories, so nothing in `composer.json` is edited.

## Notes

- The npm packages ship TypeScript source (`main` is `./src/index.ts`), which Vite compiles in the application. Applications on another bundler must transpile `@lasabro/*`.
- `@lasabro/ui` is published because every plugin screen package depends on it.
- `git subtree split` is run in a full clone (`fetch-depth: 0`); the dry run is `node kit/tools/release.mjs split v1.0.0`.
