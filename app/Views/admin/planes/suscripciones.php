<?php
/** Admin · suscripciones y confirmación de pagos. */
$estados = ['' => 'Todos', 'pendiente_pago' => 'Pendientes de pago', 'solicitada' => 'Solicitadas', 'activa' => 'Activas', 'vencida' => 'Vencidas', 'cancelada' => 'Canceladas'];
?>
<div class="admin-panel">
  <div class="fila fila--separada" style="margin-bottom:.8rem">
    <h2 style="margin:0"><?= (int) $resultado['total'] ?> suscripciones</h2>
    <a class="boton boton--contorno boton--sm" href="<?= url('/admin/planes') ?>"><?= icon('tag') ?> Ver planes</a>
  </div>

  <form class="fila" method="get" action="<?= url('/admin/planes/suscripciones') ?>" style="margin-bottom:1rem;gap:.5rem">
    <input type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Proveedor, correo o referencia" style="padding:.5rem .7rem;border:1px solid var(--linea-fuerte);border-radius:8px">
    <select name="estado" style="padding:.5rem .7rem;border:1px solid var(--linea-fuerte);border-radius:8px">
      <?php foreach ($estados as $k => $v): ?><option value="<?= $k ?>" <?= $filtros['estado'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
    <button class="boton boton--primario boton--sm" type="submit"><?= icon('filter') ?> Filtrar</button>
  </form>

  <?php if ($resultado['items'] === []): ?>
    <p class="texto-muted">No hay suscripciones con estos filtros.</p>
  <?php else: ?>
    <table class="tabla-admin">
      <thead><tr><th>#</th><th>Proveedor</th><th>Plan</th><th>Precio</th><th>Estado</th><th>Vigencia</th><th>Pago</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($resultado['items'] as $s): ?>
        <tr>
          <td><?= (int) $s['id'] ?></td>
          <td><strong><?= e($s['proveedor_nombre']) ?></strong><br><small class="texto-muted"><?= e($s['contacto_email'] ?: 'Sin cuenta') ?></small></td>
          <td><?= e($s['plan_nombre']) ?><br><small class="texto-muted"><?= (int) $s['max_anuncios'] ?> anuncios</small></td>
          <td><?= e(money((float) $s['precio'], (string) $s['moneda'])) ?></td>
          <td><?= in_array($s['estado'], ['activa'], true) ? '<span class="badge badge--ok">Activa</span>' : ($s['estado'] === 'pendiente_pago' ? '<span class="badge badge--warn">Pendiente de pago</span>' : '<span class="badge badge--ghost">' . e(ucfirst((string) $s['estado'])) . '</span>') ?></td>
          <td><small><?= $s['inicia_en'] ? e(fmt_date((string) $s['inicia_en'], 'd/m/Y')) : '—' ?> → <?= $s['vence_en'] ? e(fmt_date((string) $s['vence_en'], 'd/m/Y')) : '—' ?></small></td>
          <td><small><?= e((string) ($s['referencia_pago'] ?: '—')) ?></small></td>
          <td>
            <div class="admin-acciones" style="flex-wrap:wrap">
              <?php if (in_array($s['estado'], ['pendiente_pago', 'solicitada'], true)): ?>
                <form method="post" action="<?= url('/admin/planes/suscripciones/' . (int) $s['id'] . '/pagar') ?>" style="margin:0;display:flex;gap:.3rem">
                  <?= csrf_field() ?>
                  <input name="referencia_pago" placeholder="Referencia" style="padding:.4rem .5rem;border:1px solid var(--linea-fuerte);border-radius:6px;font-size:.8rem;max-width:120px">
                  <button class="boton boton--primario boton--sm" type="submit"><?= icon('check') ?> Confirmar pago</button>
                </form>
                <form method="post" action="<?= url('/admin/planes/suscripciones/' . (int) $s['id'] . '/cancelar') ?>" style="margin:0" onsubmit="return confirm('¿Cancelar esta solicitud?')">
                  <?= csrf_field() ?><button class="boton boton--contorno boton--sm" type="submit"><?= icon('x') ?> Cancelar</button>
                </form>
              <?php elseif ($s['estado'] === 'activa'): ?>
                <span class="texto-muted texto-pequeno">Vigente hasta <?= e(fmt_date((string) $s['vence_en'], 'd/m/Y')) ?></span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $pagina = $resultado['pagina'];
    $paginas = $resultado['paginas'];
    require APP_BASE . '/app/Views/partials/paginacion.php';
    ?>
  <?php endif; ?>
</div>
