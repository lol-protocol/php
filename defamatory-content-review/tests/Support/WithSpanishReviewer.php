<?php

namespace Tests\Support;

use DefamatoryContentReview\DefamatoryContentReviewer;
use DefamatoryContentReview\Language\LanguageRegistry;

/** Un revisor en español y su registro de idiomas, armados en cada prueba: lo usan las de `Dictionary/` y `Language/`. */
trait WithSpanishReviewer
{
    private DefamatoryContentReviewer $reviewer;
    private LanguageRegistry $registry;

    protected function setUp(): void
    {
        $this->reviewer = DefamatoryContentReviewer::create(Paths::config(), 'spa');
        $this->registry = $this->reviewer->languages()->registry();
    }
}
