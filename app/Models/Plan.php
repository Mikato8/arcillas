<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Planes de publicación de anuncios.
 *
 * Modelo de negocio: autoservicio con pago fuera de línea. El proveedor
 * solicita un plan desde el portal, el administrador confirma el pago y el
 * plan se activa con una suscripción. Sin pasarela de pago en esta versión.
 */
final class Plan
{
    public const GRATIS = 'gratis';

    /** @return array<int,array<string,mixed>> */
    public static function todos(bool $soloActivos = true): array
    {
        return Database::fetchAll(
            'SELECT * FROM ad_plans ' . ($soloActivos ? 'WHERE activo = 1 ' : '') . 'ORDER BY orden ASC, precio ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        return Database::fetch('SELECT * FROM ad_plans WHERE id = ? LIMIT 1', [$id]);
    }

    /** @return array<string,mixed>|null */
    public static function porSlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM ad_plans WHERE slug = ? AND activo = 1 LIMIT 1', [$slug]);
    }

    /**
     * Plan gratuito vigente (o un plan sintético si aún no se sembró).
     *
     * @return array<string,mixed>
     */
    public static function gratis(): array
    {
        $plan = Database::fetch(
            "SELECT * FROM ad_plans WHERE activo = 1 AND (precio = 0 OR slug = ?) ORDER BY precio ASC, orden ASC LIMIT 1",
            [self::GRATIS]
        );
        if ($plan !== null) {
            return $plan;
        }
        return [
            'id' => 0, 'slug' => self::GRATIS, 'nombre' => 'Gratis', 'descripcion' => 'Publicación básica sujeta a moderación.',
            'precio' => 0, 'moneda' => 'MXN', 'duracion_dias' => 30, 'max_anuncios' => 1, 'max_destacados' => 0,
            'prioridad' => 0, 'mostrar_whatsapp' => 0, 'incluye' => '', 'activo' => 1, 'es_demo' => 1,
        ];
    }

    /**
     * Plan vigente de un proveedor según su suscripción activa.
     *
     * @return array{plan:array<string,mixed>,suscripcion:array<string,mixed>|null,origen:string}
     */
    public static function paraProveedor(int $supplierId): array
    {
        $suscripcion = Suscripcion::activaDe($supplierId);
        if ($suscripcion !== null) {
            $plan = self::porId((int) $suscripcion['plan_id']);
            if ($plan !== null) {
                return ['plan' => $plan, 'suscripcion' => $suscripcion, 'origen' => 'suscripcion'];
            }
        }
        return ['plan' => self::gratis(), 'suscripcion' => null, 'origen' => 'gratis'];
    }

    /**
     * @param array<string,mixed> $datos
     * @return array<string,string>
     */
    public static function validar(array $datos): array
    {
        $errores = [];
        if (trim((string) ($datos['nombre'] ?? '')) === '') {
            $errores['nombre'] = 'El nombre del plan es obligatorio.';
        }
        if (trim((string) ($datos['slug'] ?? '')) === '') {
            $errores['slug'] = 'El identificador (slug) es obligatorio.';
        } elseif (!preg_match('/^[a-z0-9-]+$/', (string) $datos['slug'])) {
            $errores['slug'] = 'Usa solo minúsculas, números y guiones.';
        }
        if (!is_numeric($datos['precio'] ?? null) || (float) $datos['precio'] < 0) {
            $errores['precio'] = 'El precio debe ser un número mayor o igual a cero.';
        }
        foreach (['duracion_dias' => 1, 'max_anuncios' => 1, 'max_destacados' => 0] as $campo => $minimo) {
            if (!is_numeric($datos[$campo] ?? null) || (int) $datos[$campo] < $minimo) {
                $errores[$campo] = 'Valor inválido.';
            }
        }
        return $errores;
    }

    /**
     * @param array<string,mixed> $datos
     */
    public static function guardar(array $datos, int $id = 0): int
    {
        $limpio = [
            'slug'             => slugify((string) $datos['slug']),
            'nombre'           => trim((string) $datos['nombre']),
            'descripcion'      => trim((string) ($datos['descripcion'] ?? '')),
            'precio'           => (float) $datos['precio'],
            'moneda'           => in_array(($datos['moneda'] ?? 'MXN'), ['MXN', 'USD'], true) ? (string) $datos['moneda'] : 'MXN',
            'duracion_dias'    => (int) $datos['duracion_dias'],
            'max_anuncios'     => (int) $datos['max_anuncios'],
            'max_destacados'   => (int) $datos['max_destacados'],
            'prioridad'        => (int) ($datos['prioridad'] ?? 0),
            'mostrar_whatsapp' => !empty($datos['mostrar_whatsapp']) ? 1 : 0,
            'incluye'          => trim((string) ($datos['incluye'] ?? '')),
            'orden'            => (int) ($datos['orden'] ?? 0),
            'activo'           => !empty($datos['activo']) ? 1 : 0,
            'es_demo'          => !empty($datos['es_demo']) ? 1 : 0,
        ];
        if ($id > 0) {
            Database::update('ad_plans', $limpio, ['id' => $id]);
            return $id;
        }
        return Database::insert('ad_plans', $limpio);
    }

    /** @return array<int,array<string,mixed>> */
    public static function enUso(): array
    {
        return Database::fetchAll(
            'SELECT p.id, p.nombre, (SELECT COUNT(*) FROM ad_subscriptions s WHERE s.plan_id = p.id) AS suscripciones
             FROM ad_plans p ORDER BY p.orden ASC'
        );
    }
}
