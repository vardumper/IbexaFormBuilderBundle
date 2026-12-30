# Installation

## Requirements

* **Ibexa 6 line (`^2.2.0`)**: Ibexa DXP `^6.0`, PHP `>=8.5`, Symfony `^8.1`
* Doctrine ORM `^2.11` or `^3.0`
* Ibexa 5 support lives on the `ibexa-5` branch (`^1.3.0`): Ibexa DXP `^5.0`, PHP `>=8.3`, Symfony `^7.4`

## 1. Install the bundle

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

## 2. Run the migration

The Flex recipe copies a migration to your `migrations/` directory that creates the `form_submission` table. Run it:

```bash
bin/console doctrine:migrations:migrate
```

## 3. Install the content types

```bash
bin/console vardumper:form-builder:install-content-types
```

This creates or updates the content types required by the bundle
(`form`, `input`, `textarea`, `select`, `option`, `optgroup`,
`fieldset`, `horizontal_group`, `button`, `datalist`, `output`,
`progress`, `meter`) — all installed as `form_builder_*`.

## 4. Create the Forms container (only without Ibexa's own Form Builder)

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

## Configuration

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    from_email: 'no-reply@example.com'   # sender address for notification emails
    forms_location_id: 55                # location ID of the "Forms" container (only used without Ibexa's own Form Builder)
    render_form_as_content: true         # render forms on their front-end content URL; set to false for embed-only
```

The config key is `vardumper_ibexa_form_builder` (the extension alias);
`ibexa_form_builder:` is not recognised. All options are optional.

## Manual installation (without Symfony Flex)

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

Copy `flex/recipe/config/packages/vardumper_ibexa_form_builder_admin_ui.yaml` from
the bundle to `config/packages/vardumper_ibexa_form_builder_admin_ui.yaml`. It wires
the horizontal-group content view to the bundle's template.

### Register the routes

```yaml
# config/routes/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder_routes:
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

## Next steps
![Admin UI after installation](/screenshots/admin-dashboard.png)


* [Your first form](/getting-started/your-first-form) — build a contact form in the Admin UI