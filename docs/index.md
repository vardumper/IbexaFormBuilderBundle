---
# https://vitepress.dev/reference/default-theme-home-page
layout: home

hero:
  name: "IbexaFormBuilderBundle"
  text: "Forms managed as Ibexa content"
  tagline: '<img src="/IbexaFormBuilderBundle/badges/cohesivo-6.svg" alt="Cohesivo 6.x" style="display:inline;" />&nbsp;<img src="/IbexaFormBuilderBundle/badges/ibexa-5.svg" alt="Ibexa 5.x" style="display:inline;" /><br />Standalone Ibexa DXP bundle for rendering frontend-facing forms managed as Ibexa content. Forms are modelled as a content type tree — each field is a separate content item nested under a form. Submissions are stored in a database table and/or delivered via email.'
  actions:
    - theme: brand
      text: Introduction
      link: /introduction
    - theme: alt
      text: Installation
      link: /installation
  features:
    - title: Forms as content
      details: Manage forms, fields, fieldsets and horizontal groups in the Ibexa content tree — no code changes to add a field.
    - title: Symfony Forms + validation
      details: Built on Symfony Forms, with browser and server-side validation. Invalid submissions are re-rendered with errors; nothing is stored or emailed.
      link: /server-side-validation
      linkText: Server-side validation
    - title: Render anywhere
      details: Embed a form with the render_form() Twig function, a render()/render_esi() subrequest, or a direct /form/{identifier} link.
      link: /getting-started/rendering
      linkText: Rendering a form
    - title: Storage & email
      details: Submissions are stored in a dedicated database table and/or delivered via email, browsable in the Admin UI.
---