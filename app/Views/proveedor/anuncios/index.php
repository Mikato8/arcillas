<?php
/** Listado de anuncios del proveedor. */
$plan = $resumen['plan'];
?>
<div class="portal-encabezado">
  <div>
    <span class="eyebrow">Portal de proveedores</span>
    <h1>Mis anuncios</h1>
    <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0">
      <?= (int) $resumen['anuncios_usados'] ?> de <?= (int) $plan['max_anuncios'] ?> espacios del plan <?= e($plan['nombre']) ?>.
      <?php if ($resumen['anuncios_restantes'] <= 0): ?><a href="<?= url('/proveedor/planes') ?>">Ampliar plan</a>.<?php endif; ?>
    </p>
  </div>
  <a class="boton boton--primario" href="<?= url('/proveedor/anuncios/nuevo') ?>"><?= icon('plus') ?> Nuevo anuncio</a>
</div>

<?php if ($anuncios === []): ?>
  <div class="tarjeta" style="padding:2.4rem;text-align:center">
    <h2 style="margin-top:0">Publica tu primera oferta</h2>
    <p class="texto-muted">Los anuncios aparecen en el buscador de anuncios, en la portada y en la ficha del material.</p>
    <a class="boton boton--primario" href="<?= url('/proveedor/anuncios/nuevo') ?>">Crear anuncio</a>
  </div>
<?php else: ?>
  <div class="tarjeta" style="padding:0;overflow:auto">
    <table class="tabla-admin">
      <thead>
        <tr><th>Anuncio</th><th>Categoría</th><th>Estado</th><th>Visitas</th><th>Contactos</th><th>Actualizado</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($anuncios as $a): ?>
        <tr>
          <td>
            <strong><?= e($a['titulo']) ?></strong>
            <?php if (!empty($a['destacado'])): ?> <span class="badge badge--destacado"><?= icon('star') ?></span><?php endif; ?>
            <br><small class="texto-muted"><?= e($a['slug']) ?></small>
            <?php if ($a['estado'] === 'rechazado' && !empty($a['motivo_rechazo'])): ?>
              <br><small class="texto-error">Motivo: <?= e($a['motivo_rechazo']) ?></small>
            <?php endif; ?>
          </td>
          <td><?= e($a['categoria_nombre'] ?? '—') ?></td>
          <td><?= badge_anuncio_estado((string) $a['estado']) ?></td>
          <td><?= num((int) $a['vistas']) ?></td>
          <td><?= num((int) $a['leads']) ?></td>
          <td><?= e(fmt_date((string) $a['actualizado_en'], 'd/m/Y')) ?></td>
          <td>
            <div class="admin-acciones">
              <?php if ($a['estado'] === 'publicado'): ?>
                <a class="icono-accion" href="<?= url('/anuncios/' . $a['slug']) ?>" target="_blank" rel="noopener" title="Ver publicado"><?= icon('eye') ?></a>
              <?php endif; ?>
              <a class="icono-accion" href="<?= url('/proveedor/anuncios/' . (int) $a['id'] . '/editar') ?>" title="Editar"><?= icon('edit') ?></a>
              <?php if (in_array($a['estado'], ['publicado', 'pendiente'], true)): ?>
                <form method="post" action="<?= url('/proveedor/anuncios/' . (int) $a['id'] . '/retirar') ?>" style="margin:0" onsubmit="return confirm('¿Retirar el anuncio del sitio?')">
                  <?= csrf_field() ?>
                  <button class="icono-accion icono-accion--peligro" type="submit" title="Retirar"><?= icon('trash') ?></button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="aviso-info" style="margin-top:1rem">
    <?= icon('info') ?> Los anuncios nuevos y las ediciones de anuncios publicados pasan por revisión antes de mostrarse. Un anuncio publicado se guarda con vigencia de <?= (int) $plan['duracion_dias'] ?> días.
  </div>
<?php endif; ?>
