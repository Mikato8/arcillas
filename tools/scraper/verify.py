#!/usr/bin/env python3
"""
Verificación offline de los JSON generados por scrape.py.

No usa red. Comprueba esquema, conteos mínimos, unicidad de slugs y que no se
hayan capturado datos de contacto personales en la fuente de minería.

Uso:
  tools/scraper/.venv/bin/python tools/scraper/verify.py
  tools/scraper/.venv/bin/python tools/scraper/verify.py --estricto   # exige UL Prospector con datos
"""
from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parents[2]
DIR = BASE_DIR / "resources" / "data" / "scraped"

sys.path.insert(0, str(Path(__file__).resolve().parent))
from scrape import slugify  # noqa: E402  (reutiliza la normalización real)


class Fallos:
    def __init__(self) -> None:
        self.total = 0
        self.errores: list[str] = []

    def ok(self, mensaje: str) -> None:
        self.total += 1
        print(f"  [OK]    {mensaje}")

    def fallo(self, mensaje: str) -> None:
        self.total += 1
        self.errores.append(mensaje)
        print(f"  [FALLO] {mensaje}")

    def comprobar(self, mensaje: str, condicion: bool) -> None:
        self.ok(mensaje) if condicion else self.fallo(mensaje)


def cargar(nombre: str) -> dict | None:
    ruta = DIR / nombre
    if not ruta.is_file():
        print(f"  [FALLO] no existe {ruta.relative_to(BASE_DIR)}")
        return None
    try:
        return json.loads(ruta.read_text(encoding="utf-8"))
    except json.JSONDecodeError as exc:
        print(f"  [FALLO] JSON inválido en {nombre}: {exc}")
        return None


def verificar_ulp(datos: dict, fallos: Fallos, estricto: bool) -> None:
    print("\n── UL Prospector ─────────────────────")
    fallos.comprobar("tiene fuente=ulprospector", datos.get("fuente") == "ulprospector")
    fallos.comprobar("tiene fecha de captura", bool(datos.get("capturado_en")))
    fallos.comprobar("tiene url_base", bool(datos.get("url_base")))
    bloqueo = datos.get("bloqueo")
    if bloqueo:
        fallos.comprobar("bloqueo documentado con http_status", bloqueo.get("http_status") is not None)
        print(f"  · fuente bloqueada (HTTP {bloqueo.get('http_status')}); se acepta evidencia sin datos")
        if estricto:
            fallos.fallo("modo estricto: UL Prospector debía devolver datos")
        return
    categorias = datos.get("categorias") or []
    materiales = datos.get("materiales") or []
    proveedores = datos.get("proveedores") or []
    fallos.comprobar("http_status=200", datos.get("http_status") == 200)
    fallos.comprobar(f"categorías extraídas ({len(categorias)})", len(categorias) >= 10)
    fallos.comprobar(f"materiales de ejemplo ({len(materiales)})", len(materiales) >= (1 if estricto else 0))
    fallos.comprobar("proveedores extraídos", len(proveedores) >= 10)
    slugs = [c.get("slug") for c in categorias]
    fallos.comprobar("slugs de categoría únicos", len(slugs) == len(set(slugs)))
    urls = [c.get("url") for c in categorias]
    fallos.comprobar("URLs de categoría https", all(str(u).startswith("https://") for u in urls if u))
    for mat in materiales:
        if not mat.get("nombre"):
            fallos.fallo("material sin nombre")
            break
    else:
        fallos.ok("materiales con nombre")


def verificar_minas(datos: dict, fallos: Fallos) -> None:
    print("\n── Directorio minero (CAMIMEX) ───────")
    fallos.comprobar("tiene fuente=camimex", datos.get("fuente") == "camimex")
    fallos.comprobar("tiene licencia_nota", bool(datos.get("licencia_nota")))
    empresas = datos.get("empresas") or []
    fallos.comprobar(f"empresas extraídas ({len(empresas)})", len(empresas) >= 50)
    slugs = [e.get("slug") for e in empresas]
    fallos.comprobar("slugs de empresa únicos", len(slugs) == len(set(slugs)))
    fallos.comprobar("todas las empresas tienen nombre", all(e.get("nombre") for e in empresas))
    fallos.comprobar("todas tienen url_fuente", all(e.get("url_fuente") for e in empresas))
    campos_prohibidos = {"telefono", "email", "responsable", "curp", "rfc"}
    con_datos_personales = [e.get("nombre") for e in empresas if any(e.get(c) for c in campos_prohibidos)]
    fallos.comprobar("sin datos de contacto personal capturados", con_datos_personales == [])
    # La normalización debe ser estable y sin acentos.
    ejemplo = slugify("Minería Peñoles, S.A. de C.V.")
    fallos.comprobar(f"normalización de slug ({ejemplo})", ejemplo == "mineria-penoles-s-a-de-c-v")


def main() -> int:
    parser = argparse.ArgumentParser(description="Valida los JSON de scraping sin red")
    parser.add_argument("--estricto", action="store_true", help="exige datos de UL Prospector (falla si está bloqueado)")
    args = parser.parse_args()

    print("Verificando salidas de scraping…")
    fallos = Fallos()

    ulp = cargar("ulprospector.json")
    if ulp is not None:
        verificar_ulp(ulp, fallos, args.estricto)

    minas = cargar("minas.json")
    if minas is not None:
        verificar_minas(minas, fallos)

    print("\n" + "═" * 60)
    print(f"Resultado: {fallos.total} comprobaciones · {len(fallos.errores)} fallos")
    if fallos.errores:
        for error in fallos.errores:
            print(f"  ✗ {error}")
        return 1
    print("Todo en orden.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
