#!/usr/bin/env python3
"""
Scraper de fuentes para el marketplace de Arcillas MX.

Fuentes:
  ulp    UL Prospector /es/la/PersonalCare — estructura del directorio
         (categorías, materiales, proveedores) como referencia de arquitectura.
  minas  CAMIMEX · listado público de empresas afiliadas (nombres de empresa).

Uso:
  tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente todo
  tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente ulp --max-detalles 2
  tools/scraper/.venv/bin/python tools/scraper/scrape.py --fuente minas --delay 5

Salidas (JSON, UTF-8):
  resources/data/scraped/ulprospector.json
  resources/data/scraped/minas.json

Notas legales y de ética:
  - Respeta robots.txt y los términos de cada sitio; el scraper usa un ritmo
    bajo (--delay, por defecto 4 s) y un número pequeño de páginas.
  - De UL Prospector solo se extraen hechos estructurales (nombres, categorías,
    identificadores y URLs). NO se copian descripciones, documentos ni fichas.
  - De CAMIMEX solo se toman nombres de empresas del listado público de
    afiliadas; no se recaban datos personales.
  - Ver docs/investigacion/scraping-fuentes-mineras.md.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import time
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import unquote, urljoin, urlparse

BASE_DIR = Path(__file__).resolve().parents[2]
SALIDA_DIR = BASE_DIR / "resources" / "data" / "scraped"
CACHE_DIR = Path(__file__).resolve().parent / ".cache"

ULP_BASE = "https://www.ulprospector.com/es/la/PersonalCare"
ULP_PRODUCTOS = ULP_BASE + "/Product"
CAMIMEX_URL = "https://camimex.org.mx/index.php/directorio/afiliados"

try:  # Scrapling es la vía principal; urllib queda solo como diagnóstico.
    from scrapling.fetchers import Fetcher  # type: ignore
    TIENE_SCRAPLING = True
except Exception as exc:  # pragma: no cover - depende del entorno
    Fetcher = None  # type: ignore
    TIENE_SCRAPLING = False
    ERROR_SCRAPLING = str(exc)


def ahora() -> str:
    return datetime.now(timezone.utc).astimezone().isoformat(timespec="seconds")


def log(mensaje: str) -> None:
    print(mensaje, flush=True)


def texto(selector) -> str:
    """Texto limpio de un selector de Scrapling (API estable entre versiones)."""
    if selector is None:
        return ""
    try:
        valor = selector.text
    except Exception:
        valor = selector.get_all_text()
    return re.sub(r"\s+", " ", str(valor)).strip()


def slugify(valor: str) -> str:
    import unicodedata

    normal = unicodedata.normalize("NFKD", valor)
    normal = "".join(c for c in normal if not unicodedata.combining(c))
    return re.sub(r"-+", "-", re.sub(r"[^a-zA-Z0-9]+", "-", normal)).strip("-").lower()


def nombre_legible(slug_o_url: str) -> str:
    """Convierte 'Aceites-esenciales-y-aguas' en 'Aceites esenciales y aguas'."""
    valor = unquote(urlparse(slug_o_url).path).rstrip("/").split("/")[-1]
    valor = valor.replace("-", " ").replace("_", " ")
    return re.sub(r"\s+", " ", valor).strip()


_ROBOTS: dict[str, "RobotFileParser"] = {}


def robots_permite(url: str) -> bool:
    """Consulta robots.txt del host (cacheado) y respeta sus reglas."""
    from urllib.request import Request, urlopen
    from urllib.robotparser import RobotFileParser

    host = urlparse(url).netloc
    if host not in _ROBOTS:
        parser = RobotFileParser()
        try:
            solicitud = Request(
                f"https://{host}/robots.txt",
                headers={"User-Agent": "ArcillasMXBot/1.0 (+https://arcillas.mx, uso de referencia)"},
            )
            with urlopen(solicitud, timeout=15) as respuesta:  # noqa: S310 (hosts fijos del scraper)
                parser.parse(respuesta.read().decode("utf-8", "ignore").splitlines())
        except Exception:
            # Si no hay robots.txt accesible, se documenta y se continúa con ritmo bajo.
            parser.parse([])
        _ROBOTS[host] = parser
    return _ROBOTS[host].can_fetch("*", url)


def fetch(url: str, delay: float, timeout: int = 45, reintentos: int = 2):
    if not TIENE_SCRAPLING:
        raise RuntimeError(
            "Scrapling no está disponible. Crea el venv e instala requirements.txt: "
            "python3 -m venv tools/scraper/.venv && tools/scraper/.venv/bin/pip install -r tools/scraper/requirements.txt"
        )
    if not robots_permite(url):
        raise RuntimeError(f"robots.txt de {urlparse(url).netloc} no permite acceder a {url}")
    ultimo_error: Exception | None = None
    for intento in range(1, reintentos + 2):
        try:
            pagina = Fetcher.get(url, stealthy_headers=True, timeout=timeout)
            if getattr(pagina, "status", 0) in (429, 500, 502, 503, 504):
                raise RuntimeError(f"HTTP {pagina.status} en {url}")
            return pagina
        except Exception as exc:  # red, timeout, reto anti-bot
            ultimo_error = exc
            if intento <= reintentos:
                espera = delay * intento
                log(f"  · reintento {intento}/{reintentos} en {espera:.1f}s ({exc})")
                time.sleep(espera)
    raise RuntimeError(f"No se pudo descargar {url}: {ultimo_error}")


def guardar_cache(nombre: str, pagina) -> None:
    """Guarda el HTML crudo solo para depuración local (no se versiona)."""
    try:
        CACHE_DIR.mkdir(parents=True, exist_ok=True)
        destino = CACHE_DIR / f"{nombre}-{int(time.time())}.html"
        cuerpo = pagina.body if isinstance(pagina.body, bytes) else str(pagina.body).encode()
        destino.write_bytes(cuerpo)
    except Exception:
        pass


def enlaces(pagina) -> list[str]:
    resultado = []
    for a in pagina.css("a"):
        href = (a.attrib or {}).get("href") or ""
        if href:
            resultado.append(urljoin(ULP_BASE, href))
    return resultado


def extraer_empresas_faceta(pagina) -> list[dict]:
    """Proveedores del panel 'Compañía' del buscador de UL Prospector.

    El HTML marca cada opción con input[data-ref-type="supplier"] y expone
    nombre, conteo y URL de perfil en atributos data-*. Si el marcado cambia,
    se cae a un parser de texto más conservador.
    """
    empresas: list[dict] = []
    vistos: set[str] = set()
    for inp in pagina.css('input[data-ref-type="supplier"]'):
        atributos = inp.attrib or {}
        etiqueta = str(atributos.get("data-ref-label") or "").strip()
        href = str(atributos.get("data-href") or "").strip()
        if not etiqueta:
            continue
        # data-ref-label trae "Nombre (idDeProveedor)"; el conteo está en el <span>.
        nombre = re.sub(r"\s*\(\d{1,9}\)\s*$", "", etiqueta).strip()
        if len(nombre) < 2 or nombre.casefold() in vistos:
            continue
        vistos.add(nombre.casefold())
        conteo = None
        nodo = inp
        for _ in range(3):  # input → label → li
            nodo = getattr(nodo, "parent", None)
            if nodo is None:
                break
            spans = nodo.css("span.text-right")
            if spans:
                digitos = re.sub(r"\D", "", texto(spans[0]))
                conteo = int(digitos) if digitos else None
                break
        id_proveedor = None
        coincidencia_id = re.search(r"/Suppliers/(\d+)/", href)
        if coincidencia_id:
            id_proveedor = int(coincidencia_id.group(1))
        empresas.append(
            {
                "nombre": nombre,
                "resultados": conteo,
                "proveedor_id": id_proveedor,
                "url_perfil": urljoin(ULP_BASE, href) if href else None,
                "industria": "PersonalCare",
            }
        )
    if empresas:
        return empresas

    texto_plano = pagina.get_all_text()
    patron = re.compile(r"^\s*([^\n()]{2,120})\s*\n\s*\((\d{1,7})\)\s*$", re.MULTILINE)
    for nombre, conteo in patron.findall(texto_plano):
        nombre = re.sub(r"\s+", " ", nombre).strip()
        if not nombre or len(nombre) < 2 or nombre.casefold() in vistos:
            continue
        vistos.add(nombre.casefold())
        empresas.append({"nombre": nombre, "resultados": int(conteo), "url_perfil": None, "industria": "PersonalCare"})
    return empresas


def scrape_ulp(max_detalles: int, delay: float) -> dict:
    log(f"▶ UL Prospector: {ULP_BASE}")
    inicio = time.time()
    resultado: dict = {
        "fuente": "ulprospector",
        "url_base": ULP_BASE,
        "capturado_en": ahora(),
        "bloqueo": None,
        "aviso": (
            "Solo datos estructurales y factuales (categorías, nombres, identificadores y URLs). "
            "No se copian descripciones, documentos ni fichas completas. Uso de referencia para la "
            "arquitectura del directorio; revisar términos de uso antes de cualquier republicación."
        ),
        "industria": {
            "slug": "PersonalCare",
            "nombre": "Cuidado Personal y Cosméticos",
            "url": ULP_BASE,
        },
        "categorias": [],
        "materiales": [],
        "proveedores": [],
        "http_status": None,
    }

    home = fetch(ULP_BASE, delay)
    resultado["http_status"] = getattr(home, "status", None)
    guardar_cache("ulp-home", home)

    titulo = texto(home.css("title::text")[0]) if home.css("title::text") else ""
    cuerpo = (home.body or b"").decode("utf-8", "ignore") if isinstance(home.body, bytes) else str(home.body)
    if "Blocked" in cuerpo or "Just a moment" in cuerpo or getattr(home, "status", 0) in (403, 429):
        resultado["bloqueo"] = {
            "http_status": getattr(home, "status", None),
            "titulo": titulo[:120],
            "notas": "La fuente respondió con bloqueo anti-bot; se conserva la evidencia y no se extraen datos.",
        }
        log(f"  ✖ Bloqueado por la fuente (HTTP {getattr(home, 'status', '?')})")
        return resultado

    log(f"  ✓ Home {getattr(home, 'status', '?')} · {len(cuerpo)} bytes · «{titulo[:70]}»")

    # ── Página de resultados: categorías y proveedores ────────────────
    time.sleep(delay)
    productos = fetch(ULP_PRODUCTOS, delay)
    guardar_cache("ulp-productos", productos)
    log(f"  ✓ Listado {getattr(productos, 'status', '?')}")

    vistos_cat: set[int] = set()
    for a in productos.css('a[href*="/Products/"]'):
        href = str((a.attrib or {}).get("href") or "")
        m = re.search(r"/Products/(\d+)/([^/]+?)(?:/Product)?/?$", href)
        if not m:
            continue
        cat_id, slug_url = int(m.group(1)), m.group(2)
        if cat_id in vistos_cat:
            continue
        vistos_cat.add(cat_id)
        nombre = texto(a) or nombre_legible(slug_url)
        resultado["categorias"].append(
            {
                "id": cat_id,
                "slug": slugify(nombre) or slug_url.lower(),
                "nombre": nombre,
                "url": f"{ULP_BASE}/Products/{cat_id}/{slug_url}/Product",
            }
        )
    # Ordena por id para que el JSON sea estable entre corridas.
    resultado["categorias"].sort(key=lambda c: c["id"])
    log(f"  · categorías: {len(resultado['categorias'])}")

    resultado["proveedores"] = extraer_empresas_faceta(productos)
    log(f"  · proveedores: {len(resultado['proveedores'])}")

    # ── Materiales: fichas de ejemplo (sin copiar contenido) ──────────
    detalle_urls: list[str] = []
    for pagina in (home, productos):
        for url in enlaces(pagina):
            if "/Detail/" not in url:
                continue
            limpia = url.split("?")[0]
            if limpia not in detalle_urls:
                detalle_urls.append(limpia)
    for url in detalle_urls[: max(0, max_detalles)]:
        time.sleep(delay)
        try:
            detalle = fetch(url, delay)
        except Exception as exc:
            log(f"  · ficha omitida {url}: {exc}")
            continue
        guardar_cache("ulp-detalle", detalle)
        m = re.search(r"/Detail/(\d+)/(\d+)/([^/?]+)", url)
        proveedor_id = int(m.group(1)) if m else None
        nombre = ""
        if detalle.css("h1"):
            nombre = texto(detalle.css("h1")[0])
        if not nombre and m:
            nombre = nombre_legible(m.group(3))
        proveedor = ""
        perfil = None
        for a in detalle.css('a[href*="/Suppliers/"]'):
            href = (a.attrib or {}).get("href") or ""
            if "/Suppliers/" in href:
                proveedor = texto(a)
                perfil = urljoin(ULP_BASE, href)
                break
        if not proveedor:
            for emp in resultado["proveedores"]:
                if emp["nombre"] in (detalle.get_all_text() or ""):
                    proveedor = emp["nombre"]
                    break
        inci = ""
        coincidencia = re.search(r"INCI Name:\s*([A-Za-z0-9 ,()\-/]{2,120})", detalle.get_all_text() or "")
        if coincidencia:
            inci = coincidencia.group(1).strip()
        cats = []
        for a in detalle.css('a[href*="/Products/"]'):
            href = (a.attrib or {}).get("href") or ""
            mm = re.search(r"/Products/(\d+)/([^/]+?)/?$", href)
            if mm:
                cats.append(nombre_legible(mm.group(2)))
        resultado["materiales"].append(
            {
                "nombre": nombre,
                "inci": inci,
                "proveedor": proveedor,
                "proveedor_id": proveedor_id,
                "categorias": sorted(set(cats))[:6],
                "url_ficha": url,
            }
        )
        log(f"  · ficha «{nombre[:60]}» · proveedor «{proveedor[:40]}»")

    resultado["metricas"] = {
        "categorias": len(resultado["categorias"]),
        "proveedores": len(resultado["proveedores"]),
        "materiales": len(resultado["materiales"]),
        "segundos": round(time.time() - inicio, 1),
    }
    return resultado


def scrape_minas(delay: float) -> dict:
    log(f"▶ CAMIMEX afiliados: {CAMIMEX_URL}")
    inicio = time.time()
    resultado: dict = {
        "fuente": "camimex",
        "url_base": CAMIMEX_URL,
        "capturado_en": ahora(),
        "http_status": None,
        "licencia_nota": (
            "Nombres de empresas tomados del listado público de afiliadas de CAMIMEX. "
            "Sin datos personales ni de contacto. Uso informativo; el alta en el marketplace "
            "requiere verificación y consentimiento de cada empresa."
        ),
        "empresas": [],
        "bloqueo": None,
    }
    pagina = fetch(CAMIMEX_URL, delay)
    resultado["http_status"] = getattr(pagina, "status", None)
    guardar_cache("camimex-afiliados", pagina)
    resumen = texto(pagina.css("h1")[0]) if pagina.css("h1") else ""
    log(f"  ✓ {getattr(pagina, 'status', '?')} · sección «{resumen[:60]}»")

    vistos: set[str] = set()
    for ul in pagina.css("ul.lista"):
        for li in ul.css("li"):
            nombre = texto(li)
            if len(nombre) < 3 or nombre.lower() in vistos:
                continue
            vistos.add(nombre.lower())
            resultado["empresas"].append(
                {
                    "nombre": nombre,
                    "slug": slugify(nombre),
                    "tipo": "mina",
                    "estado": None,
                    "ciudad": None,
                    "materiales": [],
                    "sitio_web": None,
                    "telefono": None,
                    "email": None,
                    "url_fuente": CAMIMEX_URL,
                    "notas": "Empresa afiliada a CAMIMEX; tipo y materiales por confirmar en el alta.",
                    "es_demostracion": False,
                }
            )
    resultado["empresas"].sort(key=lambda e: e["nombre"].lower())
    resultado["metricas"] = {"empresas": len(resultado["empresas"]), "segundos": round(time.time() - inicio, 1)}
    log(f"  · empresas: {len(resultado['empresas'])}")
    return resultado


def escribir(nombre_archivo: str, datos: dict) -> Path:
    SALIDA_DIR.mkdir(parents=True, exist_ok=True)
    destino = SALIDA_DIR / nombre_archivo
    destino.write_text(json.dumps(datos, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    return destino


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Scraper de fuentes para el marketplace de Arcillas MX")
    parser.add_argument("--fuente", choices=["todo", "ulp", "minas"], default="todo")
    parser.add_argument("--max-detalles", type=int, default=3, help="fichas de UL Prospector a visitar (por defecto 3)")
    parser.add_argument("--delay", type=float, default=4.0, help="segundos entre peticiones (por defecto 4)")
    args = parser.parse_args(argv)

    if not TIENE_SCRAPLING:
        log("✖ Scrapling no está instalado en el venv.")
        log(f"  Detalle: {ERROR_SCRAPLING if 'ERROR_SCRAPLING' in globals() else 'import falló'}")
        log("  Instala: python3 -m venv tools/scraper/.venv")
        log("           tools/scraper/.venv/bin/pip install -r tools/scraper/requirements.txt")
        return 1

    errores = 0
    if args.fuente in ("todo", "ulp"):
        try:
            datos = scrape_ulp(args.max_detalles, args.delay)
            destino = escribir("ulprospector.json", datos)
            log(f"  ✓ {destino.relative_to(BASE_DIR)}")
        except Exception as exc:
            errores += 1
            log(f"  ✖ UL Prospector: {exc}")
    if args.fuente in ("todo", "minas"):
        try:
            datos = scrape_minas(args.delay)
            destino = escribir("minas.json", datos)
            log(f"  ✓ {destino.relative_to(BASE_DIR)}")
        except Exception as exc:
            errores += 1
            log(f"  ✖ CAMIMEX: {exc}")

    log("\nListo. Valida con: tools/scraper/.venv/bin/python tools/scraper/verify.py")
    return 1 if errores and args.fuente == "todo" and errores == 2 else 0


if __name__ == "__main__":
    sys.exit(main())
