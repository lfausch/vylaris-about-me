#!/bin/sh
# Vylaris About Me: installs and updates the Docker setup.
#   ./install.sh                          asks for the domain
#   ./install.sh --npm about.example.ch   behind Nginx Proxy Manager on this server
#       --npm-network NAME                Docker network of the proxy, if not detected
#       --npm-remote                      the proxy runs on another server
#   ./install.sh --domain about.example.ch    with automatic HTTPS (ports 80 and 443)
#   ./install.sh --url https://about.example.ch   behind your own reverse proxy
#   ./install.sh --url http://192.168.1.20:8080   reachable in the local network, no HTTPS
#   ./install.sh                          run again after an update: rebuilds and migrates
#   ./install.sh stop | status | logs
set -eu
cd "$(dirname "$0")"

say() { printf '%s\n' "$*"; }
die() { printf 'Fehler: %s\n' "$*" >&2; exit 1; }
usage() { sed -n '2,12s/^# \{0,1\}//p' "$0"; exit "${1:-0}"; }

command=up domain='' url='' port='' assume_yes='' npm='' npm_network='' npm_remote=''
while [ $# -gt 0 ]; do
    case "$1" in
        --domain) [ $# -ge 2 ] || die "--domain braucht einen Wert"; domain=$2; shift 2 ;;
        --npm) [ $# -ge 2 ] || die "--npm braucht die Domain"; npm=$2; shift 2 ;;
        --npm-network) [ $# -ge 2 ] || die "--npm-network braucht einen Wert"; npm_network=$2; shift 2 ;;
        --npm-remote) npm_remote=1; shift ;;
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
# Container of Nginx Proxy Manager on this server, if one is running.
find_npm() { docker ps --format '{{.ID}} {{.Image}}' | awk '$2 ~ /nginx-proxy-manager/ { print $1; exit }'; }
check_domain() { case "$1" in *[!A-Za-z0-9.-]*) die "Die Domain ohne https:// und ohne Pfad angeben." ;; esac; }
random() { od -An -N"$1" -tx1 /dev/urandom | tr -d ' \n'; }

fresh=''
if [ ! -f .env ]; then
    # A new password would not match an existing database.
    if docker volume inspect "${COMPOSE_PROJECT_NAME:-vylaris-about-me}_db" >/dev/null 2>&1; then
        die "Es gibt schon eine Datenbank, aber keine .env. Bitte die .env der bisherigen Installation hierher kopieren."
    fi
    if [ -z "$domain$url$npm" ] && [ -z "$assume_yes" ] && [ -t 0 ]; then
        if [ -n "$(find_npm)" ]; then
            say "Nginx Proxy Manager gefunden. Unter welcher Domain soll die Plattform laufen?"
            printf 'Leer lassen für einen lokalen Test: '
            read -r npm
        else
            say "Domain für die Installation (mit automatischem HTTPS)."
            printf 'Leer lassen für einen lokalen Test oder einen eigenen Reverse Proxy: '
            read -r domain
        fi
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

if [ -n "$npm" ]; then
    [ -z "$domain$url" ] || die "--npm nicht zusammen mit --domain oder --url verwenden."
    check_domain "$npm"
    network=$npm_network mode=''
    if [ -z "$network" ] && [ -z "$npm_remote" ]; then
        id=$(find_npm)
        [ -n "$id" ] || die "Kein laufender Nginx Proxy Manager gefunden. --npm-network NAME angeben, oder --npm-remote, wenn er auf einem anderen Server läuft."
        mode=$(docker inspect -f '{{.HostConfig.NetworkMode}}' "$id")
        for name in $(docker inspect -f '{{range $name, $conf := .NetworkSettings.Networks}}{{$name}} {{end}}' "$id"); do
            case "$name" in bridge|host|none) ;; *) network=$name; break ;; esac
        done
    fi
    drop COMPOSE_FILE
    drop APP_DOMAIN
    drop PROXY_NETWORK
    put APP_URL "https://$npm"
    put TRUSTED_PROXIES '*'
    if [ -n "$network" ]; then
        docker network inspect "$network" >/dev/null 2>&1 || die "Das Docker-Netzwerk '$network' gibt es nicht (docker network ls)."
        put PROXY_NETWORK "$network"
        put COMPOSE_FILE docker-compose.yml:docker-compose.proxy.yml
        put NPM_FORWARD vylaris-about-me:80
    elif [ -n "$npm_remote" ]; then
        put HTTP_BIND 0.0.0.0
        address=$(hostname -I 2>/dev/null | awk '{ print $1 }')
        put NPM_FORWARD "${address:-IP-dieses-Servers}:$(get HTTP_PORT)"
        say "Hinweis: Port $(get HTTP_PORT) ist im Netz offen. Mit der Firewall nur den Proxy zulassen."
    elif [ "$mode" = host ]; then
        put HTTP_BIND 127.0.0.1
        put NPM_FORWARD "127.0.0.1:$(get HTTP_PORT)"
    else
        # The proxy only sits on Docker's default bridge: listen on its gateway.
        gateway=$(docker network inspect -f '{{(index .IPAM.Config 0).Gateway}}' bridge)
        put HTTP_BIND "$gateway"
        put NPM_FORWARD "$gateway:$(get HTTP_PORT)"
    fi
elif [ -n "$domain" ]; then
    check_domain "$domain"
    drop PROXY_NETWORK
    drop NPM_FORWARD
    put APP_DOMAIN "$domain"
    put APP_URL "https://$domain"
    put HTTP_BIND 127.0.0.1
    put TRUSTED_PROXIES '*'
    put COMPOSE_FILE docker-compose.yml:docker-compose.https.yml
elif [ -n "$url" ]; then
    drop COMPOSE_FILE
    drop APP_DOMAIN
    drop PROXY_NETWORK
    drop NPM_FORWARD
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
forward=$(get NPM_FORWARD)
if [ -n "$forward" ]; then
    say ""
    say "Im Nginx Proxy Manager unter Hosts > Proxy Hosts > Add Proxy Host:"
    say "  Domain Names:          $(get APP_URL | sed 's#^https://##')"
    say "  Scheme:                http"
    say "  Forward Hostname / IP: ${forward%:*}"
    say "  Forward Port:          ${forward##*:}"
    say "  Reiter SSL:            Zertifikat anfordern, Force SSL einschalten"
    say ""
fi
if [ "$(get MAIL_MAILER)" = log ]; then
    say "E-Mail ist noch nicht eingerichtet: in der .env MAIL_MAILER=smtp und MAIL_HOST usw. setzen, dann ./install.sh"
fi
if [ -z "$(get APP_DOMAIN)$forward" ] && [ "$(get HTTP_BIND)" = 127.0.0.1 ]; then
    say "Der Port $(get HTTP_PORT) ist nur auf diesem Server erreichbar (Reverse Proxy oder SSH-Tunnel)."
fi
