<?php
/** Soy comprador · requerimiento. */
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta"><a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span><span>Soy comprador</span></nav>
</div>
<section class="seccion seccion--ajustada" id="registro-comprador" style="padding-top:.8rem">
  <div class="contenedor">
    <div class="grid grid--2" style="gap:2.4rem;align-items:start">
      <div>
        <span class="eyebrow">Registro de comprador</span>
        <h1 style="font-size:clamp(1.8rem,3.4vw,2.6rem);margin-bottom:.6rem">Soy comprador</h1>
        <p style="max-width:56ch">Dinos qué mineral necesitas, en qué volumen y para qué aplicación. Validamos la factibilidad con la red de proveedores y te respondemos con alternativas, muestras y precio de referencia.</p>
        <div class="grid grid--2" style="margin-top:1.6rem">
          <div class="paso" style="background:#f1ece1"><span class="texto-mono" style="color:var(--tierra)">01</span><h3 style="font-size:.95rem;margin-top:.3rem">Requerimiento</h3><p>Recibimos especificación, volumen y destino.</p></div>
          <div class="paso" style="background:#f1ece1"><span class="texto-mono" style="color:var(--tierra)">02</span><h3 style="font-size:.95rem;margin-top:.3rem">Validación</h3><p>Contrastamos contra el proceso y detectamos riesgos.</p></div>
          <div class="paso" style="background:#f1ece1"><span class="texto-mono" style="color:var(--tierra)">03</span><h3 style="font-size:.95rem;margin-top:.3rem">Muestra</h3><p>Coordinamos muestra representativa del lote.</p></div>
          <div class="paso" style="background:#f1ece1"><span class="texto-mono" style="color:var(--tierra)">04</span><h3 style="font-size:.95rem;margin-top:.3rem">Cotización</h3><p>Oferta con logística y documentación.</p></div>
        </div>
        <div class="aviso-info" style="margin-top:1.4rem"><?= icon('shield') ?> Tu información se usa solo para atender el requerimiento. No compartimos tu identidad con proveedores sin tu autorización.</div>
      </div>

      <?php if (!empty($registroEnviado)): ?>
        <div class="tarjeta registro-exito">
          <div class="registro-exito__icono"><?= icon('check') ?></div>
          <h2 style="margin:.2rem 0 .4rem">Recibimos tu requerimiento</h2>
          <p>Un especialista revisará tu solicitud y te contactará en menos de 24 horas hábiles con alternativas de proveedores, muestras y precio de referencia.</p>
          <div class="fila" style="justify-content:center">
            <a class="boton boton--primario" href="<?= url('/materiales') ?>">Explorar materiales</a>
            <a class="boton boton--contorno" href="<?= e(whatsapp_url('Hola, acabo de enviar un requerimiento de compra desde arcillas.mx.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
          </div>
          <p class="texto-pequeno texto-muted" style="margin:.9rem 0 0"><a href="<?= url('/soy-comprador') ?>#registro-comprador">Enviar otro requerimiento</a></p>
        </div>
      <?php else: ?>
        <?php
        $formAccion = url('/soy-comprador') . '#registro-comprador';
        $formBoton = 'Enviar requerimiento';
        $formId = 'form-soy-comprador';
        $materialPrefill = (string) ($material['nombre'] ?? '');
        require APP_BASE . '/app/Views/partials/comprador-form.php';
        ?>
      <?php endif; ?>
    </div>
  </div>
</section>
