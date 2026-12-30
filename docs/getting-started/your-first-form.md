# Your first form

This walkthrough builds a contact form in the Admin UI and renders it
on a page — no PHP or Twig changes beyond one line. It assumes the
bundle is [installed](https://github.com/vardumper/IbexaFormBuilderBundle#installation)
and the content types are in place.

## 1. Create the form

![Content type picker: Form Builder group](/screenshots/content-type-picker.webp)


1. Open the **Forms** container in the content tree (or wherever you
   keep forms) and create a new **Form** content item.
2. Give it an **Internal Name**, e.g. `Contact Form`. This is what you
   reference when rendering it, and it becomes the form's URL alias.
3. Set **Submission Action** to `both` (store the submission in the
   database *and* send a notification email), and fill in
   **Notification Email (To)** and **Email Subject**. Leave **Method**
   on its default (`post`).
4. Publish the form.

## 2. Add fields

Fields are content items nested under the form. Create them in the
order you want them to appear — the `order` of the children decides
the rendering order.

1. **Input** — Order `5`, Internal Name `name`, Input Type `text`,
   Label "Your name", **Required** on.
2. **Input** — Order `10`, Internal Name `email`, Input Type `email`,
   Label "Your email", **Required** on.
3. **Textarea** — Order `15`, Internal Name `message`, Label
   "Your message", **Required** on.
4. **Button** — Order `20`, Internal Name `send`, Label "Send".

Publish each field as you create it. If you forget, the form renders
without it — publishing a child field invalidates the parent form's
cached structure, so newly added fields appear immediately.

::: tip Grouping fields
Use a **Fieldset** for a labelled, bordered section, or a
[Horizontal Group](/horizontal-group) to lay fields out side by side
(e.g. first name next to last name).
:::

## 3. Render it

Embed the form anywhere with the `render_form()` Twig function,
referencing it by its Internal Name:

```twig
{{ render_form('Contact Form') }}
```

Or by content ID, location ID, or remote ID — see
[Rendering a form](/getting-started/rendering) for all options, and
the `render()` / `render_esi()` subrequest variants.

## 4. Submit and check

Fill in the form and submit. On success you get a confirmation flash
and are redirected back to the form. Then verify:

- **Stored:** the submission appears in **Admin UI → Form
  Submissions**, with the submitted data, IP address and request URI.
- **Emailed:** the notification email arrives at the **Notification
  Email (To)** address, with the subject you set.
- **Invalid data:** leave a required field empty and submit — the
  form re-renders with the error next to the field, and nothing is
  stored or emailed. See
  [Server-side validation](/server-side-validation).

![The submission in Admin UI → Form Submissions](/screenshots/submissions-list.png)

## Next steps

* [Rendering a form](/getting-started/rendering) — `render_form()`, `render()` / `render_esi()`, and the `/form/{identifier}` route
* [Horizontal groups](/horizontal-group) — side-by-side field layouts
* [Events](/events/) — hook into the submission lifecycle