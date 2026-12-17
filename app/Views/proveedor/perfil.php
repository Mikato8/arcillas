<?php
/** Perfil público y de cuenta del proveedor. */
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
$estados = ['Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua','Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero','Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla','Querétaro','Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco','Tamaulipas','Tlaxcala','Veracruz','Yucatán','Zacatecas','Otro país'];
?>
<div class="portal-encabezado">
  <div>
    <span class="eyebrow">Perfil</span>
    <h1>Datos de la empresa y la cuenta</h1>
    <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0">Esta información aparece en tu perfil público de proveedor y en tus anuncios.</p>
  </div>
  <?php if (!empty($cuenta['empresa_slug'])): ?>
    <a class="boton boton--contorno" href="<?= url('/proveedores/' . $cuenta['empresa_slug']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Ver mi perfil público</a>
  <?php endif; ?>
</div>

<?php if ($errores !== []): ?>
  <div class="aviso-error"><?= icon('alert') ?> Revisa los campos marcados.</div>
<?php endif; ?>

<form class="form-admin" method="post" action="<?= url('/proveedor/perfil') ?>">
  <?= csrf_field() ?>
  <div class="admin-panel">
    <h2>Empresa</h2>
    <div class="fila-campos">
      <div class="campo<?= $err('empresa') ?>"><label for="p-empresa">Nombre *</label><input id="p-empresa" name="empresa" type="text" value="<?= $val('empresa', (string) $cuenta['empresa']) ?>" required><?= $msg('empresa') ?></div>
      <div class="campo"><label for="p-tipo">Tipo</label>
        <select id="p-tipo" name="tipo">
          <?php foreach (['mina' => 'Mina', 'planta' => 'Planta de proceso', 'distribuidor' => 'Distribuidor', 'broker' => 'Broker'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= (string) ($old['tipo'] ?? $cuenta['empresa_tipo']) === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="campo"><label for="p-estado">Estado</label>
        <select id="p-estado" name="estado">
          <option value="">Selecciona…</option>
          <?php foreach ($estados as $edo): ?><option value="<?= e($edo) ?>" <?= (string) ($old['estado'] ?? $cuenta['empresa_estado']) === $edo ? 'selected' : '' ?>><?= e($edo) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="campo"><label for="p-ciudad">Ciudad / municipio</label><input id="p-ciudad" name="ciudad" type="text" value="<?= $val('ciudad', (string) $cuenta['empresa_ciudad']) ?>"></div>
      <div class="campo"><label for="p-capacidad">Capacidad</label><input id="p-capacidad" name="capacidad" type="text" value="<?= $val('capacidad', (string) ($cuenta['empresa_capacidad'] ?? '')) ?>" placeholder="Ej. 1,500 t/mes"></div>
      <div class="campo"><label for="p-sitio">Sitio web</label><input id="p-sitio" name="sitio_web" type="url" value="<?= $val('sitio_web', (string) $cuenta['empresa_sitio']) ?>" placeholder="https://"></div>
      <div class="campo campo--completo"><label for="p-descripcion">Descripción pública</label><textarea id="p-descripcion" name="descripcion" rows="4" placeholder="Qué materiales produces, ubicación de la mina, capacidad, certificaciones…"><?= $val('descripcion', (string) $cuenta['empresa_descripcion']) ?></textarea></div>
    </div>
  </div>

  <div class="admin-panel">
    <h2>Cuenta y contacto</h2>
    <div class="fila-campos">
      <div class="campo<?= $err('nombre') ?>"><label for="p-nombre">Nombre del contacto *</label><input id="p-nombre" name="nombre" type="text" value="<?= $val('nombre', (string) $cuenta['nombre']) ?>" required><?= $msg('nombre') ?></div>
      <div class="campo"><label for="p-cargo">Cargo</label><input id="p-cargo" name="cargo" type="text" value="<?= $val('cargo', (string) $cuenta['cargo']) ?>"></div>
      <div class="campo<?= $err('email') ?>"><label for="p-email">Correo *</label><input id="p-email" name="email" type="email" value="<?= $val('email', (string) $cuenta['email']) ?>" required><?= $msg('email') ?></div>
      <div class="campo"><label for="p-telefono">Teléfono / WhatsApp</label><input id="p-telefono" name="telefono" type="tel" value="<?= $val('telefono', (string) $cuenta['telefono']) ?>"></div>
      <div class="campo"><label for="p-whatsapp">WhatsApp</label><input id="p-whatsapp" name="whatsapp" type="tel" value="<?= $val('whatsapp', (string) $cuenta['whatsapp']) ?>"></div>
    </div>
  </div>

  <div class="admin-panel">
    <h2>Cambiar contraseña</h2>
    <p class="texto-pequeno texto-muted" style="margin-top:0">Déjalo en blanco si no quieres cambiarla.</p>
    <div class="fila-campos">
      <div class="campo<?= $err('password_actual') ?>"><label for="p-pactual">Contraseña actual</label><input id="p-pactual" name="password_actual" type="password" autocomplete="current-password"><?= $msg('password_actual') ?></div>
      <div class="campo<?= $err('password_nueva') ?>"><label for="p-pnueva">Nueva contraseña</label><input id="p-pnueva" name="password_nueva" type="password" autocomplete="new-password"><?= $msg('password_nueva') ?></div>
      <div class="campo<?= $err('password_confirmacion') ?>"><label for="p-pconfirmar">Confirmar nueva contraseña</label><input id="p-pconfirmar" name="password_confirmacion" type="password" autocomplete="new-password"><?= $msg('password_confirmacion') ?></div>
    </div>
  </div>

  <div class="fila">
    <button class="boton boton--primario" type="submit"><?= icon('save') ?> Guardar cambios</button>
    <a class="boton boton--contorno" href="<?= url('/proveedor') ?>">Cancelar</a>
  </div>
</form>
