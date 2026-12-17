<?php
/** Página comercial: anúnciate / planes (modo gratuito durante el lanzamiento). */
$modoGratis = $modoGratis ?? marketplace_gratis();
?>
<section class="anunciate-hero">
  <div class="contenedor">
    <nav class="migajas" aria-label="Ruta" style="color:#d8d0c2">
      <a href="<?= url('/') ?>" style="color:#f0e8d9">Inicio</a><span class="sep">/</span><span>Anúnciate</span>
    </nav>
    <div class="anunciate-hero__grid">
      <div>
        <span class="eyebrow eyebrow--claro">Marketplace de minerales</span>
        <h1>Vende tus minerales donde los compradores ya están buscando</h1>
        <p class="anunciate-hero__bajada">Publica las ofertas de tu mina o planta en el directorio técnico de arcillas y minerales no ferrosos, recibe solicitudes de compradores industriales y administra todo desde un portal propio.</p>
        <div class="fila" style="margin-top:1.4rem">
          <a class="boton boton--primario boton--lg" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar gratis en 3 pasos</a>
          <a class="boton boton--claro boton--lg" href="<?= url('/anuncios') ?>">Ver anuncios publicados</a>
        </div>
        <p class="texto-pequeno" style="color:#cfc6b6;margin-top:.9rem"><?= $modoGratis ? 'Publicar es gratis · 3 pasos · Sin comisión por contacto · Gratis durante el lanzamiento' : 'Publicar es gratis · 3 pasos · Sin comisión por contacto · Planes opcionales' ?></p>
      </div>
      <div class="anunciate-hero__panel">
        <div class="anunciate-paso"><span class="texto-mono">01</span><div><strong>Regístrate</strong><p>Crea la cuenta de tu empresa con los datos de la mina o planta.</p></div></div>
        <div class="anunciate-paso"><span class="texto-mono">02</span><div><strong>Publica tu oferta</strong><p>Título, material, categoría, volumen, precio y ubicación. Modera Arcillas MX antes de publicar.</p></div></div>
        <div class="anunciate-paso"><span class="texto-mono">03</span><div><strong>Recibe compradores</strong><p>Los interesados te contactan desde la ficha; tú recibes los datos por correo.</p></div></div>
      </div>
    </div>
  </div>
</section>

<?php if ($modoGratis): ?>
<section class="seccion">
  <div class="contenedor">
    <div class="encabezado-seccion encabezado-seccion--centrado" style="margin-bottom:2rem">
      <div class="encabezado-seccion__texto">
        <span class="eyebrow">Lanzamiento · Publicar es gratis</span>
        <h2>Todo el marketplace es gratuito por ahora</h2>
        <p>Estamos en etapa de lanzamiento: publicar tus ofertas no tiene costo y no hay planes de pago. Queremos que todos los proveedores estén en el mismo canal para que los compradores encuentren opciones reales en un solo lugar.</p>
      </div>
    </div>
    <?php $planGratis = $planes[0] ?? null; ?>
    <div class="tarjeta" style="max-width:760px;margin:0 auto;padding:1.8rem">
      <div class="fila fila--separada" style="margin-bottom:.8rem">
        <h3 style="margin:0">Plan de lanzamiento · <?= e($planGratis['nombre'] ?? 'Gratis') ?></h3>
        <span class="badge badge--ok"><?= icon('check') ?> Sin costo</span>
      </div>
      <ul class="plan-card__lista">
        <li><?= icon('check') ?> Hasta <?= (int) ($planGratis['max_anuncios'] ?? 5) ?> anuncios activos</li>
        <li><?= icon('check') ?> <?= (int) ($planGratis['duracion_dias'] ?? 90) ?> días de vigencia</li>
        <li><?= icon('check') ?> <?= (int) ($planGratis['max_destacados'] ?? 1) ?> anuncio destacado</li>
        <li><?= icon('check') ?> <?= (int) ($planGratis['mostrar_whatsapp'] ?? 1) === 1 ? 'Botón de WhatsApp directo' : 'Contacto por formulario' ?></li>
        <li><?= icon('check') ?> Moderación incluida y contacto directo por correo</li>
      </ul>
      <div class="fila" style="margin-top:1.2rem">
        <a class="boton boton--primario boton--lg" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar gratis en 3 pasos</a>
        <a class="boton boton--contorno boton--lg" href="<?= url('/anuncios') ?>">Ver anuncios publicados</a>
      </div>
      <div class="aviso-info" style="margin-top:1.2rem"><?= icon('info') ?> Sin cobros, sin comisión por contacto y sin planes ocultos. Cuando el marketplace salga de lanzamiento te avisaremos con anticipación.</div>
    </div>
  </div>
