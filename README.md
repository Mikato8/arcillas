# Arcillas MX · Directorio técnico de arcillas y minerales no ferrosos

Sitio B2B en **PHP 8.3 + MySQL/MariaDB** para **ARCILLAS PROTEÍNAS Y DESARROLLOS GARCÍA**
(RFC APD200702M63), operado como broker de arcillas, minerales industriales y
concentrados no ferrosos en México.

La arquitectura del directorio replica el modelo de **UL Prospector** (industria →
categoría → ficha de material con datos técnicos → proveedor → comparación → solicitud
de muestra/cotización), adaptado a un broker mexicano y con dos capas diferenciales:
**8 calculadoras técnicas públicas** de formulación, proceso y comercio y un
**marketplace de anuncios mina → comprador** con autoservicio, **publicación gratuita
durante el lanzamiento** y moderación.

| | |
|---|---|
| **Producción** | <https://arcillas.mx> (DNS y SSL activos) |
| **Dominio** | `arcillas.mx` |
| **Panel** | `/admin/login` |
| **Admin demo** | `admin@arcillas.mx` · `ArcillasAdmin2026$` — **cambiar antes de operar** |
| **Código** | <https://github.com/Mikato8/arcillas> |

> ⚠️ Los proveedores, materiales, precios y certificaciones del catálogo inicial son
> **datos de demostración** (`es_demo = 1`), construidos con rangos típicos de literatura
> pública. Deben sustituirse por información real del broker antes de operar
> comercialmente. Los precios son referencias de mercado, no ofertas.

---

## Capturas

| Portada | Catálogo con facetas |
|---|---|
| ![Portada](docs/capturas/01-home.png) | ![Catálogo](docs/capturas/02-materiales.png) |

| Ficha técnica de material | Calculadora UMF |
|---|---|
| ![Ficha](docs/capturas/03-material.png) | ![Calculadora](docs/capturas/04-calculadora.png) |

| Panel · resumen | Panel · materiales |
|---|---|
| ![Panel](docs/capturas/30-admin-dashboard.png) | ![Materiales](docs/capturas/31-admin-materiales.png) |

| Móvil · menú de tres barras con buscador | Móvil · catálogo con filtros colapsables |
|---|---|
| ![Menú móvil](docs/capturas/51-prod-mobile-menu.png) | ![Catálogo móvil](docs/capturas/52-prod-mobile-catalogo.png) |

| Móvil · ficha con CTA fijo | Móvil · panel admin adaptable |
|---|---|
| ![Ficha móvil](docs/capturas/53-prod-mobile-ficha.png) | ![Admin móvil](docs/capturas/54-prod-mobile-admin.png) |

| Marketplace · anuncios | Anúnciate · gratis en lanzamiento |
|---|---|
| ![Anuncios](docs/capturas/61-anuncios.png) | ![Anúnciate](docs/capturas/63-anunciate.png) |

| Ficha de anuncio | Portal de proveedores (registro, móvil) |
|---|---|
| ![Detalle de anuncio](docs/capturas/62-anuncio-detalle.png) | ![Portal](docs/capturas/64-portal-registro.png) |

| Zonas geográficas | Anuncios en una zona |
|---|---|
| ![Zonas](docs/capturas/66-zonas.png) | ![Zona Noroeste](docs/capturas/67-zona-noroeste.png) |

| Directorio de proveedores · registro | Registro en móvil |
|---|---|
| ![Registro de proveedores](docs/capturas/70-proveedores-registro.png) | ![Registro móvil](docs/capturas/71-proveedores-registro-movil.png) |

| Producción · registro en /proveedores | Producción · zonas geográficas |
|---|---|
| ![Producción proveedores](docs/capturas/72-produccion-proveedores.png) | ![Producción zonas](docs/capturas/73-produccion-zonas.png) |

| Producción · registro en /industrias | Producción · /soy-comprador |
|---|---|
| ![Producción industrias](docs/capturas/78-produccion-industrias.png) | ![Producción comprador](docs/capturas/79-produccion-soy-comprador.png) |

---

## Qué incluye

### Sitio público

- **Portada** con propuesta de valor, buscador, industrias, materiales destacados,
  categorías, calculadoras, proceso de intermediación y CTAs.
- **Experiencia móvil**: menú de tres barras con buscador integrado, botón de búsqueda
  en la cabecera, filtros colapsables en el catálogo, barra fija de cotización/muestra
  en las fichas, formularios a una columna con inputs de 16 px (sin zoom en iOS) y
  panel admin con navegación adaptable.
