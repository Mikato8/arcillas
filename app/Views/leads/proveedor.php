<?php
/** Soy proveedor · oferta. */
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta"><a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span><span>Soy proveedor</span></nav>
</div>
<section class="seccion seccion--ajustada" style="padding-top:.8rem">
  <div class="contenedor">
    <div class="grid grid--2" style="gap:2.4rem;align-items:start">
      <div>
        <span class="eyebrow">Oferta de suministro</span>
        <h1 style="font-size:clamp(1.8rem,3.4vw,2.6rem);margin-bottom:.6rem">Soy proveedor</h1>
        <p style="max-width:56ch">Si tienes mina, planta o inventario de arcillas o minerales no ferrosos, intégrate al directorio. Publicamos tu material con ficha técnica y te conectamos con compradores industriales calificados.</p>
        <div class="tarjeta" style="padding:1.3rem;margin-top:1.4rem">
          <h3 style="font-size:1rem">Qué revisamos</h3>
          <ul style="margin:.5rem 0 0;padding-left:1.1rem;font-size:.88rem;color:var(--tinta-suave)">
            <li>Ubicación y capacidad de mina o planta.</li>
            <li>Análisis químicos y granulometría del material.</li>
            <li>Documentación: permisos, pedimento, certificados de calidad.</li>
            <li>Condiciones comerciales: mínimo, empaque, entrega, crédito.</li>
          </ul>
        </div>
        <div class="aviso-info" style="margin-top:1rem">No publicamos tu información de contacto ni tus precios sin autorización.</div>
      </div>

      <?php
      $formAccion = url('/soy-proveedor');
      $formBoton = 'Enviar oferta';
      $formId = 'form-soy-proveedor';
      $formCompacto = false;
      require APP_BASE . '/app/Views/partials/proveedor-form.php';
      ?>
    </div>
  </div>
</section>
