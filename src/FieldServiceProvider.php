<?php

namespace Concept24\FreeformStrings;

use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;

class FieldServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Nova::serving(function (ServingNova $event): void {
            Nova::script('freeform-strings', __DIR__.'/../dist/js/field.js');
        });
    }
}
