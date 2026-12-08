<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Bloquea la ejecucion de tests contra una base que no sea exclusiva de
     * pruebas. RefreshDatabase ejecuta migrate:fresh y destruye los datos,
     * por lo que este guard debe correr ANTES de parent::setUp().
     */
    protected function setUp(): void
    {
        $database = (string) (
            getenv('DB_DATABASE')
            ?: ($_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? '')
        );

        if ($database === '' || ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                'ABORTADO: los tests intentan usar la base "'.$database.'". '
                .'Solo se permite una base cuyo nombre termine en "_test" '
                .'(ver phpunit.xml: DB_DATABASE=control_fiscalizacion_test).'
            );
        }

        parent::setUp();
    }

    /**
     * Envia un payload con archivos adjuntos preservando respuestas JSON
     * (equivalente a postJson, pero usando multipart/form-data).
     */
    public function postMultipart(string $uri, array $data)
    {
        return $this->post($uri, $data, ['Accept' => 'application/json']);
    }

    /**
     * Variante que asegura un PDF de respaldo en el campo "adjunto".
     */
    public function postConAdjunto(string $uri, array $data)
    {
        if (! array_key_exists('adjunto', $data)) {
            $data['adjunto'] = adjuntoPdf();
        }

        return $this->post($uri, $data, ['Accept' => 'application/json']);
    }

    /**
     * Variante que asegura un PDF de respaldo en el campo "archivo".
     */
    public function postConArchivo(string $uri, array $data)
    {
        if (! array_key_exists('archivo', $data)) {
            $data['archivo'] = adjuntoPdf();
        }

        return $this->post($uri, $data, ['Accept' => 'application/json']);
    }
}
