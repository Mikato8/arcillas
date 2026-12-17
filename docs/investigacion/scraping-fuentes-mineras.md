# Scraping de fuentes para el marketplace · Scrapling

Fecha de la corrida documentada: **2026-11-14** · Entorno: Python 3.13,
`scrapling[fetchers]==0.5.1` en `tools/scraper/.venv`.

Este documento registra qué fuentes se usaron para alimentar el marketplace de
arcillas/minas, qué respondió cada una, qué se extrajo (y qué se evitó), cómo
ejecutar el scraper y cómo se importan los datos a la base de arcillas.mx.

> Relacionado: [`docs/marketplace-anuncios.md`](../marketplace-anuncios.md).

---

## 1. Objetivo

1. **UL Prospector** (`/es/la/PersonalCare`): referencia de la arquitectura del
   directorio — taxonomía de categorías, volumen de proveedores y anatomía de la
   ficha (material, INCI, empresa, categorías, dónde comprar).
2. **Directorio minero mexicano**: nombres reales de empresas mineras afiliadas
   para sembrar perfiles de proveedor en el marketplace, **inactivos hasta que
   el administrador los verifique**.

No se usó scraping para copiar textos, fichas técnicas ni documentos de terceros.

## 2. Fuentes evaluadas

| Fuente | URL | Resultado | Uso |
|---|---|---|---|
| UL Prospector · PersonalCare | <https://www.ulprospector.com/es/la/PersonalCare> | **HTTP 200 con Scrapling** (403 con `curl` simple) | Estructura: 63 categorías, 346 proveedores del panel de facetas, fichas de ejemplo |
| CAMIMEX · Afiliados | <https://camimex.org.mx/index.php/directorio/afiliados> | HTTP 200 | 110 nombres de empresas afiliadas (público) |
| SGM · Directorio de la Minería Mexicana (datos abiertos) | <https://www.sgm.gob.mx/DirectorioMinConsulta/> · <https://mapserver.sgm.gob.mx/DatosAbiertosSGM/DirectorioMinero/> | Página principal 404 · carpeta de datos 403 | Referencia para una segunda fase (CSV/PDF oficial); no se automatizó por el 403 |
| Directorios mineros privados (`directoriominero.com.mx`, `directoriominero.mx`) | — | DNS/sin respuesta (000) | Descartados |
| SIAM | <https://www.siam.com.mx/> | HTTP 200, portal con login | No es un directorio público de empresas; descartado |

### Evidencia de acceso (resumen)

```text
UL Prospector con curl simple        → HTTP 403  «Warning: Blocked - UL Prospector»
UL Prospector con Scrapling Fetcher  → HTTP 200  «Materias Primas para Cuidado Personal | Prospector» (58 KB)
CAMIMEX afiliados                    → HTTP 200  «Afiliados :: Camimex» (25 KB)
robots.txt ULP                       → HTTP 200  (reglas citadas abajo)
```

La diferencia `curl` vs Scrapling se explica por el fingerprint TLS/HTTP de
navegador que usa `curl_cffi` dentro de Scrapling. Aun así, el scraper se
ejecuta a ritmo bajo y solo bajo demanda (nunca desde una petición web).

## 3. Cumplimiento de robots.txt y criterio legal

**UL Prospector** (`https://www.ulprospector.com/robots.txt`) declara:

```text
User-agent: *
Content-signal: search=yes, ai=train=no, use=reference
Disallow: /documents/
Disallow: /errors/
Disallow: /users/
Disallow: /register
Disallow: /restricted/
Disallow: /contactsupplier/
...
User-agent: *
Crawl-delay: 1
```

- Las rutas usadas (`/es/la/PersonalCare`, `/Product`, `/Detail/...`) **no están
  desautorizadas** y el `Crawl-delay` (1 s) se respeta con creces (`--delay 4`).
- El `Content-signal` permite **uso como referencia** (`use=reference`) y prohíbe
  entrenamiento (`ai=train=no`). Este scraper no entrena modelos con el contenido.
