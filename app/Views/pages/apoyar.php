<?php
/** Apoyo voluntario y patrocinios. */
$email = (string) setting('empresa_email', 'contacto@arcillas.mx');
$waApoyo = whatsapp_url('Hola, quiero apoyar el proyecto Arcillas MX.');
?>
<div class="contenedor contenedor--estrecho">
  <nav class="migajas" aria-label="Ruta">
    <a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span><span>Apoyar el proyecto</span>
  </nav>
</div>

<section class="seccion seccion--ajustada" style="padding-top:.8rem">
  <div class="contenedor contenedor--estrecho">
    <span class="eyebrow">Apoyo voluntario</span>
    <h1 style="font-size:clamp(1.9rem,3.4vw,2.6rem)">El directorio es gratis. Ayúdanos a mantenerlo vivo.</h1>
    <p style="font-size:1.05rem;max-width:68ch">Durante el lanzamiento, buscar materiales, publicar ofertas y usar las calculadoras es gratuito para todos. Queremos que proveedores y compradores estén en el mismo canal. Si el proyecto te resulta útil, puedes apoyarlo de tres formas.</p>
    <div class="aviso-info" style="margin-top:1.2rem"><?= icon('shield') ?> Las aportaciones son voluntarias y <strong>no compran posición, validación ni leads</strong>. Los patrocinios siempre se identifican como patrocinados.</div>

    <div class="grid grid--3" style="margin-top:1.8rem">
      <div class="tarjeta" style="padding:1.5rem">
        <span class="icono-circulo"><?= icon('users') ?></span>
        <h2 style="font-size:1.08rem;margin-top:.8rem">1. Comparte y recomienda</h2>
        <p class="texto-pequeno">Invita a colegas, compradores y proveedores del sector a conocer el directorio. Compartir una ficha o una calculadora con alguien que la necesita ya ayuda mucho.</p>
      </div>
      <div class="tarjeta" style="padding:1.5rem">
        <span class="icono-circulo"><?= icon('sparkles') ?></span>
        <h2 style="font-size:1.08rem;margin-top:.8rem">2. Aportación voluntaria</h2>
        <p class="texto-pequeno">Puedes hacer una aportación única o recurrente desde el monto que quieras. Escríbenos por WhatsApp o correo y te compartimos los datos para transferencia o un link de pago.</p>
      </div>
      <div class="tarjeta" style="padding:1.5rem">
        <span class="icono-circulo"><?= icon('megaphone') ?></span>
        <h2 style="font-size:1.08rem;margin-top:.8rem">3. Patrocinio</h2>
        <p class="texto-pequeno">Empresas proveedoras o de servicios pueden patrocinar una zona geográfica, una categoría o un contenido técnico. El patrocinio se marca siempre como “Patrocinado” y no altera la validación técnica.</p>
      </div>
    </div>

    <div class="tarjeta" style="padding:1.6rem;margin-top:1.6rem">
      <span class="eyebrow">¿A dónde va el apoyo?</span>
      <h2 style="font-size:1.3rem">A mantener el directorio y las herramientas técnicas</h2>
      <ul class="lista-check">
        <li><?= icon('check') ?> Hospedaje, dominio, correo y mantenimiento del sitio.</li>
        <li><?= icon('check') ?> Actualización del catálogo técnico y de las fichas de materiales.</li>
        <li><?= icon('check') ?> Calculadoras públicas y contenido técnico gratuito para el sector.</li>
      </ul>
      <p class="texto-pequeno texto-muted" style="margin:.6rem 0 0">No hay pasarela de pago automática todavía: primero acordamos contigo el monto y el medio (transferencia o link de pago) y después enviamos el comprobante correspondiente.</p>
      <div class="fila" style="margin-top:1.1rem">
        <a class="boton boton--primario boton--lg" href="<?= e($waApoyo) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Quiero apoyar por WhatsApp</a>
        <a class="boton boton--contorno boton--lg" href="mailto:<?= e($email) ?>?subject=<?= rawurlencode('Quiero apoyar el proyecto Arcillas MX') ?>"><?= icon('mail') ?> Escribir por correo</a>
      </div>
    </div>

    <p class="texto-pequeno texto-muted" style="margin-top:1.2rem">¿Tienes una mina, planta o distribuidor? <a href="<?= url('/publicar') ?>">Publica tus ofertas gratis</a> durante el lanzamiento. También puedes ver <a href="<?= url('/anunciate') ?>">cómo funciona el marketplace</a>.</p>
  </div>
</section>
