# Despliegue en Hostinger

Este documento describe cómo está desplegado Arcillas MX y cómo reproducir/actualizar
la instalación. No contiene contraseñas: las credenciales reales viven en
`.deploy.env` (SSH) y `.env` (aplicación), ambos fuera de Git.

## 1. Estado actual

| Dato | Valor |
|---|---|
| Plan | Hostinger Business Web Hosting (cuenta `u771496034`) |
| Servidor | `45.93.101.150` |
| SSH | puerto `65002`, usuario `u771496034` (clave/password) |
| Dominio | `arcillas.mx` (DNS y SSL activos; verificado 2026-11-11) |
| Docroot | `~/domains/arcillas.mx/public_html` |
| PHP del servidor | 8.3.36 (CLI verificado) |
| Base de datos | `u771496034_Arcillas` (MariaDB 11.8) |
| Usuario MySQL | `u771496034_Arcillas` (solo localhost del servidor) |

La carpeta `public_html` contiene **todo el proyecto** (no solo `public/`), igual que en
desarrollo: `index.php` y `assets/` en la raíz, con `app/`, `config/`, `database/`,
`tools/`, `storage/` como hermanos. El `.htaccess` bloquea el acceso web a los
directorios internos y a `.env`.

## 2. Despliegue automatizado

```bash
cd arcillas
./tools/deploy.sh            # rsync + .env + permisos + estado de BD
./tools/deploy.sh --status   # solo consulta conteos remotos
./tools/deploy.sh --seed     # re-siembra el catálogo demo en remoto
```

`.deploy.env` (no versionado) define:

```dotenv
HOSTINGER_HOST=45.93.101.150
HOSTINGER_PORT=65002
HOSTINGER_USER=u771496034
HOSTINGER_PASS=...
REMOTE_DIR=domains/floralwhite-meerkat-876567.hostingersite.com/public_html
SITE_URL=https://floralwhite-meerkat-876567.hostingersite.com
```

El script:

1. rsync de `public/` al docroot.
2. rsync de `app/`, `config/`, `database/`, `tools/`, `docs/` como hermanos.
3. Sube `.env.production` como `.env` con permisos `600`.
4. Crea `storage/{logs,cache,uploads}` y `public/uploads/materiales`, ajusta permisos
   (`755` directorios, `644` archivos, `775` storage/uploads, `600` `.env`).
5. Ejecuta `php tools/migrate.php --status` en el servidor para verificar PHP y BD.

### Importante: permisos

LiteSpeed necesita leer `.htaccess`, `index.php` y los assets. Si un archivo sube con
`600`, el rewrite no se aplica y las rutas amigables devuelven 404 aunque `/` funcione.
El script ya normaliza permisos; si despliegas a mano:

```bash
find . -type d -exec chmod 755 {} \;
find . -type f -not -name '.env' -exec chmod 644 {} \;
chmod -R 775 storage public/uploads
chmod 600 .env
```

## 3. Base de datos

- La base y el usuario ya existen en hPanel (MySQL remoto).
- El acceso desde internet está bloqueado; se administra por SSH o por un túnel:

```bash
# túnel local 3307 → MySQL del servidor
ssh -p 65002 -L 3307:127.0.0.1:3306 u771496034@45.93.101.150 -N
```

- Migración y siembra (desde el servidor o por el túnel):

```bash
php tools/migrate.php --fresh --seed   # BORRA TODO: solo primera instalación
php tools/migrate.php --seed           # crea tablas si faltan y siembra
php database/seed.php --force          # actualiza catálogo demo sin borrar leads
php tools/migrate.php --status
```

- El esquema es idempotente (`CREATE TABLE IF NOT EXISTS`). El catálogo se puede
  regenerar con `php tools/generar_seed_sql.php` y `database/seed.sql` es portable.

## 4. Correo (activo)

El buzón `contacto@arcillas.mx` está configurado y el sitio envía por SMTP de Hostinger:

