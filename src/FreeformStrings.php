<?php

namespace Concept24\FreeformStrings;

use App\Modules\Blocktext\Support\FreeformStringKeys;
use Illuminate\Database\Eloquent\Model;
use Kiritokatklian\NovaAstrotranslatable\FieldServiceProvider as TranslatableServiceProvider;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Structured "Texte" of a `freeform` band: one input per `{{s:key}}` token of the band's HTML, one tab per locale.
 * Single owner of the `strings` translation attribute (site_block_texts_trans.strings): the raw JSON lives inside
 * the field ("Avansat (JSON)") and is written from the same state, so nothing is written twice.
 *
 * The HTML is read live in the browser from the `html` field (`html-change` event); the initial HTML and the
 * locale list come from the resolved field.
 */
class FreeformStrings extends Field
{
    public $component = 'freeform-strings';

    public $showOnIndex = false;

    /**
     * @return array<string, string> locale code => label
     */
    public static function locales(): array
    {
        if (class_exists(TranslatableServiceProvider::class)) {
            return TranslatableServiceProvider::getLocales();
        }

        return array_combine(config('translatable.locales', ['ro']), config('translatable.locales', ['ro']));
    }

    public function resolve($resource, $attribute = null): void
    {
        $locales = static::locales();
        $value   = [];
        foreach (array_keys($locales) as $locale) {
            $translation    = $resource->getTranslation($locale, false);
            $value[$locale] = $translation && method_exists($translation, 'stringsMap') ? $translation->stringsMap() : [];
        }

        $this->value = $value;

        $this->withMeta([
            'locales'       => $locales,
            'defaultLocale' => config('app.default_locale', config('app.fallback_locale', array_key_first($locales))),
            'html'          => (string) ($resource->html ?? ''),
            'keys'          => FreeformStringKeys::extract((string) ($resource->html ?? '')),
        ]);
    }

    /**
     * @param  Model  $model
     */
    protected function fillAttributeFromRequest(NovaRequest $request, $requestAttribute, $model, $attribute): void
    {
        if (! $request->exists($requestAttribute)) {
            return;
        }

        $maps = FreeformStringKeys::normalize(json_decode((string) $request->input($requestAttribute), true), array_keys(static::locales()));

        foreach ($maps as $locale => $map) {
            if ($map === [] && ! $model->hasTranslation($locale)) {
                continue;
            }

            $model->translateOrNew($locale)->strings = $map;
        }
    }
}
