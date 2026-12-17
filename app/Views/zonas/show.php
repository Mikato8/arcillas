<?php
/** Anuncios de una zona geográfica. */
$imagenZona = zona_imagen($zona);
$pagina = $resultado['pagina'];
$paginas = $resultado['paginas'];
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta">
    <a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span>
    <a href="<?= url('/anuncios') ?>">Anuncios</a><span class="sep">/</span>
    <a href="<?= url('/zonas') ?>">Zonas</a><span class="sep">/</span><span><?= e($zona['nombre']) ?></span>
  </nav>
</div>

<section class="zona-hero" style="background-image:linear-gradient(180deg, rgba(34,30,24,.78), rgba(34,30,24,.56)), url('<?= e($imagenZona) ?>')">
  <div class="contenedor zona-hero__interior">
    <span class="eyebrow eyebrow--claro">Zona geográfica</span>
    <h1><?= e($zona['nombre']) ?></h1>
    <p class="zona-hero__bajada"><?= e($zona['descripcion']) ?></p>
    <div class="fila" style="gap:.4rem;margin-top:.8rem">
      <?php foreach ($zona['estados'] as $estado): ?>
        <a class="zona-etiqueta" href="<?= url('/anuncios?ubicacion=' . urlencode($estado)) ?>"><?= icon('pin') ?> <?= e($estado) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="fila" style="margin-top:1.2rem">
      <a class="boton boton--claro" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar en <?= e($zona['nombre']) ?></a>
      <span class="texto-pequeno" style="color:#e6ddcd"><?= num($resultado['total']) ?> anuncio<?= (int) $resultado['total'] === 1 ? '' : 's' ?> publicado<?= (int) $resultado['total'] === 1 ? '' : 's' ?> en esta zona</span>
    </div>
  </div>
</section>

<section class="seccion seccion--ajustada">
  <div class="contenedor">
    <?php if ($resultado['items'] === []): ?>
      <div class="tarjeta" style="padding:2.4rem;text-align:center">
        <h2 style="margin-top:0">Aún no hay anuncios en <?= e($zona['nombre']) ?></h2>
        <p class="texto-muted">Sé la primera mina o proveedor de la zona en publicar. Es gratis y tarda unos minutos.</p>
        <div class="fila" style="justify-content:center">
          <a class="boton boton--primario" href="<?= url('/publicar') ?>">Publicar mi anuncio</a>
          <a class="boton boton--contorno" href="<?= url('/anuncios') ?>">Ver otras zonas</a>
        </div>
      </div>
    <?php else: ?>
      <div class="resultados-cabecera">
        <p><strong><?= num($resultado['total']) ?></strong> anuncio<?= (int) $resultado['total'] === 1 ? '' : 's' ?> en <?= e($zona['nombre']) ?></p>
        <form method="get" action="<?= url('/zonas/' . $zona['slug']) ?>" class="orden-select">
          <label for="orden-zona">Ordenar por</label>
          <select id="orden-zona" name="orden" onchange="this.form.submit()">
            <option value="relevancia" <?= ($filtros['orden'] ?? '') === 'relevancia' ? 'selected' : '' ?>>Relevancia</option>
            <option value="recientes" <?= ($filtros['orden'] ?? '') === 'recientes' ? 'selected' : '' ?>>Más recientes</option>
            <option value="precio" <?= ($filtros['orden'] ?? '') === 'precio' ? 'selected' : '' ?>>Menor precio</option>
            <option value="vistos" <?= ($filtros['orden'] ?? '') === 'vistos' ? 'selected' : '' ?>>Más vistos</option>
          </select>
        </form>
      </div>
      <div class="grid grid--3">
        <?php foreach ($resultado['items'] as $anuncio): ?>
          <?php require APP_BASE . '/app/Views/partials/anuncio-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php require APP_BASE . '/app/Views/partials/paginacion.php'; ?>
    <?php endif; ?>

    <div class="anuncio-cta" style="margin-top:2rem">
      <div>
        <span class="eyebrow">¿Vendes minerales en <?= e($zona['nombre']) ?>?</span>
        <h2 style="margin:.3rem 0 .4rem">Tu oferta puede aparecer aquí</h2>
        <p class="texto-muted" style="margin:0">Publicar es gratis, sin comisión por contacto. Revisamos tu anuncio y lo publicamos en menos de 24 h hábiles.</p>
      </div>
      <a class="boton boton--primario" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar gratis</a>
    </div>

    <?php if ($otras !== []): ?>
      <div class="encabezado-seccion" style="margin:2.2rem 0 1rem">
        <div class="encabezado-seccion__texto">
          <span class="eyebrow">Sigue explorando</span>
          <h2 style="font-size:1.35rem">Otras zonas</h2>
        </div>
        <a class="enlace-flecha texto-pequeno" href="<?= url('/zonas') ?>">Ver todas <?= icon('arrow-right') ?></a>
      </div>
      <div class="grid grid--3 zonas-mini">
        <?php foreach ($otras as $otra): ?>
          <a class="tarjeta zona-mini" href="<?= url('/zonas/' . $otra['slug']) ?>">
            <img src="<?= e(zona_imagen($otra)) ?>" alt="" loading="lazy" width="320" height="180">
            <div>
              <strong><?= e($otra['nombre']) ?></strong>
              <span class="texto-pequeno texto-muted"><?= (int) ($otra['total'] ?? 0) ?> anuncios</span>
            </div>
            <?= icon('arrow-right') ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
