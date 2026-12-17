<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\RateLimit;
use App\Core\Request;
use App\Models\Industria;
use App\Models\Lead;
use App\Models\Material;
use App\Services\LeadNotifier;

final class IndustriaController extends Controller
{
    public function index(): void
    {
        $this->renderIndex();
    }

    /**
     * Registro de comprador enviado desde /industrias.
     * Crea un lead de tipo cotización con la industria como contexto.
     */
    public function registrar(): void
    {
        if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
            $this->redirigir('/industrias?registro=1#registro-comprador');
        }
        if (!RateLimit::check('lead-cotizacion', 5, 900)) {
            http_response_code(429);
            $this->renderIndex([], [], 'Recibimos varios requerimientos desde tu conexión. Espera unos minutos o escríbenos por WhatsApp.');
            return;
        }

        $industriaSlug = trim((string) ($_POST['industria'] ?? ''));
        $industria = $industriaSlug !== '' ? Industria::porSlug($industriaSlug) : null;
        $datos = [
            'tipo'             => 'cotizacion',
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
            'frecuencia'       => trim((string) ($_POST['frecuencia'] ?? '')),
            'especificaciones' => trim((string) ($_POST['especificaciones'] ?? '')),
            'mensaje'          => trim((string) ($_POST['mensaje'] ?? '')),
            'consentimiento'   => !empty($_POST['consentimiento']) ? 1 : 0,
            'fuente'           => 'industrias'
                . ($industria !== null ? ':' . $industria['slug'] : '')
                . (!empty($_POST['material_texto']) ? ' · ' . mb_substr((string) $_POST['material_texto'], 0, 80) : ''),
            'ip'               => Request::ip(),
            'user_agent'       => Request::userAgent(),
        ];

        $errores = Lead::validar($datos, 'cotizacion');
        if ($errores !== []) {
            http_response_code(422);
            $this->renderIndex($datos, $errores);
            return;
        }

        $leadId = Lead::crear($datos);
        LeadNotifier::enviar($datos, $leadId, 'cotizacion');
        $this->redirigir('/industrias?registro=1#registro-comprador');
    }

    /**
     * @param array<string,mixed> $old
     * @param array<string,string> $errores
     */
    private function renderIndex(array $old = [], array $errores = [], string $registroError = ''): void
    {
        $this->view('industrias/index', [
            'titulo'     => 'Industrias que consumen arcillas y minerales',
            'industrias' => Industria::todas(),
            'old'        => $old,
            'errores'    => $errores,
            'registroEnviado' => (string) ($_GET['registro'] ?? '') === '1',
            'registroError'   => $registroError,
            'industriaSeleccionada' => (string) ($_GET['industria'] ?? $_POST['industria'] ?? ''),
            'meta'       => [
                'titulo'      => 'Industrias · Arcillas y minerales por aplicación · Arcillas MX',
                'descripcion' => 'Cerámica, fundición, construcción, pinturas, plásticos, alimentos, perforación, agricultura, cosmética y vidrio: encuentra el mineral adecuado para cada proceso y registra tu requerimiento.',
                'canonical'   => canonical('/industrias'),
            ],
        ]);
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $industria = Industria::porSlug((string) ($params['slug'] ?? ''));
        if ($industria === null) {
            $this->noEncontrado();
        }
        $resultado = Material::buscar(['industria' => $industria['slug'], 'pagina' => (int) ($_GET['pagina'] ?? 1)], 12);
        $claves = Material::propiedadesClave(array_column($resultado['items'], 'id'));

        $this->view('industrias/show', [
            'titulo'     => $industria['nombre'],
            'claves'     => $claves,
            'registroUrl' => url('/industrias?industria=' . urlencode((string) $industria['slug']) . '#registro-comprador'),
            'industria'  => $industria,
            'resultado'  => $resultado,
            'meta'       => [
                'titulo'      => $industria['nombre'] . ' · Minerales y proveedores · Arcillas MX',
                'descripcion' => truncate((string) $industria['descripcion'], 155),
                'canonical'   => canonical('/industrias/' . $industria['slug']),
            ],
        ]);
    }
}