```dotenv
MAIL_DRIVER=smtp
SMTP_HOST=smtp.hostinger.com
SMTP_PORT=465
SMTP_SECURE=ssl
SMTP_USER=contacto@arcillas.mx
SMTP_PASS=<contraseña del buzón, solo en .env>
MAIL_TO=contacto@arcillas.mx
```

- Notificación interna y acuse al interesado salen con alternativa texto/HTML.
- Verificado el 2026-11-11: ambos correos llegan a INBOX y las cabeceras muestran
  `spf=pass`, `dkim=pass (selector hostingermail-a)` y `dmarc=pass (p=none)`.
- Los leads se guardan en MySQL aunque el correo falle; los errores SMTP quedan en
  `storage/logs/app-*.log` y los envíos correctos se registran como `SMTP enviado`.

Rotación de contraseña: cámbiala en hPanel → Correos, actualiza `SMTP_PASS` en
`.env.production`, redespliega y verifica un formulario. Si el buzón se desactiva,
el sitio sigue capturando leads (puedes volver temporalmente a `MAIL_DRIVER=log`).

## 5. Dominio `arcillas.mx`

El dominio `arcillas.mx` ya está agregado en hPanel, su DNS resuelve a Hostinger y el
SSL está activo: HTTP y `www` redirigen a `https://arcillas.mx`.

1. En hPanel → Sitios web, asocia `arcillas.mx` y `www.arcillas.mx` al plan (ya hecho).
2. En el registrador del dominio (Registrar.eu) configura los nameservers de Hostinger
   (`ns1.dns-parking.com` / `ns2.dns-parking.com`) o un registro `A`.
3. Espera la propagación (puede tardar de minutos a horas).
4. Emite/activa el SSL en hPanel → SSL; el `.htaccess` ya fuerza HTTPS y redirige `www`.
5. Verifica `https://arcillas.mx/`, `/robots.txt`, `/sitemap.xml` y una ficha.
6. `APP_URL` ya está en `https://arcillas.mx`; el canonical/OG se generan con ella.

### Nota sobre `robots.txt`

Hostinger sirve su propio `/robots.txt` desde el edge (hcdn) mientras el sitio está en
el hostname de preview: actualmente responde `User-agent: Googlebot / Disallow: /`, por
encima del `robots.txt` dinámico de la aplicación (`PageController::robots`). Antes de
publicar, activa la visibilidad en buscadores en hPanel (Sitio web → Avanzado/SEO) y
verifica con `curl -s https://arcillas.mx/robots.txt`; debe mostrar `Allow: /`,
`Disallow: /admin` y la línea `Sitemap:`. El `sitemap.xml` sí lo genera la app.

## 6. Verificación posterior al despliegue

```bash
BASE=https://floralwhite-meerkat-876567.hostingersite.com
for u in / /materiales /materiales/caolin-ceramico-grado-1 /calculadoras \
         /calculadoras/umf-esmalte /proveedores /industrias /contacto \
         /admin/login /sitemap.xml /robots.txt; do
  echo "$u $(curl -s -o /dev/null -w '%{http_code}' "$BASE$u")"
done
# Protecciones esperadas: 403 en /app/bootstrap.php, /.env, /database/seed.sql, /tools/
```

Resultado esperado: `200` en rutas públicas, `404` en slugs inexistentes, `403` en
rutas internas. El login de admin debe redirigir a `/admin` y el dashboard responder 200.

## 7. Solución de problemas

| Síntoma | Causa probable | Acción |
|---|---|---|
| `/` carga pero `/materiales` da 404 | `.htaccess` sin permisos de lectura o rewrite deshabilitado | `chmod 644 .htaccess`; revisar que `mod_rewrite` esté activo |
| Todo da 404 | docroot incorrecto o falta `index.php` | confirmar `REMOTE_DIR` y que exista `index.php` |
| Error 500 | excepción PHP / BD inaccesible | revisar `storage/logs/app-*.log`; poner `APP_DEBUG=true` temporalmente |
| Fichas sin imágenes | faltan permisos en `public/uploads` | `chmod -R 775 public/uploads` |
| Correos no llegan | SMTP mal configurado o buzón desactivado | revisar `storage/logs/app-*.log`, credenciales y que el buzón exista |
| Cambios no se ven | caché de assets (`?v=APP_VERSION`) | subir `APP_VERSION` y redesplegar |
| Login bloqueado | rate limit de 8 intentos/15 min | esperar o borrar `storage/cache/rl-login-*.json` |
| BD vacía tras migrar | se ejecutó `--fresh` sin `--seed` | `php database/seed.php --force` |

