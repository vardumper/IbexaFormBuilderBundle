import { defineConfig } from 'vitepress'

// https://vitepress.dev/reference/site-config
export default defineConfig({
  title: 'IbexaFormBuilderBundle',
  description: 'Standalone Ibexa DXP bundle for rendering frontend-facing forms managed as Ibexa content.',
  base: '/IbexaFormBuilderBundle/',
  cleanUrls: false,

  themeConfig: {
    // https://vitepress.dev/reference/default-theme-config
    nav: [
      { text: 'Home', link: '/' },
      { text: 'Introduction', link: '/introduction' },
      { text: 'GitHub', link: 'https://github.com/vardumper/IbexaFormBuilderBundle' },
    ],

    // User-facing docs only. Design/plan docs (custom-editor-design,
    // form-field-grouping-plan), ADRs and the port delta still build as
    // pages, but are intentionally not in the menu.
    sidebar: [
      { text: 'Introduction', link: '/introduction' },
      {
        text: 'Events',
        items: [
          { text: 'Overview', link: '/events/' },
          { text: 'Pre-validation', link: '/events/pre-validation' },
          { text: 'Pre-submit', link: '/events/pre-submit' },
          { text: 'Pre-store submission', link: '/events/pre-store-submission' },
          { text: 'Post-store submission', link: '/events/post-store-submission' },
          { text: 'Pre-send email', link: '/events/pre-send-email' },
          { text: 'Post-submit', link: '/events/post-submit' },
        ],
      },
      {
        text: 'Guides',
        items: [
          { text: 'Rendering a form', link: '/rendering' },
          { text: 'Horizontal groups', link: '/horizontal-group' },
          { text: 'Server-side validation', link: '/server-side-validation' },
          { text: 'Page Builder block', link: '/pagebuilder-block' },
        ],
      },
    ],

    footer: {
      message: 'Thanks for visiting!',
      copyright: '© 2026-present Erik Poehler',
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/vardumper/IbexaFormBuilderBundle' },
    ],
  },
})