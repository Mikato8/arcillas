# Marketplace de anuncios · arcillas.mx

> **Modo lanzamiento (diciembre 2026): publicar es gratis.** El ajuste
> `marketplace_gratis = 1` (Configuración → Comercial) deja activo solo el plan
> **Gratis**: 5 anuncios activos, 90 días, 1 destacado y WhatsApp directo. Los planes
> **Básico** y **Destacado** quedan inactivos y no se pueden solicitar; `/anunciate`
> muestra el mensaje de lanzamiento y `/apoyar` explica cómo hacer una aportación
> voluntaria o patrocinio (sin comprar validación ni posiciones). Al desactivar el
> modo gratuito se reactivan los planes de pago y su flujo de confirmación manual.


Módulo que convierte el directorio técnico (arquitectura UL Prospector) en un
**marketplace de minas y proveedores → compradores**: cada empresa publica sus
ofertas, los compradores contactan desde la ficha y la visibilidad se vende por
planes. El pago es **fuera de línea** (transferencia/depósito): el administrador
confirma y activa el plan.

> Todo el contenido sembrado (proveedores, materiales, anuncios y precios de
> planes) es **demostrativo** mientras no se sustituya por información real del
> broker. Ver `docs/datos-fuentes.md`.

---

## 1. Flujo de negocio

```text
Proveedor/mina                    Arcillas MX                      Comprador
─────────────────                 ────────────                     ─────────
Registro (cuenta)  ─────────────► Moderación del anuncio ──────►  Busca en /anuncios
Completa perfil    ─────────────► Publica (estado publicado) ──►  Ve ficha /anuncios/{slug}
Elige plan         ── solicitud ─► Confirma pago (offline) ────►  Envía contacto (lead)
Publica anuncios   ◄─ vigencia ─── Suscripción activa          ◄── Recibe correo del
Recibe contactos                                        proveedor con los datos del comprador
```

- **Autoservicio:** la mina crea su cuenta, edita su perfil público y publica
  anuncios sin intervención del administrador.
- **Moderación previa:** todo anuncio nuevo, y toda edición de un anuncio
  publicado, pasa a `pendiente` hasta que un administrador lo publica o rechaza
  con motivo.
- **Atribución:** cada contacto desde un anuncio se guarda como `lead` con
  `advertisement_id` y `supplier_id`, y se notifica al proveedor y al equipo.

## 2. Planes y reglas de visibilidad

| Plan | Precio (MXN) | Vigencia | Anuncios | Destacados | WhatsApp | Prioridad |
|---|---|---|---|---|---|---|
| Gratis | 0 | 30 días | 1 | 0 | No | 0 |
| Básico | 499 | 90 días | 5 | 1 | No | 1 |
| Destacado | 1,299 | 90 días | 15 | 3 | Sí | 2 |

Reglas implementadas:

1. El plan vigente se resuelve por la **suscripción activa** más reciente; sin
   suscripción se aplica el plan gratuito.
2. Al crear un anuncio se valida que queden espacios del plan
   (`Suscripcion::resumenPortal`). Al llegar al límite, el portal invita a
   cambiar de plan.
3. Al publicar, el anuncio recibe `publicado_en`, `expira_en` (duración del plan)
   y se auto-destaca si el plan incluye destacados y aún hay cupo.
4. Al vencer una suscripción, `Suscripcion::expirarVencidas()` la marca vencida y
   pausa los anuncios de los proveedores sin suscripción activa (los datos demo
   no se pausan para no romper la demostración).
5. Los anuncios se ordenan por: destacado, prioridad del plan, fecha de
   publicación. Solo se muestran `publicado` + vigentes + proveedor activo.
6. El botón de WhatsApp directo solo aparece si el plan lo incluye y el anuncio
   lo habilita.

## 3. Modelo de datos

Nuevas tablas en `database/schema.sql`:

| Tabla | Propósito |
|---|---|
| `supplier_accounts` | Cuentas autoservicio ligadas a `suppliers` (login propio, separado del admin). |
| `ad_plans` | Planes de publicación, precios, límites y beneficios. |
| `ad_subscriptions` | Solicitudes y activaciones de plan; pago fuera de línea. |
| `advertisements` | Anuncios/ofertas y requerimientos, con estado, vigencia y métricas. |

Cambios en tablas existentes:

- `leads.advertisement_id` y `leads.supplier_id` (atribución del contacto).
- `leads.tipo` incorpora `'anuncio'`.

La migración incremental vive en
`database/migrations/2026-11-14-marketplace-anuncios.php` y `tools/migrate.php`
la aplica una sola vez (tabla `schema_migrations`), tanto en local como en
Hostinger.

## 4. Rutas

### Público

| Ruta | Descripción |
|---|---|
| `GET /anuncios` | Listado con buscador y facetas (tipo, categoría, ubicación, orden). |
| `GET /anuncios/{slug}` | Ficha del anuncio con formulario de contacto y relacionados. |
| `POST /anuncios/{slug}/contacto` | Lead atribuido al anuncio (CSRF + rate limit + honeypot). |
| `GET /zonas` | Mapa de zonas geográficas con conteo de anuncios e imágenes por región. |
| `GET /zonas/{slug}` | Anuncios publicados de una zona + estados que la componen. |
| `GET /publicar` | Atajo de campaña: redirige al registro con modo publicación. |
| `GET /anunciate` | Página comercial con planes y pasos de publicación. |

