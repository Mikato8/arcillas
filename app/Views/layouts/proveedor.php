<?php
/** Layout del portal de proveedores. @var string $content */
$cuenta = $cuenta ?? App\Core\SupplierAuth::cuenta() ?? [];
$ruta = App\Core\Request::path();
$links = [
    ['/proveedor', 'Panel', 'home'],
    ['/proveedor/anuncios', 'Mis anuncios', 'megaphone'],
    ['/proveedor/planes', 'Planes', 'tag'],
    ['/proveedor/perfil', 'Perfil', 'settings'],
];
$esActivo = static function (string $base) use ($ruta): string {
    if ($base === '/proveedor') {
        return $ruta === '/proveedor' ? 'is-active' : '';
    }
    return str_starts_with($ruta, $base) ? 'is-active' : '';
};
$logueado = $cuenta !== [] && !empty($cuenta['id']);
?>
<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($meta['titulo'] ?? 'Portal de proveedores · Arcillas MX') ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="icon" href="<?= url('/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="portal-body">
  <header class="portal-topbar">
    <div class="contenedor portal-topbar__interior">
      <a class="marca" href="<?= url('/proveedor') ?>" aria-label="Portal de proveedores, inicio">
        <img class="marca__simbolo" src="<?= url('/assets/img/marca.svg') ?>" alt="" width="42" height="42">
        <span class="marca__texto">
          <span class="marca__nombre">Arcillas MX</span>
          <span class="marca__bajada">Portal de proveedores</span>
        </span>
      </a>
      <?php if ($logueado): ?>
        <nav class="portal-nav" aria-label="Navegación del portal">
          <?php foreach ($links as [$href, $label, $icono]): ?>
            <a class="<?= $esActivo($href) ?>" href="<?= url($href) ?>"><?= icon($icono) ?> <?= e($label) ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <div class="portal-acciones">
        <a class="boton boton--fantasma boton--sm" href="<?= url('/') ?>" target="_blank" rel="noopener"><?= icon('globe') ?> Ver sitio</a>
        <?php if ($logueado): ?>
          <form method="post" action="<?= url('/proveedor/logout') ?>" style="margin:0">
            <?= csrf_field() ?>
            <button class="boton boton--contorno boton--sm" type="submit"><?= icon('logout') ?> Salir</button>
          </form>
        <?php else: ?>
          <a class="boton boton--primario boton--sm" href="<?= url('/proveedor/login') ?>"><?= icon('logout') ?> Iniciar sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <main class="portal-main">
    <div class="contenedor">
      <?php if (!empty($flash_ok)): ?><div class="aviso-exito" style="margin-bottom:1.2rem"><?= icon('check') ?> <?= e($flash_ok) ?></div><?php endif; ?>
      <?php if (!empty($flash_error)): ?><div class="aviso-error" style="margin-bottom:1.2rem"><?= icon('alert') ?> <?= e($flash_error) ?></div><?php endif; ?>
      <?= $content ?>
    </div>
  </main>
  <footer class="portal-footer">
    <div class="contenedor">
      <span>© <?= date('Y') ?> <?= e(empresa_nombre()) ?> · Portal de proveedores</span>
      <span class="fila">
        <a href="<?= url('/anunciate') ?>">Planes y publicación</a>
        <a href="<?= url('/terminos') ?>">Términos</a>
        <a href="<?= url('/aviso-de-privacidad') ?>">Aviso de privacidad</a>
      </span>
    </div>
  </footer>
</body>
</html>
