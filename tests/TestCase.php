<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les gabarits chargent les ressources compilées par Vite (@vite) :
        // les tests ne doivent pas dépendre de la présence de public/build.
        $this->withoutVite();
    }
}
