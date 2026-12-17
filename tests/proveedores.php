<?php
declare(strict_types=1);

/**
 * Pruebas del registro de proveedores del directorio (/proveedores) y del
 * formulario compartido con /soy-proveedor.
 *
 * Uso: php tests/proveedores.php
 *
 * Requiere la base migrada y sembrada. No usa HTTP ni red: prueba validación,
 * creación del lead, atribución de la fuente y el servicio de notificación.
 * Limpia el lead temporal al final.
 */

define('APP_SKIP_DISPATCH', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\ProveedorController;
use App\Core\Database;
use App\Models\Lead;
use App\Models\Proveedor;
use App\Services\LeadNotifier;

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
$email = 'qa-proveedor-' . $marca . '@example.test';
$leadId = 0;

try {
    grupo('Vista y controlador');
    $parcial = APP_BASE . '/app/Views/partials/proveedor-form.php';
    verdad('existe el formulario reutilizable del proveedor', is_file($parcial));
    verdad('el controlador expone el registro del directorio', method_exists(ProveedorController::class, 'registrar'));

    grupo('Validación del registro de proveedor');
    $vacios = Lead::validar([], 'proveedor');
    foreach (['nombre', 'email', 'empresa', 'material_texto', 'destino', 'mensaje', 'consentimiento'] as $campo) {
        verdad('el campo obligatorio se valida: ' . $campo, isset($vacios[$campo]));
    }
    $validos = [
        'nombre'           => 'María Proveedora QA',
        'empresa'          => 'Minera Directorio QA',
        'cargo'            => 'Comercial',
        'email'            => strtoupper($email),
        'telefono'         => '6621112233',
        'whatsapp'         => '6621112233',
        'material_texto'   => 'caolín cerámico',
        'volumen'          => '1500 t/mes',
        'unidad'           => 'Análisis de laboratorio',
        'destino'          => 'Hermosillo, Sonora',
        'especificaciones' => 'Al2O3 38 %, malla 200',
        'mensaje'          => 'Operamos mina de caolín en Sonora con análisis de laboratorio y capacidad mensual.',
        'consentimiento'   => 1,
    ];
    eq('un registro completo es válido', [], Lead::validar($validos, 'proveedor'));
    $corto = $validos;
    $corto['mensaje'] = 'corto';
    verdad('un mensaje demasiado corto se rechaza', isset(Lead::validar($corto, 'proveedor')['mensaje']));

    grupo('Alta del lead desde el directorio');
    $datos = $validos;
    $datos['tipo'] = 'proveedor';
    $datos['fuente'] = 'directorio:proveedores · caolín cerámico';
    $datos['ip'] = '127.0.0.1';
    $datos['user_agent'] = 'QA proveedores';
    $leadId = Lead::crear($datos);
    verdad('el lead se guardó', $leadId > 0);
    $lead = Lead::porId($leadId);
    verdad('el lead se recupera', $lead !== null);
    eq('tipo proveedor', 'proveedor', (string) $lead['tipo']);
    eq('empresa registrada', 'Minera Directorio QA', (string) $lead['empresa']);
    eq('material registrado', 'caolín cerámico', (string) $lead['material_texto']);
    eq('fuente del directorio', 'directorio:proveedores · caolín cerámico', (string) $lead['fuente']);
    eq('el correo se normaliza a minúsculas', $email, (string) $lead['email']);

    grupo('Notificación y directorio');
    verdad('existe el servicio de notificación', class_exists(LeadNotifier::class));
    LeadNotifier::enviar($datos, $leadId, 'proveedor');
    _ok('el servicio de notificación se ejecuta sin error (MAIL_DRIVER=log)');
    $proveedores = Proveedor::todos();
    verdad('el directorio devuelve proveedores', $proveedores !== []);
    verdad('cada proveedor trae su total de materiales', array_key_exists('total', $proveedores[0] ?? []));
} catch (Throwable $e) {
    _fallo('excepción durante las pruebas: ' . $e->getMessage(), $e->getFile() . ':' . $e->getLine());
} finally {
    try {
        if ($leadId > 0) {
            Database::run('DELETE FROM leads WHERE id = ?', [$leadId]);
        }
    } catch (Throwable) {
        // La limpieza no altera el resultado.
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
