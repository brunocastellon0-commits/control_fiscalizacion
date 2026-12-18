<?php

namespace App\Services;

use App\Models\CatalogoActuado;
use App\Models\CatalogoRequisito;
use App\Models\ParametroPlazo;
use App\Models\Reglamento;
use App\Models\ReglamentoAuditoria;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReglamentoAdminService
{
    public const DISCO = 'local';

    public const MAX_PDF_BYTES = 20 * 1024 * 1024;

    public function listar()
    {
        return Reglamento::query()
            ->with(['rolSorteo:id,codigo,nombre'])
            ->withCount(['catalogoRequisitos', 'parametrosPlazo', 'catalogoActuados', 'expedientes'])
            ->orderByDesc('id')
            ->get();
    }

    public function crear(array $datos, ?UploadedFile $pdf, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($datos, $pdf, $admin, $ip): Reglamento {
            $this->validarRolSorteo($datos['rol_sorteo_id'] ?? null, false);
            $this->validarVigenciaSinSuperposicion(
                $datos['codigo'],
                $datos['vigente_desde'],
                $datos['vigente_hasta'] ?? null,
            );

            $reglamento = Reglamento::create([
                'codigo' => $datos['codigo'],
                'nombre' => $datos['nombre'],
                'version' => $datos['version'],
                'vigente_desde' => $datos['vigente_desde'],
                'vigente_hasta' => $datos['vigente_hasta'] ?? null,
                'activo' => false,
                'estado_publicacion' => Reglamento::ESTADO_BORRADOR,
                'rol_sorteo_id' => $datos['rol_sorteo_id'] ?? null,
            ]);

            if ($pdf !== null) {
                $this->guardarDocumento($reglamento, $pdf, $admin);
            }

            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_CREAR, null, Reglamento::ESTADO_BORRADOR, null, $this->snapshot($reglamento), $ip);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function actualizar(Reglamento $reglamento, array $datos, ?UploadedFile $pdf, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($reglamento, $datos, $pdf, $admin, $ip): Reglamento {
            $reglamento = Reglamento::whereKey($reglamento->id)->lockForUpdate()->firstOrFail();
            $antes = $this->snapshot($reglamento);

            if ($reglamento->estaCongelado()) {
                $this->assertSoloTransicionVigencia($reglamento, $datos);
                $this->validarVigenciaSinSuperposicion(
                    $reglamento->codigo,
                    $datos['vigente_desde'] ?? $reglamento->vigente_desde->toDateString(),
                    array_key_exists('vigente_hasta', $datos)
                        ? $datos['vigente_hasta']
                        : $reglamento->vigente_hasta?->toDateString(),
                    $reglamento->id,
                );
                $reglamento->update([
                    'vigente_desde' => $datos['vigente_desde'] ?? $reglamento->vigente_desde,
                    'vigente_hasta' => array_key_exists('vigente_hasta', $datos) ? $datos['vigente_hasta'] : $reglamento->vigente_hasta,
                    'nombre' => $datos['nombre'] ?? $reglamento->nombre,
                ]);
                $this->sincronizarEstadoPorVigencia($reglamento, $admin, $ip, $antes);

                return $reglamento->fresh(['rolSorteo']);
            }

            $this->validarRolSorteo($datos['rol_sorteo_id'] ?? null, false);
            $this->validarVigenciaSinSuperposicion(
                $datos['codigo'],
                $datos['vigente_desde'],
                $datos['vigente_hasta'] ?? null,
                $reglamento->id,
            );

            $reglamento->fill([
                'codigo' => $datos['codigo'],
                'nombre' => $datos['nombre'],
                'version' => $datos['version'],
                'vigente_desde' => $datos['vigente_desde'],
                'vigente_hasta' => $datos['vigente_hasta'] ?? null,
                'rol_sorteo_id' => $datos['rol_sorteo_id'] ?? null,
            ]);
            $reglamento->save();

            if ($pdf !== null) {
                $this->guardarDocumento($reglamento, $pdf, $admin);
                $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_SUBIR_DOCUMENTO, Reglamento::ESTADO_BORRADOR, Reglamento::ESTADO_BORRADOR, $antes, $this->snapshot($reglamento), $ip, $reglamento->documento_nombre_original, $reglamento->documento_sha256);
            }

            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_EDITAR_BORRADOR, Reglamento::ESTADO_BORRADOR, Reglamento::ESTADO_BORRADOR, $antes, $this->snapshot($reglamento), $ip);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function publicar(Reglamento $reglamento, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($reglamento, $admin, $ip): Reglamento {
            $reglamento = Reglamento::whereKey($reglamento->id)->lockForUpdate()->firstOrFail();
            if (! $reglamento->esBorrador()) {
                throw ValidationException::withMessages(['reglamento' => 'Solo un reglamento en borrador puede publicarse.']);
            }
            $this->validarRolSorteo($reglamento->rol_sorteo_id, true);
            if (blank($reglamento->documento_path) || blank($reglamento->documento_sha256)) {
                throw ValidationException::withMessages(['documento' => 'Debe adjuntar el PDF normativo antes de publicar el reglamento.']);
            }
            if (! Storage::disk(self::DISCO)->exists($reglamento->documento_path)) {
                throw ValidationException::withMessages(['documento' => 'El archivo PDF del reglamento no está disponible en almacenamiento.']);
            }
            if ($reglamento->vigente_desde === null) {
                throw ValidationException::withMessages(['vigente_desde' => 'La fecha de vigencia desde es obligatoria para publicar.']);
            }
            $this->validarVigenciaSinSuperposicion(
                $reglamento->codigo,
                $reglamento->vigente_desde->toDateString(),
                $reglamento->vigente_hasta?->toDateString(),
                $reglamento->id,
            );

            $antes = $this->snapshot($reglamento);
            $estadoNuevo = $reglamento->ventanaVigenciaActiva() ? Reglamento::ESTADO_VIGENTE : Reglamento::ESTADO_PUBLICADO;
            $reglamento->forceFill([
                'estado_publicacion' => $estadoNuevo,
                'publicado_at' => now(),
                'publicado_por' => $admin->id,
                'activo' => true,
            ])->save();

            if ($estadoNuevo === Reglamento::ESTADO_VIGENTE) {
                $this->marcarOtrasVersionesComoHistorico($reglamento, $admin, $ip);
            }

            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_PUBLICAR, Reglamento::ESTADO_BORRADOR, $estadoNuevo, $antes, $this->snapshot($reglamento->fresh()), $ip, $reglamento->documento_nombre_original, $reglamento->documento_sha256);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function marcarHistorico(Reglamento $reglamento, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($reglamento, $admin, $ip): Reglamento {
            $reglamento = Reglamento::whereKey($reglamento->id)->lockForUpdate()->firstOrFail();
            if ($reglamento->esBorrador()) {
                throw ValidationException::withMessages(['reglamento' => 'Un borrador no puede marcarse como histórico.']);
            }
            $this->validarVigenciaSinSuperposicion(
                $reglamento->codigo,
                $reglamento->vigente_desde->toDateString(),
                $reglamento->vigente_hasta?->toDateString() ?? now()->toDateString(),
                $reglamento->id,
            );
            $antes = $this->snapshot($reglamento);
            $reglamento->forceFill([
                'estado_publicacion' => Reglamento::ESTADO_HISTORICO,
                'activo' => false,
                'vigente_hasta' => $reglamento->vigente_hasta ?: now()->toDateString(),
            ])->save();
            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_MARCAR_HISTORICO, $antes['estado_publicacion'], Reglamento::ESTADO_HISTORICO, $antes, $this->snapshot($reglamento->fresh()), $ip);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function marcarVigente(Reglamento $reglamento, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($reglamento, $admin, $ip): Reglamento {
            $reglamento = Reglamento::whereKey($reglamento->id)->lockForUpdate()->firstOrFail();
            if ($reglamento->esBorrador()) {
                throw ValidationException::withMessages(['reglamento' => 'Debe publicar el reglamento antes de marcarlo como vigente.']);
            }
            if (blank($reglamento->documento_path)) {
                throw ValidationException::withMessages(['documento' => 'El reglamento no tiene documento normativo asociado.']);
            }
            if (! $reglamento->ventanaVigenciaActiva()) {
                throw ValidationException::withMessages(['vigente_desde' => 'La ventana de vigencia no está activa para la fecha actual.']);
            }
            $this->validarVigenciaSinSuperposicion(
                $reglamento->codigo,
                $reglamento->vigente_desde->toDateString(),
                $reglamento->vigente_hasta?->toDateString(),
                $reglamento->id,
            );
            $antes = $this->snapshot($reglamento);
            $reglamento->forceFill(['estado_publicacion' => Reglamento::ESTADO_VIGENTE, 'activo' => true])->save();
            $this->marcarOtrasVersionesComoHistorico($reglamento, $admin, $ip);
            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_MARCAR_VIGENTE, $antes['estado_publicacion'], Reglamento::ESTADO_VIGENTE, $antes, $this->snapshot($reglamento->fresh()), $ip);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function crearNuevaVersion(Reglamento $origen, array $datos, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($origen, $datos, $admin, $ip): Reglamento {
            $origen = Reglamento::whereKey($origen->id)->lockForUpdate()->firstOrFail();
            if ($origen->esBorrador()) {
                throw ValidationException::withMessages(['reglamento' => 'La versión origen debe estar publicada o histórica; edite el borrador existente.']);
            }
            $this->validarVigenciaSinSuperposicion(
                $origen->codigo,
                $datos['vigente_desde'],
                $datos['vigente_hasta'] ?? null,
            );

            $nueva = Reglamento::create([
                'codigo' => $origen->codigo,
                'nombre' => $datos['nombre'] ?? $origen->nombre,
                'version' => $datos['version'],
                'vigente_desde' => $datos['vigente_desde'],
                'vigente_hasta' => $datos['vigente_hasta'] ?? null,
                'activo' => false,
                'estado_publicacion' => Reglamento::ESTADO_BORRADOR,
                'rol_sorteo_id' => $origen->rol_sorteo_id,
            ]);

            $this->clonarConfiguracion($origen, $nueva);
            $this->auditar($nueva, $admin, ReglamentoAuditoria::ACCION_NUEVA_VERSION, null, Reglamento::ESTADO_BORRADOR, $this->snapshot($origen), $this->snapshot($nueva), $ip);

            return $nueva->fresh(['rolSorteo']);
        });
    }

    public function subirDocumento(Reglamento $reglamento, UploadedFile $pdf, Usuario $admin, ?string $ip): Reglamento
    {
        return DB::transaction(function () use ($reglamento, $pdf, $admin, $ip): Reglamento {
            $reglamento = Reglamento::whereKey($reglamento->id)->lockForUpdate()->firstOrFail();
            if ($reglamento->estaCongelado()) {
                throw ValidationException::withMessages(['documento' => 'No se puede reemplazar el PDF de una versión publicada. Cree una nueva versión.']);
            }
            $antes = $this->snapshot($reglamento);
            $this->guardarDocumento($reglamento, $pdf, $admin);
            $this->auditar($reglamento, $admin, ReglamentoAuditoria::ACCION_SUBIR_DOCUMENTO, $reglamento->estado_publicacion, $reglamento->estado_publicacion, $antes, $this->snapshot($reglamento->fresh()), $ip, $reglamento->documento_nombre_original, $reglamento->documento_sha256);

            return $reglamento->fresh(['rolSorteo']);
        });
    }

    public function guardarDocumento(Reglamento $reglamento, UploadedFile $pdf, Usuario $admin): void
    {
        $this->validarPdf($pdf);
        $hash = hash_file('sha256', $pdf->getRealPath());
        $ruta = $pdf->storeAs('reglamentos/'.$reglamento->id, $this->nombreArchivoPdf($pdf), self::DISCO);

        $anterior = $reglamento->documento_path;
        $reglamento->forceFill([
            'documento_path' => $ruta,
            'documento_nombre_original' => $pdf->getClientOriginalName(),
            'documento_mime' => $pdf->getMimeType() ?: 'application/pdf',
            'documento_tamano_bytes' => $pdf->getSize(),
            'documento_sha256' => $hash,
            'documento_subido_at' => now(),
            'documento_subido_por' => $admin->id,
        ])->save();

        if ($anterior && $anterior !== $ruta) {
            Storage::disk(self::DISCO)->delete($anterior);
        }
    }

    public function validarPdf(UploadedFile $pdf): void
    {
        $mime = (string) $pdf->getMimeType();
        $extension = strtolower((string) $pdf->getClientOriginalExtension());
        if ($mime !== 'application/pdf' || $extension !== 'pdf') {
            throw ValidationException::withMessages(['documento' => 'El documento normativo debe ser un archivo PDF válido.']);
        }
        if (($pdf->getSize() ?: 0) > self::MAX_PDF_BYTES) {
            throw ValidationException::withMessages(['documento' => 'El PDF no debe superar los 20 MB.']);
        }
    }

    protected function nombreArchivoPdf(UploadedFile $pdf): string
    {
        $base = pathinfo($pdf->getClientOriginalName(), PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $base) ?: 'reglamento';

        return $base.'_'.now()->format('YmdHis').'.pdf';
    }

    public function validarRolSorteo($rolSorteoId, bool $obligatorio): void
    {
        if (blank($rolSorteoId)) {
            if ($obligatorio) {
                throw ValidationException::withMessages(['rol_sorteo_id' => 'Debe definir el rol de sorteo antes de publicar.']);
            }

            return;
        }

        $rol = Rol::query()->find($rolSorteoId);
        if ($rol === null || ! in_array($rol->codigo, [Rol::CODIGO_TECNICO, Rol::CODIGO_AUD_JURIDICO, Rol::CODIGO_AUD_FINANCIERO], true)) {
            throw ValidationException::withMessages(['rol_sorteo_id' => 'El rol de sorteo debe ser Técnico, Auditor Jurídico o Auditor Financiero.']);
        }
    }

    protected function validarVigenciaSinSuperposicion(
        string $codigo,
        string $vigenteDesde,
        ?string $vigenteHasta,
        ?int $ignorarId = null,
    ): void {
        if ($vigenteHasta !== null && $vigenteHasta < $vigenteDesde) {
            throw ValidationException::withMessages([
                'vigente_hasta' => 'La fecha hasta no puede ser anterior a la fecha desde.',
            ]);
        }

        $versiones = Reglamento::query()
            ->where('codigo', $codigo)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'vigente_desde', 'vigente_hasta']);

        foreach ($versiones as $version) {
            if ($ignorarId !== null && (int) $version->id === $ignorarId) {
                continue;
            }

            $versionComienzaAntesDelFin = $vigenteHasta === null
                || $version->vigente_desde->toDateString() <= $vigenteHasta;
            $versionTerminaDespuesDelInicio = $version->vigente_hasta === null
                || $version->vigente_hasta->toDateString() >= $vigenteDesde;

            if ($versionComienzaAntesDelFin && $versionTerminaDespuesDelInicio) {
                throw ValidationException::withMessages([
                    'vigente_desde' => 'El periodo de vigencia se superpone con otra versión del mismo reglamento.',
                ]);
            }
        }
    }

    protected function marcarOtrasVersionesComoHistorico(Reglamento $vigente, Usuario $admin, ?string $ip): void
    {
        $otras = Reglamento::query()
            ->where('codigo', $vigente->codigo)
            ->whereKeyNot($vigente->id)
            ->whereIn('estado_publicacion', [Reglamento::ESTADO_PUBLICADO, Reglamento::ESTADO_VIGENTE])
            ->lockForUpdate()
            ->get();

        foreach ($otras as $otra) {
            $antes = $this->snapshot($otra);
            $otra->forceFill([
                'estado_publicacion' => Reglamento::ESTADO_HISTORICO,
                'activo' => false,
                'vigente_hasta' => $otra->vigente_hasta ?: now()->toDateString(),
            ])->save();
            $this->auditar($otra, $admin, ReglamentoAuditoria::ACCION_MARCAR_HISTORICO, $antes['estado_publicacion'], Reglamento::ESTADO_HISTORICO, $antes, $this->snapshot($otra->fresh()), $ip);
        }
    }

    protected function sincronizarEstadoPorVigencia(Reglamento $reglamento, Usuario $admin, ?string $ip, array $antes): void
    {
        $reglamento->refresh();
        if ($reglamento->esBorrador()) {
            return;
        }
        $estadoNuevo = $reglamento->estado_publicacion;
        if ($reglamento->ventanaVigenciaActiva()) {
            $estadoNuevo = Reglamento::ESTADO_VIGENTE;
        } elseif ($reglamento->vigente_hasta !== null && $reglamento->vigente_hasta->toDateString() < now()->toDateString()) {
            $estadoNuevo = Reglamento::ESTADO_HISTORICO;
        }
        if ($estadoNuevo !== $reglamento->estado_publicacion) {
            $reglamento->forceFill(['estado_publicacion' => $estadoNuevo, 'activo' => $estadoNuevo === Reglamento::ESTADO_VIGENTE])->save();
            $this->auditar($reglamento, $admin, $estadoNuevo === Reglamento::ESTADO_VIGENTE ? ReglamentoAuditoria::ACCION_MARCAR_VIGENTE : ReglamentoAuditoria::ACCION_MARCAR_HISTORICO, $antes['estado_publicacion'] ?? null, $estadoNuevo, $antes, $this->snapshot($reglamento->fresh()), $ip);
        }
        if ($estadoNuevo === Reglamento::ESTADO_VIGENTE) {
            $this->marcarOtrasVersionesComoHistorico($reglamento, $admin, $ip);
        }
    }

    protected function clonarConfiguracion(Reglamento $origen, Reglamento $nueva): void
    {
        if (CatalogoActuado::query()->where('reglamento_id', $origen->id)->exists()) {
            throw ValidationException::withMessages([
                'reglamento' => 'No se puede clonar esta versión porque contiene actuados exclusivos. El código del catálogo es único globalmente y esos actuados requieren una equivalencia definida para la nueva versión.',
            ]);
        }

        $requisitos = CatalogoRequisito::query()->where('reglamento_id', $origen->id)->get();
        foreach ($requisitos as $r) {
            CatalogoRequisito::create([
                'reglamento_id' => $nueva->id,
                'descripcion' => $r->descripcion,
                'orden' => $r->orden,
                'activo' => $r->activo,
                'es_critico' => $r->es_critico,
            ]);
        }

        $parametros = ParametroPlazo::query()->where('reglamento_id', $origen->id)->get();
        foreach ($parametros as $p) {
            ParametroPlazo::create([
                'reglamento_id' => $nueva->id,
                'tipo_plazo' => $p->tipo_plazo,
                'subtipo' => $p->subtipo,
                'modo_calculo' => $p->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES,
                'dias_habiles' => $p->dias_habiles,
                'base_legal' => $p->base_legal,
                'config' => $p->config,
                'activo' => $p->activo,
            ]);
        }

        $permisosOrigen = DB::table('catalogo_actuado_roles')
            ->join('catalogo_actuados', 'catalogo_actuados.id', '=', 'catalogo_actuado_roles.catalogo_actuado_id')
            ->where('catalogo_actuado_roles.reglamento_id', $origen->id)
            ->whereNull('catalogo_actuados.reglamento_id')
            ->get(['catalogo_actuado_roles.catalogo_actuado_id', 'catalogo_actuado_roles.rol_id']);

        foreach ($permisosOrigen as $permiso) {
            $permisoDestino = [
                'catalogo_actuado_id' => $permiso->catalogo_actuado_id,
                'rol_id' => $permiso->rol_id,
                'reglamento_id' => $nueva->id,
            ];

            $yaExiste = DB::table('catalogo_actuado_roles')
                ->where($permisoDestino)
                ->exists();

            if (! $yaExiste) {
                DB::table('catalogo_actuado_roles')->insert($permisoDestino);
            }
        }
    }

    public function assertEditableConfig(Reglamento $reglamento): void
    {
        if ($reglamento->estaCongelado()) {
            throw ValidationException::withMessages([
                'reglamento' => 'La versión del reglamento está publicada/congelada. Cree una nueva versión para modificar su configuración.',
            ]);
        }
    }

    protected function assertSoloTransicionVigencia(Reglamento $reglamento, array $datos): void
    {
        $camposIdentidad = ['codigo', 'version', 'rol_sorteo_id'];
        foreach ($camposIdentidad as $campo) {
            if (array_key_exists($campo, $datos) && (string) $datos[$campo] !== (string) $reglamento->{$campo}) {
                throw ValidationException::withMessages([$campo => 'No se puede modificar la identidad de una versión publicada. Cree una nueva versión.']);
            }
        }
    }

    public function auditar(Reglamento $reglamento, Usuario $admin, string $accion, ?string $estadoAnterior, ?string $estadoNuevo, ?array $antes, ?array $despues, ?string $ip, ?string $docNombre = null, ?string $docSha = null): void
    {
        ReglamentoAuditoria::create([
            'reglamento_id' => $reglamento->id,
            'usuario_id' => $admin->id,
            'accion' => $accion,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'datos_antes' => $antes,
            'datos_despues' => $despues,
            'documento_nombre_original' => $docNombre,
            'documento_sha256' => $docSha,
            'ip_origen' => $ip,
        ]);
    }

    public function snapshot(Reglamento $reglamento): array
    {
        return [
            'id' => $reglamento->id,
            'codigo' => $reglamento->codigo,
            'nombre' => $reglamento->nombre,
            'version' => $reglamento->version,
            'vigente_desde' => optional($reglamento->vigente_desde)->toDateString(),
            'vigente_hasta' => optional($reglamento->vigente_hasta)->toDateString(),
            'activo' => (bool) $reglamento->activo,
            'estado_publicacion' => $reglamento->estado_publicacion,
            'rol_sorteo_id' => $reglamento->rol_sorteo_id,
            'documento_nombre_original' => $reglamento->documento_nombre_original,
            'documento_sha256' => $reglamento->documento_sha256,
        ];
    }
}
