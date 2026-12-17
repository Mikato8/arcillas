<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Env;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Session;
use App\Models\Anuncio;
use App\Models\Categoria;
use App\Models\Lead;
use App\Services\Mailer;

/**
 * Anuncios públicos del marketplace (ofertas de minas y requerimientos).
 */
final class AnuncioController extends Controller
{
    public function index(): void
    {
        $filtros = [
            'q'         => trim((string) ($_GET['q'] ?? '')),
            'categoria' => (string) ($_GET['categoria'] ?? ''),
            'tipo'      => (string) ($_GET['tipo'] ?? ''),
            'ubicacion' => trim((string) ($_GET['ubicacion'] ?? '')),
            'zona'      => (string) ($_GET['zona'] ?? ''),
            'orden'     => (string) ($_GET['orden'] ?? 'relevancia'),
            'pagina'    => (int) ($_GET['pagina'] ?? 1),
        ];
        $resultado = Anuncio::listarPublicos($filtros, 12);
        $categorias = Categoria::todas();

        $titulo = 'Anuncios de minas, proveedores y compradores';
        if ($filtros['q'] !== '') {
            $titulo = 'Anuncios para “' . $filtros['q'] . '”';
        }
        $zonaActiva = $filtros['zona'] !== '' ? zona_por_slug($filtros['zona']) : null;
        if ($zonaActiva !== null) {
            $titulo = 'Anuncios en ' . $zonaActiva['nombre'];
        }

        $this->view('anuncios/index', [
            'titulo'     => $titulo,
            'filtros'    => $filtros,
            'resultado'  => $resultado,
            'categorias' => $categorias,
            'zonas'      => zonas_con_conteos(Anuncio::conteosPorZona()),
            'meta'       => [
                'titulo'      => $titulo . ' · Arcillas MX',
                'descripcion' => 'Ofertas de minas y proveedores de arcillas, minerales industriales y concentrados, y requerimientos de compradores. Publica tu anuncio y recibe solicitudes calificadas.',
                'canonical'   => canonical('/anuncios'),
            ],
        ]);
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $anuncio = Anuncio::porSlugPublico((string) ($params['slug'] ?? ''));
        if ($anuncio === null) {
            $this->noEncontrado();
        }
        Anuncio::registrarVista((int) $anuncio['id']);
        $relacionados = Anuncio::relacionados($anuncio, 3);

        $meta = [
            'titulo'      => $anuncio['titulo'] . ' · Anuncio · Arcillas MX',
            'descripcion' => truncate((string) ($anuncio['resumen'] !== '' ? $anuncio['resumen'] : $anuncio['descripcion']), 155),
            'canonical'   => canonical('/anuncios/' . $anuncio['slug']),
            'tipo'        => 'product',
            'json_ld'     => [$this->schemaAnuncio($anuncio)],
        ];

        $this->view('anuncios/show', [
            'titulo'      => $anuncio['titulo'],
            'anuncio'     => $anuncio,
            'zona'        => zona_de_anuncio($anuncio),
            'relacionados' => $relacionados,
            'errores'     => [],
            'old'         => [],
            'meta'        => $meta,
        ]);
    }

    /** @param array<string,string> $params */
    public function contacto(array $params): void
    {
        $anuncio = Anuncio::porSlugPublico((string) ($params['slug'] ?? ''));
        if ($anuncio === null) {
            $this->noEncontrado();
        }

        if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
            Session::flash('ok', 'Recibimos tu mensaje.');
            $this->redirigir('/anuncios/' . $anuncio['slug'] . '?enviado=1');
        }
        if (!RateLimit::check('anuncio-contacto', 6, 900)) {
            Session::flash('error', 'Recibimos varios mensajes desde tu conexión. Espera unos minutos o escríbenos por WhatsApp.');
            $this->redirigir('/anuncios/' . $anuncio['slug'] . '#contacto');
        }

        $datos = [
            'nombre'           => trim((string) ($_POST['nombre'] ?? '')),
            'empresa'          => trim((string) ($_POST['empresa'] ?? '')),
            'email'            => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'telefono'         => trim((string) ($_POST['telefono'] ?? '')),
            'mensaje'          => trim((string) ($_POST['mensaje'] ?? '')),
            'consentimiento'   => !empty($_POST['consentimiento']) ? 1 : 0,
            'tipo'             => 'anuncio',
            'advertisement_id' => (int) $anuncio['id'],
            'supplier_id'      => (int) $anuncio['supplier_id'],
            'material_texto'   => (string) $anuncio['titulo'],
            'fuente'           => 'anuncio:' . $anuncio['slug'],
            'ip'               => Request::ip(),
            'user_agent'       => Request::userAgent(),
        ];

