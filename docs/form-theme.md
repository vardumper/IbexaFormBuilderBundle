# Custom Form Theme

The bundle ships a custom form theme,
`@VardumperIbexaFormBuilderBundle/form_themes/custom_form_theme.html.twig`,
which defines the HTML each field type produces. It is applied
automatically: `form/form.html.twig` sets it with `{% form_theme %}`
for every rendered form, so no configuration is needed.

The theme is deliberately plain: standard HTML elements, the
attributes you set on the field, and nothing else — no helper
classes, no framework. Blocks it does not define (e.g. `form_label`,
`form_errors`, `choice_widget_expanded`) fall back to Symfony's
default form theme.

## What each block produces

![The rendered form: plain HTML, no helper classes](/screenshots/frontend-form.png)

![Editing an Input field in the Admin UI](/screenshots/input-edit.png)


| Block | Produces |
|---|---|
| `text_widget` | `<input type="…">` — used for all input types (`text`, `email`, `number`, `date`, …), with `required`/`disabled` and every other attribute passed through from the field. |
| `textarea_widget` | `<textarea>` with the field's value as its content; attributes passed through. |
| `choice_widget_collapsed` | `<select>` — including `<optgroup>` for grouped choices, a placeholder `<option>` when set, and `multiple`/`required`/`disabled` handling. |
| `choice_widget` | Dispatches to `choice_widget_collapsed` or `choice_widget_expanded` (the latter falls back to Symfony's default — radio/checkbox lists). |
| `datalist_widget` | A native `<datalist>` of `<option>` elements — a display element, not an input. |
| `output_widget` | `<output>` with the field's value. |
| `progress_widget` | `<progress>` with `value`/`max` from the field's attributes. |
| `meter_widget` | `<meter>` with `value`, `min`, `max`, `low`, `high` and `optimum`. |
| `button_widget` | `<button type="…">` with the label as its content. |
| `submit_widget` | `<input type="submit">` with the label as its `value`. |
| `button_row` / `submit_row` | Just the widget — no label, no wrapper. |
| `form_row` | Label + widget + errors. Supports label wrapping (`<label>` around the widget), label after the widget, and helper text (`<small id="…-helper">`, wired via `aria-describedby`). |
| `form_widget_compound` / `form_rows` | Renders children in order via `form_row()`. |
| `form_row` (compound) | `<fieldset>` + `<legend>` for fieldsets; a `<div class="grid">` (plus the group's class) for horizontal groups — see [Horizontal groups](/horizontal-group). |

## Attribute passthrough

Every widget block loops over the field's `attr` array and prints it
as HTML attributes. Boolean `true` values render as `attr="attr"`
(e.g. `required="required"`), `false`/`null`/empty values are
skipped. That is how the field editor's HTML attributes, ARIA
attributes and `data_*` / Alpine attributes reach the markup —
without the theme knowing about any of them.

## Applying and overriding

Globally, add the theme to `twig.form_themes` (it then applies to
every form in the app):

```yaml
# config/packages/twig.yaml
twig:
    form_themes:
        - '@VardumperIbexaFormBuilderBundle/form_themes/custom_form_theme.html.twig'
```

Per form, use the `{% form_theme %}` tag. To change the markup for
one field type, override just that block (e.g. `text_widget`) in your
own theme — see
[Symfony's form theming docs](https://symfony.com/doc/8.1/form/form_themes.html#creating-custom-themes).

## Next steps

* [Theming](/introduction#theming-plain-html-no-framework) — why there is no shipped theme or CSS
* [Rendering a form](/getting-started/rendering) — `render_form()`, `render()` / `render_esi()`