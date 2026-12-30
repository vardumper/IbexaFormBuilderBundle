<!-- Header logos: no <table> — GitHub strips inline styles from table/tr/td,
     so border:none never reaches the browser and cells render with a 1px outline.
     A centered <p> with inline-block images keeps both logos borderless. -->
<p align="center">
  <a href="https://cohesivo.com" target="_blank">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://cohesivo.com/frontend/images/svg/logotypes/cohesivo-by-ibexa-logo-icon-gradient-name-white.svg" />
      <img src="https://cohesivo.com/frontend/images/svg/logotypes/cohesivo-by-ibexa-logo-icon-gradient-name-dark.svg" style="display:inline-block; vertical-align:top; height:85px; width:auto; max-width:300px;" alt="Cohesivo Logo" />
    </picture>
  </a>
  <!-- Form icon: Flaticon https://www.flaticon.com/free-icon/form_13330944 -->
  <img src="src/Resources/badges/form.png" style="display:inline-block; vertical-align:top; margin-left:12px; height:85px; width:auto; max-width:220px;" alt="Form Icon" />
</p>
<h1 align="center">IbexaFormBuilderBundle</h1>

<p align="center" dir="auto">
    <a href="https://dtrack.erikpoehler.us/projects/599a2bc2-1a7d-4b87-a1bf-ded2d715161c"><img src="https://dtrack.erikpoehler.us/api/v1/badge/vulns/project/599a2bc2-1a7d-4b87-a1bf-ded2d715161c?apiKey=odt_nG83W_EAcQZkk6b5KqknIVoK8nfNjSz38Ompnn" alt="Dependency Track"></a>
    <a href="https://github.com/vardumper/IbexaFormBuilderBundle/releases/latest" rel="nofollow">
        <img src="https://img.shields.io/github/v/release/vardumper/IbexaFormBuilderBundle" alt="Latest release" />
    </a>
    <a href="https://packagist.org/packages/vardumper/ibexa-form-builder-bundle" rel="nofollow"><img src="https://img.shields.io/packagist/dt/vardumper/ibexa-form-builder-bundle" alt="Total Downloads" /></a>
    <img src="https://img.shields.io/badge/license-mit-red" alt="License" />
    <img src="https://img.shields.io/badge/unit%20tests-passing-green?style=flat&amp;color=%234c1" alt="Unit tests passing">
    <img src="https://raw.githubusercontent.com/vardumper/IbexaFormBuilderBundle/refs/heads/main/coverage.svg" alt="Code Coverage" />
    <img src="src/Resources/badges/cohesivo-6.svg" alt="Cohesivo 6.x" />
</p>
Standalone Ibexa DXP bundle for rendering frontend-facing forms managed as Ibexa content. Forms are modelled as a content type tree — each field (input, textarea, select, option, optgroup, fieldset, horizontal group, button, datalist, output, progress, meter) is a separate content item nested under a form content item. Submissions are stored in a dedicated database table and/or delivered via email.

## Requirements

* **Ibexa 6 line (`^2.2.0`)**: Ibexa DXP `^6.0`, PHP `>=8.5`, Symfony `^8.1`
* Doctrine ORM `^2.11` or `^3.0`
* Ibexa 5 support lives on the `ibexa-5` branch (`^1.3.0`): Ibexa DXP `^5.0`, PHP `>=8.3`, Symfony `^7.4`

## Features

* Forms are managed as content inside the Ibexa content tree
* Uses Symfony Forms under the hood, including Validation  
* Supports horizontal grouping (eg: first name, last name)
* Tag-aware result caching via Symfony Cache (cache invalidated on content publish)
* Form submissions can be stored in a dedicated `form_submission` database table
* Form submissions can trigger an Email notifications (configurable To/CC/BCC/Subject)
* Admin UI for browsing and viewing submissions
* Console commands to install required content types
* Symfony Flex recipe for zero-configuration installation
* Can now be installed alongside Ibexa's own Form Builder (in Enterprise versions)
* Adds a "Forms" item to the Admin UI main menu on installations without Ibexa's own Form Builder

## Installation

### 1. Install the bundle

