<p align="center"><a href="https://www.concept24.ro" target="_blank"><img src="https://www.concept24.ro/images/settings/cRMRwgu8VIrFOtTQYJbAOzRkhV8jdMOL8Yy7qQcJ.png" width="400" alt="C24 CMS"></a></p>

# Freeform Strings

A Laravel Nova field for editing the texts of a `freeform` content band. It shows one input for each `{{s:key}}` token of the band HTML and one tab for each language.

> Part of the **C24CMS** e-commerce platform. The field works with the platform's own models and tables (listed under *Requirements*), so it is not a general purpose field.

## Requirements

| | Versions |
|---|---|
| PHP | 8.4 or newer |
| Laravel Nova | 5 |
| Platform code | `App\Modules\Blocktext\Support\FreeformStringKeys` |

## Installation

```bash
composer require concept24/freeform-strings
```

The service provider is discovered automatically; there is nothing to publish.

## Usage

```php
use Concept24\FreeformStrings\FreeformStrings;

FreeformStrings::make(__('Texts'), 'strings')->hideFromIndex(),
```

The form must also contain a Nova `Code` field with the attribute `html`: the list of texts follows the HTML while it is being edited.

## What it saves

The field writes the `strings` attribute of each translation of the model: a list of `key => text`. The raw JSON can also be edited in the „Avansat (JSON)” section of the same field.

The model needs translations (`astrotomic/laravel-translatable`), and the translation model needs a `stringsMap()` method that returns the current texts.

The languages come from `concept24/nova-astrotranslatable-ai` if it is installed, otherwise from `config('translatable.locales')`.

## Browser events

| Event | Meaning |
|---|---|
| `freeform-strings:state` | sent by the field when it starts and at every change |
| `freeform-strings:set` | received by the field; replaces its current texts |

They are used by [concept24/freeform-preview](https://packagist.org/packages/concept24/freeform-preview).

## Versions

| Version | Changes |
|---|---|
| 1.0.0 | First public version |

## License

MIT
