<?php
/**
 * Importa empresas mineras scrapeadas (resources/data/scraped/minas.json)
 * al directorio de proveedores, como perfiles por verificar.
 *
 * Uso:
 *   php tools/importar_scraped.php --dry-run
 *   php tools/importar_scraped.php                # importa inactivos para revisión
 *   php tools/importar_scraped.php --activar      # los deja visibles de inmediato
 *   php tools/importar_scraped.php --limite=20
 *
 * Salvaguardas:
 *   - Por defecto los perfiles importados quedan INACTIVOS: el administrador
 *     debe verificar la empresa y completar materiales antes de publicarla.
 *   - Nunca sobrescribe un proveedor existente con el mismo slug.
 *   - Solo usa nombres/URLs del listado público de CAMIMEX (sin datos personales).
 *
 * La salida de UL Prospector (ulprospector.json) es referencia de arquitectura
 * y no se importa como catálogo: sus categorías y materiales pertenecen a otro
 * vertical (cuidado personal).
 */
declare(strict_types=1);

define('APP_SKIP_DISPATCH', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$opciones = $argv;
$dryRun = in_array('--dry-run', $opciones, true);
$activar = in_array('--activar', $opciones, true);
$limite = 0;
$archivo = APP_BASE . '/resources/data/scraped/minas.json';
foreach ($opciones as $opcion) {
    if (preg_match('/^--limite=(\d+)$/', $opcion, $m)) {
        $limite = (int) $m[1];
    }
    if (preg_match('/^--archivo=(.+)$/', $opcion, $m)) {
        $archivo = $m[1];
    }
}

echo "▶ Importador de proveedores scrapeados" . PHP_EOL;
echo "  Archivo: {$archivo}" . PHP_EOL;
if (!is_file($archivo)) {
    fwrite(STDERR, "✖ No existe el archivo. Ejecuta primero el scraper: php tools/scraper/scrape.py --fuente minas" . PHP_EOL);
    exit(1);
}

$datos = json_decode((string) file_get_contents($archivo), true);
if (!is_array($datos) || !isset($datos['empresas']) || !is_array($datos['empresas'])) {
    fwrite(STDERR, "✖ JSON inválido: se esperaba un objeto con la clave 'empresas'." . PHP_EOL);
    exit(1);
}

echo "  Fuente : " . (string) ($datos['fuente'] ?? 'desconocida') . PHP_EOL;
echo "  Captura: " . (string) ($datos['capturado_en'] ?? 'desconocida') . PHP_EOL;
echo "  Empresas en el archivo: " . count($datos['empresas']) . PHP_EOL;
if ($dryRun) {
    echo "  Modo: dry-run (sin escribir en la base)" . PHP_EOL;
}

$pdo = Database::pdo();
$insertados = 0;
$existentes = 0;
$omitidos = 0;
$errores = 0;

$stmtExiste = $pdo->prepare('SELECT id FROM suppliers WHERE slug = ? LIMIT 1');
$stmtInsert = $pdo->prepare(
    'INSERT INTO suppliers (slug, nombre, tipo, descripcion, pais, estado, ciudad, sitio_web,
                            email_publico, telefono_publico, verificado, es_demo, activo)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?)'
);

$procesadas = 0;
foreach ($datos['empresas'] as $empresa) {
    if ($limite > 0 && $procesadas >= $limite) {
        break;
    }
    $procesadas++;
    $nombre = trim((string) ($empresa['nombre'] ?? ''));
    $slug = trim((string) ($empresa['slug'] ?? ''));
    if ($nombre === '' || $slug === '') {
        $omitidos++;
        continue;
    }
    $stmtExiste->execute([$slug]);
    if ($stmtExiste->fetchColumn() !== false) {
        $existentes++;
        continue;
    }
    $tipo = in_array(($empresa['tipo'] ?? 'mina'), ['mina', 'planta', 'distribuidor', 'broker'], true)
        ? (string) $empresa['tipo']
        : 'mina';
    $descripcion = trim(
        (string) ($empresa['descripcion'] ?? '')
        . ' Empresa importada del listado público de afiliadas de CAMIMEX el '
        . substr((string) ($datos['capturado_en'] ?? date('Y-m-d')), 0, 10)
        . '. Perfil pendiente de verificación: completar materiales, capacidad y contacto antes de publicar.'
    );
    try {
        if (!$dryRun) {
            $stmtInsert->execute([
                $slug,
                mb_substr($nombre, 0, 160),
                $tipo,
                $descripcion,
                'México',
                $empresa['estado'] ?? null,
                $empresa['ciudad'] ?? null,
                $empresa['sitio_web'] ?? null,
                $empresa['email'] ?? null,
                $empresa['telefono'] ?? null,
                $activar ? 1 : 0,
            ]);
            $id = (int) $pdo->lastInsertId();
            Database::run(
                'INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)',
                ['proveedor_importado', 'suppliers', (string) $id, 'Importado de ' . (string) ($datos['fuente'] ?? 'scraping') . ': ' . $nombre]
            );
        }
        $insertados++;
    } catch (Throwable $e) {
        $errores++;
        fwrite(STDERR, '  ✖ ' . $nombre . ': ' . $e->getMessage() . PHP_EOL);
    }
}

echo PHP_EOL . "══ Resumen ══" . PHP_EOL;
printf("  %-14s %d\n", 'insertados', $insertados);
printf("  %-14s %d\n", 'ya existían', $existentes);
printf("  %-14s %d\n", 'omitidos', $omitidos);
printf("  %-14s %d\n", 'errores', $errores);
echo '  Visibilidad  ' . ($activar ? 'activos (revisar de inmediato)' : 'inactivos hasta que el admin los verifique') . PHP_EOL;
if ($dryRun) {
    echo "  (dry-run: no se escribió nada)" . PHP_EOL;
}
echo PHP_EOL . ($errores === 0 ? '✓ Importación terminada.' : '⚠ Importación con errores.') . PHP_EOL;
exit($errores === 0 ? 0 : 1);
