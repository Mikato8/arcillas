#!/usr/bin/env bash
# ═══════════════════════════════════════════════════════════════════════
# Arcillas MX · smoke test de producción
#
#   ./tools/smoke.sh                       # usa SITE_URL de .deploy.env
#   ./tools/smoke.sh https://tu-dominio    # URL explícita
#
# Verifica rutas públicas, 404, protecciones de directorios internos,
# búsqueda facetada, sitemap y el endpoint de calculadoras.
# Devuelve 1 si algo falla.
# ═══════════════════════════════════════════════════════════════════════
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BASE="${1:-}"
if [ -z "$BASE" ] && [ -f "$ROOT/.deploy.env" ]; then
  # shellcheck disable=SC1091
  source "$ROOT/.deploy.env"
  BASE="${SITE_URL:-}"
fi
BASE="${BASE:-https://floralwhite-meerkat-876567.hostingersite.com}"
BASE="${BASE%/}"

TMP="$(mktemp -d "${TMPDIR:-/tmp}/arcillas-smoke.XXXXXX")"
trap 'rm -rf "$TMP"' EXIT
FALLOS=0

ok()   { printf '  \033[32m✓\033[0m %-72s %s\n' "$1" "$2"; }
fail() { printf '  \033[31m✗\033[0m %-72s %s\n' "$1" "$2"; FALLOS=$((FALLOS + 1)); }

check_status() {
  local ruta="$1" esperado="$2"
  local code
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 25 "$BASE$ruta" || echo "000")
  if [ "$code" = "$esperado" ]; then ok "$ruta" "$code"; else fail "$ruta" "esperado $esperado, obtenido $code"; fi
}

echo "▶ Smoke test: $BASE"
echo "  Rutas públicas"
for ruta in / /materiales /materiales/caolin-ceramico-grado-1 /industrias /proveedores \
            /anuncios /zonas /zonas/noroeste /anunciate /proveedor/login /proveedor/registro \
            /calculadoras /calculadoras/umf-esmalte /comparar /como-funciona /nosotros \
            /contacto /soy-comprador /soy-proveedor /aviso-de-privacidad /terminos \
            /sitemap.xml /admin/login; do
  check_status "$ruta" 200
done

echo "  Búsqueda y filtros"
check_status "/materiales?q=caolin" 200
check_status "/materiales?al2o3_min=35" 200
check_status "/anuncios?zona=noroeste" 200
check_status "/materiales?categoria=bentonita" 200
check_status "/materiales?q=xyzabc" 200

echo "  Errores y protecciones"
check_status /no-existe 404
check_status /calculadoras/no-existe 404
# En producción .htaccess responde 403; con el servidor embebido, 404. Nunca 200.
for ruta in /app/bootstrap.php /.env /database/seed.sql /tools/migrate.php /config/routes.php; do
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 25 "$BASE$ruta" || echo "000")
  if [ "$code" = "403" ] || [ "$code" = "404" ]; then
    ok "$ruta" "$code"
  else
    fail "$ruta" "esperado 403/404, obtenido $code"
  fi
done

echo "  Contenido"
curl -s --max-time 25 "$BASE/materiales" -o "$TMP/catalogo.html" || true
if grep -q 'tarjeta-material' "$TMP/catalogo.html"; then
  ok "catálogo renderiza tarjetas" "ok"
else
  fail "catálogo renderiza tarjetas" "sin tarjetas"
fi

curl -s --max-time 25 "$BASE/anuncios" -o "$TMP/anuncios.html" || true
if grep -q 'anuncio-card' "$TMP/anuncios.html"; then
  ok "marketplace renderiza anuncios" "ok"
else
  fail "marketplace renderiza anuncios" "sin tarjetas de anuncio (¿falta sembrar planes/anuncios?)"
fi

curl -s --max-time 25 "$BASE/proveedores" -o "$TMP/proveedores.html" || true
if grep -q 'form-registro-proveedor' "$TMP/proveedores.html"; then
  ok "directorio de proveedores con registro" "ok"
else
  fail "directorio de proveedores con registro" "sin formulario de registro"
fi

curl -s --max-time 25 "$BASE/industrias" -o "$TMP/industrias.html" || true
if grep -q 'form-registro-comprador' "$TMP/industrias.html"; then
  ok "industrias con registro de comprador" "ok"
else
  fail "industrias con registro de comprador" "sin formulario de comprador"
fi

curl -s --max-time 25 "$BASE/soy-comprador" -o "$TMP/soy-comprador.html" || true
if grep -q 'form-soy-comprador' "$TMP/soy-comprador.html"; then
  ok "soy-comprador con registro" "ok"
else
  fail "soy-comprador con registro" "sin formulario de comprador"
fi

curl -s --max-time 25 "$BASE/zonas" -o "$TMP/zonas.html" || true
if grep -q 'zona-card' "$TMP/zonas.html"; then
  ok "zonas geográficas renderizan tarjetas" "ok"
else
  fail "zonas geográficas renderizan tarjetas" "sin tarjetas de zona"
fi

code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 25 "$BASE/publicar" || echo "000")
if [ "$code" = "301" ] || [ "$code" = "302" ]; then
  ok "/publicar redirige a registro" "$code"
else
  fail "/publicar redirige a registro" "esperado 301/302, obtenido $code"
fi

URLS=$(curl -s --max-time 25 "$BASE/sitemap.xml" | grep -c '<url>' || true)
if [ "${URLS:-0}" -ge 90 ]; then ok "sitemap.xml" "$URLS URLs"; else fail "sitemap.xml" "$URLS URLs"; fi

echo "  Calculadora UMF (CSRF + JSON)"
curl -s -c "$TMP/cookies" "$BASE/calculadoras/umf-esmalte" -o "$TMP/calc.html"
TOKEN=$(grep -o 'name="_csrf" value="[^"]*"' "$TMP/calc.html" | head -1 | sed 's/.*value="//;s/"//' || true)
if [ -n "${TOKEN:-}" ]; then
  RESPUESTA=$(curl -s -b "$TMP/cookies" -H 'Content-Type: application/json' -H "X-CSRF-Token: $TOKEN" \
    -X POST "$BASE/api/calculadoras/umf-esmalte" \
    -d '{"mat_feldespato_potasico":40,"mat_caolin":20,"mat_silice":20,"mat_carbonato_calcio":20}' || true)
  if printf '%s' "$RESPUESTA" | grep -q '"ok":true'; then
    ok "POST /api/calculadoras/umf-esmalte" "ok:true"
  else
    fail "POST /api/calculadoras/umf-esmalte" "respuesta inesperada"
  fi
else
  fail "token CSRF de la calculadora" "no encontrado"
fi

echo
if [ "$FALLOS" -eq 0 ]; then
  echo "✓ Smoke test OK — sin fallos"
  exit 0
fi
echo "✗ Smoke test con $FALLOS fallo(s)"
exit 1
