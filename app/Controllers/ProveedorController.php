<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\RateLimit;
use App\Core\Request;
use App\Models\Anuncio;
use App\Models\Lead;
use App\Models\Proveedor;
use App\Services\LeadNotifier;

final class ProveedorController extends Controller
{
    public function index(): void
    {
        $this->renderDirectorio();
    }

    /**
     * Registro de proveedor enviado desde el directorio /proveedores.
     *
     * Reutiliza el mismo formulario y validación que /soy-proveedor; la
     * diferencia es que los errores se muestran en la misma página y el
     * lead queda marcado con fuente "directorio:proveedores".
     */
    public function registrar(): void
    {
        if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
            $this->redirigir('/proveedores?registro=1#registro-proveedor');
        }
        if (!RateLimit::check('lead-proveedor', 5, 900)) {
            http_response_code(429);
            $this->renderDirectorio([], [], 'Recibimos varios registros desde tu conexión. Espera unos minutos o escríbenos por WhatsApp.');
            return;
        }

        $datos = [
            'tipo'             => 'proveedor',
            'nombre'           => trim((string) ($_POST['nombre'] ?? '')),
            'empresa'          => trim((string) ($_POST['empresa'] ?? '')),
            'cargo'            => trim((string) ($_POST['cargo'] ?? '')),
            'email'            => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'telefono'         => trim((string) ($_POST['telefono'] ?? '')),
            'whatsapp'         => trim((string) ($_POST['whatsapp'] ?? '')),
            'material_texto'   => trim((string) ($_POST['material_texto'] ?? '')),
            'volumen'          => trim((string) ($_POST['volumen'] ?? '')),
            'unidad'           => trim((string) ($_POST['unidad'] ?? '')),
            'destino'          => trim((string) ($_POST['destino'] ?? '')),
            'especificaciones' => trim((string) ($_POST['especificaciones'] ?? '')),
            'mensaje'          => trim((string) ($_POST['mensaje'] ?? '')),
            'consentimiento'   => !empty($_POST['consentimiento']) ? 1 : 0,
            'fuente'           => 'directorio:proveedores' . (!empty($_POST['material_texto']) ? ' · ' . mb_substr((string) $_POST['material_texto'], 0, 80) : ''),
            'ip'               => Request::ip(),
            'user_agent'       => Request::userAgent(),
        ];

        $errores = Lead::validar($datos, 'proveedor');
        if ($errores !== []) {
            http_response_code(422);
            $this->renderDirectorio($datos, $errores);
            return;
        }

        $leadId = Lead::crear($datos);
        LeadNotifier::enviar($datos, $leadId, 'proveedor');
        $this->redirigir('/proveedores?registro=1#registro-proveedor');
    }

    /**
     * @param array<string,mixed> $old
     * @param array<string,string> $errores
     */
    private function renderDirectorio(array $old = [], array $errores = [], string $registroError = ''): void
    {
        $this->view('proveedores/index', [
            'titulo'          => 'Proveedores y minas',
            'proveedores'     => Proveedor::todos(),
            'old'             => $old,
            'errores'         => $errores,
            'registroEnviado' => (string) ($_GET['registro'] ?? '') === '1',
            'registroError'   => $registroError,
            'meta'            => [
                'titulo'      => 'Directorio de proveedores de arcillas y minerales · Arcillas MX',
                'descripcion' => 'Minas, plantas y distribuidores de arcillas, minerales industriales y concentrados no ferrosos en México. Registra tu empresa y recibe solicitudes de compradores.',
                'canonical'   => canonical('/proveedores'),
            ],
        ]);
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $proveedor = Proveedor::porSlug((string) ($params['slug'] ?? ''));
        if ($proveedor === null) {
            $this->noEncontrado();
        }
        $materiales = Proveedor::materiales((int) $proveedor['id']);
        $anuncios = Anuncio::publicadosDe((int) $proveedor['id'], 6);

        $this->view('proveedores/show', [
            'titulo'     => $proveedor['nombre'],
            'proveedor'  => $proveedor,
            'materiales' => $materiales,
            'anuncios'   => $anuncios,
            'meta'       => [
                'titulo'      => $proveedor['nombre'] . ' · Proveedor · Arcillas MX',
                'descripcion' => truncate((string) $proveedor['descripcion'], 155),
                'canonical'   => canonical('/proveedores/' . $proveedor['slug']),
            ],
        ]);
    }
}
