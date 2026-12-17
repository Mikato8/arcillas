<?php
/**
 * Formulario de registro/oferta de proveedor (reutilizado por /soy-proveedor
 * y por el directorio /proveedores).
 *
 * @var string $formAccion    URL de destino del POST (puede incluir #ancla)
 * @var array<string,mixed> $old
 * @var array<string,string> $errores
 * @var string $formBoton     Texto del botón
 * @var string $formId        id opcional del formulario
 * @var bool   $formCompacto  oculta campos opcionales secundarios
 */
$formAccion = $formAccion ?? url('/soy-proveedor');
$formBoton = $formBoton ?? 'Enviar oferta';
$formId = $formId ?? '';
$formCompacto = $formCompacto ?? false;
$old = is_array($old ?? null) ? $old : [];
$errores = is_array($errores ?? null) ? $errores : [];
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
?>
<form<?= $formId !== '' ? ' id="' . e($formId) . '"' : '' ?> class="formulario tarjeta formulario-proveedor" style="padding:1.4rem" method="post" action="<?= e($formAccion) ?>">
  <?= csrf_field() ?>
  <div class="honeypot"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
  <div class="fila-campos">
    <div class="campo<?= $err('nombre') ?>"><label for="prov-nombre">Nombre *</label><input id="prov-nombre" name="nombre" type="text" value="<?= $val('nombre') ?>" autocomplete="name" required><?= $msg('nombre') ?></div>
    <div class="campo<?= $err('empresa') ?>"><label for="prov-empresa">Empresa *</label><input id="prov-empresa" name="empresa" type="text" value="<?= $val('empresa') ?>" autocomplete="organization" required><?= $msg('empresa') ?></div>
    <div class="campo"><label for="prov-cargo">Cargo</label><input id="prov-cargo" name="cargo" type="text" value="<?= $val('cargo') ?>"></div>
    <div class="campo<?= $err('email') ?>"><label for="prov-email">Correo *</label><input id="prov-email" name="email" type="email" value="<?= $val('email') ?>" autocomplete="email" required><?= $msg('email') ?></div>
    <div class="campo"><label for="prov-telefono">Teléfono</label><input id="prov-telefono" name="telefono" type="tel" value="<?= $val('telefono') ?>" autocomplete="tel"></div>
    <div class="campo"><label for="prov-whatsapp">WhatsApp</label><input id="prov-whatsapp" name="whatsapp" type="tel" value="<?= $val('whatsapp') ?>"></div>
  </div>

  <div class="campo<?= $err('material_texto') ?>">
    <label for="prov-material">Mineral o material que ofreces *</label>
    <input id="prov-material" name="material_texto" type="text" value="<?= $val('material_texto') ?>" placeholder="Ej. bentonita sódica, caolín cerámico, concentrado de cobre" required>
    <?= $msg('material_texto') ?>
  </div>

  <div class="fila-campos">
    <div class="campo<?= $err('destino') ?>"><label for="prov-destino">Ubicación de mina/planta *</label><input id="prov-destino" name="destino" type="text" value="<?= $val('destino') ?>" placeholder="Municipio, estado" required><?= $msg('destino') ?></div>
    <div class="campo"><label for="prov-volumen">Capacidad mensual</label><input id="prov-volumen" name="volumen" type="text" value="<?= $val('volumen') ?>" placeholder="Ej. 2,000 t/mes"></div>
    <?php if (!$formCompacto): ?>
      <div class="campo"><label for="prov-especificaciones">Especificaciones</label><textarea id="prov-especificaciones" name="especificaciones" rows="2" placeholder="Leyes, granulometría, humedad, presentación"><?= $val('especificaciones') ?></textarea></div>
      <div class="campo"><label for="prov-unidad">Documentación disponible</label>
        <select id="prov-unidad" name="unidad">
          <option value="">Selecciona…</option>
          <?php foreach (['Análisis de laboratorio', 'Permisos y concesiones', 'Certificado de calidad', 'Pedimentos de importación', 'Ninguna por ahora'] as $d): ?>
            <option value="<?= $d ?>" <?= ($old['unidad'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
  </div>

  <div class="campo campo--completo<?= $err('mensaje') ?>">
    <label for="prov-mensaje">Cuéntanos de tu operación *</label>
    <textarea id="prov-mensaje" name="mensaje" rows="<?= $formCompacto ? 3 : 4 ?>" placeholder="Tipo de yacimiento, proceso, clientes actuales, condiciones de entrega." required><?= $val('mensaje') ?></textarea>
    <?= $msg('mensaje') ?>
  </div>

  <div class="consentimiento">
    <label class="check<?= $err('consentimiento') ?>"><input type="checkbox" name="consentimiento" value="1" <?= !empty($old['consentimiento']) ? 'checked' : '' ?> required><span>Acepto el <a href="<?= url('/aviso-de-privacidad') ?>" target="_blank" rel="noopener">aviso de privacidad</a>. *</span></label>
    <?= $msg('consentimiento') ?>
  </div>

  <button class="boton boton--primario boton--lg" type="submit"><?= e($formBoton) ?> <?= icon('arrow-right') ?></button>
</form>
