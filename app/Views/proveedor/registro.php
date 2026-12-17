<?php
/** Registro de proveedor (empresa + cuenta). */
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
$estados = ['Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua','Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero','Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla','Querétaro','Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco','Tamaulipas','Tlaxcala','Veracruz','Yucatán','Zacatecas','Otro país'];
?>
<div class="contenedor">
  <div class="portal-auth portal-auth--ancho">
    <div class="tarjeta portal-auth__card">
      <span class="eyebrow">Publicar es gratis</span>
      <h1 style="font-size:1.7rem;margin:.4rem 0 .3rem">Publica tu mina en 3 pasos</h1>
      <p class="texto-muted texto-pequeno" style="margin-top:0">Crea tu cuenta y te llevamos directo al formulario. Sin tarjeta, sin comisión por contacto; tu anuncio se revisa antes de publicarse.</p>
      <?php if (!empty($bienvenida)): ?>
        <div class="aviso-info" style="margin-bottom:.8rem"><?= icon('sparkles') ?> Estás a un paso: crea tu cuenta y publica tu primera oferta.</div>
      <?php endif; ?>

      <?php if ($errores !== []): ?>
        <div class="aviso-error"><?= icon('alert') ?> Revisa los campos marcados antes de continuar.</div>
      <?php endif; ?>

      <form method="post" action="<?= url('/proveedor/registro') ?>" class="formulario">
        <?= csrf_field() ?>
        <div class="honeypot"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

        <h2 style="font-size:1.02rem;margin:.2rem 0 0">Datos de la empresa</h2>
        <div class="fila-campos">
          <div class="campo<?= $err('empresa') ?>"><label for="r-empresa">Nombre de la mina o empresa *</label><input id="r-empresa" name="empresa" type="text" value="<?= $val('empresa') ?>" required><?= $msg('empresa') ?></div>
          <div class="campo"><label for="r-tipo">Tipo</label>
            <select id="r-tipo" name="tipo">
              <?php foreach (['mina' => 'Mina', 'planta' => 'Planta de proceso', 'distribuidor' => 'Distribuidor', 'broker' => 'Broker / comercializador'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= ($old['tipo'] ?? 'mina') === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo"><label for="r-estado">Estado</label>
            <select id="r-estado" name="estado">
              <option value="">Selecciona…</option>
              <?php foreach ($estados as $edo): ?><option value="<?= e($edo) ?>" <?= ($old['estado'] ?? '') === $edo ? 'selected' : '' ?>><?= e($edo) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="campo"><label for="r-ciudad">Ciudad / municipio</label><input id="r-ciudad" name="ciudad" type="text" value="<?= $val('ciudad') ?>"></div>
          <div class="campo campo--completo"><label for="r-sitio">Sitio web (opcional)</label><input id="r-sitio" name="sitio_web_empresa" type="url" value="<?= $val('sitio_web_empresa') ?>" placeholder="https://"></div>
        </div>

        <h2 style="font-size:1.02rem;margin:.4rem 0 0">Cuenta de acceso</h2>
        <div class="fila-campos">
          <div class="campo<?= $err('nombre') ?>"><label for="r-nombre">Nombre del contacto *</label><input id="r-nombre" name="nombre" type="text" value="<?= $val('nombre') ?>" required><?= $msg('nombre') ?></div>
          <div class="campo"><label for="r-cargo">Cargo</label><input id="r-cargo" name="cargo" type="text" value="<?= $val('cargo') ?>"></div>
          <div class="campo<?= $err('email') ?>"><label for="r-email">Correo *</label><input id="r-email" name="email" type="email" value="<?= $val('email') ?>" required><?= $msg('email') ?></div>
          <div class="campo"><label for="r-telefono">Teléfono / WhatsApp</label><input id="r-telefono" name="telefono" type="tel" value="<?= $val('telefono') ?>"></div>
          <div class="campo<?= $err('password') ?>"><label for="r-password">Contraseña *</label><input id="r-password" name="password" type="password" minlength="8" autocomplete="new-password" required><?= $msg('password') ?></div>
          <div class="campo<?= $err('password_confirmacion') ?>"><label for="r-password2">Confirmar contraseña *</label><input id="r-password2" name="password_confirmacion" type="password" minlength="8" autocomplete="new-password" required><?= $msg('password_confirmacion') ?></div>
        </div>

        <label class="check<?= $err('consentimiento') ?>"><input type="checkbox" name="consentimiento" value="1" <?= !empty($old['consentimiento']) ? 'checked' : '' ?> required><span>Acepto el <a href="<?= url('/aviso-de-privacidad') ?>" target="_blank" rel="noopener">aviso de privacidad</a> y los <a href="<?= url('/terminos') ?>" target="_blank" rel="noopener">términos</a>. *</span></label>
        <?= $msg('consentimiento') ?>

        <button class="boton boton--primario boton--lg" type="submit"><?= icon('check') ?> Crear cuenta y publicar</button>
        <p class="texto-pequeno texto-muted" style="margin:.4rem 0 0">¿Ya tienes cuenta? <a href="<?= url('/proveedor/login') ?>">Inicia sesión</a>. Publicación sujeta a moderación.</p>
      </form>
    </div>
  </div>
</div>