### Portal de proveedores

| Ruta | Descripción |
|---|---|
| `GET/POST /proveedor/registro` | Alta de empresa + cuenta (crea `suppliers` + `supplier_accounts`). |
| `GET/POST /proveedor/login` | Sesión separada de la administrativa. |
| `POST /proveedor/logout` | Cierra la sesión de proveedor. |
| `GET /proveedor` | Panel: plan, uso, anuncios y contactos recientes. |
| `GET /proveedor/anuncios` | Listado de anuncios del proveedor con métricas. |
| `GET /proveedor/anuncios/nuevo` | Formulario de alta (bloquea si no hay espacios del plan). |
| `GET /proveedor/anuncios/{id}/editar` | Edición; si estaba publicado vuelve a revisión. |
| `POST /proveedor/anuncios/guardar` | Crea/actualiza con validación del dominio. |
| `POST /proveedor/anuncios/{id}/retirar` | Pausa el anuncio (no borra historial). |
| `GET /proveedor/planes` | Comparativa de planes + instrucciones de pago. |
| `POST /proveedor/planes/solicitar` | Crea suscripción (`activa` si es gratis, `pendiente_pago` si no). |
| `GET/POST /proveedor/perfil` | Datos públicos de la empresa y cambio de contraseña. |

### Administración

| Ruta | Descripción |
|---|---|
| `GET /admin/anuncios` | Bandeja de moderación con filtros y métricas. |
| `POST /admin/anuncios/estado` | Publicar, rechazar (con motivo), pausar, vencer, devolver a borrador. |
| `POST /admin/anuncios/{id}/destacar` | Alterna destacado. |
| `GET /admin/planes` | Listado de planes y uso. |
| `GET/POST /admin/planes/...` | Alta/edición y activación de planes. |
| `GET /admin/planes/suscripciones` | Bandeja de pagos pendientes. |
| `POST /admin/planes/suscripciones/{id}/pagar` | Confirma pago, activa y calcula vigencia. |
| `POST /admin/planes/suscripciones/{id}/cancelar` | Cancela una solicitud. |

## 5. Zonas geográficas e imágenes

Las zonas son una **agrupación editorial de los 32 estados** en seis regiones
comerciales. No es una división oficial ni requiere tabla nueva: la zona se
deriva del `estado_ubicacion` del anuncio con el mapa de `config/zonas.php`.

| Zona | Estados | Enfoque |
|---|---|---|
| Noroeste | BC, BCS, Chihuahua, Durango, Sinaloa, Sonora | Metálicos de gran escala, barita, arcillas, sílice |
| Noreste | Coahuila, Nuevo León, Tamaulipas | Carbón, fluorita, calizas, yeso |
| Bajío | Aguascalientes, Guanajuato, Querétaro, SLP, Zacatecas | Caolín, bentonita, feldespatos, cerámica |
| Occidente | Colima, Jalisco, Michoacán, Nayarit | Arcillas, caolín, talco, cal, agregados |
| Centro | CDMX, Edomex, Hidalgo, Morelos, Puebla, Tlaxcala | Refractarios, sílice, caolín, caliza |
| Sur-Sureste | Campeche, Chiapas, Guerrero, Oaxaca, QRoo, Tabasco, Veracruz, Yucatán | Barita, caliza, zeolitas, arcillas |

Implementación:

- `config/zonas.php` define nombre, slug, estados, descripción, color, materiales
  y archivo de imagen.
- `app/helpers.php` expone `zonas_geograficas()`, `zona_por_estado()`,
  `zona_por_slug()`, `estados_mexico()` y `zonas_con_conteos()`; la comparación
  de estados ignora acentos y mayúsculas.
- Imágenes en `public/assets/img/zonas/*.svg` (6 zonas + `otras.svg`). Si un
  anuncio no tiene foto propia, `anuncio_imagen()` usa el arte de su zona.
- `/zonas` muestra tarjetas con imagen, conteo y materiales; `/zonas/{slug}`
  muestra héroe con imagen de la zona, estados y anuncios filtrados.
- El filtro `zona=` funciona también en `/anuncios` y en la API interna de
  listados; los anuncios sin estado reconocido caen en “Otras regiones”.

Para ajustar la agrupación (por ejemplo, mover Zacatecas), basta editar
`config/zonas.php`: no hay migración ni datos que recalcular.

## 6. Publicar en 3 pasos (fácil)

Objetivo: que una mina pase de “no tener cuenta” a “anuncio en revisión” con la
mínima fricción posible.

1. **Registro directo**: `/publicar` → registro; al crear la cuenta se redirige
   automáticamente a `/proveedor/anuncios/nuevo?bienvenida=1` (no pasa por el
   panel). La empresa, el estado y la ciudad quedan precargados donde aplica.