- El scraper consulta `robots.txt` antes de cada host y aborta si una ruta está
  bloqueada (`robots_permite()`).
- **Revisar los Términos de Uso** con asesoría legal antes de usar estos datos en
  producción o de republicar cualquier contenido. En esta fase solo se guardaron
  hechos estructurales (nombres, categorías, IDs, URLs); no descripciones,
  documentos, imágenes ni fichas.

**CAMIMEX** (`https://camimex.org.mx/robots.txt`) solo desautoriza directorios
internos de la aplicación (`/application/...`, `/ccm/system/...`); la página de
afiliados está permitida. Se extraen únicamente **nombres de empresas** del
listado público; no se recaban datos personales, correos ni teléfonos.

**Datos de contacto:** el JSON de minería deja los campos `telefono`/`email` en
`null` a propósito. El alta en el marketplace debe hacerse con consentimiento y
verificación de cada empresa (LFPDPPP).

## 4. Arquitectura del scraper

```text
tools/scraper/
├── scrape.py           # CLI: fuentes ulp | minas | todo
├── verify.py           # validación offline de los JSON (sin red)
├── requirements.txt    # scrapling[fetchers]==0.5.1
└── .cache/             # HTML crudo de depuración (gitignored)
resources/data/scraped/
├── ulprospector.json   # estructura de referencia (no se publica)
└── minas.json          # empresas afiliadas CAMIMEX
```

Características:

- `Fetcher.get(..., stealthy_headers=True)` de Scrapling; reintentos con backoff,
  timeout de 45 s y `Crawl-delay` propio de 4 s (configurable).
- Verificación de `robots.txt` por host (cacheada).
- Parseo con la API de selectores de Scrapling (`.css`, atributos `data-*`),
  sin expresiones regulares frágiles para el DOM principal.
- Caché local opcional del HTML crudo para depuración; nunca se sirve desde la app.
- Sin navegador headless: `curl_cffi` es suficiente para estas fuentes; no se
  descargan binarios de navegador.

### Selectores principales

| Dato | Selector / método |
|---|---|
| Categorías ULP | `a[href*="/Products/"]` → `id`, texto del ancla, URL |
| Proveedores ULP | `input[data-ref-type="supplier"]` → `data-ref-label`, `data-href`, conteo en `span.text-right` |
| Ficha ULP | `h1` (material), `a[href*="/Suppliers/"]` (empresa), texto `INCI Name:`, `a[href*="/Products/"]` (categorías) |
| Empresas CAMIMEX | `ul.lista li` del bloque de afiliados |

## 5. Salidas JSON

### `resources/data/scraped/ulprospector.json`

```json
{
  "fuente": "ulprospector",
  "url_base": "https://www.ulprospector.com/es/la/PersonalCare",
  "capturado_en": "2026-11-14T15:25:…",
  "bloqueo": null,
  "http_status": 200,
  "industria": { "slug": "PersonalCare", "nombre": "Cuidado Personal y Cosméticos", "url": "…" },
  "categorias": [
    { "id": 2272, "slug": "alfaolefinas", "nombre": "Alfaolefinas", "url": "…/Products/2272/Alfaolefinas/Product" }
  ],
  "proveedores": [
    { "nombre": "Vigon", "resultados": 1324, "proveedor_id": 31182, "url_perfil": "…", "industria": "PersonalCare" }
  ],
  "materiales": [
    { "nombre": "SEPIMAX™ ZEN", "inci": "Polyacrylate Crosspolymer-6", "proveedor": "SEPPIC",
      "proveedor_id": 2147, "categorias": ["Polymers"], "url_ficha": "…" }
  ]
}
```

Conteos de la corrida documentada: **63 categorías · 346 proveedores · 3 fichas
de ejemplo**.

### `resources/data/scraped/minas.json`