</section>
<?php else: ?>
<section class="seccion">
  <div class="contenedor">
    <div class="encabezado-seccion encabezado-seccion--centrado" style="margin-bottom:2rem">
      <div class="encabezado-seccion__texto">
        <span class="eyebrow">Planes de visibilidad</span>
        <h2>Elige cuánto quieres destacar</h2>
        <p>Empieza gratis. Cuando necesites más anuncios o aparecer primero, cambia de plan y paga por transferencia; activamos tu plan al confirmar el pago.</p>
      </div>
    </div>
    <div class="planes-grid">
      <?php foreach ($planes as $plan): ?>
        <?php $destacado = (int) $plan['id'] === (int) (($planes[1]['id'] ?? 0)); ?>
        <article class="tarjeta plan-card<?= $destacado ? ' plan-card--destacado' : '' ?>">
          <?php if ($destacado): ?><span class="plan-card__banda">Más popular</span><?php endif; ?>
          <h3><?= e($plan['nombre']) ?></h3>
          <p class="plan-card__precio"><?= (float) $plan['precio'] <= 0 ? 'Sin costo' : e(plan_precio_label($plan)) ?></p>
          <p class="texto-pequeno texto-muted"><?= e((string) $plan['descripcion']) ?></p>
          <ul class="plan-card__lista">
            <li><?= icon('check') ?> <?= (int) $plan['max_anuncios'] ?> anuncio<?= (int) $plan['max_anuncios'] === 1 ? '' : 's' ?> activo<?= (int) $plan['max_anuncios'] === 1 ? '' : 's' ?></li>
            <li><?= icon('check') ?> Vigencia de <?= (int) $plan['duracion_dias'] ?> días</li>
            <li><?= icon('check') ?> <?= (int) $plan['max_destacados'] > 0 ? (int) $plan['max_destacados'] . ' anuncio(s) destacado(s)' : 'Sin destacados' ?></li>
            <li><?= icon('check') ?> <?= (int) $plan['mostrar_whatsapp'] === 1 ? 'Botón de WhatsApp directo' : 'Contacto por formulario' ?></li>
            <?php foreach (array_filter(array_map('trim', explode('·', (string) ($plan['incluye'] ?? '')))) as $beneficio): ?>
              <li><?= icon('check') ?> <?= e($beneficio) ?></li>
            <?php endforeach; ?>
          </ul>
          <a class="boton <?= $destacado ? 'boton--primario' : 'boton--contorno' ?> boton--bloque" href="<?= url('/publicar') ?>">
            <?= (float) $plan['precio'] <= 0 ? 'Empezar gratis' : 'Elegir plan' ?>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="aviso-info" style="margin-top:1.6rem">
      <?= icon('info') ?> Los planes se cobran por transferencia o depósito y se activan manualmente al confirmar el pago. Los precios son de referencia mientras el marketplace está en lanzamiento. Escríbenos por WhatsApp para facturación o dudas.
    </div>
  </div>
</section>

<?php endif; ?>

<section class="seccion seccion--papel seccion--ajustada">
  <div class="contenedor">
    <div class="grid grid--3">
      <div class="tarjeta" style="padding:1.4rem">
        <span class="icono-circulo"><?= icon('shield') ?></span>
        <h3 style="font-size:1.05rem">Compradores reales</h3>
        <p class="texto-pequeno">El directorio recibe búsquedas de cerámica, fundición, construcción, pinturas y plásticos. Tu anuncio aparece en el buscador y en las fichas de material.</p>
      </div>
      <div class="tarjeta" style="padding:1.4rem">
        <span class="icono-circulo"><?= icon('gauge') ?></span>
        <h3 style="font-size:1.05rem">Sin comisión por contacto</h3>
        <p class="texto-pequeno"><?= $modoGratis ? 'Publicar es gratis y no hay comisión por contacto ni cobro por lead. Los contactos llegan directo a tu correo, con tus tiempos de respuesta.' : 'Pagas solo el plan de visibilidad. Los contactos llegan directo a tu correo, con tus tiempos de respuesta.' ?></p>
      </div>
      <div class="tarjeta" style="padding:1.4rem">
        <span class="icono-circulo"><?= icon('file-text') ?></span>
        <h3 style="font-size:1.05rem">Ficha comercial completa</h3>
        <p class="texto-pequeno">Material, categoría, volumen, presentación, precio de referencia, incoterm y ubicación: lo que el comprador necesita para calificar.</p>
      </div>
    </div>
  </div>
</section>

<section class="seccion seccion--ajustada">
  <div class="contenedor">
    <div class="tarjeta" style="padding:1.8rem;display:flex;flex-wrap:wrap;gap:1.2rem;justify-content:space-between;align-items:center">
      <div style="max-width:580px">
        <span class="eyebrow">Apoyar el proyecto</span>
        <h2 style="font-size:1.4rem;margin-bottom:.3rem">¿Quieres que el directorio siga creciendo?</h2>
        <p class="texto-pequeno texto-muted" style="margin:0">Publicar es gratis. Si quieres apoyar, comparte el directorio con colegas y proveedores o haz una aportación voluntaria. También puedes patrocinar una zona o contenido, siempre identificado como patrocinado.</p>
      </div>
      <div class="fila">
        <a class="boton boton--primario" href="<?= url('/apoyar') ?>"><?= icon('sparkles') ?> Cómo apoyar</a>
        <a class="boton boton--contorno" href="<?= e(whatsapp_url('Hola, quiero apoyar el proyecto Arcillas MX.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
      </div>
    </div>
  </div>
</section>