2. **Asistente de 3 pasos** en el formulario:
   - Paso 1 · Tu material: título, categoría, cantidad, unidad y disponibilidad.
   - Paso 2 · Ubicación y precio: estado (select de 32 entidades, define la zona),
     ciudad, precio opcional, incoterm, foto URL opcional y WhatsApp si el plan
     lo incluye.
   - Paso 3 · Descripción y publicación: descripción, resumen opcional y vista
     previa en vivo de la tarjeta.
3. **Menos campos obligatorios**: el resumen se genera automáticamente desde la
   descripción si se deja vacío; la foto es opcional y se usa el arte de la zona.
4. **Invitaciones**: banner en `/anuncios`, tarjeta “¿Tienes un material similar?”
   en cada ficha, sección y CTA en `/zonas`, onboarding de 3 pasos en el panel del
   proveedor y CTA de “Publicar gratis” en portada/zonas.
5. **Sin JS**: los tres bloques se muestran apilados y el formulario sigue
   funcionando con validación nativa; el asistente solo mejora la navegación.

## 7. Seguridad y privacidad

- Login de proveedor con `password_hash`/`password_verify`, sesión propia
  (`supplier_account_id`) y `session_regenerate_id` al entrar.
- Rate limiting en login, registro y contacto; honeypot en formularios públicos.
- CSRF en todos los `POST` (mismo mecanismo del sitio).
- Todas las consultas usan PDO con parámetros preparados.
- El correo del proveedor no se publica: el comprador lo entrega en el
  formulario y se le envía al proveedor (más copia al equipo). El WhatsApp
  directo solo se muestra en planes que lo incluyen.
- Los datos de la empresa se comparten con el comprador solo para atender el
  contacto, conforme al aviso de privacidad (LFPDPPP).
- `noindex` en portal y panel; el sitemap solo incluye anuncios publicados.

## 8. Scraping / ingesta

El frente de datos con Scrapling está documentado en
[`scraping-fuentes-mineras.md`](investigacion/scraping-fuentes-mineras.md).
Resumen:

```bash
# 1) instalar entorno
python3 -m venv tools/scraper/.venv
tools/scraper/.venv/bin/pip install -r tools/scraper/requirements.txt

# 2) obtener datos (UL Prospector como referencia + CAMIMEX empresas)
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente todo

# 3) validar salidas sin red
tools/scraper/.venv/bin/python tools/scraper/verify.py

# 4) importar empresas al directorio (inactivas, para revisión)
php tools/importar_scraped.php --dry-run
php tools/importar_scraped.php
```

Los perfiles importados quedan **inactivos** hasta que el administrador los
verifique y complete materiales/contacto. El JSON de UL Prospector es referencia
de arquitectura; no se publica ni se importa como catálogo.

## 9. Pruebas

```bash
php -l app/Models/Anuncio.php            # sintaxis
php tests/marketplace.php                # 58 asserts de integración (requiere BD migrada)
php tests/calculators.php                # 321 asserts del motor de cálculo (sin BD)
./tools/smoke.sh http://127.0.0.1:8099   # smoke HTTP (incluye /anuncios y /anunciate)
tools/scraper/.venv/bin/python tools/scraper/verify.py
```

`tests/marketplace.php` crea una empresa/cuenta temporal, recorre plan gratuito,
publicación, contacto, rechazo con motivo y confirmación de pago, y limpia sus
datos al final.

## 10. Operación

- **Pago fuera de línea:** editar las instrucciones en
  `/admin/configuracion` (clave `pago_instrucciones`) o dejar las sembradas.
  Confirmar cada pago en `/admin/planes/suscripciones`; la referencia se guarda.
- **Moderación diaria:** `/admin/anuncios?estado=pendiente`.
- **Planes:** los precios sembrados son de referencia; ajustarlos en
  `/admin/planes` antes de facturar.
- **Imágenes:** el formulario acepta una URL `https`. Si no hay imagen se usa el
  arte SVG por categoría del material.
- **URLs amigables:** el slug del anuncio se genera del título y se mantiene
  estable aunque se edite (no se recalcula).

## 11. Limitaciones conocidas / siguientes pasos

1. No hay pasarela de pago automática: confirmación manual (decisión de
   producto para la primera versión). El modelo ya guarda método, referencia y
   vigencias para conectar Stripe/Mercado Pago después.
2. No se permite autoservicio de *requerimientos* de compradores; el tipo existe
   en el modelo y se administra desde datos/seed. Se puede abrir un formulario
   público en la siguiente iteración.
3. Las imágenes se aceptan por URL y, si faltan, se usa el arte de la zona;
   falta subida de archivo con validación MIME en el portal (el admin ya sube
   imágenes de materiales).
4. Los anuncios demo usan el catálogo semilla; sustituir por ofertas reales
   antes de operar comercialmente (`es_demo = 1`).
5. La importación de CAMIMEX deja perfiles sin verificar; definir un flujo de
   verificación (llamada/correo) y consentimiento antes de publicarlos.
6. Revisión legal de términos y aviso de privacidad con la cláusula específica
   del marketplace (responsabilidad del proveedor sobre el contenido del
   anuncio).