        $errores = Lead::validar($datos, 'anuncio');
        if ($errores !== []) {
            http_response_code(422);
            $this->view('anuncios/show', [
                'titulo'       => $anuncio['titulo'],
                'anuncio'      => $anuncio,
                'zona'         => zona_de_anuncio($anuncio),
                'relacionados' => Anuncio::relacionados($anuncio, 3),
                'errores'      => $errores,
                'old'          => $datos,
                'meta'         => [
                    'titulo'      => $anuncio['titulo'] . ' · Anuncio · Arcillas MX',
                    'descripcion' => truncate((string) $anuncio['resumen'], 155),
                    'canonical'   => canonical('/anuncios/' . $anuncio['slug']),
                ],
            ]);
            return;
        }

        $leadId = Lead::crear($datos);
        Anuncio::registrarClicContacto((int) $anuncio['id']);

        // Aviso al proveedor del anuncio (si tiene cuenta o correo público).
        $destinoProveedor = Database::scalar(
            'SELECT email FROM supplier_accounts WHERE supplier_id = ? AND activo = 1 ORDER BY id ASC LIMIT 1',
            [(int) $anuncio['supplier_id']]
        );
        $destinoProveedor = is_string($destinoProveedor) && $destinoProveedor !== ''
            ? $destinoProveedor
            : (string) ($anuncio['proveedor_email'] ?? '');

        $filas = [
            'Anuncio'  => $anuncio['titulo'],
            'Empresa'  => $datos['empresa'] !== '' ? $datos['empresa'] : 'No indicada',
            'Nombre'   => $datos['nombre'],
            'Correo'   => $datos['email'],
            'Teléfono' => $datos['telefono'] !== '' ? $datos['telefono'] : 'No indicado',
            'Mensaje'  => $datos['mensaje'],
            'Lead'     => '#' . $leadId,
        ];
        if ($destinoProveedor !== '') {
            Mailer::enviar(
                $destinoProveedor,
                'Nuevo contacto para tu anuncio · ' . $anuncio['titulo'] . ' · Arcillas MX',
                Mailer::plantilla('Tienes una solicitud de contacto', 'Un comprador envió una solicitud a tu anuncio publicado en Arcillas MX.', $filas, 'Ver el anuncio', url('/anuncios/' . $anuncio['slug'])),
                $datos['email'],
                $datos['nombre']
            );
        }
        $toAdmin = (string) Env::get('MAIL_TO', (string) setting('empresa_email', 'contacto@arcillas.mx'));
        Mailer::enviar(
            $toAdmin,
            'Contacto de anuncio · ' . $anuncio['titulo'] . ' · Lead #' . $leadId,
            Mailer::plantilla('Nuevo contacto en el marketplace', 'Un comprador contactó a un proveedor desde un anuncio.', $filas, 'Abrir bandeja', url('/admin/leads')),
            $datos['email'],
            $datos['nombre']
        );

        Session::flash('ok', 'Tu mensaje fue enviado. El proveedor recibirá tus datos de contacto.');
        $this->redirigir('/anuncios/' . $anuncio['slug'] . '?enviado=1#contacto');
    }

    /** @param array<string,mixed> $anuncio @return array<string,mixed> */
    private function schemaAnuncio(array $anuncio): array
    {
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $anuncio['titulo'],
            'description' => truncate((string) ($anuncio['resumen'] !== '' ? $anuncio['resumen'] : $anuncio['descripcion']), 300),
            'url'         => url('/anuncios/' . $anuncio['slug']),
            'category'    => $anuncio['categoria_nombre'] ?? 'Minerales',
            'brand'       => ['@type' => 'Organization', 'name' => (string) $anuncio['proveedor_nombre']],
        ];
        if (!empty($anuncio['precio'])) {
            $schema['offers'] = [
                '@type'         => 'Offer',
                'priceCurrency' => (string) $anuncio['moneda'],
                'price'         => (string) $anuncio['precio'],
                'availability'  => $anuncio['disponibilidad'] === 'inmediata'
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/PreOrder',
                'url'           => url('/anuncios/' . $anuncio['slug']),
            ];
        }
        return $schema;
    }
}
