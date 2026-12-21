#!/bin/sh
set -eu

REPO="brsxdlols/mkauth-gerador-nfcom"
BRANCH="main"
MK_ROOT="/opt/mk-auth"
ADDON_REL="admin/addons/gerador_nf_dici"
LAYOUT_REL="print_pdf/nfcom/modelo01"
MENU_REL="admin/addons/addon.js"
BACKUP_ROOT="$MK_ROOT/backups/gerador_nf_dici"
MAIL_ROOT="/var/lib/mkauth-nfcom-mail"
BEGIN_MARKER="// BEGIN mkauth-gerador-nfcom (managed)"
END_MARKER="// END mkauth-gerador-nfcom (managed)"

say() { printf '%s\n' "[mkauth-gerador-nfcom] $*"; }
die() { say "ERRO: $*" >&2; exit 1; }
need() { command -v "$1" >/dev/null 2>&1 || die "Comando obrigatório ausente: $1"; }

[ "$(id -u)" -eq 0 ] || die "Execute como root."
[ -d "$MK_ROOT/admin/addons" ] || die "MK-Auth não encontrado em $MK_ROOT."
[ -r "$MK_ROOT/include/conexao.php" ] || die "Conexão padrão do MK-Auth não encontrada."
need tar
need php
[ -r "$MK_ROOT/admin/sessao_admin.hhvm" ] || die "Controle administrativo nativo incompativel; revisao necessaria."
php -r 'exit(class_exists("DOMDocument") ? 0 : 1);' || die "Extensao PHP DOM necessaria para o XML autorizado."

download() {
    url="$1" dest="$2"
    if command -v curl >/dev/null 2>&1; then
        curl --fail --location --silent --show-error --retry 3 --connect-timeout 15 "$url" -o "$dest"
    elif command -v wget >/dev/null 2>&1; then
        wget -q --timeout=30 -O "$dest" "$url"
    else
        die "Instale curl ou wget."
    fi
}

restore_backup() {
    backup="$1"
    [ "$backup" = latest ] && backup="$(find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d | sort | tail -n 1)"
    [ -n "$backup" ] && [ -d "$backup" ] || die "Backup não encontrado: $1"
    say "Restaurando $backup"
    if [ -f "$backup/mail-runtime/restore-runtime.py" ]; then
        python3 "$backup/mail-runtime/restore-runtime.py" --rollback "$backup"
    fi
    [ -d "$backup/addon" ] && { rm -rf "$MK_ROOT/$ADDON_REL"; cp -a "$backup/addon" "$MK_ROOT/$ADDON_REL"; }
    [ -d "$backup/layout" ] && { rm -rf "$MK_ROOT/$LAYOUT_REL"; cp -a "$backup/layout" "$MK_ROOT/$LAYOUT_REL"; }
    if [ -d "$backup/rel_trafego" ]; then
        rm -rf "$MK_ROOT/admin/addons/rel_trafego"
        cp -a "$backup/rel_trafego" "$MK_ROOT/admin/addons/rel_trafego"
    elif [ -f "$backup/rel_trafego.absent" ]; then
        rm -rf "$MK_ROOT/admin/addons/rel_trafego"
    fi
    [ -f "$backup/addon.js" ] && cp -a "$backup/addon.js" "$MK_ROOT/$MENU_REL"
    if [ -f "$backup/email-template.json" ]; then
        mkdir -p "$MAIL_ROOT"
        cp -a "$backup/email-template.json" "$MAIL_ROOT/template.json"
    fi
    if [ -f "$backup/print-layout.json" ]; then
        cp -a "$backup/print-layout.json" "$MAIL_ROOT/print-layout.json"
    elif [ -f "$backup/print-layout.absent" ]; then
        rm -f "$MAIL_ROOT/print-layout.json"
    fi
    say "Rollback concluído."
    exit 0
}

if [ "${1:-}" = "--rollback" ]; then
    restore_backup "${2:-latest}"
fi

timestamp="$(date +%Y%m%d-%H%M%S)-$$"
tmp="$(mktemp -d /tmp/mkauth-gerador-nfcom.XXXXXX)"
trap 'rm -rf "$tmp"' EXIT HUP INT TERM
archive="$tmp/source.tar.gz"
url="https://github.com/$REPO/archive/refs/heads/$BRANCH.tar.gz"
say "Baixando a versão mais recente da branch $BRANCH..."
download "$url" "$archive"
tar -xzf "$archive" -C "$tmp"
src="$(find "$tmp" -mindepth 1 -maxdepth 1 -type d -name 'mkauth-gerador-nfcom-*' | head -n 1)"
[ -d "$src/addon" ] && [ -d "$src/layout/modelo01" ] || die "Pacote incompleto."

