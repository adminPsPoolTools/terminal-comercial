#!/usr/bin/env bash
# Capturas responsive de una página del CRM con API simulada.
# Uso (desde la raíz del proyecto):
#   bash .claude/skills/diseno-responsive/scripts/capturas.sh <uri-pagina> [<uri-listado-ajax> <id-contenedor>]
# Salida: storage/app/capturas-responsive/{movil-375,tablet-820,escritorio-1440}.png + diagnóstico de anchos.
set -euo pipefail

PAGINA="${1:?Indica la URI de la página, p. ej. /agenda}"
LISTADO="${2:--}"
CONTENEDOR="${3:--}"
DIR_SCRIPTS="$(cd "$(dirname "$0")" && pwd)"
# En Git Bash, PHP y Chrome (programas Windows) necesitan rutas tipo C:/...
command -v cygpath >/dev/null 2>&1 && DIR_SCRIPTS="$(cygpath -m "$DIR_SCRIPTS")"
OUT="storage/app/capturas-responsive"
mkdir -p "$OUT"

CHROME=""
for c in "/c/Program Files/Google/Chrome/Application/chrome.exe" \
         "/c/Program Files (x86)/Microsoft/Edge/Application/msedge.exe" \
         "$(command -v google-chrome 2>/dev/null || true)" "$(command -v chromium 2>/dev/null || true)"; do
  [ -n "$c" ] && [ -x "$c" ] && CHROME="$c" && break
done
[ -z "$CHROME" ] && { echo "No se encontró Chrome/Edge"; exit 1; }

# Git Bash convierte "/agenda" en una ruta de Windows si no se desactiva
MSYS_NO_PATHCONV=1 php "$DIR_SCRIPTS/render.php" "$PAGINA" "$LISTADO" "$CONTENEDOR" "$OUT/pagina.html" < /dev/null
cp "$DIR_SCRIPTS/anchos.js" "$OUT/anchos.js"

ABS="$(cd "$OUT" && pwd -W 2>/dev/null || pwd)"
URL="file:///$ABS/pagina.html"

# Chrome headless no baja de 500px de ventana: el móvil se mide dentro de un iframe de 375px
printf '<!doctype html><html><body style="margin:0;background:#333"><iframe src="pagina.html" style="width:375px;height:2000px;border:0;background:#fff;display:block"></iframe></body></html>' > "$OUT/movil.html"

shot() { "$CHROME" --headless=new --disable-gpu --hide-scrollbars --virtual-time-budget=10000 --window-size="$2" --screenshot="$ABS/$1.png" "$3" >/dev/null 2>&1; }
shot movil-375       600,1600  "file:///$ABS/movil.html"
shot tablet-820      820,1180  "$URL"
shot escritorio-1440 1440,1000 "$URL"

diag() { "$CHROME" --headless=new --disable-gpu --virtual-time-budget=10000 --window-size="$1",900 --dump-dom "$URL" 2>/dev/null | sed -n '/<pre id="diag"/,/<\/pre>/p' | sed 's/<[^>]*>//g'; }
echo "── tablet 820:";     diag 820
echo "── escritorio 1440:"; diag 1440
echo "── móvil 375 (revisar la captura: el diagnóstico de móvil va dentro del iframe)"
echo
echo "Capturas en $ABS:"
ls "$OUT"/*.png
# Las vistas compiladas con datos simulados no deben quedarse en caché
php artisan view:clear >/dev/null 2>&1 || true
