# Rendering a form

A form is rendered by the `FormController::renderForm()` action, which
resolves the form, builds a Symfony form from its content tree, and
handles GET and POST. You can call it three ways: the `render_form()`
Twig function (recommended), a `render()` / `render_esi()` subrequest,
or by linking directly to its route.

## `render_form()` (recommended)

Pass **exactly one** identifier. A single positional argument is
treated as the route identifier: numeric values try a content ID first,
then fall back to a location ID; non-numeric values are matched against
the form's `form_builder_name` field. Named arguments map one-to-one to
the controller parameters:

```twig
{{ render_form(54) }}                                        {# by content ID #}
{{ render_form(locationId: 56) }}                            {# by location ID #}
{{ render_form('Search Form') }}                             {# by form_builder_name #}
{{ render_form(remoteContentId: 'search-form') }}            {# by remote ID #}
{{ render_form(remoteLocationId: 'search-form') }}           {# by location remote ID #}
```

`render_form()` renders the form as an **inline** subrequest — the
form is part of the page response, so it inherits the page's caching
behaviour. That is usually what you want on a normal page.

## Subrequest: `render()` vs `render_esi()`

You can also invoke the controller directly:

```twig
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { contentId: 54 })) }}
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { locationId: 56 })) }}
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { formName: 'Search Form' })) }}
```

`render()` behaves like `render_form()`: inline, cache headers
discarded, page caching applies. `render_esi()` renders the form as a
separate ESI fragment, so the controller's own cache headers take
effect on their own: `s-maxage=3600`, `must-revalidate`, and
`Last-Modified` taken from the form's modification date. An unchanged
form returns `304 Not Modified`; a changed form is revalidated
independently of the surrounding page.

Use `render_esi()` when embedding a form in a cached page. It requires
ESI to be enabled on your stack:

```twig
{{ render_esi(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { contentId: 54 })) }}
```

## Direct link

The action is also reachable as a route, so a form can be linked to
directly (for example from a menu or a call-to-action):

```
/form/{identifier}
```

where `{identifier}` is a numeric content/location ID or a form name.
A successful submission redirects back to the same URL.

::: warning Leaving the direct URL active is potentially a bad idea
Forms are rendered on their content URL by design — Ibexa defines
which content types are rendered in the frontend via `content_view`
configuration, and a form's `full` view renders the actual form (see
below). On top of that, `/form/{identifier}` is public and guessable:
anyone who knows or guesses a content ID or form name can open the
form and submit to it directly, bypassing whatever page context the
form was meant to live in (a search form on every page, a comment form
under an article, …).

If you only ever embed forms via `render_form()` or the Page Builder
block, disable front-end rendering of forms as content:

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    render_form_as_content: false
```

With that set, a form's content URL shows Ibexa's generic field dump
instead of the form, and the form only appears where you embed it.
:::

Forms render on their content URL by design: which content types are
rendered in the frontend is defined by Ibexa's `content_view`
configuration, and this bundle swaps the `full` view of a
`form_builder_form` for the actual form (outside the admin siteaccess).
The `render_form_as_content` option above turns that swap off.

## In a controller

Forwarding to `FormController::renderForm()` works the same as the
Twig subrequest — pass exactly one identifier, and the returned
response renders (and handles submission of) the form. This is useful
when the form has to be rendered from PHP rather than a template, for
example in a custom controller action or an API-adjacent endpoint.

```php
// by content ID
$this->forward('vardumper\IbexaFormBuilderBundle\Controller\FormController::renderForm', [
    'contentId' => 123,
]);
```

## Next steps

* [Server-side validation](/server-side-validation) — what happens when a submission is invalid
* [Introduction — Events](/introduction#events) — hook into the submission lifecycle