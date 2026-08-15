<?php

namespace App\Domains\Clients\Support;

use App\Domains\Clients\Models\Cliente;
use Illuminate\Database\Eloquent\Builder;

final class ClienteLookup
{
    public const LIMIT = 20;

    public const TEXTO_LIMIT = 500;

    public const MAX_CODIGO_DIGITS = 12;

    public const MAX_TEXTO = 100;

    /**
     * @param  Builder<Cliente>  $query
     * @return Builder<Cliente>
     */
    public static function applyCodigo(Builder $query, string $codigo): Builder
    {
        $exacto = self::codigoExacto($codigo);

        if ($exacto === null) {
            return $query;
        }

        return $query->where('codigo_cliente', $exacto);
    }

    /**
     * @param  Builder<Cliente>  $query
     * @return Builder<Cliente>
     */
    public static function applyTexto(Builder $query, string $term, bool $incluirCodigo = true): Builder
    {
        $term = mb_substr(trim($term), 0, self::MAX_TEXTO);

        if ($term === '') {
            return $query;
        }

        $likeContains = '%'.self::escapeLike($term).'%';

        return $query->where(function (Builder $inner) use ($term, $likeContains, $incluirCodigo): void {
            $inner->where('numero_documento', 'like', $likeContains)
                ->orWhere('nombres', 'like', $likeContains)
                ->orWhere('apellidos', 'like', $likeContains)
                ->orWhereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", [$likeContains]);

            $parts = preg_split('/\s+/u', $term, 2) ?: [];

            if (count($parts) === 2) {
                $inner->orWhere(function (Builder $nombreCompleto) use ($parts): void {
                    $nombreCompleto
                        ->where('nombres', 'like', '%'.self::escapeLike($parts[0]).'%')
                        ->where('apellidos', 'like', '%'.self::escapeLike($parts[1]).'%');
                });
            }

            if ($incluirCodigo && ctype_digit($term)) {
                $inner->orWhere(function (Builder $porCodigo) use ($term): void {
                    self::applyCodigo($porCodigo, $term);
                });
            }
        });
    }

    public static function codigoExacto(string $codigo): ?int
    {
        $codigo = preg_replace('/\D+/', '', $codigo) ?? '';

        if ($codigo === '') {
            return null;
        }

        if (strlen($codigo) > self::MAX_CODIGO_DIGITS) {
            $codigo = substr($codigo, 0, self::MAX_CODIGO_DIGITS);
        }

        return (int) $codigo;
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
