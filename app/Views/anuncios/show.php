<?php
/** Ficha pública de un anuncio. */
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
$precio = $anuncio['precio'] ?? null;
$unidad = (string) ($anuncio['unidad'] ?? '');
$enviado = !empty($_GET['enviado']);
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta">
    <a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span>
    <a href="<?= url('/anuncios') ?>">Anuncios</a><span class="sep">/</span>
    <a href="<?= url('/anuncios?categoria=' . urlencode((string) ($anuncio['categoria_slug'] ?? ''))) ?>"><?= e($anuncio['categoria_nombre'] ?? 'Minerales') ?></a><span class="sep">/</span>
    <a href="<?= url('/zonas/' . ($zona['slug'] ?? 'otras')) ?>"><?= e($zona['nombre'] ?? 'Zona') ?></a><span class="sep">/</span>
    <span><?= e($anuncio['titulo']) ?></span>
  </nav>
</div>

<section class="seccion seccion--ajustada" style="padding-top:.8rem">
  <div class="contenedor">
    <div class="anuncio-detalle-grid">
      <div>
        <article class="tarjeta anuncio-detalle">
          <div class="anuncio-detalle__cabecera">
            <div class="fila" style="gap:.4rem">
              <?= badge_anuncio_tipo((string) $anuncio['tipo']) ?>
              <?php if (!empty($anuncio['destacado'])): ?><span class="badge badge--destacado"><?= icon('star') ?> Destacado</span><?php endif; ?>
              <span class="badge badge--ok"><?= icon('check') ?> Publicado</span>
            </div>
            <h1 class="anuncio-detalle__titulo"><?= e($anuncio['titulo']) ?></h1>
            <p class="anuncio-detalle__meta">
              <?= icon('users') ?> <a href="<?= url('/proveedores/' . $anuncio['proveedor_slug']) ?>"><?= e($anuncio['proveedor_nombre']) ?></a>
              <?php if (!empty($anuncio['estado_ubicacion'])): ?> · <?= icon('pin') ?> <?= e($anuncio['estado_ubicacion']) ?><?= !empty($anuncio['ciudad']) ? ', ' . e($anuncio['ciudad']) : '' ?><?php endif; ?>
              · <a href="<?= url('/zonas/' . ($zona['slug'] ?? 'otras')) ?>">Zona <?= e($zona['nombre'] ?? '') ?></a>
              · <?= icon('eye') ?> <?= num((int) $anuncio['vistas']) ?> visitas
            </p>
          </div>

          <div class="anuncio-detalle__imagen">
            <img src="<?= e(anuncio_imagen($anuncio)) ?>" alt="<?= e($anuncio['titulo']) ?>" width="1200" height="600">
            <?php if (anuncio_imagen_es_ilustrativa($anuncio)): ?><span class="anuncio-detalle__ilustrativa">Imagen ilustrativa generada con IA</span><?php endif; ?>
          </div>

          <div class="anuncio-detalle__cuerpo">
            <h2><?= e($anuncio['resumen']) ?></h2>
            <div class="anuncio-detalle__descripcion">
              <?= nl2br(e((string) $anuncio['descripcion'])) ?>
            </div>

            <div class="dato-tecnico-grid">
              <div class="dato-tecnico"><span>Categoría</span><strong><?= e($anuncio['categoria_nombre'] ?? '—') ?></strong></div>
              <div class="dato-tecnico"><span>Material</span><strong><?= e($anuncio['material_nombre'] ?? $anuncio['material_texto'] ?? '—') ?></strong></div>
              <div class="dato-tecnico"><span>Cantidad disponible</span><strong><?= e(trim(($anuncio['cantidad'] ?? '') . ' ' . $unidad) ?: 'A convenir') ?></strong></div>
              <div class="dato-tecnico"><span>Precio</span><strong><?= $precio !== null && $precio !== '' ? e(money($precio, (string) $anuncio['moneda'])) . ($unidad !== '' ? ' / ' . e($unidad) : '') : 'A convenir' ?></strong></div>
              <div class="dato-tecnico"><span>Disponibilidad</span><strong><?= e(anuncio_disponibilidad_label((string) $anuncio['disponibilidad'])) ?></strong></div>
              <div class="dato-tecnico"><span>Incoterm</span><strong><?= e($anuncio['incoterm'] ?: 'A convenir') ?></strong></div>
            </div>

            <div class="aviso-info" style="margin-top:1.4rem">
              <?= icon('info') ?> La información del anuncio es responsabilidad del proveedor. Arcillas MX no garantiza especificaciones, existencias ni precios: solicita muestra y documentación antes de comprar.
            </div>
          </div>
        </article>

        <div class="tarjeta proveedor-resumen" style="margin-top:1.4rem">
          <span class="proveedor-mini__logo" style="width:56px;height:56px"><?= e(mb_substr((string) $anuncio['proveedor_nombre'], 0, 2)) ?></span>
          <div style="flex:1;min-width:220px">
            <div class="fila" style="gap:.4rem">
              <h3 style="margin:0;font-size:1.1rem"><?= e($anuncio['proveedor_nombre']) ?></h3>
              <?php if (!empty($anuncio['proveedor_verificado'])): ?><span class="badge badge--ok">Verificado</span><?php endif; ?>
            </div>
            <p class="texto-pequeno texto-muted" style="margin:.25rem 0 0">
              <?= e(ucfirst((string) $anuncio['proveedor_tipo'])) ?> · <?= e($anuncio['proveedor_estado'] ?: 'México') ?>
            </p>
          </div>
          <a class="boton boton--contorno boton--sm" href="<?= url('/proveedores/' . $anuncio['proveedor_slug']) ?>">Ver perfil <?= icon('arrow-right') ?></a>
        </div>

        <?php if ($relacionados !== []): ?>
          <div class="encabezado-seccion" style="margin:2rem 0 1rem">
            <div class="encabezado-seccion__texto">
              <span class="eyebrow">Más de esta categoría</span>
              <h2 style="font-size:1.4rem">Anuncios relacionados</h2>
            </div>
          </div>
          <div class="grid grid--3">
            <?php foreach ($relacionados as $anuncio): ?>
              <?php require APP_BASE . '/app/Views/partials/anuncio-card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <aside class="anuncio-lateral" id="contacto">
        <div class="tarjeta anuncio-contacto">
          <h2 style="font-size:1.15rem;margin-top:0">Contactar al proveedor</h2>
          <p class="texto-pequeno texto-muted">Envíale tus datos y una breve descripción de tu requerimiento. El proveedor recibirá el contacto por correo.</p>

          <?php if ($enviado): ?>
            <div class="aviso-exito"><?= icon('check') ?> Mensaje enviado. El proveedor recibirá tus datos de contacto.</div>
          <?php endif; ?>

          <?php if ($errores !== []): ?>
            <div class="aviso-error"><?= icon('alert') ?> Revisa los campos marcados.</div>
          <?php endif; ?>

          <form method="post" action="<?= url('/anuncios/' . $anuncio['slug'] . '/contacto') ?>" class="formulario formulario--compacto">
            <?= csrf_field() ?>
            <div class="honeypot"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
            <div class="campo<?= $err('nombre') ?>"><label for="c-nombre">Nombre *</label><input id="c-nombre" name="nombre" type="text" value="<?= $val('nombre') ?>" required><?= $msg('nombre') ?></div>
            <div class="campo"><label for="c-empresa">Empresa</label><input id="c-empresa" name="empresa" type="text" value="<?= $val('empresa') ?>"></div>
            <div class="campo<?= $err('email') ?>"><label for="c-email">Correo *</label><input id="c-email" name="email" type="email" value="<?= $val('email') ?>" required><?= $msg('email') ?></div>
            <div class="campo"><label for="c-telefono">Teléfono</label><input id="c-telefono" name="telefono" type="tel" value="<?= $val('telefono') ?>"></div>
            <div class="campo<?= $err('mensaje') ?>"><label for="c-mensaje">Mensaje *</label><textarea id="c-mensaje" name="mensaje" rows="4" placeholder="Volumen, especificaciones y destino…" required><?= $val('mensaje') ?></textarea><?= $msg('mensaje') ?></div>
            <label class="check<?= $err('consentimiento') ?>"><input type="checkbox" name="consentimiento" value="1" <?= !empty($old['consentimiento']) ? 'checked' : '' ?> required><span>Acepto el <a href="<?= url('/aviso-de-privacidad') ?>" target="_blank" rel="noopener">aviso de privacidad</a>. *</span></label>
            <?= $msg('consentimiento') ?>
            <button class="boton boton--primario boton--bloque" type="submit"><?= icon('mail') ?> Enviar mensaje</button>
          </form>

          <?php if (anuncio_whatsapp_visible($anuncio)): ?>
            <a class="boton boton--contorno boton--bloque" style="margin-top:.7rem" href="<?= e(whatsapp_url('Hola, vi tu anuncio "' . $anuncio['titulo'] . '" en Arcillas MX.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp directo</a>
          <?php endif; ?>

          <p class="texto-pequeno texto-muted" style="margin:1rem 0 0"><?= icon('shield') ?> Tus datos se comparten con el proveedor solo para atender este contacto.</p>
        </div>

        <div class="tarjeta zona-lateral">
          <div class="zona-lateral__media">
            <img src="<?= e(zona_imagen($zona ?? 'otras')) ?>" alt="Zona <?= e($zona['nombre'] ?? '') ?>" loading="lazy" width="640" height="360">
            <span class="zona-card__conteo">Zona</span>
          </div>
          <div class="zona-lateral__cuerpo">
            <strong><?= e($zona['nombre'] ?? 'Otras regiones') ?></strong>
            <p class="texto-pequeno texto-muted"><?= e(truncate((string) ($zona['resumen'] ?? ''), 110)) ?></p>
            <a class="enlace-flecha texto-pequeno" href="<?= url('/zonas/' . ($zona['slug'] ?? 'otras')) ?>">Ver anuncios de la zona <?= icon('arrow-right') ?></a>
          </div>
        </div>

        <div class="tarjeta anuncio-invitar">
          <strong>¿Tienes un material similar?</strong>
          <p class="texto-pequeno texto-muted">Publica tu oferta gratis y recibe contactos de compradores. Toma menos de 3 minutos.</p>
          <a class="boton boton--primario boton--bloque" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar mi anuncio</a>
        </div>

        <?php if ((int) $anuncio['destacado'] === 1): ?>
          <div class="tarjeta anuncio-destacado-nota">
            <span class="badge badge--destacado"><?= icon('star') ?> Anuncio destacado</span>
            <p class="texto-pequeno" style="margin:.6rem 0 0">Este proveedor contrató un plan de visibilidad para aparecer primero en el directorio.</p>
          </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
