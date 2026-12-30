# Page Builder block

Embed a form built with this bundle in any Page Builder page. The block
is called **Form Builder Form** and appears in the Page Builder block
menu automatically — no configuration, no code, and no extra bundle to
install.

::: warning Enterprise only
Page Builder is part of Ibexa Enterprise. This block only appears on
installations with Page Builder enabled. On OSS installations the
bundle simply doesn't add anything — everything else works as usual.
:::

## Before you start

![A published Form in the Admin UI](/screenshots/form-published.png)


Build the form first. Create a **Form** content item (under the Forms
container, or wherever you keep forms), add its fields, and set its
submission action — see the [Introduction](/introduction) for the
model. The block only picks existing forms; it doesn't create them.

## Adding the block

1. Edit a Page Builder page and open the field that contains the
   Page Builder content.
2. Drag a **Form Builder Form** into the page.
3. Click the blocks' **cog icon** to configure it. In the slide-in form you can now choose a form. Only forms (content type `form_builder_form`)
4. Save the block. Now the form is rendered on the page.

## How it behaves

The block renders the selected form through the normal `render_form`
action, so it behaves exactly like a form that you add in Twig.

- **Submission works the same**: validation, storage in the
  `form_submission` table, and notification emails all behave as they
  do for a form rendered on its own page.
- **Preview works the same**: editors see the real form in the
  Page Builder preview, not a placeholder.
- **One form, many pages**: a single form can be embedded in as many
  Page Builder pages as you like. Edit it once and every embedding
  updates.

<!-- TODO: screenshot in Cohesivo (Ibexa 6): the Form Builder Form block
     picker in the Page Builder block menu — docs/public/screenshots/page-builder-block-picker.png -->
<!-- TODO: screenshot in Cohesivo (Ibexa 6): a published page with the
     embedded form rendered — docs/public/screenshots/page-builder-block-rendered.png -->