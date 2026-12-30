# Page Builder block (issue #28)

Investigation result: Page Builder is Enterprise-only
(`ibexa_fieldtype_page` is not in the OSS composer dependencies), so
this bundle cannot depend on it. Instead the bundle *prepends* a
block definition for the `ibexa_fieldtype_page` extension
(`IbexaFormBuilderExtension::prepend()`). Symfony ignores prepended
config for extensions that are not registered, so OSS installs are
unaffected, and Enterprise installs get a "Form Builder form" block
in the Page Builder block menu with no extra configuration.

The block takes one attribute, `form_identifier` (the form's name or
content ID), and renders the form through the normal `render_form`
action as a subrequest, so preview and submission behave exactly
like a standalone form.

Known limitation: the attribute is a plain string, not a content
picker. A `content`-type attribute would need a Universal Discovery
Widget configuration restricted to `form_builder_form` content
types; add it when an Enterprise install is available to test
against.
