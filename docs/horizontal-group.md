# Horizontal groups

A **Horizontal Group** lays its child fields out side by side instead
of stacked in a vertical form. It renders as a plain `<div>` with the
CSS class `grid` (plus any `class` attribute you set on the group), so
you control the layout entirely with your own CSS.

## Creating one

![Editing a Horizontal Group](/screenshots/horizontal-group-edit.png)


1. Inside a form, create a **Horizontal Group** content item.
2. Add fields as children of the group (inputs, selects, buttons, …).
   Children render in `order` order, exactly like fields directly
   under a form or fieldset.
3. Optionally give the group a **Label** — it is rendered as a `<p>`
   above the grid — and a **Class** to target it specifically.

The group itself is not a fieldset: it has no legend and no border.
Use a **Fieldset** when you want a labelled, bordered section.

## Sample CSS

![Horizontal group rendered on the frontend: First name and Last name side by side](/screenshots/frontend-horizontal-group.png)


The bundle ships no layout CSS for groups, so add something like this
to your theme:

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

Notes:

- `align-items: end` keeps inputs aligned when labels wrap to two
  lines.
- For a fixed number of columns, replace `repeat(auto-fit, …)` with
  e.g. `grid-template-columns: 2fr 1fr;`.
- The group's `id` is also available if you need to target it without
  a class.
