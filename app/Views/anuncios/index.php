<?php
/** Listado público de anuncios. */
$activos = [];
if (($filtros['q'] ?? '') !== '') {
    $activos[] = 'Buscar: “' . $filtros['q'] . '”';
}
if (($filtros['categoria'] ?? '') !== '') {
    $activos[] = 'Categoría seleccionada';
}
if (($filtros['tipo'] ?? '') !== '') {
    $activos[] = $filtros['tipo'] === 'oferta' ? 'Ofertas' : 'Requerimientos';
}
if (($filtros['ubicacion'] ?? '') !== '') {
    $activos[] = 'Ubicación: ' . $filtros['ubicacion'];
}
if (($filtros['zona'] ?? '') !== '') {
    $zonaActiva = zona_por_slug($filtros['zona']);
    if ($zonaActiva !== null) {
        $activos[] = 'Zona: ' . $zonaActiva['nombre'];
    }
}
?>
<div class="contenedor">
  <nav class="migajas" aria-label="Ruta">
    <a href="<?= url('/') ?>">Inicio</a><span class="sep">/</span><span>Anuncios</span>
  </nav>
</div>

<section class="seccion seccion--ajustada" style="padding-top:1rem">
  <div class="contenedor">
    <div class="encabezado-seccion" style="margin-bottom:1.4rem">
      <div class="encabezado-seccion__texto">
        <span class="eyebrow">Marketplace mina → comprador</span>
        <h1 style="font-size:clamp(1.7rem,3vw,2.3rem);margin-bottom:.4rem"><?= e($titulo) ?></h1>
        <p>Ofertas publicadas por minas, plantas y distribuidores, y requerimientos de compradores. Contacta directo al proveedor o pide una muestra.</p>
      </div>
      <a class="boton boton--primario" href="<?= url('/publicar') ?>"><?= icon('megaphone') ?> Publicar gratis</a>
    </div>

    <div class="anuncio-invitacion">
      <div class="anuncio-invitacion__icono"><?= icon('megaphone') ?></div>
      <div>
        <strong>¿Vendes minerales? Publica gratis en 3 pasos</strong>
        <p>Crea tu cuenta, elige tu estado y describe el material. Sin comisión por contacto.</p>
      </div>
      <a class="boton boton--primario boton--sm" href="<?= url('/publicar') ?>">Empezar ahora <?= icon('arrow-right') ?></a>
    </div>

    <div class="layout-busqueda">
      <aside class="panel-filtros" aria-label="Filtros de anuncios">
        <form method="get" action="<?= url('/anuncios') ?>">
          <h3>Buscar</h3>
          <div class="filtro-rango">
            <input type="search" name="q" value="<?= e($filtros['q'] ?? '') ?>" placeholder="Caolín, bentonita, cobre…" aria-label="Buscar anuncios">
          </div>

          <h3>Tipo</h3>
          <div class="grupo-filtro">
            <label><input type="radio" name="tipo" value="" <?= empty($filtros['tipo']) ? 'checked' : '' ?>> Todos</label>
            <label><input type="radio" name="tipo" value="oferta" <?= ($filtros['tipo'] ?? '') === 'oferta' ? 'checked' : '' ?>> Ofertas de proveedores</label>
            <label><input type="radio" name="tipo" value="requerimiento" <?= ($filtros['tipo'] ?? '') === 'requerimiento' ? 'checked' : '' ?>> Requerimientos de compradores</label>
          </div>

          <h3>Categoría</h3>
          <div class="grupo-filtro">
            <label><input type="radio" name="categoria" value="" <?= empty($filtros['categoria']) ? 'checked' : '' ?>> Todas</label>
            <?php foreach ($categorias as $cat): ?>
              <label><input type="radio" name="categoria" value="<?= e($cat['slug']) ?>" <?= ($filtros['categoria'] ?? '') === $cat['slug'] ? 'checked' : '' ?>> <?= e($cat['nombre']) ?></label>
            <?php endforeach; ?>
          </div>

          <h3>Zona geográfica</h3>
          <select name="zona" style="width:100%;padding:.55rem;border:1px solid var(--linea-fuerte);border-radius:8px;background:#fff">
            <option value="">Todas las zonas</option>
            <?php foreach (($zonas ?? []) as $zonaOpcion): ?>
              <option value="<?= e($zonaOpcion['slug']) ?>" <?= ($filtros['zona'] ?? '') === $zonaOpcion['slug'] ? 'selected' : '' ?>><?= e($zonaOpcion['nombre']) ?> (<?= (int) $zonaOpcion['total'] ?>)</option>
            <?php endforeach; ?>
          </select>

          <h3>Ubicación</h3>
          <div class="filtro-rango">
            <input type="text" name="ubicacion" value="<?= e($filtros['ubicacion'] ?? '') ?>" placeholder="Estado o región" aria-label="Ubicación">
          </div>
          <p class="texto-pequeno" style="margin:.6rem 0 0"><a class="enlace-flecha" href="<?= url('/zonas') ?>">Ver mapa de zonas <?= icon('arrow-right') ?></a></p>

          <input type="hidden" name="orden" value="<?= e($filtros['orden'] ?? 'relevancia') ?>">
          <div class="fila" style="margin-top:1.2rem">
            <button class="boton boton--primario boton--bloque" type="submit"><?= icon('filter') ?> Aplicar filtros</button>
          </div>
          <?php if ($activos !== []): ?>
            <p class="texto-pequeno texto-muted" style="margin:.7rem 0 0">Filtros activos: <?= e(implode(' · ', $activos)) ?></p>
            <a class="enlace-flecha texto-pequeno" href="<?= url('/anuncios') ?>">Limpiar filtros</a>
          <?php endif; ?>
        </form>
      </aside>

      <div>
        <div class="resultados-cabecera">
          <p><strong><?= num($resultado['total']) ?></strong> anuncios encontrados</p>
          <form method="get" action="<?= url('/anuncios') ?>" class="orden-select">
            <?php foreach (['q', 'categoria', 'tipo', 'ubicacion'] as $nombreFiltro): ?>
              <?php if (($filtros[$nombreFiltro] ?? '') !== ''): ?>
                <input type="hidden" name="<?= e($nombreFiltro) ?>" value="<?= e((string) $filtros[$nombreFiltro]) ?>">
              <?php endif; ?>
            <?php endforeach; ?>
            <label for="orden">Ordenar por</label>
            <select id="orden" name="orden" onchange="this.form.submit()">
              <option value="relevancia" <?= ($filtros['orden'] ?? '') === 'relevancia' ? 'selected' : '' ?>>Relevancia</option>
              <option value="recientes" <?= ($filtros['orden'] ?? '') === 'recientes' ? 'selected' : '' ?>>Más recientes</option>
              <option value="precio" <?= ($filtros['orden'] ?? '') === 'precio' ? 'selected' : '' ?>>Menor precio</option>
              <option value="vistos" <?= ($filtros['orden'] ?? '') === 'vistos' ? 'selected' : '' ?>>Más vistos</option>
            </select>
          </form>
        </div>

        <?php if ($resultado['items'] === []): ?>
          <div class="tarjeta" style="padding:2.4rem;text-align:center">
            <h3 style="margin-top:0">Aún no hay anuncios con esos filtros</h3>
            <p class="texto-muted">Prueba con otra categoría o publica tu oferta para aparecer aquí.</p>
            <a class="boton boton--primario" href="<?= url('/anunciate') ?>">Publicar un anuncio</a>
          </div>
        <?php else: ?>
          <div class="grid grid--3">
            <?php foreach ($resultado['items'] as $anuncio): ?>
              <?php require APP_BASE . '/app/Views/partials/anuncio-card.php'; ?>
            <?php endforeach; ?>
          </div>
          <?php
          $pagina = $resultado['pagina'];
          $paginas = $resultado['paginas'];
          require APP_BASE . '/app/Views/partials/paginacion.php';
          ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
