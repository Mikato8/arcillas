<?php
/** Admin · moderación de anuncios. */
$estados = ['' => 'Todos', 'pendiente' => 'En revisión', 'publicado' => 'Publicados', 'pausado' => 'Pausados', 'rechazado' => 'Rechazados', 'borrador' => 'Borradores', 'vencido' => 'Vencidos'];
?>
<div class="admin-panel">
  <div class="admin-stats">
    <div><span>Total</span><strong><?= num($stats['total']) ?></strong></div>
    <div><span>Publicados</span><strong><?= num($stats['publicados']) ?></strong></div>
    <div><span>En revisión</span><strong><?= num($stats['pendientes']) ?></strong></div>
    <div><span>Destacados</span><strong><?= num($stats['destacados']) ?></strong></div>
    <div><span>Contactos</span><strong><?= num($stats['leads']) ?></strong></div>
    <div><span>Planes por cobrar</span><strong><?= num($stats['suscripciones_pendientes']) ?></strong></div>
  </div>

  <form class="fila" method="get" action="<?= url('/admin/anuncios') ?>" style="margin:1rem 0;gap:.5rem">
    <input type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Buscar anuncio o proveedor" style="padding:.5rem .7rem;border:1px solid var(--linea-fuerte);border-radius:8px">
    <select name="estado" style="padding:.5rem .7rem;border:1px solid var(--linea-fuerte);border-radius:8px">
      <?php foreach ($estados as $k => $v): ?><option value="<?= $k ?>" <?= $filtros['estado'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
    <select name="tipo" style="padding:.5rem .7rem;border:1px solid var(--linea-fuerte);border-radius:8px">
      <option value="">Todos los tipos</option>
      <option value="oferta" <?= $filtros['tipo'] === 'oferta' ? 'selected' : '' ?>>Ofertas</option>
      <option value="requerimiento" <?= $filtros['tipo'] === 'requerimiento' ? 'selected' : '' ?>>Requerimientos</option>
    </select>
    <button class="boton boton--primario boton--sm" type="submit"><?= icon('filter') ?> Filtrar</button>
    <span class="texto-muted texto-pequeno" style="margin-left:auto"><?= (int) $resultado['total'] ?> resultados</span>
  </form>

  <?php if ($resultado['items'] === []): ?>
    <p class="texto-muted">No hay anuncios con estos filtros.</p>
  <?php else: ?>
    <table class="tabla-admin">
      <thead><tr><th>Anuncio</th><th>Proveedor</th><th>Tipo</th><th>Estado</th><th>Vistas</th><th>Contactos</th><th>Creado</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($resultado['items'] as $a): ?>
        <tr>
          <td style="max-width:300px">
            <strong><?= e($a['titulo']) ?></strong>
            <?php if (!empty($a['destacado'])): ?> <span class="badge badge--destacado"><?= icon('star') ?></span><?php endif; ?>
            <br><small class="texto-muted"><?= e($a['categoria_nombre'] ?? 'Sin categoría') ?> · <?= e($a['slug']) ?></small>
            <?php if (!empty($a['motivo_rechazo'])): ?><br><small class="texto-error">Rechazo: <?= e($a['motivo_rechazo']) ?></small><?php endif; ?>
          </td>
          <td><a href="<?= url('/admin/proveedores/' . (int) $a['supplier_id'] . '/editar') ?>"><?= e($a['proveedor_nombre']) ?></a><br><small class="texto-muted"><?= e($a['proveedor_tipo']) ?> · <?= e($a['proveedor_estado'] ?: 'México') ?></small></td>
          <td><?= badge_anuncio_tipo((string) $a['tipo']) ?></td>
          <td><?= badge_anuncio_estado((string) $a['estado']) ?></td>
          <td><?= num((int) $a['vistas']) ?></td>
          <td><?= num((int) $a['clics_contacto']) ?></td>
          <td><small><?= e(fmt_date((string) $a['creado_en'], 'd/m/Y')) ?></small></td>
          <td>
            <div class="admin-acciones" style="flex-wrap:wrap;max-width:260px">
              <?php if ($a['estado'] === 'pendiente'): ?>
                <form method="post" action="<?= url('/admin/anuncios/estado') ?>" style="margin:0">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="estado" value="publicado">
                  <button class="boton boton--primario boton--sm" type="submit"><?= icon('check') ?> Publicar</button>
                </form>
                <form method="post" action="<?= url('/admin/anuncios/estado') ?>" style="margin:0;display:flex;gap:.3rem">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="estado" value="rechazado">
                  <input name="motivo" placeholder="Motivo del rechazo" style="padding:.4rem .5rem;border:1px solid var(--linea-fuerte);border-radius:6px;font-size:.8rem;max-width:140px">
                  <button class="boton boton--peligro boton--sm" type="submit"><?= icon('x') ?> Rechazar</button>
                </form>
              <?php elseif ($a['estado'] === 'publicado'): ?>
                <a class="boton boton--contorno boton--sm" href="<?= url('/anuncios/' . $a['slug']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Ver</a>
                <form method="post" action="<?= url('/admin/anuncios/estado') ?>" style="margin:0">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="estado" value="pausado">
                  <button class="boton boton--contorno boton--sm" type="submit"><?= icon('x') ?> Pausar</button>
                </form>
                <form method="post" action="<?= url('/admin/anuncios/' . (int) $a['id'] . '/destacar') ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <button class="boton boton--contorno boton--sm" type="submit"><?= icon('star') ?><?= !empty($a['destacado']) ? ' Quitar destacado' : ' Destacar' ?></button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= url('/admin/anuncios/estado') ?>" style="margin:0">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="estado" value="publicado">
                  <button class="boton boton--contorno boton--sm" type="submit"><?= icon('check') ?> Publicar</button>
                </form>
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
