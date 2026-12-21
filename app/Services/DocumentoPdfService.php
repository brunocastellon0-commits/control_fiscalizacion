<?php

namespace App\Services;

use App\Models\Expediente;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Infraestructura compartida para los PDF institucionales del expediente.
 *
 * Los documentos se guardan en el disco privado `local`; la base de datos
 * conserva únicamente la ruta relativa. La descarga siempre pasa por un
 * controlador que autoriza con una ability dedicada.
 */
class DocumentoPdfService
{
    public const DISCO = 'local';

    public const TIPO_BOLETA_APERTURA = 'boleta';

    public const TIPO_FICHA_SORTEO = 'ficha';

    /** @var array<string, string> */
    private const ETIQUETAS_DOCUMENTO = [
        self::TIPO_BOLETA_APERTURA => 'Recepción de causa',
        self::TIPO_FICHA_SORTEO => 'Ficha de asignación por sorteo',
    ];

    /**
     * Devuelve el emblema institucional embebido para DomPDF.
     *
     * DomPDF exige la extensión GD para procesar PNG. Si no está disponible en
     * el servidor, se usa el emblema vectorial SVG (sin GD) para que las
     * descargas PDF sigan siendo operativas.
     */
    public function logoBase64(): ?string
    {
        $usaGd = extension_loaded('gd');

        $ruta = public_path($usaGd ? 'images/logoconsejo_sinfondo.png' : 'images/escudo-cm.svg');

        if (! is_file($ruta)) {
            return null;
        }

        $mime = $usaGd ? 'image/png' : 'image/svg+xml';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($ruta));
    }

    /**
     * Logo institucional usado en la recepción y en la ficha de sorteo.
     *
     * Usa el mismo logo del login. DomPDF sin GD no procesa PNG, por eso
     * se prioriza JPG/SVG cuando GD no está disponible.
     */
    public function logoLoginBase64(): ?string
    {
        $usaGd = extension_loaded('gd');

        $candidatos = $usaGd
            ? [
                ['ruta' => public_path('images/logo-login.png'), 'mime' => 'image/png'],
                ['ruta' => public_path('images/logo-login.jpg'), 'mime' => 'image/jpeg'],
            ]
            : [
                // DomPDF sin GD no procesa PNG.
                ['ruta' => public_path('images/logo-login.jpg'), 'mime' => 'image/jpeg'],
                ['ruta' => public_path('images/escudo-cm.svg'), 'mime' => 'image/svg+xml'],
            ];

        foreach ($candidatos as $candidato) {
            if (is_file($candidato['ruta'])) {
                return 'data:'.$candidato['mime'].';base64,'.base64_encode((string) file_get_contents($candidato['ruta']));
            }
        }

        return null;
    }

    /**
     * Genera el QR de verificación como SVG embebible (sin GD ni Imagick).
     */
    public function qrBase64(string $contenido, int $tamano = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($tamano, 1),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString(
            $contenido,
            Encoder::DEFAULT_BYTE_MODE_ENCODING,
            ErrorCorrectionLevel::M(),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * URL pública firmada que permite verificar la constancia impresa.
     *
     * La firma se calcula sobre la ruta relativa para que no deje de ser
     * válida cuando el documento se abre desde otro host o esquema. El origen
     * que se imprime en el QR se toma de la configuración pública.
     */
    public function urlVerificacion(Expediente $expediente, string $tipo): string
    {
        $this->etiquetaTipoDocumento($tipo);

        $rutaFirmada = URL::signedRoute('documentos.verificar', [
            'nured' => $expediente->nured_code,
            'tipo' => $tipo,
        ], absolute: false);

        $origen = (string) (config('app.document_verification_url') ?: config('app.url'));

        return rtrim($origen, '/').$rutaFirmada;
    }

    /**
     * Ruta privada del PDF según el tipo de documento.
     */
    public function rutaDocumento(Expediente $expediente, string $tipo): string
    {
        return match ($tipo) {
            self::TIPO_BOLETA_APERTURA => $this->rutaBoletaApertura($expediente),
            self::TIPO_FICHA_SORTEO => $this->rutaFichaSorteo($expediente),
            default => throw new InvalidArgumentException("Tipo de documento no soportado: {$tipo}"),
        };
    }

    public function etiquetaTipoDocumento(string $tipo): string
    {
        return self::ETIQUETAS_DOCUMENTO[$tipo]
            ?? throw new InvalidArgumentException("Tipo de documento no soportado: {$tipo}");
    }

    /**
     * @return array{institucion: string, unidad: string, sistema: string}
     */
    public function datosInstitucionales(): array
    {
        return [
            'institucion' => 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => 'Unidad de Control y Fiscalización',
            'sistema' => 'Sistema de Control y Fiscalización',
        ];
    }

    /**
     * Datos compartidos por el PDF descargable y la vista de impresión.
     *
     * @return array<string, mixed>
     */
    public function datosDocumento(Expediente $expediente, string $tipo, DateTimeInterface $fechaDocumento): array
    {
        $urlVerificacion = $this->urlVerificacion($expediente, $tipo);

        return array_merge($this->datosInstitucionales(), [
            'logo' => $this->logoLoginBase64(),
            'qr' => $this->qrBase64($urlVerificacion),
            'urlVerificacion' => $urlVerificacion,
            'tipoDocumento' => $tipo,
            'etiquetaTipoDocumento' => $this->etiquetaTipoDocumento($tipo),
            'fechaDocumento' => $fechaDocumento,
        ]);
    }

    /**
     * Sello de verificación del documento. No reemplaza la cadena de custodia
     * de los actuados; solo permite contrastar la constancia impresa.
     *
     * @param  array<int, int|string|null>  $partesAdicionales
     */
    public function sello(Expediente $expediente, array $partesAdicionales = []): string
    {
        $ultimoHash = $expediente->actuados()->latest('id')->value('hash_actuado');

        $partes = array_merge([
            $expediente->id,
            $expediente->nured_code,
            $expediente->fecha_ingreso?->toIso8601String() ?? '',
        ], $partesAdicionales, [
            $ultimoHash ?? '',
        ]);

        return strtoupper(substr(hash('sha256', implode('|', $partes)), 0, 32));
    }

    /**
     * Renderiza una vista Blade a PDF A4 vertical.
     *
     * @param  array<string, mixed>  $datos
     */
    public function renderizar(string $vista, array $datos): string
    {
        return Pdf::loadView($vista, $datos)->setPaper('a4', 'portrait')->output();
    }

    /**
     * Guarda el PDF en almacenamiento privado y devuelve la ruta relativa.
     */
    public function guardar(Expediente $expediente, string $carpeta, string $nombreArchivo, string $contenido): string
    {
        $ruta = trim($carpeta, '/').'/'.$expediente->id.'/'.$nombreArchivo;

        Storage::disk(self::DISCO)->put($ruta, $contenido);

        return $ruta;
    }

    public function eliminar(?string $ruta): void
    {
        if (blank($ruta)) {
            return;
        }

        Storage::disk(self::DISCO)->delete($ruta);
    }

    public function descargar(?string $ruta, string $nombreArchivo): StreamedResponse
    {
        abort_if(blank($ruta) || ! Storage::disk(self::DISCO)->exists($ruta), 404, 'El documento no está disponible.');

        return Storage::disk(self::DISCO)->download($ruta, $nombreArchivo);
    }

    public function mostrar(?string $ruta, string $nombreArchivo): StreamedResponse
    {
        abort_if(blank($ruta) || ! Storage::disk(self::DISCO)->exists($ruta), 404, 'El documento no está disponible.');

        return Storage::disk(self::DISCO)->response(
            $ruta,
            $nombreArchivo,
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function nombreBoletaApertura(Expediente $expediente): string
    {
        return 'boleta-apertura-'.$this->codigoSeguro($expediente).'.pdf';
    }

    public function nombreFichaSorteo(Expediente $expediente): string
    {
        return 'ficha-sorteo-'.$this->codigoSeguro($expediente).'.pdf';
    }

    public function rutaBoletaApertura(Expediente $expediente): string
    {
        return 'boletas-apertura/'.$expediente->id.'/'.$this->nombreBoletaApertura($expediente);
    }

    public function rutaFichaSorteo(Expediente $expediente): string
    {
        return 'fichas-sorteo/'.$expediente->id.'/'.$this->nombreFichaSorteo($expediente);
    }

    protected function codigoSeguro(Expediente $expediente): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]/', '-', $expediente->nured_code);
    }
}