- **Directorio de materiales** (`/materiales`) con buscador facetado: palabra clave,
  categoría, industria, disponibilidad y rangos de propiedades técnicas
  (Al₂O₃ mínimo, Fe₂O₃ máximo, blancura mínima, humedad máxima, pH, MBI, D50).
- **Ficha de material** (`/materiales/{slug}`): descripción, aplicaciones, composición
  química, propiedades físicas, granulometría, presentación, proveedores, precio de
  referencia, disponibilidad, documentos y calculadoras relacionadas.
- **Ficha imprimible** (`/materiales/{slug}/ficha-tecnica`) lista para PDF.
- **Comparador** (`/comparar?ids=a,b,c`) de hasta 4 materiales con tabla lado a lado.
- **Industrias** (`/industrias`) y **proveedores** (`/proveedores`) con perfiles.
- **Registro de proveedores en el directorio**: el mismo formulario de
  [`/soy-proveedor`] se muestra dentro de `/proveedores` (con errores en la misma
  página, confirmación y lead marcado con fuente `directorio:proveedores`).
- **Registro de comprador embebido**: formulario de requerimiento dentro de
  `/industrias` (con selector de industria y preselección desde
  `/industrias?industria=…`) y confirmación en la misma página en `/soy-comprador`.
  Los leads quedan con fuente `industrias:<slug>` o `comprador:<slug>`.
- **Calculadoras** (`/calculadoras`): 8 herramientas gratuitas, sin registro, con
  explicación de fórmulas y advertencias metodológicas.
- **Marketplace de anuncios** (`/anuncios`): ofertas de minas/proveedores y
  requerimientos, con buscador facetado (tipo, categoría, zona, ubicación, orden),
  ficha con formulario de contacto, destacados y relacionados.
- **Zonas geográficas** (`/zonas`): los 32 estados agrupados en 6 regiones con
  imagen, materiales y conteo de anuncios; filtro por zona y arte regional de
  respaldo cuando el anuncio no tiene foto.
- **Publicar fácil** (`/publicar`): registro directo y asistente de 3 pasos con
  vista previa, estado en select, resumen autogenerado y foto opcional.
- **Portal de proveedores** (`/proveedor`): registro y login propios, panel con
  plan y uso, CRUD de anuncios, perfil público, plan gratuito de lanzamiento y contacto
  directo desde cada anuncio. La página `/apoyar` explica aportaciones voluntarias y
  patrocinios. Ver [`docs/marketplace-anuncios.md`](docs/marketplace-anuncios.md).
- **Captación de leads**: contacto, soy comprador (requerimiento), soy proveedor
  (oferta), solicitud de cotización y solicitud múltiple de muestras.
- **Legal**: aviso de privacidad LFPDPPP base y términos y condiciones (con nota de
  revisión legal), 404/500/403 personalizadas, `robots.txt` y `sitemap.xml` dinámicos.
- **Correo transaccional**: notificación interna y acuse al interesado por SMTP de
  Hostinger (TLS), con alternativa texto/HTML; SPF, DKIM y DMARC pasan en la entrega.
- **SEO**: títulos y meta únicos, canonical, Open Graph/Twitter Cards, Schema.org
  (Organization, Product), URLs amigables, lazy loading, HTTPS y redirección www.

### Calculadoras técnicas (`/calculadoras`)

| Slug | Calculadora | Qué resuelve |
|---|---|---|
| `umf-esmalte` | Fórmula molecular unitaria (UMF/Seger) | Receta de esmalte → moles de óxidos con **ΣRO = 1**, relación Si:Al, carácter y fundente dominante |
| `mezcla-arcillas` | Mezcla de arcillas por objetivos | Proporciones de 2–4 arcillas para alcanzar SiO₂/Al₂O₃/Fe₂O₃/LOI objetivo |
| `contraccion-absorcion` | Contracción y absorción | Contracción de secado, cocción y total, corrección de molde, absorción de agua |
| `balance-metalurgico` | Balance metalúrgico no ferroso | Recuperación, razón de concentración, masa de concentrado, metal fino y valor pagable |
| `bentonita-arena-verde` | Bentonita para arena verde | Dosificación de bentonita y agua por lote/tonelada, ajuste por humedad |
| `granulometria-stokes` | Granulometría y Stokes | D10/D50/D90, Cu, Cc, interpolación log-lineal y velocidad de sedimentación |
| `precio-normalizado` | Precio normalizado | Tonelada húmeda → seca, merma, flete, margen, IVA, costo landed y por unidad de óxido |
| `formula-estructural-arcillas` | Fórmula estructural | Óxidos → fórmula estructural de filosilicatos (O₁₀(OH)₈), carga de capa y clasificación |

