<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida los QR de verificacion de documentos.
 *
 * Acepta la firma relativa generada por DocumentoPdfService (independiente
 * del host) y, por compatibilidad con PDF ya emitidos, la firma absoluta
 * calculada con el host de la peticion o con los origenes configurados.
 */
class ValidateDocumentoSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasValidRelativeSignature() || $request->hasValidSignature()) {
            return $next($request);
        }

        foreach ($this->origenesConfigurados() as $origen) {
            if ($this->firmaValidaParaOrigen($request, $origen)) {
                return $next($request);
            }
        }

        throw new InvalidSignatureException;
    }

    /**
     * @return array<int, string>
     */
    private function origenesConfigurados(): array
    {
        return array_values(array_unique(array_filter([
            config('app.document_verification_url'),
            config('app.url'),
        ])));
    }

    private function firmaValidaParaOrigen(Request $request, string $origen): bool
    {
        $url = rtrim($origen, '/')
            .$request->getBaseUrl()
            .$request->getPathInfo();

        $queryString = $request->getQueryString();

        if ($queryString !== null && $queryString !== '') {
            $url .= '?'.$queryString;
        }

        return Request::create($url, 'GET')->hasValidSignature();
    }
}
