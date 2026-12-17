<?php
/** Panel del proveedor. */
$plan = $resumen['plan'];
$publicados = 0;
$pendientes = 0;
foreach ($anuncios as $a) {
    if ($a['estado'] === 'publicado') {
        $publicados++;
    } elseif ($a['estado'] === 'pendiente') {
        $pendientes++;
    }
}
$suscripcion = $resumen['suscripcion'];
?>
<div class="portal-encabezado">
  <div>
    <span class="eyebrow">Portal de proveedores</span>
    <h1><?= e($cuenta['empresa']) ?></h1>
    <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0"><?= e(ucfirst((string) $cuenta['empresa_tipo'])) ?><?= !empty($cuenta['empresa_estado']) ? ' · ' . e($cuenta['empresa_estado']) : '' ?> · <?= e($cuenta['email']) ?></p>
  </div>
  <div class="fila">
    <a class="boton boton--contorno" href="<?= url('/proveedor/perfil') ?>"><?= icon('settings') ?> Editar perfil</a>
    <a class="boton boton--primario" href="<?= url('/proveedor/anuncios/nuevo') ?>"><?= icon('plus') ?> Nuevo anuncio</a>
  </div>
</div>

<div class="portal-grid">
  <div class="tarjeta portal-plan">
    <div class="fila fila--separada">
      <div>
        <span class="texto-mono texto-muted">PLAN ACTUAL</span>
        <h2 style="margin:.2rem 0 0"><?= e($plan['nombre']) ?></h2>
      </div>
      <span class="badge <?= $resumen['origen'] === 'suscripcion' ? 'badge--ok' : 'badge--ghost' ?>"><?= $resumen['origen'] === 'suscripcion' ? 'Activo' : 'Gratuito' ?></span>
    </div>
    <p class="texto-pequeno texto-muted" style="margin:.4rem 0 1rem">
      <?= (int) $resumen['anuncios_usados'] ?> de <?= (int) $plan['max_anuncios'] ?> anuncios usados ·
      <?= (int) $resumen['destacados_usados'] ?> de <?= (int) $plan['max_destacados'] ?> destacados
    </p>
    <div class="barra-progreso"><span style="width:<?= (int) $plan['max_anuncios'] > 0 ? min(100, (int) round($resumen['anuncios_usados'] / (int) $plan['max_anuncios'] * 100)) : 0 ?>%"></span></div>
    <?php if ($suscripcion !== null): ?>
      <p class="texto-pequeno" style="margin:.6rem 0 0">Vigente hasta <strong><?= e(fmt_date((string) $suscripcion['vence_en'], 'd/m/Y')) ?></strong><?= $suscripcion['referencia_pago'] ? ' · Ref. ' . e((string) $suscripcion['referencia_pago']) : '' ?></p>
    <?php else: ?>
      <?php if (marketplace_gratis()): ?>
        <p class="texto-pequeno" style="margin:.6rem 0 0">Estás en el plan gratuito de lanzamiento: publicar es gratis. <a href="<?= url('/proveedor/planes') ?>">Ver qué incluye</a>.</p>
      <?php else: ?>
        <p class="texto-pequeno" style="margin:.6rem 0 0">Estás en el plan gratuito. <a href="<?= url('/proveedor/planes') ?>">Compara los planes</a> para publicar más y destacar.</p>
      <?php endif; ?>
    <?php endif; ?>
    <?php if (($resumen['ultima_solicitud']['estado'] ?? '') === 'pendiente_pago'): ?>
      <div class="aviso-info" style="margin-top:.8rem"><?= icon('clock') ?> Tu solicitud del plan <strong><?= e($resumen['ultima_solicitud']['plan_nombre']) ?></strong> está pendiente de pago. <a href="<?= url('/proveedor/planes#pago') ?>">Ver instrucciones</a>.</div>
    <?php endif; ?>
  </div>

  <div class="portal-stats">
    <div class="tarjeta"><span class="texto-mono texto-muted">PUBLICADOS</span><strong class="portal-stat"><?= $publicados ?></strong></div>
    <div class="tarjeta"><span class="texto-mono texto-muted">EN REVISIÓN</span><strong class="portal-stat"><?= $pendientes ?></strong></div>
    <div class="tarjeta"><span class="texto-mono texto-muted">CONTACTOS</span><strong class="portal-stat"><?= count($leads) ?></strong></div>
  </div>
</div>

