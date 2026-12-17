<?php
/** Admin · planes de anuncios. */
$usoPorId = [];
foreach ($uso as $u) {
    $usoPorId[(int) $u['id']] = (int) $u['suscripciones'];
}
?>
<div class="admin-panel">
  <div class="fila fila--separada" style="margin-bottom:.8rem">
    <h2 style="margin:0"><?= count($planes) ?> planes</h2>
    <a class="boton boton--primario boton--sm" href="<?= url('/admin/planes/nuevo') ?>"><?= icon('plus') ?> Nuevo plan</a>
  </div>
  <table class="tabla-admin">
    <thead><tr><th>Plan</th><th>Precio</th><th>Duración</th><th>Anuncios</th><th>Destacados</th><th>WhatsApp</th><th>Suscripciones</th><th>Activo</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($planes as $p): ?>
      <tr>
        <td><strong><?= e($p['nombre']) ?></strong><br><small class="texto-muted"><?= e($p['slug']) ?><?= !empty($p['es_demo']) ? ' · demo' : '' ?></small></td>
        <td><?= e(plan_precio_label($p)) ?></td>
        <td><?= (int) $p['duracion_dias'] ?> días</td>
        <td><?= (int) $p['max_anuncios'] ?></td>
        <td><?= (int) $p['max_destacados'] ?></td>
        <td><?= (int) $p['mostrar_whatsapp'] === 1 ? 'Sí' : 'No' ?></td>
        <td><?= (int) ($usoPorId[(int) $p['id']] ?? 0) ?></td>
        <td><?= (int) $p['activo'] === 1 ? '<span class="badge badge--ok">Activo</span>' : '<span class="badge badge--ghost">Inactivo</span>' ?></td>
        <td>
          <div class="admin-acciones">
            <a class="icono-accion" href="<?= url('/admin/planes/' . (int) $p['id'] . '/editar') ?>" title="Editar"><?= icon('edit') ?></a>
            <form method="post" action="<?= url('/admin/planes/' . (int) $p['id'] . '/estado') ?>" style="margin:0">
              <?= csrf_field() ?>
              <button class="icono-accion" type="submit" title="<?= (int) $p['activo'] === 1 ? 'Desactivar' : 'Activar' ?>"><?= icon((int) $p['activo'] === 1 ? 'x' : 'check') ?></button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="texto-pequeno texto-muted" style="margin-top:.8rem">Los planes gratuitos se activan al instante; los de pago quedan como <strong>pendiente de pago</strong> hasta que se confirme la suscripción en <a href="<?= url('/admin/planes/suscripciones') ?>">Suscripciones</a>.</p>
</div>
