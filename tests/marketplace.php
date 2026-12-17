<?php
declare(strict_types=1);

/**
 * Pruebas de integración del marketplace de anuncios.
 *
 * Uso:  php tests/marketplace.php
 *
 * Requiere la base migrada y sembrada:
 *   php tools/migrate.php --seed
 *
 * Crea una empresa/cuenta temporal, recorre el ciclo completo (plan gratis,
 * anuncio, moderación, contacto, rechazo, plan de pago) y limpia sus datos al
 * final. No usa HTTP ni red. Devuelve código 1 si algo falla.
 */

define('APP_SKIP_DISPATCH', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Anuncio;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\ProveedorCuenta;
use App\Models\Suscripcion;

$GLOBALS['_pruebas'] = 0;
$GLOBALS['_fallos'] = [];

function grupo(string $nombre): void
{
    echo PHP_EOL . '── ' . $nombre . ' ' . str_repeat('─', 8) . PHP_EOL;
}

function _ok(string $mensaje): void
{
    $GLOBALS['_pruebas']++;
    echo '  [OK]    ' . $mensaje . PHP_EOL;
}

function _fallo(string $mensaje, string $detalle = ''): void
{
    $GLOBALS['_pruebas']++;
    $GLOBALS['_fallos'][] = $mensaje . ($detalle !== '' ? ' → ' . $detalle : '');
    echo '  [FALLO] ' . $mensaje . ($detalle !== '' ? ' → ' . $detalle : '') . PHP_EOL;
}

function eq(string $mensaje, mixed $esperado, mixed $obtenido): void
{
    if ($esperado === $obtenido) {
        _ok($mensaje);
    } else {
        _fallo($mensaje, 'esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
    }
}

function verdad(string $mensaje, bool $condicion, string $detalle = ''): void
{
    $condicion ? _ok($mensaje) : _fallo($mensaje, $detalle);
}

$marca = time();
$email = 'qa-marketplace-' . $marca . '@example.test';
$supplierId = 0;
$cuentaId = 0;
$adIds = [];
$leadId = 0;
$subIds = [];

try {
    grupo('Esquema y planes');
    $tablas = Database::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['supplier_accounts', 'ad_plans', 'ad_subscriptions', 'advertisements', 'schema_migrations'] as $tabla) {
        verdad('existe la tabla ' . $tabla, in_array($tabla, $tablas, true));
    }
    $planes = Plan::todos(false);
    verdad('hay al menos 3 planes sembrados', count($planes) >= 3, 'planes=' . count($planes));
    $gratis = Plan::gratis();
    eq('el plan gratuito no cobra', 0.0, (float) $gratis['precio']);
    verdad('el plan gratuito permite al menos 1 anuncio', (int) $gratis['max_anuncios'] >= 1);

    grupo('Zonas geográficas');
    eq('hay 6 zonas configuradas', 6, count(zonas_geograficas()));
    eq('Sonora pertenece a Noroeste', 'noroeste', (string) zona_por_estado('Sonora')['slug']);
    eq('Jalisco pertenece a Occidente', 'occidente', (string) zona_por_estado('Jalisco')['slug']);
    eq('Puebla pertenece a Centro', 'centro', (string) zona_por_estado('Puebla')['slug']);
    eq('un estado desconocido cae en otras', 'otras', (string) zona_por_estado('Narnia')['slug']);
    eq('"Otro país" cae en otras', 'otras', (string) zona_por_estado('Otro país')['slug']);
    eq('la normalización ignora acentos', 'michoacan', normalizar_region('Michoacán'));
    $sinZona = [];
    foreach (estados_mexico() as $estado) {
        if ($estado !== 'Otro país' && zona_por_estado($estado)['slug'] === 'otras') {
            $sinZona[] = $estado;
        }
    }
    eq('todos los estados están mapeados a una zona', [], $sinZona);

    grupo('Registro de proveedor');
    $resultado = ProveedorCuenta::registrar(
        [
            'nombre' => 'Minera Test ' . $marca, 'tipo' => 'mina', 'descripcion' => 'Empresa temporal de pruebas.',
            'estado' => 'Sonora', 'ciudad' => 'Hermosillo', 'capacidad' => '100 t/mes',
            'sitio_web' => 'https://example.test', 'telefono' => '6620000000',
        ],
        [
            'nombre' => 'Contacto Test', 'email' => $email, 'password_hash' => password_hash('ClaveSegura123', PASSWORD_DEFAULT),
            'cargo' => 'Comercial', 'telefono' => '6620000000', 'whatsapp' => '6620000000',
        ]
    );
    $supplierId = (int) $resultado['supplier'];
    $cuentaId = (int) $resultado['cuenta'];
    verdad('se creó la empresa', $supplierId > 0);
    verdad('se creó la cuenta', $cuentaId > 0);
    $cuenta = ProveedorCuenta::porEmail($email);
    verdad('la cuenta se recupera por correo', $cuenta !== null && (int) $cuenta['supplier_id'] === $supplierId);

    grupo('Plan gratuito y límites');
    $resumen = Suscripcion::resumenPortal($supplierId);
    eq('el proveedor nuevo arranca en plan gratuito', 'gratis', (string) $resumen['plan']['slug']);
    eq('espacios restantes con plan gratuito', (int) $gratis['max_anuncios'], (int) $resumen['anuncios_restantes']);

    grupo('Anuncio y estados');
    $categoria = Database::fetch('SELECT id, nombre FROM categories ORDER BY id ASC LIMIT 1');
    $datos = [
        'tipo' => 'oferta',
        'titulo' => 'Caolín de prueba QA ' . $marca,
        'resumen' => 'Caolín de prueba con especificaciones completas para validar el flujo del marketplace.',
        'descripcion' => 'Descripción de prueba: caolín cerámico con Al2O3 38 %, Fe2O3 0.8 %, blancura 86 %, malla 200 y capacidad mensual.',
        'categoria_id' => (int) $categoria['id'],
        'material_texto' => 'caolín cerámico',
        'cantidad' => '100', 'unidad' => 'tonelada', 'precio' => '4200', 'moneda' => 'MXN',
        'incoterm' => 'En planta', 'disponibilidad' => 'inmediata',
        'estado_ubicacion' => 'Sonora', 'ciudad' => 'Hermosillo',
        'plan_id' => (int) $gratis['id'],
    ];
    $errores = Anuncio::validar($datos, $gratis);
    eq('los datos válidos no generan errores', [], $errores);
    $sinResumen = $datos;
    $sinResumen['resumen'] = '';
    eq('el resumen es opcional para publicar', [], Anuncio::validar($sinResumen, $gratis));

    $adId = Anuncio::crear($datos, $supplierId, $cuentaId);
    $adIds[] = $adId;
    $ad = Anuncio::porId($adId);
    verdad('el anuncio se creó', $ad !== null);
    eq('estado inicial en revisión', 'pendiente', (string) $ad['estado']);
    verdad('el slug se generó', (string) $ad['slug'] !== '');
    $slugAlterno = Anuncio::slugUnico((string) $datos['titulo']);
    verdad('el slug es único ante títulos repetidos', $slugAlterno !== (string) $ad['slug']);
    eq('un anuncio pendiente no aparece en el listado público', 0, Anuncio::listarPublicos(['q' => 'QA ' . $marca], 10)['total']);

    $publicado = Anuncio::cambiarEstado($adId, 'publicado', null, $gratis);
    verdad('se publicó el anuncio', $publicado);
    $ad = Anuncio::porId($adId);
    eq('estado publicado', 'publicado', (string) $ad['estado']);
    verdad('tiene fecha de publicación', $ad['publicado_en'] !== null);
    verdad('tiene fecha de expiración', $ad['expira_en'] !== null);
    $publicos = Anuncio::listarPublicos(['q' => 'QA ' . $marca], 10);
    eq('el anuncio publicado aparece en el listado', 1, $publicos['total']);
    eq('el anuncio aparece en su zona (Noroeste)', 1, Anuncio::listarPublicos(['q' => 'QA ' . $marca, 'zona' => 'noroeste'], 10)['total']);
    eq('el anuncio no aparece en otra zona (Sur-Sureste)', 0, Anuncio::listarPublicos(['q' => 'QA ' . $marca, 'zona' => 'sur-sureste'], 10)['total']);
    $conteosZona = Anuncio::conteosPorZona();
    verdad('el conteo por zona incluye la zona del anuncio', (int) ($conteosZona['noroeste'] ?? 0) >= 1);
    verdad('el listado trae el nombre del proveedor', ($publicos['items'][0]['proveedor_nombre'] ?? '') !== '');

    Anuncio::registrarVista($adId);
    Anuncio::registrarVista($adId);
    Anuncio::registrarClicContacto($adId);
    $ad = Anuncio::porId($adId);
    eq('se contabilizan las visitas', 2, (int) $ad['vistas']);
    eq('se contabiliza el clic de contacto', 1, (int) $ad['clics_contacto']);

    grupo('Lead atribuido al anuncio');
    $leadId = Lead::crear([
        'tipo' => 'anuncio', 'nombre' => 'Comprador QA', 'empresa' => 'Cerámica QA',
        'email' => 'comprador-' . $marca . '@example.test', 'mensaje' => 'Necesito 100 toneladas mensuales para pasta de porcelana.',
        'consentimiento' => 1, 'advertisement_id' => $adId, 'supplier_id' => $supplierId,
        'material_texto' => (string) $ad['titulo'], 'fuente' => 'test:marketplace',
    ]);
    $lead = Lead::porId($leadId);
    verdad('el lead se guardó', $lead !== null);
    eq('el lead apunta al anuncio', $adId, (int) $lead['advertisement_id']);
    eq('el lead apunta al proveedor', $supplierId, (int) $lead['supplier_id']);
    eq('el lead es de tipo anuncio', 'anuncio', (string) $lead['tipo']);

    grupo('Moderación: rechazo con motivo');
    Anuncio::cambiarEstado($adId, 'rechazado', 'Falta documentación de laboratorio.', $gratis);
    $ad = Anuncio::porId($adId);
    eq('estado rechazado', 'rechazado', (string) $ad['estado']);
    eq('se guarda el motivo', 'Falta documentación de laboratorio.', (string) $ad['motivo_rechazo']);
    eq('un rechazado deja de ser público', 0, Anuncio::listarPublicos(['q' => 'QA ' . $marca], 10)['total']);

    grupo('Planes: lanzamiento gratuito o suscripción de pago');
    if (marketplace_gratis()) {
        // Modo lanzamiento: un solo plan activo (gratis) y planes de pago desactivados.
        $activos = Plan::todos(true);
        eq('en lanzamiento solo hay un plan activo', 1, count($activos));
        eq('el plan activo es gratuito', 0.0, (float) ($activos[0]['precio'] ?? -1));
        verdad('el plan gratuito de lanzamiento permite 5 anuncios', (int) $gratis['max_anuncios'] >= 5);
        verdad('los planes de pago están desactivados', Plan::porSlug('basico') === null && Plan::porSlug('destacado') === null);
    } else {
        $basico = Plan::porSlug('basico');
        verdad('existe el plan básico', $basico !== null);
        if ($basico !== null) {
            $solicitud = Suscripcion::crear($supplierId, (int) $basico['id'], $cuentaId, 'transferencia', 'Prueba QA');
            $subIds[] = $solicitud['id'];
            eq('la solicitud de pago queda pendiente', 'pendiente_pago', $solicitud['estado']);
            $suscripcion = Suscripcion::porId($solicitud['id']);
            verdad('la suscripción se recupera', $suscripcion !== null);
            $activa = Suscripcion::confirmarPago($solicitud['id'], 'REF-QA-001');
            verdad('el pago se confirma', $activa !== null);
            $suscripcion = Suscripcion::porId($solicitud['id']);
            eq('la suscripción queda activa', 'activa', (string) $suscripcion['estado']);
            verdad('tiene vigencia', $suscripcion['vence_en'] !== null);
            eq('la referencia de pago se guarda', 'REF-QA-001', (string) $suscripcion['referencia_pago']);
            $resumen = Suscripcion::resumenPortal($supplierId);
            eq('el proveedor pasa al plan básico', 'basico', (string) $resumen['plan']['slug']);
            eq('el plan básico permite 5 anuncios', 5, (int) $resumen['plan']['max_anuncios']);
            eq('los espacios restantes descuentan lo publicado/rechazado', 5 - Anuncio::contarDelProveedor($supplierId), (int) $resumen['anuncios_restantes']);
        }
    }

    grupo('Estadísticas del marketplace');
    $stats = Anuncio::estadisticas();
    verdad('las estadísticas incluyen total de anuncios', $stats['total'] >= 1);
    verdad('las estadísticas incluyen leads', $stats['leads'] >= 1);
} catch (Throwable $e) {
    _fallo('excepción durante las pruebas: ' . $e->getMessage(), $e->getFile() . ':' . $e->getLine());
} finally {
    // Limpieza de los datos temporales de la prueba.
    try {
        if ($leadId > 0) {
            Database::run('DELETE FROM leads WHERE id = ?', [$leadId]);
        }
        foreach ($adIds as $adId) {
            Database::run('DELETE FROM advertisements WHERE id = ?', [$adId]);
        }
        foreach ($subIds as $subId) {
            Database::run('DELETE FROM ad_subscriptions WHERE id = ?', [$subId]);
        }
        if ($supplierId > 0) {
            Database::run('DELETE FROM suppliers WHERE id = ?', [$supplierId]);
        }
    } catch (Throwable) {
        // La limpieza no debe cambiar el resultado de las pruebas.
    }
}

echo PHP_EOL . str_repeat('═', 62) . PHP_EOL;
printf("Resultado: %d pruebas · %d fallos%s\n", $GLOBALS['_pruebas'], count($GLOBALS['_fallos']), $GLOBALS['_fallos'] === [] ? ' ✓' : '');
if ($GLOBALS['_fallos'] !== []) {
    foreach ($GLOBALS['_fallos'] as $fallo) {
        echo '  ✗ ' . $fallo . PHP_EOL;
    }
    exit(1);
}
echo 'Todo en orden.' . PHP_EOL;
exit(0);
