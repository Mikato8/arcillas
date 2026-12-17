<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Session;
use App\Models\Plan;
use App\Models\Suscripcion;

/**
 * Planes de publicación y confirmación de pagos fuera de línea.
 */
final class PlanesController extends AdminController
{
    public function planes(): void
    {
        $this->admin('admin/planes/index', [
            'titulo' => 'Planes de anuncios',
            'planes' => Plan::todos(false),
            'uso'    => Plan::enUso(),
        ]);
    }

    /** @param array<string,string> $params */
    public function planForm(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $plan = $id > 0 ? Plan::porId($id) : null;
        $this->admin('admin/planes/form', [
            'titulo' => $id > 0 ? 'Editar plan' : 'Nuevo plan',
            'plan'   => $plan ?? [
                'id' => 0, 'slug' => '', 'nombre' => '', 'descripcion' => '', 'precio' => 0, 'moneda' => 'MXN',
                'duracion_dias' => 30, 'max_anuncios' => 1, 'max_destacados' => 0, 'prioridad' => 0,
                'mostrar_whatsapp' => 0, 'incluye' => '', 'orden' => 0, 'activo' => 1, 'es_demo' => 0,
            ],
        ]);
    }

    public function planGuardar(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $datos = [
            'slug'             => trim((string) ($_POST['slug'] ?? '')),
            'nombre'           => trim((string) ($_POST['nombre'] ?? '')),
            'descripcion'      => trim((string) ($_POST['descripcion'] ?? '')),
            'precio'           => $_POST['precio'] ?? 0,
            'moneda'           => (string) ($_POST['moneda'] ?? 'MXN'),
            'duracion_dias'    => (int) ($_POST['duracion_dias'] ?? 30),
            'max_anuncios'     => (int) ($_POST['max_anuncios'] ?? 1),
            'max_destacados'   => (int) ($_POST['max_destacados'] ?? 0),
            'prioridad'        => (int) ($_POST['prioridad'] ?? 0),
            'mostrar_whatsapp' => !empty($_POST['mostrar_whatsapp']) ? 1 : 0,
            'incluye'          => trim((string) ($_POST['incluye'] ?? '')),
            'orden'            => (int) ($_POST['orden'] ?? 0),
            'activo'           => !empty($_POST['activo']) ? 1 : 0,
            'es_demo'          => !empty($_POST['es_demo']) ? 1 : 0,
        ];
        $errores = Plan::validar($datos);
        if ($errores !== []) {
            Session::flash('error', implode(' ', $errores));
            $this->redirigir($id > 0 ? '/admin/planes/' . $id . '/editar' : '/admin/planes/nuevo');
        }
        $guardado = Plan::guardar($datos, $id);
        $this->bitacora($id > 0 ? 'plan_actualizado' : 'plan_creado', 'ad_plans', (string) $guardado);
        Session::flash('ok', 'Plan guardado.');
        $this->redirigir('/admin/planes');
    }

    /** @param array<string,string> $params */
    public function planEstado(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $plan = Plan::porId($id);
        if ($plan !== null) {
            \App\Core\Database::update('ad_plans', ['activo' => (int) $plan['activo'] === 1 ? 0 : 1], ['id' => $id]);
            $this->bitacora('plan_estado', 'ad_plans', (string) $id);
            Session::flash('ok', 'Estado del plan actualizado.');
        }
        $this->redirigir('/admin/planes');
    }

    public function suscripciones(): void
    {
        $filtros = [
            'estado' => (string) ($_GET['estado'] ?? ''),
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'pagina' => (int) ($_GET['pagina'] ?? 1),
        ];
        $this->admin('admin/planes/suscripciones', [
            'titulo'    => 'Suscripciones',
            'filtros'   => $filtros,
            'resultado' => Suscripcion::listar($filtros, 30),
            'planes'    => Plan::todos(false),
        ]);
    }

    /** @param array<string,string> $params */
    public function suscripcionPagar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? $_POST['id'] ?? 0);
        $referencia = trim((string) ($_POST['referencia_pago'] ?? ''));
        $suscripcion = Suscripcion::porId($id);
        if ($suscripcion === null) {
            Session::flash('error', 'Suscripción no encontrada.');
            $this->redirigir('/admin/planes/suscripciones');
        }
        $activa = Suscripcion::confirmarPago($id, $referencia);
        if ($activa === null) {
            Session::flash('error', 'La suscripción no se puede confirmar en su estado actual.');
        } else {
            $this->bitacora('suscripcion_activada', 'ad_subscriptions', (string) $id, ['plan' => $suscripcion['plan_slug']]);
            Session::flash('ok', 'Pago confirmado. Plan ' . $suscripcion['plan_nombre'] . ' activo hasta ' . fmt_date((string) $activa['vence_en'], 'd/m/Y') . '.');
        }
        $this->redirigir('/admin/planes/suscripciones');
    }

    /** @param array<string,string> $params */
    public function suscripcionCancelar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? $_POST['id'] ?? 0);
        Suscripcion::cancelar($id);
        $this->bitacora('suscripcion_cancelada', 'ad_subscriptions', (string) $id);
        Session::flash('ok', 'Suscripción cancelada.');
        $this->redirigir('/admin/planes/suscripciones');
    }
}