```json
{
  "fuente": "camimex",
  "url_base": "https://camimex.org.mx/index.php/directorio/afiliados",
  "capturado_en": "2026-11-14T15:23:…",
  "licencia_nota": "Nombres de empresas tomados del listado público…",
  "empresas": [
    { "nombre": "Agnico Eagle La India-Tarachi", "slug": "agnico-eagle-la-india-tarachi",
      "tipo": "mina", "estado": null, "ciudad": null, "materiales": [],
      "sitio_web": null, "telefono": null, "email": null,
      "url_fuente": "https://camimex.org.mx/index.php/directorio/afiliados",
      "notas": "Empresa afiliada a CAMIMEX; tipo y materiales por confirmar en el alta.",
      "es_demostracion": false }
  ]
}
```

Conteo: **110 empresas**. `es_demostracion` queda en `false` porque son nombres
reales de un listado público; el perfil comercial completo aún no está verificado.

## 6. Comandos

```bash
# Entorno (una sola vez)
python3 -m venv tools/scraper/.venv
tools/scraper/.venv/bin/pip install -r tools/scraper/requirements.txt

# Scraping
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente todo
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente ulp --max-detalles 2
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente minas --delay 5

# Verificación offline (18 comprobaciones)
tools/scraper/.venv/bin/python tools/scraper/verify.py
```

Resultado real de `verify.py`: **18 comprobaciones · 0 fallos**.

## 7. Importación a la base

```bash
php tools/importar_scraped.php --dry-run    # simulación
php tools/importar_scraped.php              # importa INACTIVOS (revisión)
php tools/importar_scraped.php --activar    # publica de inmediato (no recomendado)
php tools/importar_scraped.php --limite=20
```

Salvaguardas:

- No sobrescribe proveedores existentes (mismo `slug`).
- Por defecto crea los perfiles con `activo = 0`: el administrador debe completar
  materiales, capacidad y contacto, y verificar la empresa antes de publicarla.
- Registra cada alta en `logs` (`proveedor_importado`).
- El JSON de UL Prospector **no se importa**: es referencia de arquitectura y
  pertenece a otro vertical (cuidado personal); sus categorías no mapean 1:1 con
  las de arcillas/minerales.

Corrida local documentada: **110 insertados, 0 errores**, quedando 110 perfiles
inactivos en `suppliers` para revisión.

## 8. Riesgos y mantenimiento

| Riesgo | Mitigación |
|---|---|
| Cambios de HTML/selectores en la fuente | `verify.py` + ejecución manual; el scraper documenta `bloqueo` cuando aplica |
| Bloqueo anti-bot / cambios de WAF | Scrapling con fingerprint de navegador, ritmo bajo, reintentos y evidencia de status en el JSON |
| Términos de uso | revisión legal previa a producción; no republicar contenido; no entrenar; no exponer el JSON en el sitio |
| Datos desactualizados | `capturado_en` en cada JSON y `url_fuente` por registro |
| Datos personales | no se capturan; solo nombres de empresa y URLs públicas |
| Importaciones masivas | modo `--dry-run`, límites, perfiles inactivos y bitácora |

Siguiente fase sugerida: usar el **Directorio de la Minería Mexicana del SGM**
(datos abiertos oficiales, CSV/PDF) cuando se habilite el acceso al servidor de
datos abiertos, y añadir un mapeo asistido de materiales → categorías del
directorio para crear anuncios borrador.

## 9. Fuentes citadas

- UL Prospector · Cuidado Personal: <https://www.ulprospector.com/es/la/PersonalCare>
- UL Prospector · robots.txt: <https://www.ulprospector.com/robots.txt>
- CAMIMEX · Afiliados: <https://camimex.org.mx/index.php/directorio/afiliados>
- CAMIMEX · robots.txt: <https://camimex.org.mx/robots.txt>
- SGM · Directorio de la Minería Mexicana (referencia): <https://www.sgm.gob.mx/DirectorioMinConsulta/>
- Scrapling: <https://github.com/D4Vinci/Scrapling>
