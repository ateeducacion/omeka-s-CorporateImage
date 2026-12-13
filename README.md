# CorporateImage for Omeka S

[![codecov](https://codecov.io/gh/ateeducacion/omeka-s-CorporateImage/branch/main/graph/badge.svg)](https://codecov.io/gh/ateeducacion/omeka-s-CorporateImage)

<a href="https://ateeducacion.github.io/omeka-s-playground/?blueprint=https%3A%2F%2Fraw.githubusercontent.com%2Fateeducacion%2Fomeka-s-CorporateImage%2Frefs%2Fheads%2Fmain%2Fblueprint.json">
  <img src="https://raw.githubusercontent.com/ateeducacion/omeka-s-CorporateImage/refs/heads/main/.github/assets/playground-preview-button.svg" alt="Try CorporateImage in your browser" width="224">
</a><br>
<small><a href="https://ateeducacion.github.io/omeka-s-playground/?blueprint=https%3A%2F%2Fraw.githubusercontent.com%2Fateeducacion%2Fomeka-s-CorporateImage%2Frefs%2Fheads%2Fmain%2Fblueprint.json">Try in your browser</a></small>

CorporateImage (module name: `PersonalizedHeaderFooter`) lets administrators add custom HTML for the public header and footer of Omeka S sites from the module configuration screen.

## What it does

- Adds a configuration form with two fields: **Personalized Header HTML** and **Personalized Footer HTML**.
- Stores those values in Omeka settings with compatibility support for different Omeka versions.
- Provides install/uninstall handling to create and clean module settings.

## How to use

1. Install and activate the module in Omeka S.
2. Go to **Modules → PersonalizedHeaderFooter → Configure**.
3. Add your header and footer HTML.
4. Save changes.

## Development with Docker

- Start the stack: `make up` (or `make upd` in the background), then open http://localhost:8080 and log in as `admin@example.com` / `password`.
- Stop it: `make down`. To start again from scratch, run `make clean`.

The stack uses the image `erseco/alpine-omeka-s:4.2` and stores the data in a SQLite file in the `omekas_data` volume, so there is no database service. SQLite support is experimental and for development only.
`blueprint.json` is the same file as the Omeka S Playground: on the first start it installs Omeka S from its `install` block (title, locale, timezone, administrator), and on every start it applies the rest (users, this module, the demo site).

## Repository structure

```text
omeka-s-CorporateImage/
├── Module.php                 # Main module class and settings handling
├── config/module.ini          # Module metadata and Omeka compatibility
├── config/module.config.php   # Module configuration
├── src/Form/ConfigForm.php    # Admin configuration form
├── blueprint.json             # Omeka S Playground setup
├── test/                      # PHPUnit tests
└── README.md
```

## Requirements

- Omeka S 4.x
- PHP 8.3+

> Omeka S checks `omeka_version_constraint` when it discovers a module, but it does
> not check the module's PHP requirement when installing from a ZIP. Upgrade PHP
> before installing or activating this module.

## License

GPL-3.0-or-later. See `LICENSE`.

## Coverage

Run `make test-coverage` with PCOV or Xdebug enabled. The target measures `Module.php`
and all PHP code under `src/`, writes `coverage.xml`, and fails below 90% line
coverage. CI uploads the report to Codecov using GitHub OIDC; both project and
patch coverage targets are 90%.
