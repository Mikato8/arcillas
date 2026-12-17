<?php
/** Login del portal de proveedores. */
$val = static fn (string $k): string => e((string) ($old[$k] ?? ''));
?>
<div class="portal-auth">
  <div class="tarjeta portal-auth__card">
    <span class="eyebrow">Portal de proveedores</span>
    <h1 style="font-size:1.7rem;margin:.4rem 0 .3rem">Inicia sesión</h1>
    <p class="texto-muted texto-pequeno" style="margin-top:0">Administra tus anuncios de minerales, revisa contactos y cambia de plan.</p>

    <?php if (!empty($errores['general'])): ?>
      <div class="aviso-error"><?= icon('alert') ?> <?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('/proveedor/login') ?>" class="formulario">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next ?? '') ?>">
      <div class="campo"><label for="p-email">Correo</label><input id="p-email" name="email" type="email" value="<?= $val('email') ?>" autocomplete="email" required></div>
      <div class="campo"><label for="p-password">Contraseña</label><input id="p-password" name="password" type="password" autocomplete="current-password" required></div>
      <button class="boton boton--primario boton--bloque" type="submit"><?= icon('logout') ?> Entrar</button>
    </form>

    <div class="portal-auth__pie">
      <p class="texto-pequeno">¿Aún no tienes cuenta? <a href="<?= url('/publicar') ?>">Registra tu mina y publica gratis</a>.</p>
      <p class="texto-pequeno texto-muted">¿Olvidaste tu contraseña? Escríbenos a <a href="mailto:<?= e(setting('empresa_email', 'contacto@arcillas.mx')) ?>"><?= e(setting('empresa_email', 'contacto@arcillas.mx')) ?></a>.</p>
    </div>
  </div>

  <aside class="portal-auth__aside">
    <h2>Publica tus minerales</h2>
    <ul class="lista-check">
      <li><?= icon('check') ?> Tu oferta aparece en el buscador y en la ficha del material.</li>
      <li><?= icon('check') ?> Recibes los contactos de compradores en tu correo.</li>
      <li><?= icon('check') ?> Estadísticas de visitas y contactos por anuncio.</li>
      <li><?= icon('check') ?> Empieza gratis, sin comisión por contacto.</li>
    </ul>
    <a class="boton boton--claro" href="<?= url('/anunciate') ?>"><?= marketplace_gratis() ? 'Publicar gratis' : 'Ver planes y precios' ?></a>
  </aside>
</div>
