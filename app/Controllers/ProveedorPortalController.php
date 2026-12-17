<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Session;
use App\Core\SupplierAuth;
use App\Models\Anuncio;
use App\Models\Categoria;
use App\Models\Plan;
use App\Models\ProveedorCuenta;
use App\Models\Suscripcion;

/**
 * Portal autoservicio de proveedores y minas.
 */
final class ProveedorPortalController extends Controller
{
    // ── Sesión ──────────────────────────────────────────────────────────
    public function login(): void
    {
        if (SupplierAuth::check()) {
            $this->redirigir('/proveedor');
        }
        $this->view('proveedor/login', [
            'titulo'  => 'Acceso de proveedores',
            'next'    => (string) ($_GET['next'] ?? ''),
            'old'     => [],
            'errores' => [],
            'meta'    => [
                'titulo'      => 'Portal de proveedores · Arcillas MX',
                'descripcion' => 'Administra tus anuncios de minerales, revisa contactos y cambia de plan.',
                'canonical'   => canonical('/proveedor/login'),
            ],
        ], 'layouts/proveedor');
    }

    public function loginEnviar(): void
    {
        if (!RateLimit::check('proveedor-login', 10, 600)) {
            Session::flash('error', 'Demasiados intentos. Espera unos minutos e intenta de nuevo.');
            $this->redirigir('/proveedor/login');
        }
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (!SupplierAuth::attempt($email, $password)) {
            http_response_code(422);
            $this->view('proveedor/login', [
                'titulo'  => 'Acceso de proveedores',
                'next'    => (string) ($_POST['next'] ?? ''),
                'old'     => ['email' => $email],
                'errores' => ['general' => 'Correo o contraseña incorrectos, o la cuenta está desactivada.'],
                'meta'    => [
                    'titulo'      => 'Portal de proveedores · Arcillas MX',
                    'descripcion' => 'Administra tus anuncios de minerales y revisa contactos.',
                    'canonical'   => canonical('/proveedor/login'),
                    'noindex'     => true,
                ],
            ], 'layouts/proveedor');
            return;
        }
        $next = (string) ($_POST['next'] ?? '');
        $destino = str_starts_with($next, '/proveedor') ? $next : '/proveedor';
        Session::flash('ok', 'Bienvenido de nuevo.');
        $this->redirigir($destino);
    }

    public function registro(): void
    {
        if (SupplierAuth::check()) {
            $this->redirigir('/proveedor');
        }
        $this->view('proveedor/registro', [
            'titulo'     => 'Publica tu mina',
            'bienvenida' => !empty($_GET['bienvenida']),
            'old'        => [],
            'errores'    => [],
            'meta'    => [
                'titulo'      => 'Registro de proveedores · Arcillas MX',
                'descripcion' => 'Crea tu cuenta, publica ofertas de minerales y recibe solicitudes de compradores industriales.',
                'canonical'   => canonical('/proveedor/registro'),
            ],
        ], 'layouts/proveedor');
    }

    public function registroEnviar(): void
    {
        if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
            $this->redirigir('/proveedor/login');
        }
        if (!RateLimit::check('proveedor-registro', 5, 900)) {
            Session::flash('error', 'Recibimos varios registros desde tu conexión. Espera unos minutos.');
            $this->redirigir('/proveedor/registro');
        }

        $datos = [
            'empresa'     => trim((string) ($_POST['empresa'] ?? '')),
            'tipo'        => (string) ($_POST['tipo'] ?? 'mina'),
            'estado'      => trim((string) ($_POST['estado'] ?? '')),
            'ciudad'      => trim((string) ($_POST['ciudad'] ?? '')),
            'sitio_web'   => trim((string) ($_POST['sitio_web_empresa'] ?? '')),
            'nombre'      => trim((string) ($_POST['nombre'] ?? '')),
            'cargo'       => trim((string) ($_POST['cargo'] ?? '')),
            'email'       => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'telefono'    => trim((string) ($_POST['telefono'] ?? '')),
            'whatsapp'    => trim((string) ($_POST['whatsapp'] ?? '')),
            'password'    => (string) ($_POST['password'] ?? ''),
            'password_confirmacion' => (string) ($_POST['password_confirmacion'] ?? ''),
            'consentimiento' => !empty($_POST['consentimiento']) ? 1 : 0,
        ];
        $errores = ProveedorCuenta::validarRegistro($datos);
        if ($errores !== []) {
            http_response_code(422);
            $this->view('proveedor/registro', [
                'titulo'  => 'Publica tu mina',
                'old'     => $datos,
                'errores' => $errores,
                'meta'    => [
                    'titulo'      => 'Registro de proveedores · Arcillas MX',
                    'descripcion' => 'Crea tu cuenta para publicar ofertas de minerales.',
                    'canonical'   => canonical('/proveedor/registro'),
                    'noindex'     => true,
                ],
            ], 'layouts/proveedor');
            return;
        }

