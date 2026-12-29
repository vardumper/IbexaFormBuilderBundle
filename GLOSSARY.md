# IbexaFormBuilderBundle

Renders frontend-facing forms managed as Ibexa content: a form is a content
item, its fields are nested content items, and submissions are stored in a
database table and/or delivered by email.

## Language

**Form**:
A content item of the `form_builder_form` content type. A form owns its
fields as nested content items and carries the submission settings
(method, action, notification email, subject).
_Avoid_: Page, template

**Field**:
A single form input modelled as its own content item nested under a form —
input, textarea, select, option, option group, fieldset, horizontal group,
button, datalist, output, progress, or meter.
_Avoid_: Control, widget, element

**Field type**:
One of the twelve `form_builder_*` content types a field can be, besides
the `form_builder_form` content type itself.
_Avoid_: Field kind, control type

**Field attribute**:
A single editable property of a field, e.g. its label, placeholder, or
`aria-hidden` value. Field attributes are grouped into main and sidebar
groups in the field editor.
_Avoid_: Property, setting, option

**Horizontal group**:
A field that groups sibling fields side by side (e.g. first and last name).
_Avoid_: Row, layout group

**Submission**:
One completed form, stored as a `FormSubmission` row keyed by the form's
content id, with the submitted data and submission timestamp.
_Avoid_: Entry, record, post

**Notification email**:
The email a submission triggers, addressed from the form's notification
settings (To/CC/BCC/subject). A submission may be stored, emailed, or both.
_Avoid_: Confirmation email
