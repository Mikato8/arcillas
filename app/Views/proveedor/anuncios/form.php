<?php
/** Formulario de anuncio del portal (nuevo/editar) en 3 pasos. */
$a = $anuncio;
$val = static fn (string $k, string $defecto = ''): string => e((string) ($old[$k] ?? $a[$k] ?? $defecto));
$sel = static fn (string $k, string $v): string => ((string) ($old[$k] ?? $a[$k] ?? '') === $v) ? 'selected' : '';
$chk = static fn (string $k): string => !empty($old[$k] ?? $a[$k]) ? 'checked' : '';
$err = static fn (string $k): string => isset($errores[$k]) ? ' campo--error' : '';
$msg = static fn (string $k): string => isset($errores[$k]) ? '<span class="mensaje-error">' . e($errores[$k]) . '</span>' : '';
$esNuevo = (int) $a['id'] === 0;
$plan = $resumen['plan'];
$pasos = [1 => 'Tu material', 2 => 'Ubicación y precio', 3 => 'Descripción y publicación'];
$estadoActual = (string) ($old['estado_ubicacion'] ?? $a['estado_ubicacion'] ?? '');
$estadosLista = estados_mexico();
$estadoEnLista = $estadoActual === '' || in_array($estadoActual, $estadosLista, true);
?>
<div class="contenedor">
  <div class="portal-encabezado">
    <div>
      <span class="eyebrow"><?= $esNuevo ? 'Publicar anuncio' : 'Editar anuncio' ?></span>
      <h1><?= $esNuevo ? 'Publica tu oferta en 3 pasos' : 'Actualiza tu anuncio' ?></h1>
      <p class="texto-muted texto-pequeno" style="margin:.2rem 0 0">
        Plan <?= e($plan['nombre']) ?> · <?= (int) $resumen['anuncios_restantes'] ?> espacio(s) disponible(s) ·
        Revisión antes de publicar · <strong>Gratis y sin comisión por contacto</strong>
      </p>
    </div>
    <a class="boton boton--contorno" href="<?= url('/proveedor/anuncios') ?>"><?= icon('arrow-left') ?> Volver</a>
  </div>

  <?php if (!empty($bienvenida)): ?>
    <div class="aviso-exito" style="margin-bottom:1rem">
      <?= icon('sparkles') ?> <strong>¡Bienvenido!</strong> Tu cuenta y tu plan gratuito ya están listos. Solo llena estos 3 pasos y tu anuncio entrará a revisión.
    </div>
  <?php endif; ?>

  <?php if ($errores !== []): ?>
    <div class="aviso-error"><?= icon('alert') ?> Corrige los campos marcados: <?= e(implode(' ', array_slice($errores, 0, 3))) ?></div>
  <?php endif; ?>

  <form class="form-admin form-anuncio" method="post" action="<?= url('/proveedor/anuncios/guardar') ?>" data-wizard>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
    <input type="hidden" name="tipo" value="oferta">

    <div class="wizard-progreso" data-wizard-progreso>
      <?php foreach ($pasos as $numero => $etiqueta): ?>
        <button type="button" class="wizard-progreso__paso<?= $numero === 1 ? ' is-activo' : '' ?>" data-paso-ir="<?= $numero ?>">
          <span><?= $numero ?></span><?= e($etiqueta) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="wizard-pasos">
      <div class="admin-panel wizard-paso" data-paso="1">
        <div class="wizard-paso__cabecera">
          <span class="texto-mono">PASO 1</span>
          <h2>¿Qué material vendes?</h2>
          <p>Con el título y la categoría ya apareces en el buscador. Los demás datos ayudan al comprador a calificar tu oferta.</p>
        </div>
        <div class="fila-campos">
          <div class="campo campo--completo<?= $err('titulo') ?>">
            <label for="a-titulo">Título del anuncio *</label>
            <input id="a-titulo" name="titulo" type="text" maxlength="180" value="<?= $val('titulo') ?>" placeholder="Ej. Caolín cerámico calcinado Al₂O₃ 38 %, 200 t/mes" required>
            <?= $msg('titulo') ?>
          </div>
          <div class="campo<?= $err('categoria_id') ?>">
            <label for="a-categoria">Categoría *</label>
            <select id="a-categoria" name="categoria_id" required>
              <option value="">Selecciona…</option>
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) ($old['categoria_id'] ?? $a['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $msg('categoria_id') ?>
          </div>
          <div class="campo"><label for="a-material">Material específico</label><input id="a-material" name="material_texto" type="text" value="<?= $val('material_texto') ?>" placeholder="Ej. caolín, bentonita sódica"></div>
          <div class="campo"><label for="a-cantidad">Cantidad disponible</label><input id="a-cantidad" name="cantidad" type="text" value="<?= $val('cantidad') ?>" placeholder="Ej. 200"></div>
          <div class="campo"><label for="a-unidad">Unidad</label>
            <select id="a-unidad" name="unidad">
              <?php foreach (['tonelada', 'kg', 'saco', 'big bag', 'contenedor', 'pieza'] as $u): ?>
                <option value="<?= $u ?>" <?= $sel('unidad', $u) ?>><?= ucfirst($u) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo"><label for="a-disponibilidad">Disponibilidad</label>
            <select id="a-disponibilidad" name="disponibilidad">
              <?php foreach (['inmediata' => 'Inmediata', 'programada' => 'Programada', 'bajo_pedido' => 'Bajo pedido', 'agotado' => 'Agotado'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $sel('disponibilidad', $k) ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="admin-panel wizard-paso" data-paso="2">
        <div class="wizard-paso__cabecera">
          <span class="texto-mono">PASO 2</span>
          <h2>¿Dónde está y a qué precio?</h2>
          <p>El estado define tu zona geográfica y en qué mapa de proveedores apareces. El precio es opcional.</p>
        </div>
        <div class="fila-campos">
          <div class="campo<?= $err('estado_ubicacion') ?>">
            <label for="a-estado">Estado de la mina o planta *</label>
            <select id="a-estado" name="estado_ubicacion" required data-wizard-zona>
              <option value="">Selecciona…</option>
              <?php foreach ($estadosLista as $edo): ?>
                <option value="<?= e($edo) ?>" <?= $estadoActual === $edo ? 'selected' : '' ?>><?= e($edo) ?></option>
              <?php endforeach; ?>
              <?php if (!$estadoEnLista): ?>
                <option value="<?= e($estadoActual) ?>" selected><?= e($estadoActual) ?></option>
              <?php endif; ?>
            </select>
            <?= $msg('estado_ubicacion') ?>
          </div>
          <div class="campo"><label for="a-ciudad">Ciudad / municipio</label><input id="a-ciudad" name="ciudad" type="text" value="<?= $val('ciudad') ?>"></div>
          <div class="campo<?= $err('precio') ?>"><label for="a-precio">Precio de referencia (opcional)</label><input id="a-precio" name="precio" type="number" step="0.01" min="0" value="<?= $val('precio') ?>" placeholder="Ej. 4200"><?= $msg('precio') ?></div>
          <div class="campo"><label for="a-moneda">Moneda</label><select id="a-moneda" name="moneda"><option value="MXN" <?= $sel('moneda', 'MXN') ?>>MXN</option><option value="USD" <?= $sel('moneda', 'USD') ?>>USD</option></select></div>
          <div class="campo"><label for="a-incoterm">Incoterm</label>
            <select id="a-incoterm" name="incoterm">
              <option value="">A convenir</option>
              <?php foreach (['EXW', 'FOB', 'CIF', 'DAP', 'DDP', 'En planta', 'Puesto en destino'] as $inc): ?>
                <option value="<?= e($inc) ?>" <?= ($old['incoterm'] ?? $a['incoterm'] ?? '') === $inc ? 'selected' : '' ?>><?= e($inc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo campo--completo">
            <label for="a-imagen">Foto del material o de la mina (opcional, URL https)</label>
            <input id="a-imagen" name="imagen" type="url" value="<?= $val('imagen') ?>" placeholder="https://…">
            <p class="texto-pequeno texto-muted" style="margin:.25rem 0 0">Si no subes foto, usamos el arte de tu zona geográfica.</p>
          </div>
          <?php if ((int) $plan['mostrar_whatsapp'] === 1): ?>
            <div class="campo">
              <label>Contacto</label>
              <label class="check"><input type="checkbox" name="mostrar_whatsapp" value="1" <?= $chk('mostrar_whatsapp') ?>> Mostrar botón de WhatsApp directo (tu plan lo incluye)</label>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="admin-panel wizard-paso" data-paso="3">
        <div class="wizard-paso__cabecera">
          <span class="texto-mono">PASO 3</span>
          <h2>Cuéntale al comprador y publica</h2>
          <p>Con una descripción clara basta. El resumen de la tarjeta se genera solo si lo dejas vacío.</p>
        </div>
        <div class="fila-campos">
          <div class="campo campo--completo<?= $err('descripcion') ?>">
            <label for="a-descripcion">Descripción *</label>
            <textarea id="a-descripcion" name="descripcion" rows="5" placeholder="Composición, granulometría, humedad, empaque, capacidad de entrega y documentación disponible…" required><?= $val('descripcion') ?></textarea>
            <?= $msg('descripcion') ?>
          </div>
          <div class="campo campo--completo<?= $err('resumen') ?>">
            <label for="a-resumen">Resumen para la tarjeta (opcional, máx. 320)</label>
            <textarea id="a-resumen" name="resumen" rows="2" maxlength="320" placeholder="Si lo dejas vacío usamos las primeras líneas de tu descripción."><?= $val('resumen') ?></textarea>
            <?= $msg('resumen') ?>
          </div>
        </div>

        <div class="wizard-preview" data-preview>
          <span class="wizard-preview__etiqueta"><?= icon('eye') ?> Vista previa de tu tarjeta</span>
          <article class="tarjeta anuncio-card wizard-preview__card">
            <div class="anuncio-card__media">
              <img src="<?= e(anuncio_imagen($a)) ?>" alt="" width="640" height="400" data-preview-imagen>
              <span class="anuncio-card__etiquetas"><span class="badge badge--tierra"><?= icon('tag') ?> Oferta</span></span>
            </div>
            <div class="anuncio-card__cuerpo">
              <span class="anuncio-card__categoria" data-preview-categoria><?= e($a['categoria_nombre'] ?? 'Categoría') ?></span>
              <h3 class="anuncio-card__titulo" data-preview-titulo><?= e($a['titulo'] !== '' ? $a['titulo'] : 'Tu título aparecerá aquí') ?></h3>
              <p class="anuncio-card__resumen" data-preview-resumen><?= e($a['resumen'] !== '' ? $a['resumen'] : 'El resumen de tu oferta aparecerá aquí.') ?></p>
              <div class="chips-propiedades">
                <span class="chip" data-preview-zona><?= icon('pin') ?><span data-preview-zona-texto><?= e($a['estado_ubicacion'] !== '' ? $a['estado_ubicacion'] : 'Tu zona') ?></span></span>
              </div>
            </div>
          </article>
          <p class="texto-pequeno texto-muted sin-margen" style="margin-top:.6rem">Así se verá en el listado de anuncios y en tu zona.</p>
        </div>

        <div class="aviso-info">
          <?= icon('shield') ?> Al guardar, el anuncio entra a revisión editorial. Se publica con la vigencia de tu plan
          <strong><?= e($plan['nombre']) ?></strong> (<?= (int) $plan['duracion_dias'] ?> días) y puedes editarlo o retirarlo cuando quieras.
        </div>

        <button class="boton boton--primario boton--lg" type="submit"><?= icon('save') ?> <?= $esNuevo ? 'Enviar a revisión' : 'Guardar cambios' ?></button>
      </div>
    </div>

    <div class="wizard-nav" data-wizard-nav>
      <button class="boton boton--contorno" type="button" data-wizard-atras><?= icon('arrow-left') ?> Atrás</button>
      <span class="texto-pequeno texto-muted">Paso <b data-wizard-actual>1</b> de <?= count($pasos) ?></span>
      <button class="boton boton--primario" type="button" data-wizard-siguiente>Continuar <?= icon('arrow-right') ?></button>
    </div>

    <div class="fila" style="margin-top:.4rem">
      <a class="boton boton--contorno" href="<?= url('/proveedor/anuncios') ?>">Cancelar</a>
      <span class="texto-pequeno texto-muted">Tus datos de empresa ya están precargados. No necesitas llenar nada más.</span>
    </div>
  </form>
</div>

<script>
(() => {
  const form = document.querySelector('[data-wizard]');
  if (!form) return;
  const pasos = Array.from(form.querySelectorAll('[data-paso]'));
  const botones = Array.from(form.querySelectorAll('[data-paso-ir]'));
  const atras = form.querySelector('[data-wizard-atras]');
  const siguiente = form.querySelector('[data-wizard-siguiente]');
  const contador = form.querySelector('[data-wizard-actual]');
  let actual = 1;
  form.classList.add('wizard-activo');

  const camposDe = (n) => Array.from(pasos[n - 1].querySelectorAll('input, select, textarea'))
    .filter((campo) => !campo.disabled && campo.type !== 'hidden');

  const validarPaso = (n) => {
    for (const campo of camposDe(n)) {
      if (!campo.checkValidity()) {
        return campo;
      }
    }
    return null;
  };

  const mostrar = (n) => {
    actual = Math.min(pasos.length, Math.max(1, n));
    pasos.forEach((paso) => { paso.hidden = Number(paso.dataset.paso) !== actual; });
    botones.forEach((boton) => boton.classList.toggle('is-activo', Number(boton.dataset.pasoIr) === actual));
    if (contador) contador.textContent = String(actual);
    if (atras) atras.disabled = actual === 1;
    if (siguiente) siguiente.hidden = actual === pasos.length;
    form.dataset.pasoActual = String(actual);
  };

  const avanzar = () => {
    const invalido = validarPaso(actual);
    if (invalido) {
      invalido.reportValidity();
      return;
    }
    mostrar(actual + 1);
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  siguiente?.addEventListener('click', avanzar);
  atras?.addEventListener('click', () => { mostrar(actual - 1); form.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  botones.forEach((boton) => boton.addEventListener('click', () => {
    const destino = Number(boton.dataset.pasoIr);
    if (destino <= actual) { mostrar(destino); return; }
    for (let paso = actual; paso < destino; paso++) {
      const invalido = validarPaso(paso);
      if (invalido) { mostrar(paso); invalido.reportValidity(); return; }
    }
    mostrar(destino);
  }));

  form.addEventListener('submit', (evento) => {
    for (let paso = 1; paso <= pasos.length; paso++) {
      const invalido = validarPaso(paso);
      if (invalido) {
        evento.preventDefault();
        mostrar(paso);
        requestAnimationFrame(() => invalido.reportValidity());
        return;
      }
    }
  });

  // Vista previa en vivo de la tarjeta.
  const titulo = form.querySelector('[data-preview-titulo]');
  const resumen = form.querySelector('[data-preview-resumen]');
  const zonaTexto = form.querySelector('[data-preview-zona-texto]');
  const categoria = form.querySelector('[data-preview-categoria]');
  const campoCategoria = form.querySelector('[name="categoria_id"]');
  const campoEstado = form.querySelector('[name="estado_ubicacion"]');
  const campoDescripcion = form.querySelector('[name="descripcion"]');
  const campoResumen = form.querySelector('[name="resumen"]');
  const campoImagen = form.querySelector('[name="imagen"]');
  const imagen = form.querySelector('[data-preview-imagen]');

  const actualizar = () => {
    const t = form.querySelector('[name="titulo"]')?.value.trim();
    if (titulo) titulo.textContent = t || 'Tu título aparecerá aquí';
    const r = campoResumen?.value.trim() || campoDescripcion?.value.trim() || '';
    if (resumen) resumen.textContent = r ? r.slice(0, 120) + (r.length > 120 ? '…' : '') : 'El resumen de tu oferta aparecerá aquí.';
    const estado = campoEstado?.value;
    if (zonaTexto) zonaTexto.textContent = estado || 'Tu zona';
    const opcion = campoCategoria?.selectedOptions?.[0];
    if (categoria) categoria.textContent = opcion && opcion.value ? opcion.textContent.trim() : 'Categoría';
    const url = campoImagen?.value.trim();
    if (imagen && url && /^https?:\/\//.test(url)) imagen.src = url;
  };
  form.querySelectorAll('input, select, textarea').forEach((campo) => {
    campo.addEventListener('input', actualizar);
    campo.addEventListener('change', actualizar);
  });
  actualizar();
  const conError = form.querySelector('.campo--error');
  const pasoError = conError?.closest('[data-paso]')?.dataset.paso;
  mostrar(pasoError ? Number(pasoError) : 1);
})();
</script>
