<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Session;
use App\Models\Anuncio;
use App\Models\Plan;
use App\Models\Suscripcion;

/**
 * Moderación administrativa de anuncios del marketplace.
 */
final class AnuncioController extends AdminController
{
    public function index(): void
    {
        $filtros = [
            'estado' => (string) ($_GET['estado'] ?? ''),
            'tipo'   => (string) ($_GET['tipo'] ?? ''),
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'pagina' => (int) ($_GET['pagina'] ?? 1),
        ];
        $resultado = Anuncio::listarAdmin($filtros, 30);

        $this->admin('admin/anuncios/index', [
            'titulo'    => 'Anuncios',
            'filtros'   => $filtros,
            'resultado' => $resultado,
            'stats'     => Anuncio::estadisticas(),
        ]);
    }

    public function estado(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        $anuncio = Anuncio::porId($id);
        if ($anuncio === null) {
            Session::flash('error', 'Anuncio no encontrado.');
            $this->redirigir('/admin/anuncios');
        }

        $plan = null;
        if ($estado === 'publicado') {
            $actual = Plan::paraProveedor((int) $anuncio['supplier_id']);
            $plan = $actual['plan'];
            if (empty($plan['duracion_dias']) && !empty($anuncio['plan_id'])) {
                $plan = Plan::porId((int) $anuncio['plan_id']);
            }
        }

        if (!Anuncio::cambiarEstado($id, $estado, $motivo !== '' ? $motivo : null, $plan)) {
            Session::flash('error', 'No se pudo cambiar el estado del anuncio.');
            $this->redirigir('/admin/anuncios');
        }

        $this->bitacora('anuncio_' . $estado, 'advertisements', (string) $id, ['motivo' => $motivo]);
        $mensajes = [
            'publicado' => 'Anuncio publicado.',
            'rechazado' => 'Anuncio rechazado; el proveedor verá el motivo.',
            'pausado'   => 'Anuncio pausado.',
            'borrador'  => 'Anuncio devuelto a borrador.',
            'vencido'   => 'Anuncio marcado como vencido.',
        ];
        Session::flash('ok', $mensajes[$estado] ?? 'Estado actualizado.');
        $this->redirigir('/admin/anuncios' . $this->volverQuery());
    }

    public function destacar(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $anuncio = Anuncio::porId($id);
        if ($anuncio === null) {
            Session::flash('error', 'Anuncio no encontrado.');
            $this->redirigir('/admin/anuncios');
        }
        Anuncio::destacar($id, (int) $anuncio['destacado'] !== 1);
        $this->bitacora('anuncio_destacado', 'advertisements', (string) $id);
        Session::flash('ok', (int) $anuncio['destacado'] === 1 ? 'Anuncio ya no está destacado.' : 'Anuncio destacado.');
        $this->redirigir('/admin/anuncios' . $this->volverQuery());
    }

    private function volverQuery(): string
    {
        $permitidos = ['estado', 'tipo', 'q', 'pagina'];
        $params = array_filter(
            array_intersect_key($_POST, array_flip($permitidos)),
            static fn ($v) => $v !== null && $v !== ''
        );
        return $params !== [] ? '?' . http_build_query($params) : '';
    }
}
