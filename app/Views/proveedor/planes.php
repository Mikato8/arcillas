<?php
/** Planes del proveedor y pago fuera de línea. */
$planActual = $resumen['plan'];
$modoGratis = $modoGratis ?? marketplace_gratis();
$ultima = $ultima ?? null;
$instrucciones = trim((string) setting('pago_instrucciones', ''));
if ($instrucciones === '') {
    $instrucciones = "Transferencia o depósito a nombre de " . empresa_nombre() . ".\n"
        . "Solicita la CLABE y los datos de facturación por WhatsApp o correo a " . setting('empresa_email', 'contacto@arcillas.mx') . ".\n"
        . "Envía tu comprobante con el nombre de la empresa y el plan elegido. Activamos el plan el mismo día hábil.";
}
?>
<?php if ($modoGratis): ?>
<div class="portal-encabezado">
  <div>
    <span class="eyebrow">Lanzamiento · Publicar es gratis</span>
    <h1>Tu plan actual es gratuito</h1>
    <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0">Plan <strong><?= e($planActual['nombre']) ?></strong> · <?= (int) $resumen['anuncios_usados'] ?>/<?= (int) $planActual['max_anuncios'] ?> anuncios usados · <?= (int) $resumen['destacados_usados'] ?>/<?= (int) $planActual['max_destacados'] ?> destacados</p>
  </div>
  <a class="boton boton--contorno" href="<?= url('/proveedor/anuncios') ?>"><?= icon('megaphone') ?> Mis anuncios</a>
</div>
<div class="tarjeta" style="padding:1.6rem;max-width:760px">
  <h2 style="margin-top:0">Publicar es gratis durante el lanzamiento</h2>
  <p>No hay planes de pago ni cobros por contacto. Todos los proveedores están en el mismo canal: publica tus ofertas, recibe contactos y gestiona tu perfil sin costo.</p>
  <ul class="lista-check">
    <li><?= icon('check') ?> Hasta <?= (int) $planActual['max_anuncios'] ?> anuncios activos</li>
    <li><?= icon('check') ?> <?= (int) $planActual['duracion_dias'] ?> días de vigencia</li>
    <li><?= icon('check') ?> <?= (int) $planActual['max_destacados'] ?> anuncio destacado</li>
    <li><?= icon('check') ?> <?= (int) $planActual['mostrar_whatsapp'] === 1 ? 'Botón de WhatsApp directo' : 'Contacto por formulario' ?></li>
  </ul>
  <div class="fila" style="margin-top:1.1rem">
    <a class="boton boton--primario" href="<?= url('/proveedor/anuncios/nuevo') ?>"><?= icon('plus') ?> Publicar un anuncio</a>
    <a class="boton boton--contorno" href="<?= url('/proveedor') ?>">Volver al panel</a>
    <a class="boton boton--fantasma" href="<?= url('/apoyar') ?>">Apoyar el proyecto</a>
  </div>
  <div class="aviso-info" style="margin-top:1.2rem"><?= icon('info') ?> Cuando el marketplace salga de lanzamiento te avisaremos con anticipación. Mientras tanto no tienes que solicitar ni pagar ningún plan.</div>
</div>
<?php return; endif; ?>

<div class="portal-encabezado">
  <div>
    <span class="eyebrow">Planes y visibilidad</span>
    <h1>Elige tu plan de publicación</h1>
    <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0">Plan actual: <strong><?= e($planActual['nombre']) ?></strong> · <?= (int) $resumen['anuncios_usados'] ?>/<?= (int) $planActual['max_anuncios'] ?> anuncios usados</p>
  </div>
  <a class="boton boton--contorno" href="<?= url('/proveedor/anuncios') ?>"><?= icon('megaphone') ?> Mis anuncios</a>
</div>

