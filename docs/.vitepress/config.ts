import { defineConfig } from 'vitepress'

const base = process.env.DOCS_BASE || '/lasabro/'

const englishSidebar = [
  {
    text: 'Start here',
    items: [
      { text: 'Documentation home', link: '/' },
      { text: 'Platform architecture', link: '/ARCHITECTURE' },
      { text: 'Create an edition', link: '/STARTER-KIT' },
    ],
  },
  {
    text: 'Developers',
    items: [
      { text: 'Plugin development', link: '/PLUGIN-DEVELOPMENT' },
      { text: 'Plugin Manager', link: '/PLUGIN-MANAGER' },
      { text: 'Web kit', link: '/WEB-KIT' },
      { text: 'Navigation', link: '/NAVIGATION' },
      { text: 'Authorization', link: '/AUTHORIZATION' },
      { text: 'Extracting a module', link: '/EXTRACTING-A-MODULE' },
      { text: 'Releasing', link: '/RELEASING' },
    ],
  },
  {
    text: 'Documentation programme',
    items: [
      { text: 'Documentation roadmap', link: '/ROADMAP' },
      { text: 'Writing standards', link: '/WRITING-STANDARDS' },
      { text: 'Plugin documentation template', link: '/PLUGIN-DOCUMENTATION-TEMPLATE' },
    ],
  },
]

export default defineConfig({
  title: 'LASABRO Documentation',
  description: 'The official guides, reference manuals and learning resources for the LASABRO platform and its editions.',
  base,
  cleanUrls: false,
  lastUpdated: true,
  head: [['link', { rel: 'icon', type: 'image/svg+xml', href: `${base}brand/favicon.svg` }]],
  themeConfig: {
    logo: {
      light: `${base}brand/logo-horizontal-light.svg`,
      dark: `${base}brand/logo-horizontal-dark.svg`,
      alt: 'LASABRO',
    },
    search: {
      provider: 'local',
      options: {
        locales: {
          fr: {
            translations: {
              button: { buttonText: 'Rechercher', buttonAriaLabel: 'Rechercher' },
              modal: { noResultsText: 'Aucun résultat', resetButtonTitle: 'Effacer', footer: { selectText: 'sélectionner', navigateText: 'naviguer', closeText: 'fermer' } },
            },
          },
          rw: {
            translations: {
              button: { buttonText: 'Shakisha', buttonAriaLabel: 'Shakisha' },
              modal: { noResultsText: 'Nta bisubizo', resetButtonTitle: 'Siba', footer: { selectText: 'hitamo', navigateText: 'genda', closeText: 'funga' } },
            },
          },
          sw: {
            translations: {
              button: { buttonText: 'Tafuta', buttonAriaLabel: 'Tafuta' },
              modal: { noResultsText: 'Hakuna matokeo', resetButtonTitle: 'Futa', footer: { selectText: 'chagua', navigateText: 'navigasi', closeText: 'funga' } },
            },
          },
        },
      },
    },
    outline: { label: 'On this page', level: [2, 3] },
    editLink: {
      pattern: 'https://github.com/Dabani/lasabro/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },
    socialLinks: [{ icon: 'github', link: 'https://github.com/Dabani/lasabro' }],
    footer: {
      message: 'Open-source platform · Built for adaptable organizations',
      copyright: 'Copyright © LASABRO contributors',
    },
    docFooter: { prev: 'Previous page', next: 'Next page' },
  },
  locales: {
    root: {
      label: 'English',
      lang: 'en',
      themeConfig: {
        nav: [
          { text: 'Home', link: '/' },
          { text: 'Platform', link: '/ARCHITECTURE' },
          { text: 'Developers', link: '/PLUGIN-DEVELOPMENT' },
          { text: 'Editions', link: '/STARTER-KIT' },
          { text: 'Roadmap', link: '/ROADMAP' },
        ],
        sidebar: englishSidebar,
      },
    },
    fr: {
      label: 'Français',
      lang: 'fr',
      link: '/fr/',
      themeConfig: { nav: [{ text: 'Accueil', link: '/fr/' }] },
    },
    rw: {
      label: 'Kinyarwanda',
      lang: 'rw',
      link: '/rw/',
      themeConfig: { nav: [{ text: 'Ahabanza', link: '/rw/' }] },
    },
    sw: {
      label: 'Kiswahili',
      lang: 'sw',
      link: '/sw/',
      themeConfig: { nav: [{ text: 'Mwanzo', link: '/sw/' }] },
    },
  },
})
