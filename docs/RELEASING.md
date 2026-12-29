# Releasing

A release is a tag `vX.Y.Z` on `main`. The tag starts `.github/workflows/release.yml`: it verifies the monorepo, splits every Composer package into its own read-only repository, publishes npm packages, and creates the GitHub release.

The npm publishing job is retryable. It checks each exact package version first, skips versions already published, treats only an npm `E404` as an absent version, and records authentication, network, or other registry errors as failures. It continues through the package list and fails at the end if any package could not be verified or published. Rerunning the same workflow resumes safely.

## One-time setup

### 1. Composer split repositories

Each Composer package is published from its own read-only repository. The release workflow requires a fine-grained GitHub token named `SPLIT_TOKEN`:

- Resource owner: `Dabani`.
- Repository access: only the `lasabro-*` split repositories.
- Repository permission: **Contents: Read and write**.
- Store it at **Dabani/lasabro > Settings > Secrets and variables > Actions** as `SPLIT_TOKEN`.

The workflow uses it only for pushing split commits and tags. Do not grant it access to unrelated repositories.

### 2. npm Trusted Publishing (OIDC)

**Do not create or store an `NPM_TOKEN` for this workflow.** npm Trusted Publishing lets GitHub Actions authenticate with short-lived OIDC credentials instead of a long-lived publishing token or an interactive one-time password.

Configure Trusted Publishing separately for every package in the release plan, including the unscoped `create-lasabro` package:

1. Sign in to [npmjs.com](https://www.npmjs.com/).
2. Open a package page and go to its **Settings** / **Publishing access** section.
3. Add a **Trusted Publisher** with:
   - Provider: **GitHub Actions**
   - Owner: `Dabani`
   - Repository: `lasabro`
   - Workflow filename: `release.yml`
   - Environment: leave unset (this workflow does not use a GitHub environment).
4. Allow **`npm publish`** for this trusted publisher (the workflow uses direct publishing, not staged publishing).
5. Save, then repeat for every package returned by `node kit/tools/release.mjs plan`.

Important:

- The workflow grants `id-token: write`, uses Node 24, and checks that npm is at least 11.5.1.
- Keep the workflow filename `release.yml` stable. If renamed, update the Trusted Publisher configuration on every package.
- Keep package repository metadata pointing to `https://github.com/Dabani/lasabro`.
- Do not disable account two-factor authentication or put OTP values in GitHub Actions.
- After configuring all packages and verifying a successful OIDC release, remove any old `NPM_TOKEN` repository secret. The workflow no longer references it.
- npm requires the first successful publish from a newly configured trusted publisher within 2 days; otherwise that trust configuration expires and must be recreated. Coordinate the setup across all packages with the next patch release so the first successful OIDC publish happens promptly.
- Existing published versions, including `1.1.0`, do not need to be republished.

### 3. Packagist (optional)

To notify Packagist automatically, store these repository secrets:

- `PACKAGIST_USERNAME`
- `PACKAGIST_TOKEN`

Without them, Composer splitting still succeeds; only automatic Packagist notification is skipped.

## Every release

Run from the repository root in PowerShell. Replace the example version with the next intended semantic version.

```powershell
node kit/tools/release.mjs plan --strict
node kit/tools/release.mjs set-version 1.2.0
# Update CHANGELOG.md with a dated "## [1.2.0]" section and release notes.
npm install
git diff --check
node kit/tools/release.mjs plan --strict
npm run typecheck
npm test
npm run build:check --workspace editions/enterprise/web
git add -A
git commit -m "Release 1.2.0"
git tag v1.2.0
git push origin main v1.2.0
```

The tag must point to the release commit on `main`. The workflow stops before publication if the tag, package versions, changelog, package metadata, tests, or build do not agree. Composer versions come from tags of the split repositories; do not edit their versions manually.

## Monitoring and recovery

1. Open the repository's **Actions > Release** workflow and inspect the failed job and package name.
2. Fix the cause (for example, missing npm Trusted Publisher configuration, registry outage, or a Composer split permission).
3. Rerun the failed workflow run from GitHub Actions. Do not create another tag just to retry the same release.
4. The npm job checks `npm view package@version version` before publishing:
   - If the exact version exists, it skips it.
   - If npm returns `E404`, it attempts to publish.
   - If npm returns an authentication, network, or other registry error, it records a failure and does not assume the package is absent.
   - It continues through remaining packages, then fails the job if any package failed.
5. On rerun, successfully published versions are skipped. Only missing versions are attempted again. npm versions are immutable; never try to overwrite an existing version.
6. The GitHub Release job runs only after both Composer splitting and npm publication succeed, so a partially published release is not marked complete.

If the Composer split job fails, inspect which split repositories received the tag before retrying. The split operation pushes each package branch and version tag; do not assume a failed job left every repository untouched.

## Package scope and editions

The current release configuration covers the shared LASABRO kit and plugin React packages. Editions consume those shared packages; an edition-specific application release should document its own compatibility requirements and deployment steps. Keep shared package versions aligned through `kit/tools/release.mjs set-version` and the central release tag.

## Notes

- The npm packages ship TypeScript source (`main` is `./src/index.ts`), which Vite compiles in the application. Applications on another bundler must transpile `@lasabro/*`.
- `@lasabro/ui` is published because every plugin screen package depends on it.
- A dry run of the Composer split: `node kit/tools/release.mjs split v1.2.0`.
- Avoid manual package publication except for an exceptional recovery; use the workflow so provenance and package order remain consistent.