## 8. Respaldos y mantenimiento

```bash
# Respaldo de base (desde el servidor)
mysqldump -u u771496034_Arcillas -p u771496034_Arcillas \
  | gzip > ~/backups/arcillas-$(date +%F).sql.gz

# Respaldo de código/uploads
tar czf ~/backups/arcillas-files-$(date +%F).tar.gz \
  ~/domains/floralwhite-meerkat-876567.hostingersite.com/public_html/{app,public/uploads,.env}
```

Programa respaldos semanales y rota `storage/logs/` si crece. Revisa
`/admin/calculadoras` y `/admin/leads` para detectar uso anómalo.

## 9. Marketplace de anuncios (actualización 2026-11)

La versión con marketplace agrega cuatro tablas (`supplier_accounts`, `ad_plans`,
`ad_subscriptions`, `advertisements`), dos columnas en `leads` y el tipo
`anuncio`. En el servidor, después de desplegar el código:

```bash
# Aplica el esquema y la migración incremental (no borra datos)
php tools/migrate.php

# Crea planes, anuncios demo y textos de operación si aún no existen
php database/seed.php
```

Verificación:

```bash
./tools/smoke.sh https://arcillas.mx      # incluye /anuncios y /anunciate
```

1. Entrar a `/admin/planes` y ajustar precios/beneficios reales.
2. Revisar `/admin/configuracion` → clave `pago_instrucciones` (transferencia,
   CLABE, facturación).
3. Confirmar pagos en `/admin/planes/suscripciones` (botón «Confirmar pago»).
4. Moderar los anuncios demo: `/admin/anuncios` (despublicar o reemplazar por
   ofertas reales).
5. Si se importaron empresas con `tools/importar_scraped.php`, quedan inactivas:
   verificarlas y completar materiales antes de activarlas.

El scraper de Python **no se ejecuta en producción**: es una herramienta de
operación local. Sus salidas (`resources/data/scraped/`) no se publican ni se
sirven desde el sitio.

## 10. Notas de la actualización 2026-11 (marketplace + registro)

`tools/deploy.sh` ahora:

- Sincroniza `resources/` (necesario para `database/seed.php`; antes no se subía).
- Excluye `public/uploads/` del rsync de `public/` para **no borrar** las imágenes
  subidas en producción.
- Mantiene las exclusiones de `.venv`, `__pycache__` y `.cache` del scraper.

Procedimiento aplicado y recomendado para futuras actualizaciones:

```bash
# 1) Respaldo de BD (desde una sesión SSH al servidor)
cd ~/domains/arcillas.mx/public_html
mkdir -p ~/backups
php -r '$e=parse_ini_file(".env"); ...'   # o mysqldump con MYSQL_PWD
# 2) Desplegar código
./tools/deploy.sh
# 3) Migrar (crea tablas nuevas y aplica database/migrations/)
ssh … "cd ~/domains/arcillas.mx/public_html && php tools/migrate.php"
# 4) Sembrar lo que falte SIN sobrescribir settings existentes
ssh … "cd ~/domains/arcillas.mx/public_html && php database/seed.php"
# 5) Verificar
./tools/smoke.sh https://arcillas.mx
```

Respaldos de esta actualización: `~/backups/arcillas-pre-marketplace-*.sql.gz`
en el servidor de Hostinger. Si se cambia `app/bootstrap.php` (`APP_VERSION`),
se refrescan los assets con caché (`app.css?v=…`).

El registro de proveedores integrado en `/proveedores` queda activo en
producción; los envíos crean un lead con fuente `directorio:proveedores` y se
notifican por SMTP al equipo y al interesado.
