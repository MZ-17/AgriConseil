<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Le client de test de Symfony envoie « Accept-Language: en-us » par défaut : on teste en français.
        $this->withHeader('Accept-Language', 'fr');
    }
}
