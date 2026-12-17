<?php
/**
 * Formulario de registro de comprador / requerimiento de compra.
 * Reutilizado por /soy-comprador y por /industrias.
 *
 * @var string $formAccion
 * @var array<string,mixed> $old
 * @var array<string,string> $errores
 * @var string $formBoton
 * @var string $formId
 * @var array<int,array<string,mixed>> $industrias
 * @var string $industriaSeleccionada slug preseleccionado
 * @var string $materialPrefill
 */
$formAccion = $formAccion ?? url('/soy-comprador');
$formBoton = $formBoton ?? 'Enviar requerimiento';
$formId = $formId ?? '';
$industrias = is_array($industrias ?? null) ? $industrias : [];
$industriaSeleccionada = (string) ($industriaSeleccionada ?? '');
$materialPrefill = (string) ($materialPrefill ?? '');
$old = is_array($old ?? null) ? $old : [];
$errores = is_array($errores ?? null) ? $errores : [];
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $defecto));
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
$industriaActual = (string) ($old['industria'] ?? $industriaSeleccionada);
?>
<form<?= $formId !== '' ? ' id="' . e($formId) . '"' : '' ?> class="formulario tarjeta formulario-comprador" style="padding:1.5rem" method="post" action="<?= e($formAccion) ?>">
  <?= csrf_field() ?>
  <div class="honeypot"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

  <h2 style="font-size:1.05rem;margin:0">Datos de contacto</h2>
  <div class="fila-campos">
    <div class="campo<?= $err('nombre') ?>"><label for="comp-nombre">Nombre *</label><input id="comp-nombre" name="nombre" type="text" value="<?= $val('nombre') ?>" autocomplete="name" required><?= $msg('nombre') ?></div>
    <div class="campo<?= $err('empresa') ?>"><label for="comp-empresa">Empresa *</label><input id="comp-empresa" name="empresa" type="text" value="<?= $val('empresa') ?>" autocomplete="organization" required><?= $msg('empresa') ?></div>
    <div class="campo"><label for="comp-cargo">Cargo</label><input id="comp-cargo" name="cargo" type="text" value="<?= $val('cargo') ?>"></div>
    <div class="campo<?= $err('email') ?>"><label for="comp-email">Correo *</label><input id="comp-email" name="email" type="email" value="<?= $val('email') ?>" autocomplete="email" required><?= $msg('email') ?></div>
    <div class="campo"><label for="comp-telefono">Teléfono</label><input id="comp-telefono" name="telefono" type="tel" value="<?= $val('telefono') ?>" autocomplete="tel"></div>
    <div class="campo"><label for="comp-whatsapp">WhatsApp</label><input id="comp-whatsapp" name="whatsapp" type="tel" value="<?= $val('whatsapp') ?>"></div>
  </div>

  <h2 style="font-size:1.05rem;margin:.5rem 0 0">Requerimiento</h2>
  <div class="campo">
    <label for="comp-industria">Industria / aplicación</label>
    <select id="comp-industria" name="industria">
      <option value="">Selecciona…</option>
      <?php foreach ($industrias as $ind): ?>
        <option value="<?= e((string) $ind['slug']) ?>" <?= $industriaActual === (string) $ind['slug'] ? 'selected' : '' ?>><?= e((string) $ind['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <span class="ayuda">Opcional: nos ayuda a dirigir tu requerimiento al especialista correcto.</span>
  </div>

  <div class="campo<?= $err('material_texto') ?>">
    <label for="comp-material">Mineral o material *</label>
    <input id="comp-material" name="material_texto" type="text" value="<?= $val('material_texto', $materialPrefill) ?>" placeholder="Ej. caolín cerámico Al₂O₃ ≥ 36 %, bentonita sódica" required>
    <?= $msg('material_texto') ?>
  </div>
  <div class="fila-campos">
    <div class="campo<?= $err('volumen') ?>"><label for="comp-volumen">Volumen estimado *</label><input id="comp-volumen" name="volumen" type="text" value="<?= $val('volumen') ?>" placeholder="Ej. 50 t/mes" required><?= $msg('volumen') ?></div>
    <div class="campo"><label for="comp-unidad">Unidad</label>
      <select id="comp-unidad" name="unidad"><?php foreach (['tonelada', 'kg', 'saco', 'big bag', 'contenedor'] as $u): ?><option value="<?= $u ?>" <?= ($old['unidad'] ?? '') === $u ? 'selected' : '' ?>><?= ucfirst($u) ?></option><?php endforeach; ?></select>
    </div>
    <div class="campo"><label for="comp-destino">Destino / planta</label><input id="comp-destino" name="destino" type="text" value="<?= $val('destino') ?>"></div>
    <div class="campo"><label for="comp-frecuencia">Frecuencia</label>
      <select id="comp-frecuencia" name="frecuencia"><?php foreach (['Única', 'Mensual', 'Trimestral', 'Semestral', 'Anual', 'Por definir'] as $f): ?><option value="<?= $f ?>" <?= ($old['frecuencia'] ?? '') === $f ? 'selected' : '' ?>><?= $f ?></option><?php endforeach; ?></select>
    </div>
  </div>
  <div class="campo campo--completo">
    <label for="comp-especificaciones">Especificaciones</label>
    <textarea id="comp-especificaciones" name="especificaciones" rows="3" placeholder="Composición, granulometría, humedad, blancura, refractariedad, empaque…"><?= $val('especificaciones') ?></textarea>
  </div>
  <div class="campo campo--completo">
    <label for="comp-mensaje">Contexto del proceso</label>
    <textarea id="comp-mensaje" name="mensaje" rows="3" placeholder="Producto que fabricas, restricciones técnicas, fechas de entrega."><?= $val('mensaje') ?></textarea>
  </div>
  <div class="consentimiento">
    <label class="check<?= $err('consentimiento') ?>"><input type="checkbox" name="consentimiento" value="1" <?= !empty($old['consentimiento']) ? 'checked' : '' ?> required><span>Acepto el <a href="<?= url('/aviso-de-privacidad') ?>" target="_blank" rel="noopener">aviso de privacidad</a>. *</span></label>
    <?= $msg('consentimiento') ?>
  </div>
  <button class="boton boton--primario boton--lg" type="submit"><?= e($formBoton) ?> <?= icon('arrow-right') ?></button>
</form>
