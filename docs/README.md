# LASABRO documentation site

The official LASABRO documentation portal is built with [VitePress](https://vitepress.dev/) and published through GitHub Pages.

## Local preview

Requirements: Node.js 24 and npm.

From the repository root:

```powershell
cd docs
npm install
npm run dev
```

Build and preview the production site:

```powershell
npm run build
npm run preview
```

The scripts copy the official SVG brand assets from the repository's `brand/` directory into the VitePress public directory before development or production builds.

## Site features

- Responsive documentation layout with left navigation and right-hand page outline.
- Local full-text search; no external search service or API key is required.
- English source content and locale entry points for French, Kinyarwanda and Kiswahili.
- LASABRO green and white brand system, with light and dark appearance.
- Source-edit links and GitHub repository navigation.
- Static build suitable for GitHub Pages and a future custom domain.

## Base URL

The workflow sets `DOCS_BASE=/lasabro/` for the GitHub Pages project site. For a custom domain or root-hosted preview, set `DOCS_BASE=/`.

## Documentation governance

Read [the writing standards](WRITING-STANDARDS.md), [the roadmap](ROADMAP.md) and [the plugin guide template](PLUGIN-DOCUMENTATION-TEMPLATE.md). English is canonical; translations must be reviewed before being marked complete.

## Contributing

Edit the relevant Markdown page, run `npm run build`, and open a pull request. Include the audience, source files reviewed and validation evidence in the pull request description.
