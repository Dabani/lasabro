# Documentation writing standards

## 1. Audience and purpose

LASABRO documentation serves distinct audiences. A page must identify its intended reader and expected outcome.

| Audience | Documentation need |
|---|---|
| End users | Complete a task correctly and understand the result |
| Administrators | Configure, secure, monitor and maintain an installation |
| Developers | Understand architecture, contracts, code paths and tests |
| Plugin contributors | Build independently versioned capabilities that follow platform contracts |
| Edition builders | Assemble, configure and release an application for a sector |
| Decision makers | Evaluate suitability, implementation effort, risks and lifecycle costs |
| Learners and researchers | Understand concepts and reproduce practical examples |
| Trainers | Teach consistent workflows and assess learning outcomes |

## 2. Evidence and implementation status

Use these status labels consistently:

- **Implemented:** verified in source code and, where practical, tests.
- **Documented contract:** explicitly defined by a manifest, interface, schema or maintained technical guide.
- **Edition-specific:** only available in a named edition or configuration.
- **Planned:** a roadmap item, not a current capability.
- **Needs verification:** repository evidence is incomplete or contradictory.

Never present a roadmap item, mock-up, TODO or proposal as a released feature.

## 3. Page structure

A substantive page should normally include:

1. Purpose and intended audience.
2. Prerequisites and supported version range.
3. Conceptual explanation.
4. Step-by-step procedure or technical contract.
5. Expected result.
6. Security, permissions and data considerations.
7. Troubleshooting and recovery.
8. Related pages and source references.
9. Last verified release or repository revision where appropriate.

## 4. Technical accuracy

- Use exact package names, plugin IDs, command names, configuration keys and endpoint paths from source.
- Preserve capitalization and punctuation in identifiers.
- Explain the difference between installation, activation, deactivation, removal and data purging.
- Distinguish hard dependencies from suggested integrations.
- Include runnable commands in fenced code blocks and state the working directory.
- Mark placeholders clearly; never include real credentials, tokens, personal data or production secrets.
- State when an instruction is destructive or irreversible.
- Include Windows PowerShell examples where they materially help the target audience, while keeping cross-platform instructions where possible.

## 5. Plugin documentation minimum

Each plugin guide must cover identity and purpose, business capability, target roles, permission codes, hard dependencies, suggested integrations, installation and activation, workflows, backend and frontend contributions, declarations, data and migrations, API routes, events and extension contracts, tests, security, troubleshooting, upgrade notes and changelog.

## 6. Diagrams and visual assets

Use diagrams to explain architecture, dependencies, lifecycles and workflows—not as decoration. Every diagram must have a textual explanation and accessible labels. Prefer Mermaid for source-controlled diagrams. Use original LASABRO illustrations when they clarify a concept; do not use unlicensed third-party imagery.

Raster assets should be optimized to WebP or AVIF when the publishing pipeline and browser support permit. Keep SVG for logos, icons and scalable diagrams. Provide descriptive alternative text.

## 7. Localization

English is the canonical source language. Translation must preserve:

- technical identifiers and code;
- warnings, conditions and procedural order;
- meaning of legal, financial and security terms;
- links and cross-references.

Maintain a shared glossary. A translated page must be reviewed by a competent speaker before it is labelled complete. When a translation is unavailable, direct the reader to the English source rather than silently presenting English as a completed translation.

## 8. Search and accessibility

Use descriptive page titles, one clear H1, meaningful H2/H3 headings, concise URLs, useful link text, table headers, alt text and keyboard-accessible content. Define acronyms at first use. Avoid using colour alone to communicate status.

## 9. Review checklist

- [ ] Audience and outcome are clear.
- [ ] Every implementation claim is supported by repository evidence.
- [ ] Version and edition scope are explicit.
- [ ] Commands and examples are checked.
- [ ] Dependencies and permissions are correct.
- [ ] Warnings and destructive actions are clear.
- [ ] Links and translations are valid.
- [ ] Diagrams have text alternatives.
- [ ] Page passes spelling, accessibility and build review.
