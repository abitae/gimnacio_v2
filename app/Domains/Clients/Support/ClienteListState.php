<?php

namespace App\Domains\Clients\Support;

use Illuminate\Http\Request;

final class ClienteListState
{
    public const SESSION_KEY = 'clients.list';

    /**
     * @return array{q: string, vendedor_id: string, trainer_id: string, nutricionista_id: string, codigo_dir: 'asc'|'desc', page: int}
     */
    public static function defaults(): array
    {
        return [
            'q' => '',
            'vendedor_id' => '',
            'trainer_id' => '',
            'nutricionista_id' => '',
            'codigo_dir' => 'asc',
            'page' => 1,
        ];
    }

    /**
     * @return array{q: string, vendedor_id: string, trainer_id: string, nutricionista_id: string, codigo_dir: 'asc'|'desc', page: int}
     */
    public static function get(): array
    {
        /** @var array<string, mixed>|null $stored */
        $stored = session(self::SESSION_KEY);

        if (! is_array($stored)) {
            return self::defaults();
        }

        return self::normalize(array_merge(self::defaults(), $stored));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{q: string, vendedor_id: string, trainer_id: string, nutricionista_id: string, codigo_dir: 'asc'|'desc', page: int}
     */
    public static function put(array $input): array
    {
        $filters = self::normalize(array_merge(self::get(), $input));
        session([self::SESSION_KEY => $filters]);

        return $filters;
    }

    public static function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array<string, string|int>
     */
    public static function fromRequestQuery(Request $request): array
    {
        $filters = [];

        if ($request->filled('q')) {
            $filters['q'] = $request->string('q')->toString();
        }

        if ($request->filled('vendedor_id')) {
            $filters['vendedor_id'] = (string) $request->integer('vendedor_id');
        }

        if ($request->filled('trainer_id')) {
            $filters['trainer_id'] = (string) $request->integer('trainer_id');
        }

        if ($request->filled('nutricionista_id')) {
            $filters['nutricionista_id'] = (string) $request->integer('nutricionista_id');
        }

        if ($request->string('codigo_dir')->toString() === 'desc') {
            $filters['codigo_dir'] = 'desc';
        }

        if ($request->filled('page')) {
            $filters['page'] = max(1, $request->integer('page'));
        }

        return $filters;
    }

    public static function hasLegacyQuery(Request $request): bool
    {
        return $request->hasAny([
            'q',
            'vendedor_id',
            'trainer_id',
            'nutricionista_id',
            'codigo_dir',
            'page',
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{q: string, vendedor_id: string, trainer_id: string, nutricionista_id: string, codigo_dir: 'asc'|'desc', page: int}
     */
    private static function normalize(array $input): array
    {
        return [
            'q' => trim((string) ($input['q'] ?? '')),
            'vendedor_id' => ($input['vendedor_id'] ?? '') !== '' && ($input['vendedor_id'] ?? null) !== null
                ? (string) $input['vendedor_id']
                : '',
            'trainer_id' => ($input['trainer_id'] ?? '') !== '' && ($input['trainer_id'] ?? null) !== null
                ? (string) $input['trainer_id']
                : '',
            'nutricionista_id' => ($input['nutricionista_id'] ?? '') !== '' && ($input['nutricionista_id'] ?? null) !== null
                ? (string) $input['nutricionista_id']
                : '',
            'codigo_dir' => ($input['codigo_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
            'page' => max(1, (int) ($input['page'] ?? 1)),
        ];
    }
}
