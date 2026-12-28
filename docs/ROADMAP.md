# Documentation delivery roadmap

**Status:** programme baseline  
**Source repository:** `Dabani/lasabro`  
**Primary language:** English  
**Initial publication target:** GitHub Pages

This roadmap defines a documentation programme rather than a one-off README rewrite. Every bundle should be independently reviewable, buildable and useful. Technical content must be traceable to the current repository and identify its version or verification date where appropriate.

## Bundle sequence

| Bundle | Scope | Principal deliverables |
|---|---|---|
| 00 | Foundation and portal | VitePress site, brand theme, navigation, local search, locale structure, publishing workflow, editorial standards |
| 01 | Platform introduction | What LASABRO is, purpose, ecosystem, terminology, platform/plugin/edition model, project status |
| 02 | Architecture | Framework internals, manifests, plugin lifecycle, declarations, dependency resolution, frontend registry, tenancy and security boundaries |
| 03 | Installation and deployment | Requirements, local development, production deployment, environment configuration, database, queues, storage, backup and recovery |
| 04 | User and administrator manuals | Role-based workflows, Core, navigation, users, settings, dashboards, permissions, operational administration |
| 05 | Plugin catalogue | Catalogue of all 22 current plugins, capability matrix, dependencies, maturity/status and dedicated plugin guides |
| 06 | Plugin engineering | Plugin anatomy, backend/frontend contracts, declarations, migrations, tests, APIs, extension points, contribution and review |
| 07 | Editions and lifecycle | Edition scaffolding, plugin selection, starter synchronization, edition-specific configuration, package compatibility and upgrade paths |
| 08 | Enterprise adoption | Decision-maker guide, organizational readiness, governance, implementation, support model, security and procurement considerations |
| 09 | Learning and research | Learning paths, glossary, exercises, labs, case studies, research questions and reproducible examples |
| 10 | Trainer resources | Trainer handbook, course outlines, lesson plans, practical labs, assessments, rubrics and certification-ready learning objectives |
| 11 | API and CLI reference | Generated or source-verified endpoint, Artisan command, configuration, event and contract references |
| 12 | Operations and troubleshooting | Diagnostics, logs, common failures, upgrade procedures, maintenance, FAQ and support escalation |
| 13 | Localization and discovery | Translation workflow, terminology glossary, SEO metadata, sitemap, language navigation and translation quality review |
| 14 | Publication audit | Cross-link and version audit, accessibility review, build validation, image optimization, search test and release checklist |

## Delivery rules

1. Each bundle is committed on its own documentation branch or a clearly named follow-up branch.
2. Each bundle includes a scope statement, source files reviewed, deliverables, validation steps and known gaps.
3. Do not document an intended feature as an implemented feature.
4. Do not infer plugin behaviour from its name alone. Inspect its README, manifest, routes, declarations, models, tests and frontend package.
5. Every plugin guide must distinguish its required dependencies from optional integrations.
6. Every release-sensitive statement must identify the release, version range or date it describes.
7. Translations follow the approved English source and a terminology glossary; machine translation is a draft, not a final review.
8. Build and link checks are required before publication.

## Current baseline

Verified against the repository default branch `main` during the foundation scan:

- 22 plugin directories exist under `plugins/`.
- The framework package is under `kit/framework/`.
- The current edition directory is `editions/enterprise/`.
- The existing guides under `docs/` are retained and integrated into the portal.
- The release guide describes 23 Composer split packages: framework plus 22 plugins.
- The annotated Git tag `v1.1.0` exists and points to commit `657ac725832f3049de5cd134c48b07c1aa8067c0` (tagged 26 December 2026). The GitHub Releases endpoint still lists published release entries only through `v1.0.2`; no GitHub Release entry for `v1.1.0` was found at the time of this scan. The `main` branch has a subsequent commit (`a24881e`, Carbon security advisory fix) after the `v1.1.0` tag. Documentation must therefore treat `v1.1.0` as the latest tagged release baseline, while separately identifying any post-tag `main` changes and the GitHub Release publication status.

This baseline will change as the monorepo evolves. Re-scan before finalizing each technical bundle.