<section class="portal-seccion">
  <div class="fila fila--separada" style="margin-bottom:.8rem">
    <h2 style="margin:0;font-size:1.2rem">Mis anuncios</h2>
    <a class="enlace-flecha texto-pequeno" href="<?= url('/proveedor/anuncios') ?>">Ver todos <?= icon('arrow-right') ?></a>
  </div>
  <?php if ($anuncios === []): ?>
    <div class="tarjeta portal-onboarding">
      <div>
        <span class="eyebrow">Publica en 3 pasos</span>
        <h3 style="margin:.4rem 0 .3rem">Tu primer anuncio, listo en minutos</h3>
        <p class="texto-muted texto-pequeno" style="margin:0 0 .8rem">Tu plan gratuito ya está activo. No necesitas tarjeta ni datos de pago.</p>
        <ol class="lista-pasos">
          <li><span>1</span><div><strong>Tu material</strong><small>Título, categoría y cantidad.</small></div></li>
          <li><span>2</span><div><strong>Ubicación y precio</strong><small>Estado (define tu zona), ciudad y precio opcional.</small></div></li>
          <li><span>3</span><div><strong>Describe y publica</strong><small>Revisión editorial y listo.</small></div></li>
        </ol>
        <a class="boton boton--primario" href="<?= url('/proveedor/anuncios/nuevo?bienvenida=1') ?>"><?= icon('megaphone') ?> Publicar mi primer anuncio</a>
      </div>
      <div class="portal-onboarding__preview">
        <span class="texto-mono texto-muted">VISTA PREVIA</span>
        <div class="tarjeta" style="padding:.9rem">
          <img src="<?= e(zona_imagen(zona_por_estado($cuenta['empresa_estado'] ?? ''))) ?>" alt="" style="width:100%;border-radius:8px;aspect-ratio:16/9;object-fit:cover">
          <strong style="display:block;margin-top:.6rem">Tu oferta de minerales</strong>
          <span class="texto-pequeno texto-muted"><?= e($cuenta['empresa_estado'] ?: 'Tu zona') ?> · Disponible</span>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="tarjeta" style="padding:0;overflow:auto">
      <table class="tabla-admin">
        <thead><tr><th>Anuncio</th><th>Estado</th><th>Vistas</th><th>Contactos</th><th></th></tr></thead>
        <tbody>
        <?php foreach (array_slice($anuncios, 0, 6) as $a): ?>
          <tr>
            <td><strong><?= e($a['titulo']) ?></strong><br><small class="texto-muted"><?= e($a['categoria_nombre'] ?? '') ?></small></td>
            <td><?= badge_anuncio_estado((string) $a['estado']) ?></td>
            <td><?= num((int) $a['vistas']) ?></td>
            <td><?= num((int) $a['leads']) ?></td>
            <td><a class="icono-accion" href="<?= url('/proveedor/anuncios/' . (int) $a['id'] . '/editar') ?>" title="Editar"><?= icon('edit') ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="portal-seccion">
  <h2 style="font-size:1.2rem;margin-bottom:.8rem">Contactos recientes</h2>
  <?php if ($leads === []): ?>
    <div class="tarjeta" style="padding:1.4rem"><p class="texto-muted sin-margen">Cuando un comprador contacte uno de tus anuncios, verás aquí sus datos.</p></div>
  <?php else: ?>
    <div class="portal-leads">
      <?php foreach ($leads as $lead): ?>
        <article class="tarjeta portal-lead">
          <div class="fila fila--separada">
            <strong><?= e($lead['nombre']) ?><?= !empty($lead['empresa']) ? ' · ' . e($lead['empresa']) : '' ?></strong>
            <span class="badge badge--info"><?= e(fmt_date((string) $lead['creado_en'], 'd/m/Y')) ?></span>
          </div>
          <p class="texto-pequeno texto-muted" style="margin:.3rem 0"><?= e($lead['email']) ?><?= !empty($lead['telefono']) ? ' · ' . e($lead['telefono']) : '' ?></p>
          <p class="texto-pequeno" style="margin:.3rem 0 0"><?= e(truncate((string) $lead['mensaje'], 180)) ?></p>
          <p class="texto-pequeno texto-muted" style="margin:.3rem 0 0">Anuncio: <a href="<?= url('/anuncios/' . $lead['anuncio_slug']) ?>"><?= e($lead['anuncio_titulo']) ?></a></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
