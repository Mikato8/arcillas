<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Anuncios del marketplace: ofertas de minas/proveedores y requerimientos.
 *
 * Estados: borrador → pendiente → publicado ⇄ pausado; rechazado; vencido.
 * Solo los `publicado` con vigencia se muestran en el sitio público.
 */
final class Anuncio
{
    private const SELECT = 'SELECT a.*, s.nombre AS proveedor_nombre, s.slug AS proveedor_slug,
            s.tipo AS proveedor_tipo, s.estado AS proveedor_estado, s.ciudad AS proveedor_ciudad,
            s.logo AS proveedor_logo, s.verificado AS proveedor_verificado,
            s.email_publico AS proveedor_email, s.telefono_publico AS proveedor_telefono,
            c.nombre AS categoria_nombre, c.slug AS categoria_slug, c.familia AS categoria_familia,
            m.nombre AS material_nombre, m.slug AS material_slug,
            p.nombre AS plan_nombre, p.slug AS plan_slug, p.prioridad AS plan_prioridad,
            p.mostrar_whatsapp AS plan_whatsapp
        FROM advertisements a
        INNER JOIN suppliers s ON s.id = a.supplier_id
        LEFT JOIN categories c ON c.id = a.categoria_id
        LEFT JOIN materials m ON m.id = a.material_id
        LEFT JOIN ad_plans p ON p.id = a.plan_id';

    public const TIPOS = ['oferta', 'requerimiento'];
    public const ESTADOS = ['borrador', 'pendiente', 'publicado', 'rechazado', 'pausado', 'vencido'];

