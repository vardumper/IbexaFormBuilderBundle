# Introduction

## Why this bundle exists

This bundle started as a porting problem. Ibexa OSS is a great CMS. Porting a blog from Wordpress to Ibexa made me realize that a couple of basic features were missing. The blog had a couple of forms (search form, comment form, contact form). But Ibexa OSS ships no form builder — Ibexa's own Form Builder is only part of enterprise editions. Instead of writing Symfony Form Types by hand, I went for a pluggable OSS Form Builder that works the way I needed it to. 

## How it differs from Ibexa's Form Builder

![Forms container in the Admin UI, with a Form and its fields as content items](/screenshots/forms-container.png)


Ibexa's Form Factory (Enterprise Form Builder) models a form as a
**single form content object**: one content item holds the whole form,
including its field definitions, validations, etc.

This bundle models a form as a **tree of content items** instead:

```
Form
├── Textarea
├── Fieldset (optional)
│   ├── Input (text)
│   ├── Input (email)
│   └── Horizontal Group (optional)
│       ├── Input (first name)
│       └── Input (last name)
└── Button (submit)
```

Every field — input, textarea, select, option, optgroup, fieldset,
horizontal group, button, datalist, output, progress, meter — is its own
content item nested under the form. That means are created, ordered and organized much like a frontend developer would write HTML - but in the Admin panel without actually writing code. 
Rendering walks the tree and builds a Symfony form from it.

The trade-off is deliberate: a tree of content items is more flexible
for editors, but it requires more clicks in the backend and needs more content types up front. The bundle installs all of them with one command — see the
[Installation Steps](https://github.com/vardumper/IbexaFormBuilderBundle#installation).

## Theming: plain HTML, no framework

The bundle ships **no theme and no CSS framework classes**. The form
theme renders standard HTML elements — `<input>`, `<textarea>`,
`<select>`, `<button>`, `<fieldset>`, `<label>` — with the attributes
you set on the field (type, placeholder, class, style, ARIA attributes,
and so on), and nothing else. There are no helper classes to learn and
no framework to depend on: the output is as close to the HTML standard
as a Symfony form theme gets.

That makes the bundle CSS-framework agnostic. Style the output with
your own CSS, Tailwind, Bootstrap, or whatever your project already
uses — the bundle only produces HTML. If you do want to change the
markup, [override individual blocks](https://symfony.com/doc/8.1/form/form_themes.html#creating-custom-themes)
(e.g. `text_widget`, `form_row`) in your own form theme, or
[apply the bundle's theme per form](https://symfony.com/doc/8.1/form/form_themes.html#applying-themes-to-single-forms)
or [globally via `twig.form_themes`](https://symfony.com/doc/8.1/form/form_themes.html#applying-themes-globally).

### Horizontal groups

By default, fields stack vertically. A **Horizontal Group** lays its
child fields out side by side instead — for example first name next to
last name, or a select next to a button. It is a layout tool, not a
field: it has no value of its own.

1. Inside a form, create a **Horizontal Group** content item.
2. Add fields as children of the group (inputs, selects, buttons, …).
   Children render in `order` order, exactly like fields directly under
   a form or fieldset.
3. Optionally give the group a **Label** — rendered as a `<p>` above
   the grid — and a **Class** to target it specifically in CSS.

A group renders as a plain `<div>` with the CSS class `grid` (plus any
class you set on the group). The bundle ships no layout CSS for it, so
you define the grid in your own theme:

```css
/* One row, fields share the width equally. */
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
    gap: 1rem;
    align-items: end;
}

/* Stack on narrow screens. */
@media (max-width: 40rem) {
    .grid {
        grid-template-columns: 1fr;
    }
}

/* Target one group specifically via its Class attribute. */
.grid--name-and-email {
    grid-template-columns: 1fr 1fr;
}
```

`align-items: end` keeps inputs aligned when labels wrap to two lines.
The group itself is not a fieldset: it has no legend and no border.
Use a **Fieldset** when you want a labelled, bordered section. See
[Horizontal groups](/horizontal-group) for the full guide.

## Events

The bundle dispatches six events throughout the submission lifecycle —
before validation, before storage/email, around the DB write, and just
before the notification email is sent — so you can hook into a form
without overriding any services. Each event has its own page with an
example listener: see [Events](/events/).

## Next steps

* [Rendering a form](/getting-started/rendering) — `render_form()`, `render()` / `render_esi()`, and the `/form/{identifier}` route
* [Horizontal groups](/horizontal-group) — side-by-side field layouts
* [Server-side validation](/server-side-validation) — what happens when a submission fails validation
* [Page Builder block](/getting-started/pagebuilder-block) — embedding a form in Page Builder (Enterprise)
* [Events](/events/) — hook into the submission lifecycle