        $resultado = ProveedorCuenta::registrar(
            [
                'nombre'      => $datos['empresa'],
                'tipo'        => $datos['tipo'],
                'descripcion' => '',
                'estado'      => $datos['estado'],
                'ciudad'      => $datos['ciudad'],
                'sitio_web'   => $datos['sitio_web'],
                'telefono'    => $datos['telefono'],
            ],
            [
                'nombre'        => $datos['nombre'],
                'email'         => $datos['email'],
                'password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                'cargo'         => $datos['cargo'],
                'telefono'      => $datos['telefono'],
                'whatsapp'      => $datos['whatsapp'],
            ]
        );
        SupplierAuth::login((int) $resultado['cuenta']);
        Session::flash('ok', 'Tu cuenta está lista. Publica tu primer anuncio en 3 pasos: es gratis y lo revisamos en menos de 24 h.');
        $this->redirigir('/proveedor/anuncios/nuevo?bienvenida=1');
    }

    public function logout(): void
    {
        SupplierAuth::logout();
        Session::flash('ok', 'Sesión cerrada.');
        $this->redirigir('/proveedor/login');
    }

    // ── Panel ───────────────────────────────────────────────────────────
    public function dashboard(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $supplierId = (int) $cuenta['supplier_id'];
        $resumen = Suscripcion::resumenPortal($supplierId);
        $anuncios = Anuncio::delProveedor($supplierId);
        $leads = \App\Core\Database::fetchAll(
            'SELECT l.*, a.titulo AS anuncio_titulo, a.slug AS anuncio_slug
             FROM leads l
             INNER JOIN advertisements a ON a.id = l.advertisement_id
             WHERE a.supplier_id = ?
             ORDER BY l.creado_en DESC LIMIT 8',
            [$supplierId]
        );

        $this->view('proveedor/dashboard', [
            'titulo'  => 'Mi panel',
            'cuenta'  => $cuenta,
            'resumen' => $resumen,
            'anuncios' => $anuncios,
            'leads'   => $leads,
            'meta'    => [
                'titulo'      => 'Portal de proveedores · Arcillas MX',
                'descripcion' => 'Administra tus anuncios y revisa contactos.',
                'canonical'   => canonical('/proveedor'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    public function anuncios(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $this->view('proveedor/anuncios/index', [
            'titulo'   => 'Mis anuncios',
            'cuenta'   => $cuenta,
            'anuncios' => Anuncio::delProveedor((int) $cuenta['supplier_id']),
            'resumen'  => Suscripcion::resumenPortal((int) $cuenta['supplier_id']),
            'meta'     => [
                'titulo'      => 'Mis anuncios · Arcillas MX',
                'descripcion' => 'Listado de anuncios publicados y en revisión.',
                'canonical'   => canonical('/proveedor/anuncios'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    public function anuncioNuevo(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $supplierId = (int) $cuenta['supplier_id'];
        $resumen = Suscripcion::resumenPortal($supplierId);
        if ($resumen['anuncios_restantes'] <= 0) {
            Session::flash('error', 'Tu plan actual ya alcanzó su límite de anuncios. Elige un plan con más espacios para publicar otro.');
            $this->redirigir('/proveedor/planes');
        }
        $this->view('proveedor/anuncios/form', [
            'titulo'     => 'Nuevo anuncio',
            'cuenta'     => $cuenta,
            'anuncio'    => $this->plantillaAnuncio($resumen),
            'categorias' => Categoria::todas(),
            'resumen'    => $resumen,
            'bienvenida' => !empty($_GET['bienvenida']),
            'old'        => [],
            'errores'    => [],
            'meta'       => [
                'titulo'      => 'Nuevo anuncio · Arcillas MX',
                'descripcion' => 'Publica una oferta de minerales para compradores industriales.',
                'canonical'   => canonical('/proveedor/anuncios/nuevo'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    /** @param array<string,string> $params */
    public function anuncioEditar(array $params): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $anuncio = Anuncio::porIdDelProveedor((int) ($params['id'] ?? 0), (int) $cuenta['supplier_id']);
        if ($anuncio === null) {
            $this->noEncontrado();
        }
        $this->view('proveedor/anuncios/form', [
            'titulo'     => 'Editar anuncio',
            'cuenta'     => $cuenta,
            'anuncio'    => $anuncio,
            'categorias' => Categoria::todas(),
            'resumen'    => Suscripcion::resumenPortal((int) $cuenta['supplier_id']),
            'bienvenida' => false,
            'old'        => [],
            'errores'    => [],
            'meta'       => [
                'titulo'      => 'Editar anuncio · Arcillas MX',
                'descripcion' => 'Actualiza la información de tu anuncio.',
                'canonical'   => canonical('/proveedor/anuncios/' . (int) $anuncio['id'] . '/editar'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    public function anuncioGuardar(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $supplierId = (int) $cuenta['supplier_id'];
        $id = (int) ($_POST['id'] ?? 0);
        $resumen = Suscripcion::resumenPortal($supplierId);

        $datos = [
            'tipo'             => 'oferta',
            'titulo'           => trim((string) ($_POST['titulo'] ?? '')),
            'resumen'          => trim((string) ($_POST['resumen'] ?? '')),
            'descripcion'      => trim((string) ($_POST['descripcion'] ?? '')),
            'categoria_id'     => (int) ($_POST['categoria_id'] ?? 0),
            'material_texto'   => trim((string) ($_POST['material_texto'] ?? '')),
            'cantidad'         => trim((string) ($_POST['cantidad'] ?? '')),
            'unidad'           => trim((string) ($_POST['unidad'] ?? '')),
            'precio'           => $_POST['precio'] ?? '',
            'moneda'           => (string) ($_POST['moneda'] ?? 'MXN'),
            'incoterm'         => trim((string) ($_POST['incoterm'] ?? '')),
            'disponibilidad'   => (string) ($_POST['disponibilidad'] ?? 'inmediata'),
            'estado_ubicacion' => trim((string) ($_POST['estado_ubicacion'] ?? '')),
            'ciudad'           => trim((string) ($_POST['ciudad'] ?? '')),
            'imagen'           => trim((string) ($_POST['imagen'] ?? '')),
            'mostrar_whatsapp' => $resumen['plan']['mostrar_whatsapp'] ? ($_POST['mostrar_whatsapp'] ?? 0) : 0,
            'plan_id'          => (int) $resumen['plan']['id'],
        ];

        if ($datos['resumen'] === '') {
            $baseResumen = $datos['descripcion'] !== '' ? $datos['descripcion'] : $datos['titulo'];
            $datos['resumen'] = trim(mb_substr(preg_replace('/\s+/', ' ', $baseResumen) ?? '', 0, 300));
        }

        $errores = Anuncio::validar($datos, $resumen['plan']);
        if ($id === 0 && $resumen['anuncios_restantes'] <= 0) {
            $errores['plan'] = 'Tu plan ya alcanzó su límite de anuncios. Elige un plan con más espacios.';
        }
        if ($errores !== []) {
            http_response_code(422);
            $anuncio = $id > 0 ? Anuncio::porIdDelProveedor($id, $supplierId) : $this->plantillaAnuncio($resumen);
            if ($anuncio === null) {
                $this->noEncontrado();
            }
            $this->view('proveedor/anuncios/form', [
                'titulo'     => $id > 0 ? 'Editar anuncio' : 'Nuevo anuncio',
                'cuenta'     => $cuenta,
                'anuncio'    => array_merge($anuncio, $datos),
                'categorias' => Categoria::todas(),
                'resumen'    => $resumen,
                'bienvenida' => false,
                'old'        => $datos,
                'errores'    => $errores,
                'meta'       => [
                    'titulo'      => ($id > 0 ? 'Editar' : 'Nuevo') . ' anuncio · Arcillas MX',
                    'descripcion' => 'Publica una oferta de minerales.',
                    'canonical'   => canonical('/proveedor/anuncios'),
                    'noindex'     => true,
                ],
            ], 'layouts/proveedor');
            return;
        }

        if ($id > 0) {
            $existente = Anuncio::porIdDelProveedor($id, $supplierId);
            if ($existente === null) {
                $this->noEncontrado();
            }
            Anuncio::actualizar($id, $datos);
            // Una edición de un anuncio publicado vuelve a revisión.
            if ((string) $existente['estado'] === 'publicado') {
                Anuncio::cambiarEstado($id, 'pendiente');
            }
            Session::flash('ok', 'Anuncio actualizado. Si estaba publicado, vuelve a revisión antes de mostrarse.');
        } else {
            Anuncio::crear($datos, $supplierId, (int) $cuenta['id']);
            Session::flash('ok', 'Anuncio enviado a revisión. Te avisaremos cuando se publique.');
        }
        $this->redirigir('/proveedor/anuncios');
    }

    /** @param array<string,string> $params */
    public function anuncioRetirar(array $params): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $anuncio = Anuncio::porIdDelProveedor((int) ($params['id'] ?? 0), (int) $cuenta['supplier_id']);
        if ($anuncio === null) {
            $this->noEncontrado();
        }
        Anuncio::cambiarEstado((int) $anuncio['id'], 'pausado');
        Session::flash('ok', 'Anuncio retirado del sitio. Puedes volver a enviarlo a revisión cuando quieras.');
        $this->redirigir('/proveedor/anuncios');
    }

    // ── Planes ──────────────────────────────────────────────────────────
    public function planes(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $supplierId = (int) $cuenta['supplier_id'];
        $this->view('proveedor/planes', [
            'titulo'  => 'Planes y visibilidad',
            'cuenta'  => $cuenta,
            'planes'  => Plan::todos(),
            'modoGratis' => marketplace_gratis(),
            'resumen' => Suscripcion::resumenPortal($supplierId),
            'ultima'  => Suscripcion::ultimaDe($supplierId),
            'meta'    => [
                'titulo'      => 'Planes de publicación · Arcillas MX',
                'descripcion' => 'Elige el plan de visibilidad para tus anuncios de minerales.',
                'canonical'   => canonical('/proveedor/planes'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    public function planSolicitar(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        if (marketplace_gratis()) {
            Session::flash('ok', 'Durante el lanzamiento publicar es gratis: no hay planes de pago que solicitar.');
            $this->redirigir('/proveedor');
        }
        $planId = (int) ($_POST['plan_id'] ?? 0);
        $plan = Plan::porId($planId);
        if ($plan === null || (int) $plan['activo'] !== 1) {
            Session::flash('error', 'Ese plan no está disponible.');
            $this->redirigir('/proveedor/planes');
        }
        $resultado = Suscripcion::crear(
            (int) $cuenta['supplier_id'],
            $planId,
            (int) $cuenta['id'],
            (string) ($_POST['metodo_pago'] ?? 'transferencia'),
            trim((string) ($_POST['notas'] ?? ''))
        );
        if ($resultado['estado'] === 'activa') {
            Session::flash('ok', 'Plan ' . $plan['nombre'] . ' activado. Ya puedes publicar tus anuncios.');
            $this->redirigir('/proveedor');
        }
        Session::flash('ok', 'Solicitud registrada. Realiza el pago y envía el comprobante; activaremos tu plan al confirmarlo.');
        $this->redirigir('/proveedor/planes#pago');
    }

    // ── Perfil ──────────────────────────────────────────────────────────
    public function perfil(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $this->view('proveedor/perfil', [
            'titulo'  => 'Perfil de la empresa',
            'cuenta'  => $cuenta,
            'old'     => [],
            'errores' => [],
            'meta'    => [
                'titulo'      => 'Perfil de empresa · Arcillas MX',
                'descripcion' => 'Completa los datos públicos de tu mina o empresa.',
                'canonical'   => canonical('/proveedor/perfil'),
                'noindex'     => true,
            ],
        ], 'layouts/proveedor');
    }

    public function perfilGuardar(): void
    {
        $cuenta = SupplierAuth::requireCuenta();
        $errores = [];
        $empresa = trim((string) ($_POST['empresa'] ?? ''));
        if (mb_strlen($empresa) < 3) {
            $errores['empresa'] = 'Indica el nombre de la empresa.';
        }
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            $errores['nombre'] = 'Indica el nombre del contacto.';
        }
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errores['email'] = 'Correo inválido.';
        }
        if ($errores !== []) {
            http_response_code(422);
            $this->view('proveedor/perfil', [
                'titulo'  => 'Perfil de la empresa',
                'cuenta'  => $cuenta,
                'old'     => $_POST,
                'errores' => $errores,
                'meta'    => [
                    'titulo'      => 'Perfil de empresa · Arcillas MX',
                    'descripcion' => 'Completa los datos públicos de tu mina.',
                    'canonical'   => canonical('/proveedor/perfil'),
                    'noindex'     => true,
                ],
            ], 'layouts/proveedor');
            return;
        }

        ProveedorCuenta::actualizarEmpresa((int) $cuenta['supplier_id'], [
            'nombre'           => $empresa,
            'tipo'             => (string) ($_POST['tipo'] ?? 'mina'),
            'descripcion'      => trim((string) ($_POST['descripcion'] ?? '')),
            'estado'           => trim((string) ($_POST['estado'] ?? '')),
            'ciudad'           => trim((string) ($_POST['ciudad'] ?? '')),
            'capacidad'        => trim((string) ($_POST['capacidad'] ?? '')),
            'sitio_web'        => trim((string) ($_POST['sitio_web'] ?? '')),
            'telefono_publico' => trim((string) ($_POST['telefono'] ?? '')),
            'email_publico'    => $email,
        ]);

        $actualizarCuenta = [
            'nombre'   => $nombre,
            'cargo'    => trim((string) ($_POST['cargo'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'whatsapp' => trim((string) ($_POST['whatsapp'] ?? '')),
        ];
        $nueva = (string) ($_POST['password_nueva'] ?? '');
        if ($nueva !== '') {
            if (!password_verify((string) ($_POST['password_actual'] ?? ''), (string) $cuenta['password_hash'])) {
                $errores['password_actual'] = 'La contraseña actual no coincide.';
            } elseif (strlen($nueva) < 8) {
                $errores['password_nueva'] = 'La nueva contraseña debe tener al menos 8 caracteres.';
            } elseif ($nueva !== (string) ($_POST['password_confirmacion'] ?? '')) {
                $errores['password_confirmacion'] = 'Las contraseñas no coinciden.';
            } else {
                $actualizarCuenta['password_hash'] = password_hash($nueva, PASSWORD_DEFAULT);
            }
        }
        if ($errores !== []) {
            http_response_code(422);
            $this->view('proveedor/perfil', [
                'titulo'  => 'Perfil de la empresa',
                'cuenta'  => $cuenta,
                'old'     => $_POST,
                'errores' => $errores,
                'meta'    => [
                    'titulo'      => 'Perfil de empresa · Arcillas MX',
                    'descripcion' => 'Completa los datos públicos de tu mina.',
                    'canonical'   => canonical('/proveedor/perfil'),
                    'noindex'     => true,
                ],
            ], 'layouts/proveedor');
            return;
        }
        ProveedorCuenta::actualizar((int) $cuenta['id'], $actualizarCuenta);
        Session::flash('ok', 'Perfil actualizado.');
        $this->redirigir('/proveedor/perfil');
    }

    /**
     * Plantilla en blanco con valores por defecto para el formulario.
     *
     * @param array<string,mixed> $resumen
     * @return array<string,mixed>
     */
    private function plantillaAnuncio(array $resumen): array
    {
        $cuenta = SupplierAuth::cuenta() ?? [];
        return [
            'id'               => 0,
            'tipo'             => 'oferta',
            'titulo'           => '',
            'slug'             => '',
            'resumen'          => '',
            'descripcion'      => '',
            'categoria_id'     => 0,
            'material_texto'   => '',
            'cantidad'         => '',
            'unidad'           => 'tonelada',
            'precio'           => '',
            'moneda'           => 'MXN',
            'incoterm'         => '',
            'disponibilidad'   => 'inmediata',
            'estado_ubicacion' => (string) ($cuenta['empresa_estado'] ?? ''),
            'ciudad'           => (string) ($cuenta['empresa_ciudad'] ?? ''),
            'imagen'           => '',
            'mostrar_whatsapp' => 0,
            'estado'           => 'borrador',
            'plan_id'          => (int) ($resumen['plan']['id'] ?? 0),
        ];
    }
}
