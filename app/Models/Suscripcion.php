<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Suscripciones a planes de anuncios (pago fuera de línea).
 *
 * Flujo: el proveedor solicita → queda `solicitada`/`pendiente_pago` → el
 * admin confirma el pago → `activa` con fechas calculadas según el plan.
 */
final class Suscripcion
{
    public const ESTADOS = ['solicitada', 'pendiente_pago', 'activa', 'vencida', 'cancelada'];

    /**
     * Crea la solicitud. Los planes gratuitos se activan al instante.
     *
     * @return array{id:int,estado:string}
     */
    public static function crear(int $supplierId, int $planId, ?int $accountId, string $metodo = 'transferencia', string $notas = '', string $origen = 'portal'): array
    {
        $plan = Plan::porId($planId);
        if ($plan === null || (int) $plan['activo'] !== 1) {
            throw new \RuntimeException('Plan no disponible.');
        }
        $metodo = in_array($metodo, ['transferencia', 'deposito', 'efectivo', 'otro'], true) ? $metodo : 'transferencia';
        $esGratis = (float) $plan['precio'] <= 0;
        $inicia = date('Y-m-d H:i:s');
        $vence = date('Y-m-d H:i:s', strtotime('+' . max(1, (int) $plan['duracion_dias']) . ' days'));

        $id = Database::insert('ad_subscriptions', [
            'supplier_id' => $supplierId,
            'account_id'  => $accountId,
            'plan_id'     => (int) $plan['id'],
            'estado'      => $esGratis ? 'activa' : 'pendiente_pago',
            'precio'      => (float) $plan['precio'],
            'moneda'      => (string) $plan['moneda'],
            'metodo_pago' => $metodo,
            'notas'       => $notas !== '' ? mb_substr($notas, 0, 2000) : null,
            'origen'      => $origen,
            'inicia_en'   => $esGratis ? $inicia : null,
            'vence_en'    => $esGratis ? $vence : null,
        ]);

        Database::run(
            'INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)',
            ['plan_solicitado', 'ad_subscriptions', (string) $id, 'Plan ' . $plan['slug'] . ' para proveedor #' . $supplierId]
        );

        return ['id' => $id, 'estado' => $esGratis ? 'activa' : 'pendiente_pago'];
    }

    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        return Database::fetch(
            'SELECT s.*, p.nombre AS plan_nombre, p.slug AS plan_slug, p.duracion_dias, p.max_anuncios,
                    p.max_destacados, p.mostrar_whatsapp, p.prioridad,
                    sup.nombre AS proveedor_nombre, sup.slug AS proveedor_slug,
                    sa.nombre AS contacto_nombre, sa.email AS contacto_email
             FROM ad_subscriptions s
             INNER JOIN ad_plans p ON p.id = s.plan_id
             INNER JOIN suppliers sup ON sup.id = s.supplier_id
             LEFT JOIN supplier_accounts sa ON sa.id = s.account_id
             WHERE s.id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public static function ultimaDe(int $supplierId): ?array
    {
        return Database::fetch(
            'SELECT s.*, p.nombre AS plan_nombre, p.slug AS plan_slug, p.max_anuncios, p.max_destacados
             FROM ad_subscriptions s
             INNER JOIN ad_plans p ON p.id = s.plan_id
             WHERE s.supplier_id = ?
             ORDER BY s.creado_en DESC, s.id DESC LIMIT 1',
            [$supplierId]
        );
    }

    /** @return array<string,mixed>|null */
    public static function activaDe(int $supplierId): ?array
    {
        self::expirarVencidas();
        return Database::fetch(
            "SELECT * FROM ad_subscriptions
             WHERE supplier_id = ? AND estado = 'activa' AND (vence_en IS NULL OR vence_en > NOW())
             ORDER BY vence_en DESC, id DESC LIMIT 1",
            [$supplierId]
        );
    }

    /**
     * Bandeja administrativa de suscripciones.
     *
     * @param array<string,mixed> $filtros
     * @return array{items: array<int,array<string,mixed>>, total:int, pagina:int, paginas:int}
     */
    public static function listar(array $filtros = [], int $porPagina = 30): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filtros['estado'])) {
            $where[] = 's.estado = :estado';
            $params['estado'] = (string) $filtros['estado'];
        }
        if (!empty($filtros['q'])) {
            $where[] = '(sup.nombre LIKE :q1 OR sa.email LIKE :q2 OR s.referencia_pago LIKE :q3)';
            $params['q1'] = '%' . trim((string) $filtros['q']) . '%';
            $params['q2'] = '%' . trim((string) $filtros['q']) . '%';
            $params['q3'] = '%' . trim((string) $filtros['q']) . '%';
        }
        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        $offset = ($pagina - 1) * $porPagina;

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM ad_subscriptions s
             INNER JOIN ad_plans p ON p.id = s.plan_id
             INNER JOIN suppliers sup ON sup.id = s.supplier_id
             LEFT JOIN supplier_accounts sa ON sa.id = s.account_id
             WHERE ' . implode(' AND ', $where),
            $params
        );
        $items = Database::fetchAll(
            'SELECT s.*, p.nombre AS plan_nombre, p.slug AS plan_slug, p.max_anuncios, p.max_destacados, p.duracion_dias,
                    sup.nombre AS proveedor_nombre, sup.slug AS proveedor_slug, sup.estado AS proveedor_estado,
                    sa.nombre AS contacto_nombre, sa.email AS contacto_email
             FROM ad_subscriptions s
             INNER JOIN ad_plans p ON p.id = s.plan_id
             INNER JOIN suppliers sup ON sup.id = s.supplier_id
             LEFT JOIN supplier_accounts sa ON sa.id = s.account_id
             WHERE ' . implode(' AND ', $where) . "
             ORDER BY FIELD(s.estado, 'pendiente_pago', 'solicitada', 'activa', 'vencida', 'cancelada'), s.creado_en DESC
             LIMIT " . $porPagina . ' OFFSET ' . $offset,
            $params
        );
        return [
            'items'   => $items,
            'total'   => $total,
            'pagina'  => $pagina,
            'paginas' => max(1, (int) ceil($total / $porPagina)),
        ];
    }

    /** Confirma pago y activa el plan. Devuelve el plan activado o null. */
    public static function confirmarPago(int $id, string $referencia = ''): ?array
    {
        $suscripcion = self::porId($id);
        if ($suscripcion === null) {
            return null;
        }
        if (in_array((string) $suscripcion['estado'], ['activa', 'cancelada'], true)) {
            return null;
        }
        $dias = max(1, (int) $suscripcion['duracion_dias']);
        $inicia = date('Y-m-d H:i:s');
        $vence = date('Y-m-d H:i:s', strtotime('+' . $dias . ' days'));

        Database::run('UPDATE ad_subscriptions SET estado = ?, inicia_en = ?, vence_en = ?, referencia_pago = ? WHERE id = ?', [
            'activa',
            $inicia,
            $vence,
            $referencia !== '' ? mb_substr($referencia, 0, 120) : null,
            $id,
        ]);
        // Vence suscripciones anteriores del mismo proveedor y ajusta anuncios vencidos.
        Database::run("UPDATE ad_subscriptions SET estado = 'vencida'
                       WHERE supplier_id = ? AND id <> ? AND estado = 'activa'", [(int) $suscripcion['supplier_id'], $id]);
        Database::run(
            'INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)',
            ['pago_confirmado', 'ad_subscriptions', (string) $id, 'Plan ' . $suscripcion['plan_slug'] . ' activo hasta ' . $vence]
        );
        return self::porId($id);
    }

    public static function cancelar(int $id): void
    {
        Database::run("UPDATE ad_subscriptions SET estado = 'cancelada' WHERE id = ? AND estado <> 'activa'", [$id]);
    }

    /** Marca vencidas las suscripciones que ya expiraron y pausa sus anuncios. */
    public static function expirarVencidas(): int
    {
        $vencidas = Database::run("UPDATE ad_subscriptions SET estado = 'vencida'
                                   WHERE estado = 'activa' AND vence_en IS NOT NULL AND vence_en <= NOW()");
        $total = $vencidas->rowCount();
        if ($total > 0) {
            Database::run("UPDATE advertisements a
                           INNER JOIN suppliers sup ON sup.id = a.supplier_id
                           SET a.estado = 'vencido'
                           WHERE a.estado = 'publicado' AND a.es_demo = 0
                             AND NOT EXISTS (
                               SELECT 1 FROM ad_subscriptions s
                               WHERE s.supplier_id = a.supplier_id AND s.estado = 'activa'
                                 AND (s.vence_en IS NULL OR s.vence_en > NOW())
                             )");
        }
        return $total;
    }

    /** @return array<string,mixed> */
    public static function resumenPortal(int $supplierId): array
    {
        $actual = Plan::paraProveedor($supplierId);
        $plan = $actual['plan'];
        $usados = Anuncio::contarDelProveedor($supplierId);
        $destacados = Anuncio::contarDestacados($supplierId);
        return [
            'plan'        => $plan,
            'suscripcion' => $actual['suscripcion'],
            'origen'      => $actual['origen'],
            'anuncios_usados' => $usados,
            'anuncios_restantes' => max(0, (int) $plan['max_anuncios'] - $usados),
            'destacados_usados' => $destacados,
            'destacados_restantes' => max(0, (int) $plan['max_destacados'] - $destacados),
            'ultima_solicitud' => self::ultimaDe($supplierId),
        ];
    }
}
