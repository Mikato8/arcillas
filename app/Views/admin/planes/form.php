<?php
/** Admin · formulario de plan. */
$p = $plan;
$val = static fn (string $k, string $defecto = ''): string => e((string) ($p[$k] ?? $defecto));
$chk = static fn (string $k): string => !empty($p[$k]) ? 'checked' : '';
?>
<form class="form-admin" method="post" action="<?= url('/admin/planes/guardar') ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
  <div class="admin-panel">
    <h2><?= (int) $p['id'] > 0 ? 'Editar plan' : 'Nuevo plan' ?></h2>
    <div class="fila-campos">
      <div class="campo"><label for="pl-nombre">Nombre *</label><input id="pl-nombre" name="nombre" type="text" value="<?= $val('nombre') ?>" required></div>
      <div class="campo"><label for="pl-slug">Slug *</label><input id="pl-slug" name="slug" type="text" value="<?= $val('slug') ?>" placeholder="basico" required></div>
      <div class="campo"><label for="pl-precio">Precio *</label><input id="pl-precio" name="precio" type="number" step="0.01" min="0" value="<?= e((string) $p['precio']) ?>" required></div>
      <div class="campo"><label for="pl-moneda">Moneda</label><select id="pl-moneda" name="moneda"><option value="MXN" <?= $val('moneda') === 'MXN' ? 'selected' : '' ?>>MXN</option><option value="USD" <?= $val('moneda') === 'USD' ? 'selected' : '' ?>>USD</option></select></div>
      <div class="campo"><label for="pl-duracion">Duración (días) *</label><input id="pl-duracion" name="duracion_dias" type="number" min="1" value="<?= (int) $p['duracion_dias'] ?>" required></div>
      <div class="campo"><label for="pl-anuncios">Máx. anuncios *</label><input id="pl-anuncios" name="max_anuncios" type="number" min="1" value="<?= (int) $p['max_anuncios'] ?>" required></div>
      <div class="campo"><label for="pl-destacados">Máx. destacados</label><input id="pl-destacados" name="max_destacados" type="number" min="0" value="<?= (int) $p['max_destacados'] ?>"></div>
      <div class="campo"><label for="pl-prioridad">Prioridad en listado</label><input id="pl-prioridad" name="prioridad" type="number" min="0" value="<?= (int) $p['prioridad'] ?>"></div>
      <div class="campo"><label for="pl-orden">Orden</label><input id="pl-orden" name="orden" type="number" value="<?= (int) $p['orden'] ?>"></div>
      <div class="campo">
        <label>Inclusiones</label>
        <label class="check"><input type="checkbox" name="mostrar_whatsapp" value="1" <?= $chk('mostrar_whatsapp') ?>> WhatsApp directo</label>
        <label class="check"><input type="checkbox" name="activo" value="1" <?= $chk('activo') ?>> Activo</label>
        <label class="check"><input type="checkbox" name="es_demo" value="1" <?= $chk('es_demo') ?>> Dato demo</label>
      </div>
      <div class="campo campo--completo"><label for="pl-descripcion">Descripción</label><textarea id="pl-descripcion" name="descripcion" rows="2"><?= $val('descripcion') ?></textarea></div>
      <div class="campo campo--completo"><label for="pl-incluye">Incluye (beneficios separados por ·)</label><input id="pl-incluye" name="incluye" type="text" value="<?= $val('incluye') ?>" placeholder="Soporte prioritario · Estadísticas · ..."></div>
    </div>
  </div>
  <div class="fila">
    <button class="boton boton--primario" type="submit"><?= icon('save') ?> Guardar</button>
    <a class="boton boton--contorno" href="<?= url('/admin/planes') ?>">Cancelar</a>
  </div>
</form>
