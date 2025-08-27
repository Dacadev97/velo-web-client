<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait UsesInMemoryDatabase
{
    use RefreshDatabase;

    /**
     * Define environment setup for in-memory SQLite database.
     */
    protected function defineEnvironment($app)
    {
        // Configurar SQLite en memoria para evitar problemas de PostgreSQL en local
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Ejecutar migraciones automáticamente
        $this->artisan('migrate');
    }
}
