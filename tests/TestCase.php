<?php

namespace Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // As telas são testadas sem precisar do build do front-end.
        $this->withoutVite();

        // Nenhum teste usa a internet: uma consulta sem resposta simulada é um erro.
        Http::preventStrayRequests();

        // Uma lista que consulta o banco de novo a cada linha é um erro.
        Model::preventLazyLoading();
    }
}
