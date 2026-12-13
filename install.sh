#!/bin/sh
# Vylaris About Me: installs and updates the Docker setup.
#   ./install.sh                          asks for the domain
#   ./install.sh --domain about.example.ch    with automatic HTTPS (ports 80 and 443)
#   ./install.sh --url https://about.example.ch   behind your own reverse proxy
#   ./install.sh --url http://192.168.1.20:8080   reachable in the local network, no HTTPS
#   ./install.sh                          run again after an update: rebuilds and migrates
#   ./install.sh stop | status | logs
set -eu
cd "$(dirname "$0")"

say() { printf '%s\n' "$*"; }
die() { printf 'Fehler: %s\n' "$*" >&2; exit 1; }
usage() { sed -n '2,9s/^# \{0,1\}//p' "$0"; exit "${1:-0}"; }

command=up domain='' url='' port='' assume_yes=''
while [ $# -gt 0 ]; do
    case "$1" in
        --domain) [ $# -ge 2 ] || die "--domain braucht einen Wert"; domain=$2; shift 2 ;;
        --url) [ $# -ge 2 ] || die "--url braucht einen Wert"; url=${2%/}; shift 2 ;;
        --port) [ $# -ge 2 ] || die "--port braucht einen Wert"; port=$2; shift 2 ;;
        -y|--yes) assume_yes=1; shift ;;
        -h|--help) usage ;;
        up|stop|status|logs) command=$1; shift ;;
        *) say "Unbekannte Option: $1" >&2; usage 1 >&2 ;;
    esac
done

[ -f docker-compose.yml ] || die "docker-compose.yml fehlt. Die ZIP vollständig entpacken."
command -v docker >/dev/null 2>&1 || die "Docker ist nicht installiert: https://docs.docker.com/engine/install/"
docker compose version >/dev/null 2>&1 || die "Das Plugin 'docker compose' fehlt: https://docs.docker.com/compose/install/"
docker info >/dev/null 2>&1 || die "Kein Zugriff auf Docker. Läuft der Dienst? Sonst mit sudo starten."

case "$command" in
    stop) exec docker compose stop ;;
    status) exec docker compose ps ;;
    logs) exec docker compose logs -f --tail=100 ;;
esac

# Read and write single keys in .env without touching anything else.
get() { sed -n "s/^$1=//p" .env | tail -n 1 | sed 's/^"\(.*\)"$/\1/'; }
put() {
    tmp=$(mktemp .env.XXXXXX)
    KEY=$1 VALUE=$2 awk 'BEGIN { k = ENVIRON["KEY"] "=" }
        index($0, k) == 1 { if (!done) print k ENVIRON["VALUE"]; done = 1; next }
        { print }
        END { if (!done) print k ENVIRON["VALUE"] }' .env > "$tmp"
    cat "$tmp" > .env
    rm -f "$tmp"
}
drop() {
    tmp=$(mktemp .env.XXXXXX)
    grep -v "^$1=" .env > "$tmp" || true
    cat "$tmp" > .env
    rm -f "$tmp"
}
random() { od -An -N"$1" -tx1 /dev/urandom | tr -d ' \n'; }

fresh=''
if [ ! -f .env ]; then
    # A new password would not match an existing database.
    if docker volume inspect "${COMPOSE_PROJECT_NAME:-vylaris-about-me}_db" >/dev/null 2>&1; then
        die "Es gibt schon eine Datenbank, aber keine .env. Bitte die .env der bisherigen Installation hierher kopieren."
    fi
    if [ -z "$domain$url" ] && [ -z "$assume_yes" ] && [ -t 0 ]; then
        say "Domain für die Installation (mit automatischem HTTPS)."
        printf 'Leer lassen für einen lokalen Test oder einen eigenen Reverse Proxy: '
        read -r domain
    fi
    fresh=1
    umask 077
    cp .env.docker.example .env
    put DB_PASSWORD "$(random 24)"
    put SETUP_TOKEN "$(random 16)"
    put APP_URL "http://localhost:${port:-8080}"
    put TRUSTED_PROXIES ''
    # Until SMTP is set up, mails only appear in the log.
    put MAIL_MAILER log
fi

if [ -n "$port" ]; then
    case "$port" in *[!0-9]*) die "--port braucht eine Zahl." ;; esac
    put HTTP_PORT "$port"
    case "$(get APP_URL)" in http://localhost*) put APP_URL "http://localhost:$port" ;; esac
fi

if [ -n "$domain" ]; then
    case "$domain" in *[!A-Za-z0-9.-]*) die "Die Domain ohne https:// und ohne Pfad angeben." ;; esac
    put APP_DOMAIN "$domain"
    put APP_URL "https://$domain"
    put HTTP_BIND 127.0.0.1
    put TRUSTED_PROXIES '*'
    put COMPOSE_FILE docker-compose.yml:docker-compose.https.yml
elif [ -n "$url" ]; then
    drop COMPOSE_FILE
    drop APP_DOMAIN
    put APP_URL "$url"
    case "$url" in
        # HTTPS is terminated by a proxy on this machine.
        https://*) put HTTP_BIND 127.0.0.1; put TRUSTED_PROXIES '*' ;;
        http://localhost*|http://127.0.0.1*) put HTTP_BIND 127.0.0.1; put TRUSTED_PROXIES '' ;;
        http://*)
            put HTTP_BIND 0.0.0.0; put TRUSTED_PROXIES ''
            # Listen on the port that is part of the address.
            if [ -z "$port" ]; then
                host=${url#http://}; host=${host%%/*}
                case "$host" in *:*) put HTTP_PORT "${host##*:}" ;; *) put HTTP_PORT 80 ;; esac
            fi
            say "Hinweis: ohne HTTPS gehen Passwörter unverschlüsselt über das Netz."
            ;;
        *) die "Die Adresse muss mit http:// oder https:// beginnen." ;;
    esac
fi

say "Baue und starte die Container. Beim ersten Mal dauert das einige Minuten."
docker compose up -d --build --wait --remove-orphans || die "Start fehlgeschlagen. Details: ./install.sh logs"

say ""
say "Fertig. Adresse: $(get APP_URL)"
if docker compose exec -T app test -f storage/app/installed; then
    say "Die bestehende Installation wurde aktualisiert."
else
    say "Jetzt die Einrichtung im Browser öffnen: $(get APP_URL)/install"
    say "Setup-Token: $(get SETUP_TOKEN)"
    [ -z "$fresh" ] || say "Die Datei .env enthält alle Passwörter. Sichern und nicht weitergeben."
fi
if [ "$(get MAIL_MAILER)" = log ]; then
    say "E-Mail ist noch nicht eingerichtet: in der .env MAIL_MAILER=smtp und MAIL_HOST usw. setzen, dann ./install.sh"
fi
if [ -z "$(get APP_DOMAIN)" ] && [ "$(get HTTP_BIND)" = 127.0.0.1 ]; then
    say "Der Port $(get HTTP_PORT) ist nur auf diesem Server erreichbar (Reverse Proxy oder SSH-Tunnel)."
fi
