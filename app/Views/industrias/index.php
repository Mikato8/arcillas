<?php /** Índice de industrias. */ ?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta"><a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span><span>Industrias</span></nav>
</div>
<section class="seccion seccion--ajustada" style="padding-top:1.2rem">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <div class="encabezado-seccion__texto">
        <span class="eyebrow">Aplicaciones</span>
        <h2>Minerales por industria</h2>
        <p>Cada proceso pide una especificación distinta. Elige tu sector para ver los materiales que mejor se adaptan a tu operación.</p>
      </div>
    </div>

    <div class="directorio-cta">
      <div>
        <strong>¿Compras minerales para tu industria?</strong>
        <span>Registra tu requerimiento y te conectamos con proveedores calificados.</span>
      </div>
      <a class="boton boton--primario boton--sm" href="#registro-comprador"><?= icon('file-text') ?> Registrar requerimiento</a>
    </div>
    <div class="grid grid--3">
      <?php foreach ($industrias as $ind): ?>
        <a class="tarjeta tarjeta--enlace tarjeta-industria" href="<?= url('/industrias/' . $ind['slug']) ?>" style="padding:1.4rem">
          <span class="tarjeta-industria__icono" style="width:50px;height:50px"><?= icon(industria_icono($ind['slug'])) ?></span>
          <span>
            <h3 style="font-size:1.1rem"><?= e($ind['nombre']) ?></h3>
            <p><?= e(truncate((string) $ind['descripcion'], 130)) ?></p>
            <span class="tarjeta-industria__total"><?= (int) $ind['total'] ?> materiales disponibles</span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="seccion seccion--ajustada" id="registro-comprador">
  <div class="contenedor">
    <div class="registro-proveedor">
      <div class="registro-proveedor__intro">
        <span class="eyebrow">Registro de comprador</span>
        <h2>Registra tu requerimiento</h2>
        <p>Dinos qué mineral necesitas, en qué volumen y para qué aplicación. Validamos la factibilidad con la red de proveedores y te respondemos con alternativas, muestras y precio de referencia.</p>
        <ul class="lista-check" style="margin-top:1rem">
          <li><?= icon('check') ?> Sin costo y sin compromiso de compra.</li>
          <li><?= icon('check') ?> Te contacta un especialista en menos de 24 horas hábiles.</li>
          <li><?= icon('check') ?> No compartimos tu identidad con proveedores sin tu autorización.</li>
        </ul>
        <div class="aviso-info">
          <?= icon('info') ?> ¿Necesitas adjuntar más detalles? Usa el <a href="<?= url('/soy-comprador') ?>">formulario completo de comprador</a>.
        </div>
      </div>
      <div class="registro-proveedor__form">
        <?php if (!empty($registroEnviado)): ?>
          <div class="tarjeta registro-exito">
            <div class="registro-exito__icono"><?= icon('check') ?></div>
            <h3>Recibimos tu requerimiento</h3>
            <p>Un especialista revisará tu solicitud y te contactará en menos de 24 horas hábiles con alternativas de proveedores, muestras y precio de referencia.</p>
            <div class="fila">
              <a class="boton boton--primario" href="<?= url('/materiales') ?>">Explorar materiales</a>
              <a class="boton boton--contorno" href="<?= e(whatsapp_url('Hola, acabo de registrar un requerimiento de compra en arcillas.mx.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
            </div>
            <p class="texto-pequeno texto-muted" style="margin:.9rem 0 0"><a href="<?= url('/industrias') ?>#registro-comprador">Enviar otro requerimiento</a></p>
          </div>
        <?php else: ?>
          <?php if (!empty($registroError)): ?>
            <div class="aviso-error"><?= icon('alert') ?> <?= e($registroError) ?></div>
          <?php elseif (!empty($errores)): ?>
            <div class="aviso-error"><?= icon('alert') ?> Revisa los campos marcados antes de enviar tu requerimiento.</div>
          <?php endif; ?>
          <?php
          $formAccion = url('/industrias') . '#registro-comprador';
          $formBoton = 'Enviar requerimiento';
          $formId = 'form-registro-comprador';
          $materialPrefill = '';
          require APP_BASE . '/app/Views/partials/comprador-form.php';
          ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
