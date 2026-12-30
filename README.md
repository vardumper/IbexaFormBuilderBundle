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

Standalone Ibexa DXP bundle for rendering frontend-facing forms managed as Ibexa content. Forms are a content tree — a form, optional fieldsets and horizontal groups, and inputs of various types — instead of a single form object. Submissions are stored in a database table and/or delivered via email.

## Requirements

* **Ibexa 6 line (`^2.2.0`)**: Ibexa DXP `^6.0`, PHP `>=8.5`, Symfony `^8.1`
* Doctrine ORM `^2.11` or `^3.0`
* Ibexa 5 support lives on the `ibexa-5` branch (`^1.3.0`): Ibexa DXP `^5.0`, PHP `>=8.3`, Symfony `^7.4`

## Features

* Forms managed as content: a tree of `Form → Fieldset / Horizontal Group → Input, Textarea, Select, Button, …` — every field is its own content item
* As close to the HTML standard as a Symfony form theme gets — no helper classes, no framework lock-in — so it's as flexible as HTML itself
* Built on Symfony Forms, with browser *and* server-side validation
* Submissions stored in a `form_submission` table and/or emailed (To/CC/BCC, configurable subject), browsable in the Admin UI
* Pre-made **Page Builder block** ("Form Builder Form") on Enterprise installs — pick a form in the block menu, no extra configuration
* Horizontal groups for side-by-side layouts (e.g. first name / last name)
* Grouped field editor: fields are reordered into Identity, type-specific, HTML, Accessibility and Advanced sections in the Admin UI
* Installs alongside Ibexa's own (Enterprise) Form Builder without conflicts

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
- Copy the Doctrine ORM mapping config to `config/packages/vardumper_ibexa_form_builder.yaml`
- Copy the Ibexa admin-ui config to `config/packages/vardumper_ibexa_form_builder_admin_ui.yaml`
- Copy the route import to `config/routes/vardumper_ibexa_form_builder.yaml`
- Copy the database migration to `migrations/`

### 2. Run the migration

The Flex recipe copies a migration to your `migrations/` directory that creates the `form_submission` table. Run it:

```bash
bin/console doctrine:migrations:migrate
```

### 3. Install the content types

```bash
bin/console vardumper:form-builder:install-content-types
```

### 4. Create the Forms container (only without Ibexa's own Form Builder)

On installations without Ibexa's own Form Builder bundle, this bundle adds a "Forms" item to the Admin UI main menu. It links to a "Forms" container in the content tree, which you create once:

```bash
bin/console vardumper:form-builder:create-forms-container
```

The menu item only appears once the container exists. If the created location ID differs from the default (55), point the bundle config at it:

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    forms_location_id: 56 # the ID printed by the command above
```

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

> Note: the extension already prepends this mapping, so this step is only needed if you removed that prepend; it is harmless to keep both.

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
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

Copy `flex/recipe/config/packages/vardumper_ibexa_form_builder_admin_ui.yaml` from the bundle to `config/packages/vardumper_ibexa_form_builder_admin_ui.yaml`. It wires the horizontal-group content view to the bundle's template.

### Register the routes

```yaml
# config/routes/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder_routes:
    resource: '@VardumperIbexaFormBuilderBundle/config/routes.yaml'
```

### Run the migration

Copy the migration from `flex/recipe/migrations/` in the bundle to your `migrations/` directory and run it (or create the table manually):

```sql
CREATE TABLE form_submission (
    id          INT AUTO_INCREMENT NOT NULL,
    content_id  INT NOT NULL,
    submitted_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                data        JSON NOT NULL,
                ip_address  VARCHAR(45) DEFAULT NULL,
                request_uri VARCHAR(2048) DEFAULT NULL,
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

## Further Reading

Full documentation lives on the GitHub Pages site:

* [Introduction](https://vardumper.github.io/IbexaFormBuilderBundle/introduction.html) — why this bundle exists, how it differs from Ibexa's Form Builder, theming, and events
* [Rendering a form](https://vardumper.github.io/IbexaFormBuilderBundle/getting-started/rendering.html) — `render_form()`, `render()` / `render_esi()`, and the `/form/{identifier}` route
* [Horizontal groups](https://vardumper.github.io/IbexaFormBuilderBundle/horizontal-group.html)
* [Server-side validation](https://vardumper.github.io/IbexaFormBuilderBundle/server-side-validation.html)
* [Page Builder block](https://vardumper.github.io/IbexaFormBuilderBundle/getting-started/pagebuilder-block.html)

Configuration, rendering, submission handling, console commands and running the tests are covered in the documentation as well — start with the [Introduction](https://vardumper.github.io/IbexaFormBuilderBundle/introduction.html).
