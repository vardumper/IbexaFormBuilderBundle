# Server-side validation

Browser validation (the `required` attribute, HTML5 patterns, …) is only
a convenience — anyone can submit a crafted POST request that bypasses
it. Every form built by this bundle is validated again on the server
before anything is stored or emailed.

## How it works

![A required field left empty on the frontend](/screenshots/frontend-validation-errors.png)


1. When a form is submitted, `FormController::renderForm()` calls
   `$form->handleRequest($request)` and only proceeds when
   `$form->isValid()` is true. Invalid submissions are re-rendered with
   the errors shown next to the offending fields; nothing is stored and
   no email is sent.
2. Constraints come from the field's own settings, resolved by
   `ConstraintResolver` at form-build time:
   - **Required** → `NotBlank`
   - **Min/Max length** → `Length`
   - **Min/Max value** → `Range`
   - **Pattern** → `Regex`
   - The structured **Constraints** editor (or its JSON storage) adds
     `Email`, `Url`, `Uuid`, `Isbn`, `Luhn`, `GreaterThan`, …

## Required checkbox ("Accept terms")

A checkbox that must be accepted works out of the box:

1. Create an **Input** field with Input Type **checkbox**.
2. Set **Required** on.
3. Set **Value** to whatever should be submitted when checked, e.g.
   `yes`. The submitted value becomes the checkbox's `value` attribute;
   the form data itself is boolean (`true` when checked).
4. Optionally set **Checked** to pre-tick it. Pre-ticked does not mean
   validated: if the visitor unticks it and submits, the server-side
   `NotBlank` constraint fails and the submission is rejected.

An unchecked checkbox submits no data at all, so `NotBlank` catches it
on the server regardless of what the browser enforces. The same
applies to every other required field — never rely on the browser
alone.

## Custom server-side rules

Use the `ibexa_form_builder.pre_validation` event
(`PreValidationEvent`) to cancel a submission before storage, or
`ibexa_form_builder.pre_submit` (`PreSubmitEvent`) to inspect or
modify the cleaned data. See `src/Event/` for the event classes.
