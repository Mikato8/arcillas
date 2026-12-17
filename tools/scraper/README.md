# Scraper de fuentes · Arcillas MX

Extrae datos reales para el marketplace usando **Scrapling**:

- **UL Prospector** (`/es/la/PersonalCare`): estructura del directorio
  (categorías, proveedores, fichas de ejemplo) como referencia de arquitectura.
- **CAMIMEX**: nombres del listado público de empresas afiliadas.

Documentación completa, evidencia de acceso y consideraciones legales:
[`docs/investigacion/scraping-fuentes-mineras.md`](../../docs/investigacion/scraping-fuentes-mineras.md).

## Instalación

```bash
cd <repo>
python3 -m venv tools/scraper/.venv
tools/scraper/.venv/bin/pip install -r tools/scraper/requirements.txt
```

Requiere Python 3.10+ (probado con 3.13) y conexión a internet. No descarga
navegadores: usa `curl_cffi` a través de Scrapling.

## Uso

```bash
# Ambas fuentes (recomendado)
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente todo

# Solo UL Prospector, visitando 2 fichas
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente ulp --max-detalles 2

# Solo CAMIMEX
tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente minas

# Opciones
--delay 4            # segundos entre peticiones (default 4)
--max-detalles 3     # fichas de producto a visitar (default 3)
```

Salidas:

- `resources/data/scraped/ulprospector.json`
- `resources/data/scraped/minas.json`

## Verificación (offline)

```bash
tools/scraper/.venv/bin/python tools/scraper/verify.py
```

Valida esquema, conteos mínimos, unicidad de slugs, URLs y ausencia de datos
personales. No usa red. Devuelve 1 si algo falla.

## Importar a la base

```bash
php tools/importar_scraped.php --dry-run
php tools/importar_scraped.php           # perfiles inactivos para revisión
```

## Reglas que respeta el scraper

- Consulta `robots.txt` por host y **aborta** si la ruta está desautorizada.
- `Crawl-delay` propio de 4 s (UL Prospector declara 1 s) y número pequeño de
  páginas por corrida.
- No copia descripciones, documentos, imágenes ni fichas completas: solo
  nombres, categorías, IDs y URLs.
- CAMIMEX: solo nombres de empresa; no captura datos de contacto personales.
- Guarda HTML crudo únicamente en `.cache/` (ignorado por git) para depuración.

## Problemas comunes

| Síntoma | Causa / solución |
|---|---|
| `Scrapling no está disponible` | Falta el venv: instala `requirements.txt`. |
| UL Prospector devuelve 403 o página de bloqueo | El JSON guarda `bloqueo` con el status; reintenta más tarde o baja el ritmo. |
| `robots.txt ... no permite` | La ruta está desautorizada; no insistas. |
| Cambió el HTML y salen 0 categorías/proveedores | Revisa selectores en `scrape.py` y ejecuta `verify.py`. |
| `verify.py` falla por conteos | Borra el JSON incompleto y vuelve a correr el scraper. |
