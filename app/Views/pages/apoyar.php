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
        <p class="texto-pequeno">Puedes hacer una aportación única desde el monto que quieras. Transfiere por SPEI a la cuenta de Mercado Pago que aparece más abajo o escríbenos si prefieres otro medio.</p>
      </div>
      <div class="tarjeta" style="padding:1.5rem">
        <span class="icono-circulo"><?= icon('megaphone') ?></span>
        <h2 style="font-size:1.08rem;margin-top:.8rem">3. Patrocinio</h2>
        <p class="texto-pequeno">Empresas proveedoras o de servicios pueden patrocinar una zona geográfica, una categoría o un contenido técnico. El patrocinio se marca siempre como “Patrocinado” y no altera la validación técnica.</p>
      </div>
    </div>

    <div class="tarjeta datos-apoyo" id="datos-apoyo" style="padding:1.6rem;margin-top:1.6rem">
      <span class="eyebrow">Aportación voluntaria · Transferencia SPEI</span>
      <h2 style="font-size:1.3rem">Datos para recibir tu aportación</h2>
      <p class="texto-pequeno">Puedes transferir por SPEI desde tu banco o desde Mercado Pago. La cuenta está a nombre de:</p>
      <dl class="datos-apoyo__lista">
        <div class="datos-apoyo__fila">
          <dt>CLABE</dt>
          <dd><strong class="datos-apoyo__clabe">722969010049061325</strong></dd>
        </div>
        <div class="datos-apoyo__fila">
          <dt>Beneficiario</dt>
          <dd>ARCILAS PROTEINAS Y DESARROLLOS GARCIA</dd>
        </div>
        <div class="datos-apoyo__fila">
          <dt>Institución</dt>
          <dd>Mercado Pago W</dd>
        </div>
      </dl>
      <div class="fila" style="margin-top:1.1rem">
        <button class="boton boton--primario" type="button" data-copiar="722969010049061325"><?= icon('check') ?> Copiar CLABE</button>
        <span class="texto-pequeno texto-muted" data-copiado role="status" aria-live="polite"></span>
        <a class="boton boton--contorno" href="<?= e(whatsapp_url('Hola, ya hice una aportación voluntaria a Arcillas MX. Te comparto mi comprobante:')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Enviar comprobante</a>
      </div>
      <p class="texto-pequeno texto-muted" style="margin:.7rem 0 0">Después de transferir, mándanos tu comprobante por WhatsApp para agradecerte. Tu aportación es voluntaria, no compra validación ni posiciones y no es un donativo deducible de impuestos.</p>
      <p class="texto-pequeno texto-muted" style="margin:.35rem 0 0">Verifica la CLABE antes de confirmar tu transferencia. Si prefieres link de pago u otro medio, <a href="<?= e($waApoyo) ?>" target="_blank" rel="noopener">escríbenos por WhatsApp</a>.</p>
    </div>

    <div class="tarjeta" style="padding:1.6rem;margin-top:1.6rem">
      <span class="eyebrow">¿A dónde va el apoyo?</span>
      <h2 style="font-size:1.3rem">A mantener el directorio y las herramientas técnicas</h2>
      <ul class="lista-check">
        <li><?= icon('check') ?> Hospedaje, dominio, correo y mantenimiento del sitio.</li>
        <li><?= icon('check') ?> Actualización del catálogo técnico y de las fichas de materiales.</li>
        <li><?= icon('check') ?> Calculadoras públicas y contenido técnico gratuito para el sector.</li>
      </ul>
      <p class="texto-pequeno texto-muted" style="margin:.6rem 0 0">Las aportaciones se reciben por transferencia SPEI a la cuenta indicada arriba. No hay cobro automático ni suscripción; si prefieres otro medio, escríbenos.</p>
      <div class="fila" style="margin-top:1.1rem">
        <a class="boton boton--primario boton--lg" href="<?= e($waApoyo) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Quiero apoyar por WhatsApp</a>
        <a class="boton boton--contorno boton--lg" href="mailto:<?= e($email) ?>?subject=<?= rawurlencode('Quiero apoyar el proyecto Arcillas MX') ?>"><?= icon('mail') ?> Escribir por correo</a>
      </div>
    </div>

    <p class="texto-pequeno texto-muted" style="margin-top:1.2rem">¿Tienes una mina, planta o distribuidor? <a href="<?= url('/publicar') ?>">Publica tus ofertas gratis</a> durante el lanzamiento. También puedes ver <a href="<?= url('/anunciate') ?>">cómo funciona el marketplace</a>.</p>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-copiar]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      var texto = boton.getAttribute('data-copiar') || '';
      var aviso = boton.parentElement.querySelector('[data-copiado]');
      var listo = function () {
        if (!aviso) return;
        aviso.textContent = 'CLABE copiada';
        window.setTimeout(function () { aviso.textContent = ''; }, 2500);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(texto).then(listo).catch(function () {});
        return;
      }
      var area = document.createElement('textarea');
      area.value = texto;
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      try { document.execCommand('copy'); listo(); } catch (e) {}
      document.body.removeChild(area);
    });
  });
});
</script>
