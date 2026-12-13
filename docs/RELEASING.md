# Releasing

A release is a tag `vX.Y.Z` on `main`. The tag starts `.github/workflows/release.yml`: it verifies, splits every Composer package into its own read-only repository, publishes the npm packages and creates the GitHub release.

## Setup, once

Four things must exist before the first tag. Scripts do the repetitive parts; every script is a dry run until you add `--yes`. Examples use Windows PowerShell.

### 1. The split repositories on GitHub (23 of them)

Each Composer package (`lasabro/framework` and the 22 plugins) is published from its own repository, because Composer installs from a repository root. They are copies produced by the workflow: nobody edits them.

1. GitHub > your avatar > Settings > Developer settings > Personal access tokens > **Tokens (classic)** > Generate new token (classic). Name it `lasabro-setup`, expiration 7 days, tick only **`public_repo`**. Copy the token (`ghp_...`). You delete it when step 1 is done.
2. In the repository root:
   ```powershell
   $env:GITHUB_TOKEN = "ghp_..."
   node kit/tools/setup-release.mjs check            # who you are, which repositories exist, which npm names are free
   node kit/tools/setup-release.mjs repos            # dry run: lists what would be created
   node kit/tools/setup-release.mjs repos --yes      # creates lasabro-framework, lasabro-core, lasabro-hr ... (public, empty)
   ```
3. Delete the `lasabro-setup` token (same page).

The names follow `kit/tools/release.config.json` (`owner`, `repoPrefix`). Change them there before running if you prefer another owner or prefix.

### 2. The tokens the workflow uses, stored as secrets

| Secret | What it is | Where to get it |
|---|---|---|
| `SPLIT_TOKEN` | lets the workflow push to the 23 split repositories | GitHub > Settings > Developer settings > Personal access tokens > **Fine-grained tokens** > Generate new token. Resource owner: you (`Dabani`). Expiration: the longest offered. Repository access: **Only select repositories** > the 23 `lasabro-*` repositories (not `lasabro` itself). Permissions > Repository permissions > **Contents: Read and write**. Copy the token (`github_pat_...`). |
| `NPM_TOKEN` | lets the workflow publish to npm | Create the account and the organization first (step 3), then npmjs.com > avatar > **Access Tokens** > Generate New Token > **Granular Access Token**. Permissions: **Read and write**. Packages and scopes: **All packages** (the packages do not exist yet, so they cannot be picked one by one). Tick **Bypass two-factor authentication** (a CI run cannot type a code). Granular tokens expire (npm's maximum is 90 days): put the date in your calendar, create a new token and update the secret. |
| `PACKAGIST_USERNAME`, `PACKAGIST_TOKEN` | optional: tells Packagist about new tags | packagist.org > your profile > **Show API Token** (your user name is the first secret, the token is the second). |

Store each one in the monorepo: github.com/Dabani/lasabro > Settings > **Secrets and variables > Actions > New repository secret**, one secret per row above, the name exactly as written. With the GitHub CLI installed, `gh secret set SPLIT_TOKEN --repo Dabani/lasabro` asks for the value and does the same.

### 3. npm

1. Create an account at npmjs.com and turn on two-factor authentication.
2. Create the organization **lasabro** (avatar > Add Organization; the free plan is enough for public packages). The scope `@lasabro/...` belongs to it. If the name is taken, change the scope in every `package.json` and in `kit/starter`, which is a larger job: decide now.
3. `create-lasabro` has no scope: `node kit/tools/setup-release.mjs check` shows whether the name is free.

### 4. Packagist (after the first split)

Packagist can only read a repository that holds a commit, so this step comes after the first release has pushed the splits (or after `$env:SPLIT_TOKEN=...; node kit/tools/release.mjs split v1.0.0 --push` once by hand).

1. Create an account at packagist.org (log in with GitHub). The first package you submit under `lasabro/` claims the vendor name.
2. With the API token from your profile:
   ```powershell
   $env:PACKAGIST_USERNAME = "your-user"; $env:PACKAGIST_TOKEN = "..."
   node kit/tools/setup-release.mjs packagist            # dry run
   node kit/tools/setup-release.mjs packagist --yes      # submits the 23 repositories
   ```
3. From then on the release workflow tells Packagist about each new tag when the two Packagist secrets exist.

## Every release

```powershell
node kit/tools/release.mjs metadata              # once: repository/homepage/public access in every package.json (npm provenance needs them)
node kit/tools/release.mjs plan --strict         # what will be split and published; must end with "versions and ranges agree"
node kit/tools/release.mjs set-version 1.0.0     # npm versions and the ^1.0.0 ranges between packages
# edit CHANGELOG.md: replace "Unreleased" by the date; the section title must be "## [1.0.0]"
npm install                                      # refresh package-lock.json
git add -A; git commit -m "Release 1.0.0"; git tag v1.0.0; git push origin main v1.0.0
```

The workflow stops before publishing when the tag, the package versions and the changelog disagree, or when typecheck, web tests or the build fail. Composer versions come from the tags of the split repositories, so nothing in a `composer.json` is edited.

## Notes

- The npm packages ship TypeScript source (`main` is `./src/index.ts`), which Vite compiles in the application. Applications on another bundler must transpile `@lasabro/*`.
- `@lasabro/ui` is published because every plugin screen package depends on it.
- A dry run of the split: `node kit/tools/release.mjs split v1.0.0`.
- If a publish fails halfway, fix the cause and push the next patch tag: npm does not allow republishing a version.
