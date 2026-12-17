<?php
/** Índice de zonas geográficas del marketplace. */
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta">
    <a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span>
    <a href="<?= url('/anuncios') ?>">Anuncios</a><span class="sep">/</span><span>Zonas</span>
  </nav>
</div>

<section class="seccion seccion--ajustada" style="padding-top:1rem">
  <div class="contenedor">
    <div class="encabezado-seccion" style="margin-bottom:1.4rem">
      <div class="encabezado-seccion__texto">
        <span class="eyebrow">Cobertura geográfica</span>
        <h1 style="font-size:clamp(1.8rem,3.2vw,2.5rem);margin-bottom:.4rem">Minerales por zona geográfica</h1>
        <p>Explora las ofertas de minas, plantas y distribuidores agrupadas por región. Cada zona concentra materiales, proveedores y anuncios con su propia logística.</p>
      </div>
      <div class="fila">
        <a class="boton boton--primario" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar gratis</a>
        <a class="boton boton--contorno" href="<?= url('/anuncios') ?>">Ver todos los anuncios</a>
      </div>
    </div>

    <div class="aviso-info" style="margin-bottom:1.4rem">
      <?= icon('map') ?> <?= num($total) ?> anuncios publicados en <?= count($zonas) ?> zonas. La zona se asigna automáticamente a partir del estado que indica cada proveedor.
    </div>

    <div class="grid grid--3 zonas-grid">
      <?php foreach ($zonas as $zona): ?>
        <a class="tarjeta zona-card" href="<?= url('/zonas/' . $zona['slug']) ?>">
          <div class="zona-card__media">
            <img src="<?= e(zona_imagen($zona)) ?>" alt="Paisaje referencial de la zona <?= e($zona['nombre']) ?>" loading="lazy" width="640" height="400">
            <span class="zona-card__conteo"><?= num((int) $zona['total']) ?> anuncio<?= (int) $zona['total'] === 1 ? '' : 's' ?></span>
          </div>
          <div class="zona-card__cuerpo">
            <span class="zona-card__punto" style="background:<?= e($zona['color']) ?>"></span>
            <h2><?= e($zona['nombre']) ?></h2>
            <p><?= e($zona['resumen']) ?></p>
            <?php if (!empty($zona['materiales'])): ?>
              <div class="chips-propiedades">
                <?php foreach (array_slice($zona['materiales'], 0, 4) as $material): ?>
                  <span class="chip"><?= e($material) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="zona-card__pie">
            <span class="texto-pequeno texto-muted"><?= e(implode(' · ', array_slice($zona['estados'], 0, 3))) ?><?= count($zona['estados']) > 3 ? '…' : '' ?></span>
            <span class="enlace-flecha texto-pequeno">Explorar <?= icon('arrow-right') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="anuncio-cta" style="margin-top:2rem">
      <div>
        <span class="eyebrow">Proveedores y minas</span>
        <h2 style="margin:.3rem 0 .4rem">Publica tu oferta en la zona donde vendes</h2>
        <p class="texto-muted" style="margin:0">Crea tu cuenta gratis y publica en 3 pasos. Tu anuncio aparece en la zona que corresponde a tu estado y en el buscador del directorio.</p>
      </div>
      <a class="boton boton--primario" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Anunciar gratis</a>
    </div>
  </div>
</section>