If your project uses [Symfony Flex](https://symfony.com/doc/current/setup/flex.html) (recommended), add the private recipe endpoint to your project's `composer.json` once:

```json
"extra": {
    "symfony": {
        "endpoint": [
            "https://raw.githubusercontent.com/vardumper/IbexaFormBuilderBundle/main/flex/index.json",
            "flex://defaults"
        ]
    }
}
```

Then install:

```bash
composer require vardumper/ibexa-form-builder-bundle
```

Symfony Flex will automatically:
- Register the bundle in `config/bundles.php`
- Copy the Doctrine ORM mapping config to `config/packages/ibexa_form_builder.yaml`
- Copy the Ibexa admin-ui config to `config/packages/ibexa_form_builder_admin_ui.yaml`
- Copy the route import to `config/routes/ibexa_form_builder.yaml`
- Copy the database migration to `migrations/`

### 2. Run the migration

The Flex recipe copies a migration to your `migrations/` directory that creates the `form_submission` table.
Run it:

```bash
bin/console doctrine:migrations:migrate
```

### 3. Install the content types

```bash
bin/console vardumper:form-builder:install-content-types
```

### 4. Create the Forms container (only without Ibexa's own Form Builder)

On installations without Ibexa's own Form Builder bundle, this bundle adds a
"Forms" item to the Admin UI main menu. It links to a "Forms" container in
the content tree, which you create once:

```bash
bin/console vardumper:form-builder:create-forms-container
```

The menu item only appears once the container exists. If the created
location ID differs from the default (55), point the bundle config at it:

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    forms_location_id: 56 # the ID printed by the command above
```

---

<details>
<summary>Manual installation (without Symfony Flex)</summary>

### Register the bundle in `config/bundles.php`

```php
return [
    // ...
    vardumper\IbexaFormBuilderBundle\VardumperIbexaFormBuilderBundle::class => ['all' => true],
];
```

### Register the Doctrine ORM mapping

> Note: the extension already prepends this mapping, so this step is only
> needed if you removed that prepend; it is harmless to keep both.

```yaml
# config/packages/ibexa_form_builder.yaml
doctrine:
    orm:
        mappings:
            IbexaFormBuilder:
                is_bundle: false
                type: attribute
                dir: '%kernel.project_dir%/vendor/vardumper/ibexa-form-builder-bundle/src/Entity'
                prefix: 'vardumper\IbexaFormBuilderBundle\Entity'
                alias: IbexaFormBuilder
```

### Register the admin-ui config

Copy `flex/recipe/config/packages/ibexa_form_builder_admin_ui.yaml` from
the bundle to `config/packages/ibexa_form_builder_admin_ui.yaml`. It wires
the horizontal-group content view to the bundle's template.

### Register the routes

```yaml
# config/routes/ibexa_form_builder.yaml
ibexa_form_builder_routes:
    resource: '@VardumperIbexaFormBuilderBundle/config/routes.yaml'
```

### Run the migration

Copy the migration from `flex/recipe/migrations/` in the bundle to your
`migrations/` directory and run it (or create the table manually):

```sql
CREATE TABLE form_submission (
    id          INT AUTO_INCREMENT NOT NULL,
    content_id  INT NOT NULL,
    submitted_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
    data        JSON NOT NULL,
    ip_address  VARCHAR(45) DEFAULT NULL,
    PRIMARY KEY (id)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;
```

```bash
bin/console doctrine:migrations:migrate
```

### Install the content types

```bash
bin/console vardumper:form-builder:install-content-types
```

### Create the Forms container (only without Ibexa's own Form Builder)

See step 4 above.
</details>

## Configuration

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    from_email: 'no-reply@example.com'   # sender address for notification emails
    forms_location_id: 55                # location ID of the "Forms" container (only used without Ibexa's own Form Builder)
```

The config key is `vardumper_ibexa_form_builder` (the extension alias);
`ibexa_form_builder:` is not recognised. Both options are optional and
default to `''` and `55` respectively.

## Console Commands

| Command | Description |
|---|---|
| `vardumper:form-builder:install-content-types` | Creates or updates the content types required by the bundle (`form`, `input`, `textarea`, `select`, `option`, `optgroup`, `fieldset`, `horizontal_group`, `button`, `datalist`, `output`, `progress`, `meter`) — all installed as `form_builder_*` |
| `vardumper:form-builder:sync-order` | Retroactively syncs the `form_builder_order` field value → location priority so the admin sub-item list reflects the intended field order |
| `vardumper:form-builder:create-forms-container` | Creates a "Forms" container under the content tree root (only needed without Ibexa's own Form Builder, for the main-menu "Forms" item) |

## Rendering a Form

Pass **exactly one** identifier — `contentId`, `locationId`, `formName`,
`remoteContentId` or `remoteLocationId` — to
`FormController::renderForm()`, or use the `render_form()` Twig function.
Numeric identifiers try a content ID first, then fall back to a location
ID; non-numeric identifiers are matched against the form's
`form_builder_name` field.

### Twig (recommended)

```twig
{{ render_form(54) }}                                        {# by content ID #}
{{ render_form(locationId: 56) }}                            {# by location ID #}
{{ render_form('Search Form') }}                             {# by form_builder_name #}
{{ render_form(remoteContentId: 'search-form') }}            {# by remote ID #}
{{ render_form(remoteLocationId: 'search-form') }}           {# by location remote ID #}
```

### Controller / subrequest

```php
// by content ID
$this->forward('vardumper\IbexaFormBuilderBundle\Controller\FormController::renderForm', [
    'contentId' => 123,
]);
```

```twig
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { contentId: 54 })) }}
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { locationId: 56 })) }}
{{ render(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { formName: 'Search Form' })) }}
```
Or link directly via the registered route (`render_form`):

```
/form/{identifier}
```
where `{identifier}` is a numeric content/location ID or a form name.

### `render()` vs `render_esi()`

`render()` (and `render_form()`) renders the form as an **inline**
subrequest: the form is part of the page response, so the cache headers
the controller sets are discarded, so the form inherits the page's
caching behaviour. `render_esi()` renders it as a separate ESI fragment, so those
headers take effect on their own: `s-maxage=3600`, `must-revalidate`,
and `Last-Modified` taken from the form's modification date — an
unchanged form returns `304 Not Modified` and a changed form is
revalidated independently of the surrounding page. Use `render_esi()`
when embedding a form in a cached page; it requires ESI to be enabled
on your stack.

```twig
{{ render_esi(controller('vardumper\\IbexaFormBuilderBundle\\Controller\\FormController::renderForm', { contentId: 54 })) }}
```

## Submission Handling

Set the **Submission Action** (`form_builder_submission_action`) field on
your form content item to one of:

| Value | Behaviour |
|---|---|
| `store` | Saves the submission to the `form_submission` database table |
| `email` | Sends a notification email (requires `form_builder_notification_email` to be filled) |
| `both` | Stores the submission and sends the email |
| *(unset)* | Stores the submission (same as `store`) |

Email fields on the form content item:

| Field | Description |
|---|---|
| `form_builder_notification_email` | To address |
| `form_builder_notification_email_cc` | CC address (optional) |
| `form_builder_notification_email_bcc` | BCC address (optional) |
| `form_builder_email_subject` | Email subject line (optional, defaults to "New form submission") |

If the To address is empty, the email is silently skipped.


## Extending the Form Theme and Templates

The bundle renders forms with
`@VardumperIbexaFormBuilderBundle/form_themes/custom_form_theme.html.twig`.
Apply it per form or globally:

```twig
{% form_theme form '@VardumperIbexaFormBuilderBundle/form_themes/custom_form_theme.html.twig' %}
```

```yaml
# config/packages/twig.yaml
twig:
    form_themes:
        - '@VardumperIbexaFormBuilderBundle/form_themes/custom_form_theme.html.twig'
```

Override individual blocks (`text_widget`, `textarea_widget`,
`choice_widget`, `form_row`, …) in your own theme, or override bundle
templates by copying them to
`templates/bundles/VardumperIbexaFormBuilderBundle/`.

## Events

The bundle dispatches six events throughout the form submission lifecycle, giving you fine-grained control without needing to override any services. All event names are defined as constants on `FormBuilderEvents`.

| Constant | Dispatched | Cancellable |
|---|---|---|
| `PRE_VALIDATION` | After `handleRequest()`, before `isValid()` is evaluated | ✔ Cancelling prevents `SubmissionHandler` from running at all |
| `PRE_SUBMIT` | After POST data is cleaned, before any storage or email action | ✔ Cancelling skips both; listeners may also call `setData()` to enrich or sanitize the data |
| `PRE_STORE_SUBMISSION` | Before `persist()` + `flush()` | ✔ Cancelling skips the DB write; the email action still proceeds |
| `POST_STORE_SUBMISSION` | After `flush()`; entity carries its auto-generated ID | ✗ |
| `PRE_SEND_EMAIL` | After the `Email` object is built, before sending | ✔ Cancelling suppresses the send; mutate the `Email` object directly to change recipients, subject, or body |
| `POST_SUBMIT` | After `PRE_SUBMIT` passes (store/email listeners act on it) | ✗ Fired only when `PRE_SUBMIT` was not cancelled |

Cancellable events expose `cancel()` and `isCancelled()`. Calling `cancel()` does **not** call `stopPropagation()`, so subsequent listeners on the same event still receive it.

### Example: reject submissions that appear to be spam

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreSubmitEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_SUBMIT)]
final class SpamFilterListener
{
    public function __invoke(PreSubmitEvent $event): void
    {
        $data = $event->getData();

        if (isset($data['website']) && $data['website'] !== '') {
            $event->cancel(); // honeypot field was filled — silently discard
            return;
        }

        // Strip HTML from all string values before storage
        $event->setData(array_map(
            static fn (mixed $v) => is_string($v) ? strip_tags($v) : $v,
            $data,
        ));
    }
}
```

### Example: push every stored submission to an external CRM

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use GuzzleHttp\ClientInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PostStoreSubmissionEvent};

#[AsEventListener(event: FormBuilderEvents::POST_STORE_SUBMISSION)]
final class CrmIntegrationListener
{
    public function __construct(private readonly ClientInterface $httpClient)
    {
    }

    public function __invoke(PostStoreSubmissionEvent $event): void
    {
        $submission = $event->getSubmission();

        $this->httpClient->request('POST', 'https://crm.example.com/api/leads', [
            'json' => [
                'source_id' => $submission->getId(),
                'form_id'   => $submission->getContentId(),
                'data'      => $submission->getData(),
            ],
        ]);
    }
}
```

## Run Tests

This bundle uses [Pest](https://pestphp.com/) for testing.

```bash
composer install
vendor/bin/pest --min=50
```

### Coverage Report

```bash
XDEBUG_MODE=coverage vendor/bin/pest --coverage-html=coverage-report
```
