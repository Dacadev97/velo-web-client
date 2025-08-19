<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test that the application loads without critical errors.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        // Verificar que la aplicación responde (no error 500)
        $this->assertNotEquals(500, $response->status(), 'Application should not return 500 error');

        // La aplicación puede devolver 200 (OK) o 302 (redirect)
        $this->assertContains($response->status(), [200, 302], 'Application should return 200 or 302');
    }

    /**
     * Test that the application configuration is working.
     */
    public function test_application_configuration_is_valid(): void
    {
        // Verificar que la clave de aplicación está configurada
        $this->assertNotEmpty(config('app.key'), 'APP_KEY should be configured');

        // Verificar que el entorno está configurado
        $this->assertEquals('testing', config('app.env'), 'Environment should be testing');
    }
}