version="$(tr -d '\r\n' < "$src/VERSION")"
say "Validando versão $version com PHP $(php -r 'echo PHP_VERSION;')..."
find "$src/addon" -type f \( -name '*.php' -o -name '*.hhvm' \) -exec php -l {} \; >/dev/null
[ -s "$src/layout/modelo01/nota.html" ] || die "layout/nota.html ausente."
[ -s "$src/layout/modelo01/topo.html" ] || die "layout/topo.html ausente."
if [ "$MK_ROOT" = /opt/mk-auth ]; then
    python3 "$src/scripts/install-mail-runtime.py" --preflight
fi

backup="$BACKUP_ROOT/$timestamp"
mkdir -p "$backup"
[ ! -e "$MK_ROOT/$ADDON_REL" ] || cp -a "$MK_ROOT/$ADDON_REL" "$backup/addon"
[ ! -e "$MK_ROOT/$LAYOUT_REL" ] || cp -a "$MK_ROOT/$LAYOUT_REL" "$backup/layout"
[ ! -e "$MK_ROOT/$MENU_REL" ] || cp -a "$MK_ROOT/$MENU_REL" "$backup/addon.js"
[ ! -e "$MK_ROOT/admin/addons/rel_trafego" ] || cp -a "$MK_ROOT/admin/addons/rel_trafego" "$backup/rel_trafego"
[ -e "$MK_ROOT/admin/addons/rel_trafego" ] || : > "$backup/rel_trafego.absent"
[ ! -f "$MAIL_ROOT/template.json" ] || cp -a "$MAIL_ROOT/template.json" "$backup/email-template.json"
[ ! -f "$MAIL_ROOT/print-layout.json" ] || cp -a "$MAIL_ROOT/print-layout.json" "$backup/print-layout.json"
[ -f "$MAIL_ROOT/print-layout.json" ] || : > "$backup/print-layout.absent"
say "Backup criado em $backup"

web_user=""
for candidate in www-data apache; do
    if id "$candidate" >/dev/null 2>&1; then web_user="$candidate"; break; fi
done
[ -n "$web_user" ] || die "Usuario do servidor web nao identificado."
mkdir -p "$MAIL_ROOT/receipts"
chmod 0700 "$MAIL_ROOT" "$MAIL_ROOT/receipts"
chown "$web_user:$web_user" "$MAIL_ROOT" "$MAIL_ROOT/receipts"
if [ -f "$MAIL_ROOT/template.json" ]; then
    chmod 0600 "$MAIL_ROOT/template.json"
    chown "$web_user:$web_user" "$MAIL_ROOT/template.json"
fi

stage_addon="$tmp/addon.new"
stage_layout="$tmp/layout.new"
cp -a "$src/addon" "$stage_addon"
# The XML renderer owns addon/print/. Preserve native layouts and emergency fixes byte for byte.
[ -d "$MK_ROOT/$LAYOUT_REL" ] || die "Modelo nativo ausente; instalacao interrompida para revisao."
cp -a "$MK_ROOT/$LAYOUT_REL" "$stage_layout"
if [ -f "$MK_ROOT/$ADDON_REL/bf-nfcom-xml-fix.js" ]; then
    cp -a "$MK_ROOT/$ADDON_REL/bf-nfcom-xml-fix.js" "$stage_addon/bf-nfcom-xml-fix.js"
    say "Patch BF NFCOM XML FIX existente preservado no fluxo nativo. Novo fluxo XML independente."
    printf '%s\n' 'BF-NFCOM-XML-FIX-preserved' > "$backup/emergency-patch-preserved"
fi
for required in nav/navbar.php nfcom_workspace.css nfcom_workspace.js nfcom_document_view.php nfcom_document_view.js print/document-view.css nfcom_mail_queue.php nfcom_mail_worker.php nfcom_native_api.php nfcom_print_settings.php print_xml.php nfcom_xml_render.php nfcom_document_service.php nfcom_pagination.php nfcom_mail_api.php nfcom_mail_service.php nfcom_mail_ui.php nfcom_mail.js nfcom_mail.css nfcom_smtp_test.js nfcom_smtp_probe.php nfcom_print_config.php nfcom_print_config_api.php nfcom_print_config.js nfcom_moc_render.php print/moc.css print/nota.html print/topo.html; do
    [ -s "$stage_addon/$required" ] || die "Impressao XML incompleta: $required"
done
for binary in /usr/bin/qrencode /usr/bin/wkhtmltopdf /usr/bin/timeout; do
    [ -x "$binary" ] || say "AVISO: $binary ausente; impressao/download XML informara indisponibilidade."
done

# addons.class.php é reservado e pode ser recriado pelo próprio MK-Auth.
rm -f "$stage_addon/addons.class.php"
if [ -e "$MK_ROOT/include/addons.inc.hhvm" ]; then
    ln -s "$MK_ROOT/include/addons.inc.hhvm" "$stage_addon/addons.class.php"
