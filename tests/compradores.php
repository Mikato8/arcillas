<?php
declare(strict_types=1);

/**
 * Pruebas del registro de comprador embebido en /industrias y /soy-comprador.
 *
 * Uso: php tests/compradores.php
 *
 * Requiere la base migrada y sembrada. No usa HTTP ni red: valida las reglas
 * del lead de cotización, la creación con contexto de industria y la
 * notificación. Limpia el lead temporal al final.
 */

define('APP_SKIP_DISPATCH', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\IndustriaController;
use App\Core\Database;
use App\Models\Industria;
use App\Models\Lead;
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
$email = 'qa-comprador-' . $marca . '@example.test';
$leadId = 0;

try {
    grupo('Vistas y controladores');
    verdad('existe el formulario reutilizable de comprador', is_file(APP_BASE . '/app/Views/partials/comprador-form.php'));
    verdad('el controlador de industrias expone el registro', method_exists(IndustriaController::class, 'registrar'));
    $industrias = Industria::todas();
    verdad('hay industrias sembradas', count($industrias) >= 5, 'total=' . count($industrias));
    verdad('se encuentra la industria cerámica', Industria::porSlug('ceramica') !== null);

    grupo('Validación del requerimiento de compra');
    $vacios = Lead::validar([], 'cotizacion');
    foreach (['nombre', 'email', 'consentimiento', 'empresa', 'material_texto', 'volumen'] as $campo) {
        verdad('campo obligatorio validado: ' . $campo, isset($vacios[$campo]));
    }
    $validos = [
        'tipo'           => 'cotizacion',
        'nombre'         => 'Comprador QA',
        'empresa'        => 'Cerámica QA',
        'cargo'          => 'Compras',
        'email'          => strtoupper($email),
        'telefono'       => '5512345678',
        'whatsapp'       => '5512345678',
        'material_texto' => 'caolín cerámico Al2O3 38 %',
        'volumen'        => '120 t/mes',
        'unidad'         => 'tonelada',
        'destino'        => 'Guanajuato',
        'frecuencia'     => 'Mensual',
        'especificaciones' => 'Blancura 86 %, malla 200',
        'mensaje'        => 'Requerimiento de prueba del registro embebido en industrias.',
        'consentimiento' => 1,
    ];
    eq('un requerimiento completo es válido', [], Lead::validar($validos, 'cotizacion'));
    $sinEmpresa = $validos;
    $sinEmpresa['empresa'] = '';
    verdad('sin empresa se rechaza', isset(Lead::validar($sinEmpresa, 'cotizacion')['empresa']));
    $sinVolumen = $validos;
    $sinVolumen['volumen'] = '';
    verdad('sin volumen se rechaza', isset(Lead::validar($sinVolumen, 'cotizacion')['volumen']));

    grupo('Alta del lead desde /industrias');
    $datos = $validos;
    $datos['fuente'] = 'industrias:ceramica · caolín cerámico Al2O3 38 %';
    $datos['ip'] = '127.0.0.1';
    $datos['user_agent'] = 'QA compradores';
    $leadId = Lead::crear($datos);
    verdad('el lead se guardó', $leadId > 0);
    $lead = Lead::porId($leadId);
    verdad('el lead se recupera', $lead !== null);
    eq('tipo cotización', 'cotizacion', (string) $lead['tipo']);
    eq('empresa registrada', 'Cerámica QA', (string) $lead['empresa']);
    eq('contexto de industria en la fuente', 'industrias:ceramica · caolín cerámico Al2O3 38 %', (string) $lead['fuente']);
    eq('correo normalizado', $email, (string) $lead['email']);

    grupo('Notificación');
    verdad('existe el notificador', class_exists(LeadNotifier::class));
    LeadNotifier::enviar($datos, $leadId, 'cotizacion');
    _ok('la notificación se ejecuta sin error (MAIL_DRIVER=log)');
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