    /**
     * Listado público con facetas.
     *
     * @param array<string,mixed> $filtros
     * @return array{items: array<int,array<string,mixed>>, total:int, pagina:int, paginas:int}
     */
    public static function listarPublicos(array $filtros = [], int $porPagina = 12): array
    {
        $where = [
            "a.estado = 'publicado'",
            's.activo = 1',
            '(a.expira_en IS NULL OR a.expira_en > NOW())',
        ];
        $params = [];

        if (($filtros['q'] ?? '') !== '') {
            $where[] = '(a.titulo LIKE :q1 OR a.resumen LIKE :q2 OR a.descripcion LIKE :q3 OR s.nombre LIKE :q4 OR a.material_texto LIKE :q5)';
            $q = '%' . trim((string) $filtros['q']) . '%';
            foreach (range(1, 5) as $i) {
                $params['q' . $i] = $q;
            }
        }
        if (($filtros['categoria'] ?? '') !== '') {
            $where[] = 'c.slug = :categoria';
            $params['categoria'] = (string) $filtros['categoria'];
        }
        if (($filtros['tipo'] ?? '') !== '' && in_array($filtros['tipo'], self::TIPOS, true)) {
            $where[] = 'a.tipo = :tipo';
            $params['tipo'] = (string) $filtros['tipo'];
        }
        if (($filtros['ubicacion'] ?? '') !== '') {
            $where[] = '(a.estado_ubicacion LIKE :ubicacion OR a.ciudad LIKE :ubicacion2)';
            $params['ubicacion'] = '%' . trim((string) $filtros['ubicacion']) . '%';
            $params['ubicacion2'] = '%' . trim((string) $filtros['ubicacion']) . '%';
        }
        if (!empty($filtros['destacados'])) {
            $where[] = 'a.destacado = 1';
        }
        if (!empty($filtros['zona'])) {
            $zona = zona_por_slug((string) $filtros['zona']);
            if ($zona !== null) {
                $todosLosEstados = [];
                foreach (zonas_geograficas() as $configurada) {
                    foreach ($configurada['estados'] as $nombreEstado) {
                        $todosLosEstados[] = $nombreEstado;
                    }
                }
                if (($zona['slug'] ?? '') === 'otras') {
                    $marcas = [];
                    foreach ($todosLosEstados as $i => $nombreEstado) {
                        $marcas[] = ':zona_estado_' . $i;
                        $params['zona_estado_' . $i] = $nombreEstado;
                    }
                    $where[] = "(a.estado_ubicacion IS NULL OR a.estado_ubicacion = ''"
                        . ($marcas !== [] ? ' OR a.estado_ubicacion NOT IN (' . implode(', ', $marcas) . ')' : '')
                        . ')';
                } else {
                    $marcas = [];
                    foreach ($zona['estados'] as $i => $nombreEstado) {
                        $marcas[] = ':zona_propia_' . $i;
                        $params['zona_propia_' . $i] = $nombreEstado;
                    }
                    if ($marcas !== []) {
                        $where[] = 'a.estado_ubicacion IN (' . implode(', ', $marcas) . ')';
                    }
                }
            }
        }

        $orden = match ($filtros['orden'] ?? 'relevancia') {
            'recientes' => 'a.publicado_en DESC, a.id DESC',
            'precio'    => 'a.precio IS NULL, a.precio ASC, a.publicado_en DESC',
            'vistos'    => 'a.vistas DESC, a.publicado_en DESC',
            default     => 'a.destacado DESC, COALESCE(p.prioridad, 0) DESC, a.publicado_en DESC, a.id DESC',
        };

        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        $offset = ($pagina - 1) * $porPagina;
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM advertisements a
             INNER JOIN suppliers s ON s.id = a.supplier_id
             LEFT JOIN categories c ON c.id = a.categoria_id
             LEFT JOIN ad_plans p ON p.id = a.plan_id
             WHERE ' . $whereSql,
            $params
        );
        $items = Database::fetchAll(
            self::SELECT . ' WHERE ' . $whereSql . '
             ORDER BY ' . $orden . '
             LIMIT ' . $porPagina . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items'   => $items,
            'total'   => $total,
            'pagina'  => $pagina,
            'paginas' => max(1, (int) ceil($total / $porPagina)),
        ];
    }

    /**
     * Anuncios publicados y vigentes (para tarjetas de portada o perfiles).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function publicados(int $limite = 6, array $filtros = []): array
    {
        $resultado = self::listarPublicos($filtros, max(1, $limite));
        return $resultado['items'];
    }

    /** @return array<int,array<string,mixed>> */
    public static function destacados(int $limite = 4): array
    {
        $items = self::publicados($limite, ['destacados' => true]);
        if (count($items) < $limite) {
            $restantes = self::publicados($limite, []);
            $vistos = array_column($items, 'id');
            foreach ($restantes as $item) {
                if (count($items) >= $limite) {
                    break;
                }
                if (!in_array((int) $item['id'], array_map('intval', $vistos), true)) {
                    $items[] = $item;
                }
            }
        }
        return $items;
    }

    /** @return array<string,mixed>|null */
    public static function porSlugPublico(string $slug): ?array
    {
        return Database::fetch(
            self::SELECT . " WHERE a.slug = ? AND a.estado = 'publicado'
             AND s.activo = 1 AND (a.expira_en IS NULL OR a.expira_en > NOW()) LIMIT 1",
            [$slug]
        );
    }

    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        return Database::fetch(self::SELECT . ' WHERE a.id = ? LIMIT 1', [$id]);
    }

    /** @return array<string,mixed>|null */
    public static function porIdDelProveedor(int $id, int $supplierId): ?array
    {
        return Database::fetch(
            'SELECT a.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug,
                    m.nombre AS material_nombre, p.nombre AS plan_nombre
             FROM advertisements a
             LEFT JOIN categories c ON c.id = a.categoria_id
             LEFT JOIN materials m ON m.id = a.material_id
             LEFT JOIN ad_plans p ON p.id = a.plan_id
             WHERE a.id = ? AND a.supplier_id = ? LIMIT 1',
            [$id, $supplierId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function delProveedor(int $supplierId): array
    {
        return Database::fetchAll(
            "SELECT a.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug, m.nombre AS material_nombre,
                    (SELECT COUNT(*) FROM leads l WHERE l.advertisement_id = a.id) AS leads
             FROM advertisements a
             LEFT JOIN categories c ON c.id = a.categoria_id
             LEFT JOIN materials m ON m.id = a.material_id
             WHERE a.supplier_id = ?
             ORDER BY FIELD(a.estado, 'publicado', 'pendiente', 'borrador', 'pausado', 'rechazado', 'vencido'), a.actualizado_en DESC",
            [$supplierId]
        );
    }

    /**
     * Anuncios de un proveedor visible en su perfil público.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function publicadosDe(int $supplierId, int $limite = 6): array
    {
        return Database::fetchAll(
            self::SELECT . " WHERE a.supplier_id = ? AND a.estado = 'publicado' AND s.activo = 1
               AND (a.expira_en IS NULL OR a.expira_en > NOW())
             ORDER BY a.destacado DESC, a.publicado_en DESC LIMIT " . max(1, $limite),
            [$supplierId]
        );
    }

    /** @param array<string,mixed> $anuncio @return array<int,array<string,mixed>> */
    public static function relacionados(array $anuncio, int $limite = 3): array
    {
        if (empty($anuncio['categoria_id'])) {
            return [];
        }
        return Database::fetchAll(
            self::SELECT . " WHERE a.categoria_id = ? AND a.id <> ? AND a.estado = 'publicado'
               AND s.activo = 1 AND (a.expira_en IS NULL OR a.expira_en > NOW())
             ORDER BY a.destacado DESC, a.publicado_en DESC LIMIT " . max(1, $limite),
            [(int) $anuncio['categoria_id'], (int) $anuncio['id']]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function todosParaAdmin(array $filtros = [], int $porPagina = 30): array
    {
        return self::listarAdmin($filtros, $porPagina)['items'];
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array{items: array<int,array<string,mixed>>, total:int, pagina:int, paginas:int}
     */
    public static function listarAdmin(array $filtros = [], int $porPagina = 30): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filtros['estado'])) {
            $where[] = 'a.estado = :estado';
            $params['estado'] = (string) $filtros['estado'];
        }
        if (!empty($filtros['tipo']) && in_array($filtros['tipo'], self::TIPOS, true)) {
            $where[] = 'a.tipo = :tipo';
            $params['tipo'] = (string) $filtros['tipo'];
        }
        if (!empty($filtros['q'])) {
            $where[] = '(a.titulo LIKE :q1 OR a.slug LIKE :q2 OR s.nombre LIKE :q3)';
            foreach ([1, 2, 3] as $i) {
                $params['q' . $i] = '%' . trim((string) $filtros['q']) . '%';
            }
        }
        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        $offset = ($pagina - 1) * $porPagina;
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM advertisements a INNER JOIN suppliers s ON s.id = a.supplier_id WHERE ' . $whereSql,
            $params
        );
        $items = Database::fetchAll(
            self::SELECT . " WHERE " . $whereSql . "
             ORDER BY FIELD(a.estado, 'pendiente', 'publicado', 'pausado', 'borrador', 'rechazado', 'vencido'),
                      a.creado_en DESC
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

    public static function contarDelProveedor(int $supplierId): int
    {
        return (int) Database::scalar(
            "SELECT COUNT(*) FROM advertisements
             WHERE supplier_id = ? AND estado IN ('borrador','pendiente','publicado','pausado','vencido')",
            [$supplierId]
        );
    }

    public static function contarDestacados(int $supplierId): int
    {
        return (int) Database::scalar(
            "SELECT COUNT(*) FROM advertisements
             WHERE supplier_id = ? AND destacado = 1 AND estado IN ('pendiente','publicado','pausado')",
            [$supplierId]
        );
    }

    /**
     * Inserta un anuncio. El llamador ya validó datos y permisos.
     *
     * @param array<string,mixed> $datos
     */
    public static function crear(array $datos, int $supplierId, ?int $accountId = null): int
    {
        $limpio = self::sanitizar($datos);
        $limpio['supplier_id'] = $supplierId;
        $limpio['account_id'] = $accountId;
        $limpio['slug'] = self::slugUnico((string) $limpio['titulo']);
        $limpio['estado'] = in_array(($datos['estado'] ?? ''), self::ESTADOS, true) ? (string) $datos['estado'] : 'pendiente';
        $limpio['es_demo'] = !empty($datos['es_demo']) ? 1 : 0;
        $limpio['fuente'] = isset($datos['fuente']) ? mb_substr((string) $datos['fuente'], 0, 120) : null;
        $id = Database::insert('advertisements', $limpio);
        Database::run('INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)', [
            'anuncio_creado', 'advertisements', (string) $id, 'Proveedor #' . $supplierId . ': ' . $limpio['titulo'],
        ]);
        return $id;
    }

    /** @param array<string,mixed> $datos */
    public static function actualizar(int $id, array $datos): void
    {
        $limpio = self::sanitizar($datos);
        unset($limpio['estado'], $limpio['es_demo'], $limpio['fuente']);
        Database::update('advertisements', $limpio, ['id' => $id]);
    }

    /**
     * @param array<string,mixed> $datos
     * @return array<string,mixed>
     */
    private static function sanitizar(array $datos): array
    {
        $unidad = trim((string) ($datos['unidad'] ?? ''));
        $precio = $datos['precio'] ?? null;
        return [
            'tipo'             => in_array(($datos['tipo'] ?? 'oferta'), self::TIPOS, true) ? (string) $datos['tipo'] : 'oferta',
            'titulo'           => trim(mb_substr((string) ($datos['titulo'] ?? ''), 0, 180)),
            'resumen'          => trim(mb_substr((string) ($datos['resumen'] ?? ''), 0, 320)),
            'descripcion'      => trim((string) ($datos['descripcion'] ?? '')),
            'categoria_id'     => (int) ($datos['categoria_id'] ?? 0) > 0 ? (int) $datos['categoria_id'] : null,
            'material_id'      => (int) ($datos['material_id'] ?? 0) > 0 ? (int) $datos['material_id'] : null,
            'material_texto'   => trim(mb_substr((string) ($datos['material_texto'] ?? ''), 0, 120)) ?: null,
            'cantidad'         => trim(mb_substr((string) ($datos['cantidad'] ?? ''), 0, 80)) ?: null,
            'unidad'           => $unidad !== '' ? mb_substr($unidad, 0, 30) : null,
            'precio'           => is_numeric($precio) && (float) $precio >= 0 ? (float) $precio : null,
            'moneda'           => in_array(($datos['moneda'] ?? 'MXN'), ['MXN', 'USD'], true) ? (string) $datos['moneda'] : 'MXN',
            'incoterm'         => trim(mb_substr((string) ($datos['incoterm'] ?? ''), 0, 60)) ?: null,
            'disponibilidad'   => in_array(($datos['disponibilidad'] ?? ''), ['inmediata', 'programada', 'bajo_pedido', 'agotado'], true) ? (string) $datos['disponibilidad'] : 'inmediata',
            'estado_ubicacion' => trim(mb_substr((string) ($datos['estado_ubicacion'] ?? ''), 0, 80)) ?: null,
            'ciudad'           => trim(mb_substr((string) ($datos['ciudad'] ?? ''), 0, 80)) ?: null,
            'imagen'           => self::urlImagen((string) ($datos['imagen'] ?? '')),
            'mostrar_whatsapp' => !empty($datos['mostrar_whatsapp']) ? 1 : 0,
            'contacto_nombre'  => trim(mb_substr((string) ($datos['contacto_nombre'] ?? ''), 0, 160)) ?: null,
            'contacto_email'   => trim(mb_substr((string) ($datos['contacto_email'] ?? ''), 0, 190)) ?: null,
            'contacto_telefono' => trim(mb_substr((string) ($datos['contacto_telefono'] ?? ''), 0, 40)) ?: null,
            'plan_id'          => (int) ($datos['plan_id'] ?? 0) > 0 ? (int) $datos['plan_id'] : null,
        ];
    }

    private static function urlImagen(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        return preg_match('#^https?://#i', $url) === 1 ? mb_substr($url, 0, 255) : null;
    }

    public static function slugUnico(string $titulo, int $excluirId = 0): string
    {
        $base = slugify($titulo);
        if ($base === '') {
            $base = 'anuncio';
        }
        $slug = $base;
        for ($i = 2; $i <= 200; $i++) {
            $existe = (int) Database::scalar(
                'SELECT COUNT(*) FROM advertisements WHERE slug = ? AND id <> ?',
                [$slug, $excluirId]
            );
            if ($existe === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
        return $base . '-' . substr((string) time(), -6);
    }

    /**
     * Cambia el estado aplicando reglas de publicación y destacado.
     *
     * @param array<string,mixed>|null $plan
     */
    public static function cambiarEstado(int $id, string $estado, ?string $motivo = null, ?array $plan = null): bool
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            return false;
        }
        $anuncio = self::porId($id);
        if ($anuncio === null) {
            return false;
        }
        $datos = ['estado' => $estado, 'motivo_rechazo' => null];
        if ($estado === 'publicado') {
            $datos['publicado_en'] = $anuncio['publicado_en'] ?? date('Y-m-d H:i:s');
            $dias = max(1, (int) ($plan['duracion_dias'] ?? 30));
            $datos['expira_en'] = date('Y-m-d H:i:s', strtotime('+' . $dias . ' days'));
            // Auto-destacar si el plan incluye espacios y aún no se usaron.
            $plan = $plan ?? (($anuncio['plan_id'] ?? null) ? Plan::porId((int) $anuncio['plan_id']) : null);
            $incluyeDestacados = (int) ($plan['max_destacados'] ?? 0);
            if ($incluyeDestacados > 0 && (int) $anuncio['destacado'] === 0) {
                $usados = self::contarDestacados((int) $anuncio['supplier_id']);
                if ($usados < $incluyeDestacados) {
                    $datos['destacado'] = 1;
                }
            }
        } elseif ($estado === 'rechazado') {
            $datos['motivo_rechazo'] = $motivo !== null ? mb_substr($motivo, 0, 255) : 'No cumple las políticas de publicación.';
            $datos['destacado'] = 0;
        } elseif (in_array($estado, ['pausado', 'vencido', 'borrador'], true)) {
            $datos['destacado'] = 0;
        }
        Database::update('advertisements', $datos, ['id' => $id]);
        Database::run('INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)', [
            'anuncio_' . $estado, 'advertisements', (string) $id, $anuncio['titulo'],
        ]);
        return true;
    }

    public static function destacar(int $id, bool $destacado): bool
    {
        $anuncio = self::porId($id);
        if ($anuncio === null) {
            return false;
        }
        Database::update('advertisements', ['destacado' => $destacado ? 1 : 0], ['id' => $id]);
        return true;
    }

    public static function registrarVista(int $id): void
    {
        Database::run('UPDATE advertisements SET vistas = vistas + 1 WHERE id = ?', [$id]);
    }

    public static function registrarClicContacto(int $id): void
    {
        Database::run('UPDATE advertisements SET clics_contacto = clics_contacto + 1 WHERE id = ?', [$id]);
    }

    /**
     * Valida el formulario del portal. Devuelve errores por campo.
     *
     * @param array<string,mixed> $datos
     * @param array<string,mixed>|null $plan
     * @return array<string,string>
     */
    public static function validar(array $datos, ?array $plan = null): array
    {
        $errores = [];
        $titulo = trim((string) ($datos['titulo'] ?? ''));
        if (mb_strlen($titulo) < 8) {
            $errores['titulo'] = 'El título debe tener al menos 8 caracteres.';
        } elseif (mb_strlen($titulo) > 180) {
            $errores['titulo'] = 'El título no debe exceder 180 caracteres.';
        }
        // El resumen es opcional: si viene vacío el controlador lo deriva de la descripción.
        $resumen = trim((string) ($datos['resumen'] ?? ''));
        if (mb_strlen($resumen) > 320) {
            $errores['resumen'] = 'El resumen no debe exceder 320 caracteres.';
        }
        if (mb_strlen(trim((string) ($datos['descripcion'] ?? ''))) < 30) {
            $errores['descripcion'] = 'Describe el material y sus condiciones (mínimo 30 caracteres).';
        }
        if ((int) ($datos['categoria_id'] ?? 0) <= 0) {
            $errores['categoria_id'] = 'Selecciona la categoría del material.';
        }
        if (trim((string) ($datos['estado_ubicacion'] ?? '')) === '') {
            $errores['estado_ubicacion'] = 'Indica el estado o región de la mina/planta.';
        }
        $precio = $datos['precio'] ?? '';
        if ($precio !== '' && $precio !== null && (!is_numeric($precio) || (float) $precio < 0)) {
            $errores['precio'] = 'El precio debe ser un número mayor o igual a cero.';
        }
        return $errores;
    }

    /**
     * Conteo de anuncios publicados por zona geográfica (incluye "otras").
     *
     * @return array<string,int>
     */
    public static function conteosPorZona(): array
    {
        $filas = Database::fetchAll(
            "SELECT a.estado_ubicacion, COUNT(*) AS total
             FROM advertisements a
             INNER JOIN suppliers s ON s.id = a.supplier_id AND s.activo = 1
             WHERE a.estado = 'publicado' AND (a.expira_en IS NULL OR a.expira_en > NOW())
             GROUP BY a.estado_ubicacion"
        );
        $conteos = [];
        foreach ($filas as $fila) {
            $zona = zona_por_estado($fila['estado_ubicacion'] ?? null);
            $slug = (string) ($zona['slug'] ?? 'otras');
            $conteos[$slug] = ($conteos[$slug] ?? 0) + (int) $fila['total'];
        }
        // Orden estable según la configuración de zonas.
        $ordenado = [];
        foreach (zonas_geograficas() as $slug => $zona) {
            if (isset($conteos[$slug])) {
                $ordenado[$slug] = $conteos[$slug];
            }
        }
        if (isset($conteos['otras'])) {
            $ordenado['otras'] = $conteos['otras'];
        }
        return $ordenado;
    }

    /** @return array<string,int|float> */
    public static function estadisticas(): array
    {
        return [
            'total'       => (int) Database::scalar('SELECT COUNT(*) FROM advertisements'),
            'publicados'  => (int) Database::scalar("SELECT COUNT(*) FROM advertisements WHERE estado = 'publicado'"),
            'pendientes'  => (int) Database::scalar("SELECT COUNT(*) FROM advertisements WHERE estado = 'pendiente'"),
            'destacados'  => (int) Database::scalar("SELECT COUNT(*) FROM advertisements WHERE estado = 'publicado' AND destacado = 1"),
            'vistas'      => (int) Database::scalar('SELECT COALESCE(SUM(vistas), 0) FROM advertisements'),
            'leads'       => (int) Database::scalar('SELECT COUNT(*) FROM leads WHERE advertisement_id IS NOT NULL'),
            'suscripciones_pendientes' => (int) Database::scalar("SELECT COUNT(*) FROM ad_subscriptions WHERE estado IN ('solicitada','pendiente_pago')"),
        ];
    }
}
