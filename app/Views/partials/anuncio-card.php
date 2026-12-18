<?php
/**
 * Tarjeta de anuncio.
 * @var array<string,mixed> $anuncio
 */
$urlAnuncio = url('/anuncios/' . $anuncio['slug']);
$cantidad = trim((string) ($anuncio['cantidad'] ?? ''));
$unidad = trim((string) ($anuncio['unidad'] ?? ''));
$precio = $anuncio['precio'] ?? null;
$zonaAnuncio = zona_de_anuncio($anuncio);
?>
<article class="tarjeta anuncio-card">
  <a class="anuncio-card__media" href="<?= e($urlAnuncio) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(anuncio_imagen($anuncio)) ?>" alt="" loading="lazy" width="640" height="400">
    <?php if (anuncio_imagen_es_ilustrativa($anuncio)): ?><span class="anuncio-card__ilustrativa">Imagen ilustrativa</span><?php endif; ?>
    <span class="anuncio-card__etiquetas">
      <?= badge_anuncio_tipo((string) $anuncio['tipo']) ?>
      <?php if (!empty($anuncio['destacado'])): ?><span class="badge badge--destacado"><?= icon('star') ?> Destacado</span><?php endif; ?>
    </span>
  </a>
  <div class="anuncio-card__cuerpo">
    <span class="anuncio-card__categoria"><?= e($anuncio['categoria_nombre'] ?? 'Minerales') ?> · <?= e(ucfirst((string) $anuncio['proveedor_tipo'])) ?></span>
    <h3 class="anuncio-card__titulo"><a href="<?= e($urlAnuncio) ?>"><?= e($anuncio['titulo']) ?></a></h3>
    <p class="anuncio-card__resumen"><?= e(truncate((string) $anuncio['resumen'], 120)) ?></p>
    <div class="chips-propiedades">
      <a class="chip chip--zona" href="<?= url('/zonas/' . $zonaAnuncio['slug']) ?>"><span class="chip__punto" style="background:<?= e($zonaAnuncio['color']) ?>"></span><?= e($zonaAnuncio['nombre']) ?></a>
      <?php if (!empty($anuncio['estado_ubicacion'])): ?><span class="chip"><?= icon('pin') ?> <?= e($anuncio['estado_ubicacion']) ?></span><?php endif; ?>
      <?php if ($cantidad !== ''): ?><span class="chip"><b>Disponible</b> <?= e($cantidad) ?><?= $unidad !== '' ? ' ' . e($unidad) : '' ?></span><?php endif; ?>
      <span class="chip"><?= e(anuncio_disponibilidad_label((string) $anuncio['disponibilidad'])) ?></span>
    </div>
  </div>
  <div class="anuncio-card__pie">
    <span class="anuncio-precio">
      <?= $precio !== null && $precio !== '' ? e(money($precio, (string) $anuncio['moneda'])) : 'Precio a convenir' ?>
      <?php if ($precio !== null && $precio !== '' && $unidad !== ''): ?><span>/<?= e($unidad) ?></span><?php endif; ?>
    </span>
    <span class="anuncio-card__proveedor"><?= e($anuncio['proveedor_nombre']) ?></span>
  </div>
</article>