<?php if ($ultima !== null && in_array((string) $ultima['estado'], ['pendiente_pago', 'solicitada'], true)): ?>
  <div class="tarjeta pago-instrucciones" id="pago">
    <div class="fila fila--separada">
      <div>
        <span class="eyebrow">Pago pendiente</span>
        <h2 style="margin:.2rem 0 .2rem">Solicitud #<?= (int) $ultima['id'] ?> · <?= e($ultima['plan_nombre']) ?></h2>
        <p class="texto-pequeno texto-muted" style="margin:0">Precio: <?= e(money((float) $ultima['precio'], (string) $ultima['moneda'])) ?> · Estado: <?= e(ucfirst(str_replace('_', ' ', (string) $ultima['estado']))) ?></p>
      </div>
      <span class="badge badge--warn"><?= icon('clock') ?> Esperando confirmación</span>
    </div>
    <div class="pago-instrucciones__texto"><?= nl2br(e($instrucciones)) ?></div>
    <p class="texto-pequeno texto-muted" style="margin:.6rem 0 0">Una vez confirmado el pago, el plan se activa automáticamente desde el panel de Arcillas MX.</p>
  </div>
<?php endif; ?>

<div class="planes-grid">
  <?php foreach ($planes as $plan): ?>
    <?php
    $esActual = (int) $plan['id'] === (int) $planActual['id'];
    $destacado = (int) $plan['id'] === (int) ($planes[1]['id'] ?? 0);
    ?>
    <article class="tarjeta plan-card<?= $destacado ? ' plan-card--destacado' : '' ?><?= $esActual ? ' plan-card--actual' : '' ?>">
      <?php if ($destacado): ?><span class="plan-card__banda">Más popular</span><?php endif; ?>
      <?php if ($esActual): ?><span class="badge badge--ok" style="margin-bottom:.4rem"><?= icon('check') ?> Tu plan actual</span><?php endif; ?>
      <h3><?= e($plan['nombre']) ?></h3>
      <p class="plan-card__precio"><?= (float) $plan['precio'] <= 0 ? 'Sin costo' : e(plan_precio_label($plan)) ?></p>
      <p class="texto-pequeno texto-muted"><?= e((string) $plan['descripcion']) ?></p>
      <ul class="plan-card__lista">
        <li><?= icon('check') ?> <?= (int) $plan['max_anuncios'] ?> anuncio<?= (int) $plan['max_anuncios'] === 1 ? '' : 's' ?></li>
        <li><?= icon('check') ?> <?= (int) $plan['duracion_dias'] ?> días de vigencia</li>
        <li><?= icon('check') ?> <?= (int) $plan['max_destacados'] > 0 ? (int) $plan['max_destacados'] . ' destacado(s)' : 'Sin destacados' ?></li>
        <li><?= icon('check') ?> <?= (int) $plan['mostrar_whatsapp'] === 1 ? 'WhatsApp directo' : 'Contacto por formulario' ?></li>
      </ul>
      <?php if ($esActual): ?>
        <button class="boton boton--contorno boton--bloque" type="button" disabled>Plan vigente</button>
      <?php else: ?>
        <form method="post" action="<?= url('/proveedor/planes/solicitar') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
          <input type="hidden" name="metodo_pago" value="transferencia">
          <div class="campo" style="margin-bottom:.6rem"><label class="texto-pequeno" for="notas-<?= (int) $plan['id'] ?>">Notas (opcional)</label><input id="notas-<?= (int) $plan['id'] ?>" name="notas" type="text" placeholder="RFC, referencia o dudas"></div>
          <button class="boton <?= $destacado ? 'boton--primario' : 'boton--contorno' ?> boton--bloque" type="submit">
            <?= (float) $plan['precio'] <= 0 ? 'Cambiar a gratis' : 'Solicitar plan' ?>
          </button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>

<div class="aviso-info" style="margin-top:1.4rem">
  <?= icon('info') ?> El pago es por transferencia o depósito y se confirma manualmente. No hay cargos automáticos ni comisión por contacto. Si necesitas factura, indícalo en las notas.
</div>