elif [ -e "$MK_ROOT/$ADDON_REL/addons.class.php" ] || [ -L "$MK_ROOT/$ADDON_REL/addons.class.php" ]; then
    cp -a "$MK_ROOT/$ADDON_REL/addons.class.php" "$stage_addon/addons.class.php"
fi
find "$stage_addon" -type d -exec chmod 755 {} \;
find "$stage_addon" -type f -exec chmod 644 {} \;


chown -R root:root "$stage_addon"

rm -rf "$MK_ROOT/$ADDON_REL.new" "$MK_ROOT/$LAYOUT_REL.new"
mkdir -p "$(dirname "$MK_ROOT/$ADDON_REL")" "$(dirname "$MK_ROOT/$LAYOUT_REL")"
mv "$stage_addon" "$MK_ROOT/$ADDON_REL.new"
mv "$stage_layout" "$MK_ROOT/$LAYOUT_REL.new"
rm -rf "$MK_ROOT/$ADDON_REL" "$MK_ROOT/$LAYOUT_REL"
mv "$MK_ROOT/$ADDON_REL.new" "$MK_ROOT/$ADDON_REL"
mv "$MK_ROOT/$LAYOUT_REL.new" "$MK_ROOT/$LAYOUT_REL"


# Relatorio de Trafego: pacote comum, sem credenciais ou dados de clientes.
[ -d "$src/rel_trafego" ] || die "Relatorio de Trafego ausente no pacote."
find "$src/rel_trafego" -type f -name '*.php' -exec php -l {} \; >/dev/null
mkdir -p "$MK_ROOT/admin/addons/rel_trafego"
cp -a "$src/rel_trafego/." "$MK_ROOT/admin/addons/rel_trafego/"
find "$MK_ROOT/admin/addons/rel_trafego" -type d -exec chmod 755 {} \;
find "$MK_ROOT/admin/addons/rel_trafego" -type f -exec chmod 644 {} \;
chown -R root:root "$MK_ROOT/admin/addons/rel_trafego"

menu="$MK_ROOT/$MENU_REL"
[ -f "$menu" ] || : > "$menu"
awk -v begin="$BEGIN_MARKER" -v end="$END_MARKER" '
    $0 == begin { managed=1; next }
    $0 == end { managed=0; next }
    managed { next }
    /addons\/gerador_nf_dici\// { next }
    /addons\/rel_trafego\// { next }
    { print }
' "$menu" > "$tmp/addon.js"
{
    cat "$tmp/addon.js"
    printf '\n%s\n' "$BEGIN_MARKER"
    printf '%s\n' "add_menu.provedor('{\"plink\": \"' + minha_url + 'addons/gerador_nf_dici/index.hhvm\", \"ptext\": \"NFCOM / Gerador NF DICI\"}');"
    printf '%s\n' "add_menu.provedor('{\"plink\": \"' + minha_url + 'addons/rel_trafego/\", \"ptext\": \"Relatorio de Trafego\"}');"
    printf '%s\n' "if (/\\/conf_email_serv\\.hhvm$/.test(location.pathname)) { var bfSmtpScript=document.createElement('script'); bfSmtpScript.src='/admin/addons/gerador_nf_dici/nfcom_smtp_test.js?v=2.2.2'; document.head.appendChild(bfSmtpScript); }"
    printf '%s\n' "if (/\\/conf_nfcom\\.hhvm$/.test(location.pathname)) { var bfPrintScript=document.createElement('script'); bfPrintScript.src='/admin/addons/gerador_nf_dici/nfcom_print_config.js?v=2.2.2'; document.head.appendChild(bfPrintScript); }"
    printf '%s\n' "$END_MARKER"
} > "$tmp/addon.js.new"
cp "$tmp/addon.js.new" "$menu"
chmod 644 "$menu"
chown root:root "$menu"

find "$MK_ROOT/$ADDON_REL" -type f \( -name '*.php' -o -name '*.hhvm' \) -exec php -l {} \; >/dev/null
count="$(grep -cF "$BEGIN_MARKER" "$menu")"
[ "$count" -eq 1 ] || die "Registro de menu inválido; use --rollback $backup"
if [ "$MK_ROOT" = /opt/mk-auth ]; then
    python3 "$src/scripts/install-mail-runtime.py" "$backup"
fi
printf '%s\n' "$version" > "$MK_ROOT/$ADDON_REL/.installed-version"

say "Instalação $version concluída."
say "Addon: $MK_ROOT/$ADDON_REL"
say "Layout nativo preservado: $MK_ROOT/$LAYOUT_REL"
say "DANFE-COM XML e PDF: $MK_ROOT/$ADDON_REL/print_xml.php"
say "Backup/rollback: sh install.sh --rollback $backup"