Motor en `app/Services/Calculators/`, con contrato propio, validación declarativa y
**321 asserts** en `tests/calculators.php`. Fórmulas y fuentes documentadas en
[`docs/calculadoras/`](docs/calculadoras/README.md).

### Panel administrativo (`/admin`)

- Login con `password_hash`/`password_verify`, sesión segura, CSRF y rate limiting.
- Roles **admin** y **editor**.
- Dashboard con leads, cálculos, búsquedas internas y bitácora.
- CRUD de materiales con propiedades técnicas (EAV), proveedores, industrias,
  categorías, imágenes y SEO por ficha.
- Bandeja de leads con filtros por tipo/estado/fecha, cambio de estado, notas internas
  y exportación CSV.
- **Marketplace**: moderación de anuncios (publicar, rechazar con motivo, pausar,
  destacar), planes de publicación y confirmación de pagos fuera de línea con
  activación de suscripciones. En modo lanzamiento (`marketplace_gratis = 1`) solo
  está activo el plan gratuito y los planes de pago quedan inactivos.
- Configuración del sitio (identidad, contacto, portada, comercial) y gestión de
  usuarios.
- `noindex` para todo el panel y bitácora de acciones en la tabla `logs`.

---

## Stack y estructura

- PHP **8.3** sin framework (compatible 8.2+), PSR-4 propio (`App\` → `app/`).
- MySQL/MariaDB con `utf8mb4`, **PDO + consultas preparadas** en toda la app.
- HTML5, CSS propio (sin CDN) y JavaScript vanilla (sin dependencias).
- Sin Composer ni `vendor/`: el envío SMTP está implementado con sockets y `MAIL_DRIVER=log`
  permite operar sin buzón configurado.

```text
arcillas/
├── app/
│   ├── Core/                 # Router, Request, Response, Database, Auth, Session, CSRF, Settings…
│   ├── Controllers/          # públicos + Admin/
│   ├── Models/               # Material, Categoría, Industria, Proveedor, Lead
│   ├── Services/             # Mailer + Calculators/ (motor de cálculo)
│   └── Views/                # layouts, parciales, páginas, admin
├── config/
│   ├── zonas.php            # agrupación editorial de estados en 6 zonas
│   └── routes.php           # mapa de rutas
├── database/
│   ├── schema.sql            # 21 tablas, índices y FKs
│   ├── migrations/           # migraciones incrementales (schema_migrations)
│   ├── seed.php              # seeder idempotente (--dry-run / --force)
│   └── seed.sql              # catálogo portable generado
├── docs/
│   ├── investigacion/        # UL Prospector, repos de calculadoras, scraping
│   ├── calculadoras/         # contrato, fórmulas y fuentes
│   ├── capturas/             # evidencia visual
│   ├── marketplace-anuncios.md
│   ├── despliegue-hostinger.md
│   └── seguridad.md
├── public/                   # docroot: index.php, .htaccess, assets, uploads
├── resources/data/           # catalogo.json y scraped/ (JSON de fuentes)
├── storage/                  # logs, caché de rate limit, uploads privados
├── tests/
│   ├── calculators.php       # runner de pruebas del motor de cálculo
│   └── marketplace.php       # pruebas de integración del marketplace
├── tools/
│   ├── scraper/              # Scrapling: UL Prospector + CAMIMEX (venv aparte)
│   ├── importar_scraped.php  # importa empresas scrapeadas como perfiles inactivos
│   └── migrate, deploy, router de desarrollo, seed SQL
└── .env.example
```

### Base de datos (21 tablas + `schema_migrations`)

`users`, `settings`, `industries`, `categories`, `materials`, `material_properties`
(EAV de fichas técnicas), `material_industries`, `material_suppliers`, `suppliers`,
`material_docs`, `supplier_accounts`, `ad_plans`, `ad_subscriptions`,
`advertisements`, `leads`, `lead_items`, `logs`, `calculator_runs`, `search_logs`.
Esquema completo e índices en [`database/schema.sql`](database/schema.sql); las
instalaciones existentes aplican los cambios con `php tools/migrate.php`.

---

## Puesta en marcha local

Requisitos: PHP 8.2+ con `pdo_mysql`/`mbstring`, MySQL 8 o MariaDB 10.6+.

```bash
cp .env.example .env          # configura DB_HOST/PORT/NAME/USER/PASS y APP_URL
php tools/migrate.php --seed  # crea tablas y siembra el catálogo demo
php -S 127.0.0.1:8099 -t public tools/router.php
```

Abre <http://127.0.0.1:8099>. Panel: `/admin/login`.

Comandos útiles:

```bash
php tools/migrate.php --status     # tablas y conteos
php tools/migrate.php --fresh --seed  # BORRA y recrea (solo desarrollo)
php database/seed.php --force      # re-siembra sin tocar leads/usuarios
php tests/calculators.php          # 321 asserts del motor de cálculo
php tests/marketplace.php          # 58 asserts de integración del marketplace
php tests/proveedores.php          # 22 asserts del registro de proveedores
php tests/compradores.php          # 21 asserts del registro de comprador
php -l app/Controllers/HomeController.php
```

---

## Despliegue

Ya está desplegado en Hostinger (PHP 8.3, MariaDB 11.8) en `arcillas.mx`.
El hostname de preview anterior (`floralwhite-meerkat-876567.hostingersite.com`) fue
sustituido por el dominio propio en hPanel. Guía completa, credenciales de
referencia, pasos SSH/rsync, correo SMTP, dominio y solución de problemas en
[`docs/despliegue-hostinger.md`](docs/despliegue-hostinger.md).

```bash
./tools/deploy.sh          # rsync + .env + permisos + verificación de BD
./tools/deploy.sh --status # conteos de la BD remota
./tools/smoke.sh           # prueba 30 rutas, protecciones, sitemap y calculadora
```

Checklist de seguridad y resultados de pruebas: [`docs/seguridad.md`](docs/seguridad.md).

### Pendientes para operar (no bloquean la demo)

1. **Cambiar contraseña del admin demo** y crear usuarios reales.
2. **Sustituir el catálogo demo** por materiales y proveedores reales (ver
   [`docs/datos-fuentes.md`](docs/datos-fuentes.md)).
3. **Revisión legal** del aviso de privacidad y términos (marcadores entre corchetes).
4. Respaldos automáticos de la base y del directorio `public/uploads`.
5. **Marketplace**: sustituir anuncios demo (`es_demo = 1`), verificar los
   perfiles importados de CAMIMEX (quedan inactivos). Durante el lanzamiento todo es
   gratuito (`marketplace_gratis = 1`); cuando se quiera activar el cobro, desactivar
   el modo gratuito en Configuración → Comercial y revisar los planes en `/admin/planes`.
6. Opcional: endurecer DMARC de `p=none` a `p=quarantine` cuando la operación esté estable.
7. Opcional: 2FA para el panel administrativo.

---

## Investigación: UL Prospector y repositorios de calculadoras

El proyecto nace de una búsqueda en repositorios de calculadoras de arcillas y
minerales no ferrosos y de replicar la arquitectura de UL Prospector:

- [`docs/investigacion/arquitectura-ulprospector.md`](docs/investigacion/arquitectura-ulprospector.md)
  — inventario de páginas y facetas (industria, compañía, tipo de materia prima,
  aplicación), anatomía de ficha de producto, proveedores, registro, mapa de rutas
  replicado y decisiones de UX/SEO. ULP bloquea el entorno (403) y prohíbe bots de IA;
  el análisis se hizo con snapshots de Wayback y solo se replicó estructura, no contenido.
- [`docs/investigacion/scraping-fuentes-mineras.md`](docs/investigacion/scraping-fuentes-mineras.md)
  — fuentes, robots.txt, evidencia de acceso, esquemas JSON, comandos y
  consideraciones legales del scraping con Scrapling (UL Prospector + CAMIMEX).
- [`docs/investigacion/repositorios-calculadoras.md`](docs/investigacion/repositorios-calculadoras.md)
  — **19 repositorios reales verificados** (HTTP 200, API de GitHub, clonado e
  inspección de código): openglaze (MIT), MetalurgIA (MIT), GlazeHub, cone6-umf-pro,
  glazelab, PSD-Analyser, cipw, entre otros. Hallazgo clave: **no existe OSS** para
  dosificación de bentonita en arena verde ni para normalización de precio/humedad/
  costo landed; esas dos se construyeron con práctica industrial y normas (ASTM,
  Incoterms). El resto se implementó desde las fórmulas documentadas.
- [`docs/investigacion/formulas-referencias.md`](docs/investigacion/formulas-referencias.md)
  — fórmulas, variables, unidades, fuentes y casos numéricos resueltos de las 8
  calculadoras (usados como casos de prueba).

---

## Propiedad y contacto

© 2026 ARCILLAS PROTEÍNAS Y DESARROLLOS GARCÍA · RFC APD200702M63 · RESICO Personas
Morales · `contacto@arcillas.mx` · `arcillas.mx`. Código privado del cliente; los datos
técnicos del catálogo son de referencia y no constituyen garantía contractual.
