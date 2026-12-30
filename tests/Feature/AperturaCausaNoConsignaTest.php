<?php

use App\Http\Requests\StoreExpedienteRequest;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

function noConsignaVentanillaActiva(): Usuario
{
    return Usuario::factory()->create([
        'activo' => true,
        'rol_id' => Rol::factory()->create(['codigo' => Rol::CODIGO_VENTANILLA])->id,
    ]);
}

test('la vista de apertura ofrece no consigna solo en la parte dos denunciada', function () {
    $this->actingAs(noConsignaVentanillaActiva())
        ->get('/expedientes/nuevo')
        ->assertSuccessful()
        ->assertSee('no consigna', false)
        ->assertSee('@click="noConsigna(idx)"', false)
        ->assertSee("x-show=\"idx === 1 && parte.tipo === 'DENUNCIADO'\"", false)
        ->assertSee("this.partes[idx].nombre_completo = 'NA';", false)
        ->assertSee("this.partes[idx].documento_identidad = 'NA';", false)
        ->assertSee("this.partes[idx].cargo_institucion = 'NA';", false);
});

test('la apertura acepta una parte denunciada con los campos en NA', function () {
    Route::post('/_test/expedientes-no-consigna', fn (StoreExpedienteRequest $request) => response()->json(['ok' => true]));

    $reglamento = Reglamento::factory()->create(['codigo' => Reglamento::CODIGO_AC_022]);

    $this->actingAs(noConsignaVentanillaActiva())
        ->post('/_test/expedientes-no-consigna', [
            'via' => Expediente::VIA_INGRESO_VERBAL,
            'naturaleza' => Expediente::NATURALEZA_JURISDICCIONAL,
            'reglamento_id' => $reglamento->id,
            'partes' => [
                ['tipo' => 'DENUNCIANTE', 'nombre_completo' => 'Juan Pérez'],
                [
                    'tipo' => 'DENUNCIADO',
                    'nombre_completo' => 'NA',
                    'documento_identidad' => 'NA',
                    'cargo_institucion' => 'NA',
                ],
            ],
            'adjunto' => UploadedFile::fake()->create('denuncia.pdf', 100, 'application/pdf'),
        ])
        ->assertOk()
        ->assertJson(['ok' => true]);
});
