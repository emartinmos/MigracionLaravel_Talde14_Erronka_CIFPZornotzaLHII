#!/usr/bin/env bash
# =============================================================================
# BERMEOKO UDALA — GALDUTAKOAK (LARAVEL 12 + PWA OFFLINE)
# Instalador automatico de produccion para servidores Linux (Ubuntu / Debian)
# Soporta:
#   1) Modo Docker (Docker Compose + Nginx HTTPS en host) [Recomendado]
#   2) Modo LEMP clasico sin Docker (Nginx + PHP 8.3-FPM + MariaDB)
#
# Uso interactivo:
#   sudo ./deploy/instalar-servidor.sh
#
# Uso automatizado (ejemplo):
#   sudo ./deploy/instalar-servidor.sh \
#     --modo docker \
#     --dominio-backoffice kudeaketa.bermeo.eus \
#     --dominio-portal objetugalduak.bermeo.eus \
#     --https certbot \
#     --email informatica@bermeo.eus \
#     --ips-permitidas "10.0.0.0/8 192.168.0.0/16" \
#     --no-interactivo
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CREDS_FILE="/root/galdutakoak-credenciales.txt"
BACKUP_DIR="/var/backups/galdutakoak"

MODO=""
DOMINIO_BO=""
DOMINIO_PORTAL=""
HTTPS_MODO=""
EMAIL_CERT=""
IPS_PERMITIDAS=""
NO_INTERACTIVO="false"
ROTATED_PASSWORDS="false"

# --- Utilidades ---
log()  { printf "\n\033[1;34m[GALDUTAKOAK]\033[0m %s\n" "$*"; }
ok()   { printf "\033[1;32m[OK]\033[0m %s\n" "$*"; }
warn() { printf "\033[1;33m[AVISO]\033[0m %s\n" "$*"; }
err()  { printf "\033[1;31m[ERROR]\033[0m %s\n" "$*" >&2; exit 1; }

rand_pass() {
    openssl rand -base64 32 | tr -dc 'A-Za-z0-9' | head -c 24
}

# --- Parseo de argumentos ---
while [[ $# -gt 0 ]]; do
    case "$1" in
        --modo) MODO="${2:-}"; shift 2 ;;
        --dominio-backoffice) DOMINIO_BO="${2:-}"; shift 2 ;;
        --dominio-portal) DOMINIO_PORTAL="${2:-}"; shift 2 ;;
        --https) HTTPS_MODO="${2:-}"; shift 2 ;;
        --email) EMAIL_CERT="${2:-}"; shift 2 ;;
        --ips-permitidas) IPS_PERMITIDAS="${2:-}"; shift 2 ;;
        --no-interactivo) NO_INTERACTIVO="true"; shift ;;
        -h|--help)
            sed -n '2,22p' "$0"
            exit 0
            ;;
        *) err "Parametro desconocido: $1 (usa --help)" ;;
    esac
done

# --- Verificaciones iniciales ---
[[ $EUID -eq 0 ]] || err "Este instalador debe ejecutarse como root (usa: sudo $0)"
[[ -f /etc/os-release ]] || err "No se detecto /etc/os-release (se requiere Ubuntu o Debian)."
# shellcheck source=/dev/null
source /etc/os-release
OS_ID="${ID:-unknown}"
[[ "$OS_ID" == "ubuntu" || "$OS_ID" == "debian" ]] || warn "Sistema detectado: $OS_ID. El script esta probado para Ubuntu/Debian."

# --- Asistente interactivo ---
if [[ "$NO_INTERACTIVO" != "true" ]]; then
    echo "================================================================"
    echo "  BERMEOKO UDALA — INSTALADOR GALDUTAKOAK (LARAVEL 12 + PWA)"
    echo "================================================================"
    echo ""

    if [[ -z "$MODO" ]]; then
        echo "Elige el tipo de despliegue:"
        echo "  1) Docker (Recomendado — contenedores aislados + Nginx HTTPS)"
        echo "  2) Servidor LEMP clasico sin Docker (Nginx + PHP 8.3 + MariaDB)"
        read -rp "Opcion [1]: " opt_modo
        case "${opt_modo:-1}" in
            2) MODO="lemp" ;;
            *) MODO="docker" ;;
        esac
    fi

    if [[ -z "$DOMINIO_BO" ]]; then
        read -rp "Dominio o IP del Back-office (ej. kudeaketa.bermeo.eus): " DOMINIO_BO
        DOMINIO_BO="${DOMINIO_BO:-kudeaketa.bermeo.local}"
    fi

    if [[ -z "$DOMINIO_PORTAL" ]]; then
        read -rp "Dominio o IP del Portal Ciudadano (ej. objetugalduak.bermeo.eus): " DOMINIO_PORTAL
        DOMINIO_PORTAL="${DOMINIO_PORTAL:-objetugalduak.bermeo.local}"
    fi

    if [[ -z "$HTTPS_MODO" ]]; then
        echo ""
        echo "Configuracion HTTPS (obligatorio para que el modo Offline PWA funcione fuera de localhost):"
        echo "  1) Let's Encrypt automatico (Certbot — requiere dominio publico con DNS apuntando aqui)"
        echo "  2) Certificado autofirmado / interno (intranet municipal — reemplazable por CA del Ayuntamiento)"
        echo "  3) Solo HTTP (pruebas internas sin PWA offline en red)"
        read -rp "Opcion [2]: " opt_https
        case "${opt_https:-2}" in
            1) HTTPS_MODO="certbot" ;;
            3) HTTPS_MODO="ninguno" ;;
            *) HTTPS_MODO="autofirmado" ;;
        esac
    fi

    if [[ "$HTTPS_MODO" == "certbot" && -z "$EMAIL_CERT" ]]; then
        read -rp "Email de aviso para Let's Encrypt (ej. informatica@bermeo.eus): " EMAIL_CERT
    fi

    if [[ -z "$IPS_PERMITIDAS" ]]; then
        read -rp "Restringir Back-office a redes/IPs concretas? (ej. '10.0.0.0/8 192.168.0.0/16' o Enter para abierto): " IPS_PERMITIDAS
    fi
fi

MODO="${MODO:-docker}"
DOMINIO_BO="${DOMINIO_BO:-kudeaketa.bermeo.local}"
DOMINIO_PORTAL="${DOMINIO_PORTAL:-objetugalduak.bermeo.local}"
HTTPS_MODO="${HTTPS_MODO:-autofirmado}"

[[ "$MODO" == "docker" || "$MODO" == "lemp" ]] || err "Modo invalido: $MODO (usa 'docker' o 'lemp')"
[[ "$HTTPS_MODO" == "certbot" || "$HTTPS_MODO" == "autofirmado" || "$HTTPS_MODO" == "ninguno" ]] || err "HTTPS invalido: $HTTPS_MODO"

SCHEME="https"
SECURE_COOKIE="true"
if [[ "$HTTPS_MODO" == "ninguno" ]]; then
    SCHEME="http"
    SECURE_COOKIE="false"
fi

# --- Paquetes comunes base y parches de seguridad ---
log "Actualizando repositorios, aplicando parches de seguridad e instalando utilidades base..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get upgrade -y -qq
apt-get install -y -qq curl git unzip openssl ca-certificates gnupg lsb-release nginx cron ufw fail2ban

if [[ "$HTTPS_MODO" == "certbot" ]]; then
    apt-get install -y -qq certbot python3-certbot-nginx
fi

# Ocultar version de Nginx globalmente
cat > /etc/nginx/conf.d/00-security.conf <<'EOF'
server_tokens off;
EOF

# Endurecimiento de firewall (UFW), Fail2ban y SSH
log "Configurando firewall UFW, Fail2ban y endurecimiento SSH..."
ufw default deny incoming >/dev/null 2>&1 || true
ufw default allow outgoing >/dev/null 2>&1 || true
ufw allow 22/tcp >/dev/null 2>&1 || true
ufw allow 80/tcp >/dev/null 2>&1 || true
ufw allow 443/tcp >/dev/null 2>&1 || true
ufw --force enable >/dev/null 2>&1 || true

cat > /etc/fail2ban/jail.d/galdutakoak.local <<'EOF'
[sshd]
enabled = true
maxretry = 5
bantime = 3600
findtime = 600
EOF
systemctl enable --now fail2ban >/dev/null 2>&1 || true

mkdir -p /etc/ssh/sshd_config.d
cat > /etc/ssh/sshd_config.d/99-galdutakoak.conf <<'EOF'
PermitRootLogin prohibit-password
X11Forwarding no
MaxAuthTries 3
EOF
sshd -t 2>/dev/null && systemctl reload ssh 2>/dev/null || true

# --- Contraseñas seguras ---
DB_ROOT_PASS="$(rand_pass)"
DB_ADMIN_PASS="$(rand_pass)"
DB_LANGILE_PASS="$(rand_pass)"
DB_IKUSLE_PASS="$(rand_pass)"
APP_ADMIN_PASS="$(rand_pass)"
APP_LANGILE_PASS="$(rand_pass)"
APP_IKUSLE_PASS="$(rand_pass)"

# Generar bloque Nginx de restriccion de IPs (si procede)
IP_ALLOW_BLOCK=""
if [[ -n "$IPS_PERMITIDAS" ]]; then
    IP_ALLOW_BLOCK="    # Restriccion de acceso por red municipal\n"
    for cidr in $IPS_PERMITIDAS; do
        IP_ALLOW_BLOCK+="    allow ${cidr};\n"
    done
    IP_ALLOW_BLOCK+="    deny all;\n"
fi

# Asegurar carpetas compartidas (permisos estrictos en backups RGPD)
mkdir -p \
    "$APP_DIR/partekatutako_datuak/sinadurak" \
    "$APP_DIR/artikulu_irudiak" \
    "$APP_DIR/logs" \
    "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

HSTS_HEADER=""
if [[ "$HTTPS_MODO" != "ninguno" ]]; then
    HSTS_HEADER='    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;'
fi

# =============================================================================
# FUNCION: Instalar certificados TLS (Certbot o Autofirmado)
# =============================================================================
configurar_tls() {
    if [[ "$HTTPS_MODO" == "ninguno" ]]; then
        warn "HTTPS desactivado. Recuerda que el Service Worker (PWA Offline) requiere HTTPS fuera de localhost."
        return
    fi

    if [[ "$HTTPS_MODO" == "certbot" ]]; then
        log "Solicitando certificados Let's Encrypt para $DOMINIO_BO y $DOMINIO_PORTAL..."
        local email_arg="--register-unsafely-without-email"
        if [[ -n "$EMAIL_CERT" ]]; then
            email_arg="--email $EMAIL_CERT"
        fi
        # shellcheck disable=SC2086
        certbot --nginx --non-interactive --agree-tos --redirect $email_arg \
            -d "$DOMINIO_BO" -d "$DOMINIO_PORTAL" \
            || warn "Certbot fallo (comprueba DNS/puerto 80). Puedes reintentarlo manualmente mas tarde."
        return
    fi

    if [[ "$HTTPS_MODO" == "autofirmado" ]]; then
        mkdir -p /etc/ssl/galdutakoak
        if [[ ! -f /etc/ssl/galdutakoak/privkey.pem || ! -f /etc/ssl/galdutakoak/fullchain.pem ]]; then
            log "Generando certificado TLS interno (reemplazable por la CA municipal)..."
            openssl req -x509 -nodes -days 825 -newkey rsa:2048 \
                -keyout /etc/ssl/galdutakoak/privkey.pem \
                -out /etc/ssl/galdutakoak/fullchain.pem \
                -subj "/C=ES/ST=Bizkaia/L=Bermeo/O=Bermeoko Udala/CN=${DOMINIO_BO}" \
                -addext "subjectAltName=DNS:${DOMINIO_BO},DNS:${DOMINIO_PORTAL},IP:127.0.0.1" \
                >/dev/null 2>&1
            chmod 600 /etc/ssl/galdutakoak/privkey.pem
        else
            ok "Certificado TLS existente preservado en /etc/ssl/galdutakoak/."
        fi

        for site in galdutakoak-backoffice galdutakoak-portal; do
            local conf="/etc/nginx/sites-available/${site}.conf"
            local domain="$DOMINIO_BO"
            [[ "$site" == "galdutakoak-portal" ]] && domain="$DOMINIO_PORTAL"

            sed -i 's/listen 80;/listen 443 ssl http2;\n    ssl_certificate \/etc\/ssl\/galdutakoak\/fullchain.pem;\n    ssl_certificate_key \/etc\/ssl\/galdutakoak\/privkey.pem;\n    ssl_protocols TLSv1.2 TLSv1.3;/' "$conf"
            cat >> "$conf" <<EOF

server {
    listen 80;
    server_name ${domain};
    return 301 https://\$host\$request_uri;
}
EOF
        done
        nginx -t
        systemctl reload nginx
        ok "Certificado TLS interno activo en /etc/ssl/galdutakoak/."
    fi
}

# =============================================================================
# FUNCION: Actualizar contraseñas semilla '1234' en LANGILEA
# =============================================================================
rotar_claves_app_docker() {
    ROTATED_PASSWORDS="true"
    log "Sustituyendo las contraseñas semilla ('1234') de admin, langile1 e ikusle1 por claves seguras..."
    docker compose -f "$APP_DIR/docker-compose.yml" -f "$APP_DIR/docker-compose.prod.yml" exec -T laravel-app \
        php -r '
require "/var/www/html/vendor/autoload.php";
$app = require "/var/www/html/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$map = ["admin" => $argv[1], "langile1" => $argv[2], "ikusle1" => $argv[3]];
foreach ($map as $u => $p) {
    App\Models\Langilea::where("erabiltzailea", $u)->update(["pasahitza_hash" => Illuminate\Support\Facades\Hash::make($p)]);
}
echo "Claves actualizadas\n";
' "$APP_ADMIN_PASS" "$APP_LANGILE_PASS" "$APP_IKUSLE_PASS"
}

rotar_claves_app_lemp() {
    ROTATED_PASSWORDS="true"
    log "Sustituyendo las contraseñas semilla ('1234') de admin, langile1 e ikusle1 por claves seguras..."
    php -r '
require $argv[1] . "/laravel-app/vendor/autoload.php";
$app = require $argv[1] . "/laravel-app/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$map = ["admin" => $argv[2], "langile1" => $argv[3], "ikusle1" => $argv[4]];
foreach ($map as $u => $p) {
    App\Models\Langilea::where("erabiltzailea", $u)->update(["pasahitza_hash" => Illuminate\Support\Facades\Hash::make($p)]);
}
echo "Claves actualizadas\n";
' "$APP_DIR" "$APP_ADMIN_PASS" "$APP_LANGILE_PASS" "$APP_IKUSLE_PASS"
}

# =============================================================================
# MODO 1: DESPLIEGUE CON DOCKER
# =============================================================================
desplegar_docker() {
    log "Iniciando despliegue en MODO DOCKER..."

    if ! command -v docker >/dev/null 2>&1; then
        log "Instalando Docker y Docker Compose..."
        apt-get install -y -qq docker.io docker-compose-plugin
    fi
    systemctl enable --now docker

    # 1. Crear .env raiz (idempotente: conserva contraseñas si ya existia)
    if [[ -f "$APP_DIR/.env" ]] && grep -q '^MARIADB_ROOT_PASSWORD=' "$APP_DIR/.env"; then
        warn "Ya existe $APP_DIR/.env — se conservan las credenciales MariaDB existentes."
        DB_ROOT_PASS="$(grep '^MARIADB_ROOT_PASSWORD=' "$APP_DIR/.env" | cut -d= -f2-)"
        DB_ADMIN_PASS="$(grep '^DB_PASSWORD=' "$APP_DIR/.env" | cut -d= -f2-)"
    else
        cat > "$APP_DIR/.env" <<EOF
MARIADB_ROOT_PASSWORD=${DB_ROOT_PASS}
DB_DATABASE=erronka_galduak
DB_USERNAME=admin
DB_PASSWORD=${DB_ADMIN_PASS}
EOF
        chmod 600 "$APP_DIR/.env"
    fi

    # 2. Crear laravel-app/.env de produccion
    local existing_key=""
    if [[ -f "$APP_DIR/laravel-app/.env" ]]; then
        existing_key="$(grep '^APP_KEY=' "$APP_DIR/laravel-app/.env" | cut -d= -f2- || true)"
    fi

    cat > "$APP_DIR/laravel-app/.env" <<EOF
APP_NAME="Galdutakoak · Bermeoko Udala"
APP_ENV=production
APP_KEY=${existing_key}
APP_DEBUG=false
APP_URL=${SCHEME}://${DOMINIO_BO}

APP_LOCALE=eu
APP_FALLBACK_LOCALE=eu
APP_FAKER_LOCALE=es_ES
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=10
TRUSTED_PROXIES=127.0.0.1,172.16.0.0/12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=db
DB_PORT=3306
DB_DATABASE=erronka_galduak
DB_USERNAME=admin
DB_PASSWORD=${DB_ADMIN_PASS}

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=${SECURE_COOKIE}
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

SHARED_DATA_PATH=/var/www/shared/partekatutako_datuak
ITEM_IMAGES_PATH=/var/www/shared/artikulu_irudiak
SHARED_LOGS_PATH=/var/www/shared/logs
XSD_SCHEMA_PATH=/var/www/shared/xsd/artikuluak.xsd
EOF
    chmod 640 "$APP_DIR/laravel-app/.env"

    # 3. Levantar stack con override de produccion
    log "Construyendo y arrancando contenedores de produccion..."
    cd "$APP_DIR"
    docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

    # Esperar a MariaDB healthy
    log "Esperando a que MariaDB este lista..."
    for _ in $(seq 1 45); do
        local st
        st="$(docker inspect -f '{{.State.Health.Status}}' erronka_db 2>/dev/null || echo starting)"
        [[ "$st" == "healthy" ]] && break
        sleep 2
    done

    # 4. Inicializar Laravel (clave, caches, contraseñas seguras y XML)
    if [[ -z "$existing_key" ]]; then
        docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T laravel-app php artisan key:generate --force
        rotar_claves_app_docker
    fi
    docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T laravel-app bash -c "
        set -e
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
        php artisan galdutakoak:eguneratu-iraungituak
    "

    # 5. Configurar Nginx proxy inverso en el host
    log "Configurando Nginx en el host para $DOMINIO_BO y $DOMINIO_PORTAL..."
    cat > /etc/nginx/sites-available/galdutakoak-backoffice.conf <<EOF
server {
    listen 80;
    server_name ${DOMINIO_BO};
    client_max_body_size 20M;

${HSTS_HEADER}
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;

$(printf "%b" "$IP_ALLOW_BLOCK")
    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_read_timeout 120s;
    }
}
EOF

    cat > /etc/nginx/sites-available/galdutakoak-portal.conf <<EOF
server {
    listen 80;
    server_name ${DOMINIO_PORTAL};

${HSTS_HEADER}
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;

    location / {
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
}
EOF

    ln -sf /etc/nginx/sites-available/galdutakoak-backoffice.conf /etc/nginx/sites-enabled/
    ln -sf /etc/nginx/sites-available/galdutakoak-portal.conf /etc/nginx/sites-enabled/
    rm -f /etc/nginx/sites-enabled/default
    nginx -t
    systemctl enable --now nginx
    systemctl reload nginx

    configurar_tls

    # 6. Script de backup diario + Cron (caducidad 03:00 y backup 03:30)
    cat > /usr/local/sbin/galdutakoak-backup.sh <<EOF
#!/usr/bin/env bash
set -euo pipefail
umask 077
STAMP="\$(date +%Y%m%d_%H%M)"
DEST="${BACKUP_DIR}/\${STAMP}"
mkdir -p "\$DEST"
chmod 700 "\$DEST"
cd "${APP_DIR}"
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T db \
    mariadb-dump -u root -p"${DB_ROOT_PASS}" --routines --triggers erronka_galduak \
    | gzip > "\$DEST/erronka_galduak.sql.gz"
tar -czf "\$DEST/archivos.tar.gz" -C "${APP_DIR}" artikulu_irudiak partekatutako_datuak/sinadurak
find "${BACKUP_DIR}" -mindepth 1 -maxdepth 1 -type d -mtime +30 -exec rm -rf {} +
EOF
    chmod 700 /usr/local/sbin/galdutakoak-backup.sh

    cat > /etc/cron.d/galdutakoak <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
0 3 * * * root cd ${APP_DIR} && docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T laravel-app php artisan galdutakoak:eguneratu-iraungituak >> /var/log/galdutakoak-cron.log 2>&1
30 3 * * * root /usr/local/sbin/galdutakoak-backup.sh >> /var/log/galdutakoak-backup.log 2>&1
EOF
    chmod 644 /etc/cron.d/galdutakoak
    ok "Cron de caducidad (03:00) y backup rotativo 30 dias (03:30) configurados."
}

# =============================================================================
# MODO 2: SERVIDOR LEMP CLASICO SIN DOCKER
# =============================================================================
instalar_php83_repo() {
    if apt-cache show php8.3-fpm >/dev/null 2>&1; then
        return
    fi
    log "Activando repositorio de PHP 8.3 para ${OS_ID}..."
    if [[ "$OS_ID" == "ubuntu" ]]; then
        apt-get install -y -qq software-properties-common
        add-apt-repository -y ppa:ondrej/php
    else
        curl -fsSL https://packages.sury.org/php/apt.gpg -o /etc/apt/trusted.gpg.d/php-sury.gpg
        echo "deb https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php-sury.list
    fi
    apt-get update -qq
}

desplegar_lemp() {
    log "Iniciando despliegue en MODO LEMP CLASICO (sin Docker)..."

    instalar_php83_repo
    apt-get install -y -qq \
        mariadb-server \
        php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
        php8.3-zip php8.3-gd php8.3-intl php8.3-opcache php8.3-curl

    # Instalar Composer 2 si falta
    if ! command -v composer >/dev/null 2>&1; then
        log "Instalando Composer 2..."
        curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
        php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
        rm -f /tmp/composer-setup.php
    fi

    # Ajustes PHP 8.3 (limites de subida, OPcache, expose_php Off y disable_functions solo en FPM)
    cp "$APP_DIR/docker/php/local.ini" /etc/php/8.3/fpm/conf.d/99-galdutakoak.ini
    cat >> /etc/php/8.3/fpm/conf.d/99-galdutakoak.ini <<'EOF'
disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec
EOF
    systemctl enable --now mariadb php8.3-fpm

    # 1. Inicializar MariaDB solo si erronka_galduak no existe (idempotente)
    local db_exists
    db_exists="$(mariadb -Nse "SHOW DATABASES LIKE 'erronka_galduak';" || true)"
    if [[ "$db_exists" == "erronka_galduak" ]]; then
        warn "La base de datos 'erronka_galduak' ya existe. No se sobreescriben datos."
        if [[ -f "$APP_DIR/laravel-app/.env" ]]; then
            DB_ADMIN_PASS="$(grep '^DB_PASSWORD=' "$APP_DIR/laravel-app/.env" | cut -d= -f2- || echo "$DB_ADMIN_PASS")"
        fi
    else
        log "Creando base de datos erronka_galduak, triggers, procedimientos y roles..."
        mariadb < "$APP_DIR/db/init/01-schema.sql"
        sed \
            -e "s/'admin123'/'${DB_ADMIN_PASS}'/g" \
            -e "s/'langile123'/'${DB_LANGILE_PASS}'/g" \
            -e "s/'ikusle123'/'${DB_IKUSLE_PASS}'/g" \
            "$APP_DIR/db/init/02-roles.sql" | mariadb
        mariadb -e "
            CREATE USER IF NOT EXISTS 'admin'@'localhost' IDENTIFIED BY '${DB_ADMIN_PASS}';
            GRANT 'admin_rola' TO 'admin'@'localhost';
            SET DEFAULT ROLE 'admin_rola' FOR 'admin'@'localhost';
            CREATE USER IF NOT EXISTS 'admin'@'127.0.0.1' IDENTIFIED BY '${DB_ADMIN_PASS}';
            GRANT 'admin_rola' TO 'admin'@'127.0.0.1';
            SET DEFAULT ROLE 'admin_rola' FOR 'admin'@'127.0.0.1';
            FLUSH PRIVILEGES;
        "
        mariadb erronka_galduak < "$APP_DIR/db/init/03-seed.sql"
        mariadb erronka_galduak < "$APP_DIR/db/init/04-trigger.sql"
        mariadb erronka_galduak < "$APP_DIR/db/init/05-procedures.sql"
        ok "Base de datos MariaDB inicializada correctamente."
    fi

    # 2. Instalar dependencias PHP con Composer
    log "Instalando dependencias de Laravel 12 (--no-dev)..."
    cd "$APP_DIR/laravel-app"
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

    # 3. Configurar .env de produccion
    local existing_key=""
    if [[ -f "$APP_DIR/laravel-app/.env" ]]; then
        existing_key="$(grep '^APP_KEY=' "$APP_DIR/laravel-app/.env" | cut -d= -f2- || true)"
    fi

    cat > "$APP_DIR/laravel-app/.env" <<EOF
APP_NAME="Galdutakoak · Bermeoko Udala"
APP_ENV=production
APP_KEY=${existing_key}
APP_DEBUG=false
APP_URL=${SCHEME}://${DOMINIO_BO}

APP_LOCALE=eu
APP_FALLBACK_LOCALE=eu
APP_FAKER_LOCALE=es_ES
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=10
TRUSTED_PROXIES=127.0.0.1

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erronka_galduak
DB_USERNAME=admin
DB_PASSWORD=${DB_ADMIN_PASS}

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=${SECURE_COOKIE}
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

SHARED_DATA_PATH=${APP_DIR}/partekatutako_datuak
ITEM_IMAGES_PATH=${APP_DIR}/artikulu_irudiak
SHARED_LOGS_PATH=${APP_DIR}/logs
XSD_SCHEMA_PATH=${APP_DIR}/frontend/xsd/artikuluak.xsd
EOF

    if [[ -z "$existing_key" ]]; then
        php artisan key:generate --force
        rotar_claves_app_lemp
    fi

    # 4. Permisos estrictos RGPD y caches de Laravel
    chown -R www-data:www-data \
        "$APP_DIR/laravel-app/storage" \
        "$APP_DIR/laravel-app/bootstrap/cache" \
        "$APP_DIR/partekatutako_datuak" \
        "$APP_DIR/artikulu_irudiak" \
        "$APP_DIR/logs"
    chmod 640 "$APP_DIR/laravel-app/.env"
    chown root:www-data "$APP_DIR/laravel-app/.env"
    chmod -R 750 "$APP_DIR/partekatutako_datuak/sinadurak"

    sudo -u www-data php artisan config:cache
    sudo -u www-data php artisan route:cache
    sudo -u www-data php artisan view:cache
    sudo -u www-data php artisan galdutakoak:eguneratu-iraungituak

    # 5. VirtualHosts Nginx (Back-office PHP-FPM + Portal ciudadano protegido)
    log "Configurando Nginx para $DOMINIO_BO y $DOMINIO_PORTAL..."
    cat > /etc/nginx/sites-available/galdutakoak-backoffice.conf <<EOF
server {
    listen 80;
    server_name ${DOMINIO_BO};
    root ${APP_DIR}/laravel-app/public;
    index index.php;
    client_max_body_size 20M;

${HSTS_HEADER}
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';" always;

$(printf "%b" "$IP_ALLOW_BLOCK")
    location /irudiak/ {
        alias ${APP_DIR}/artikulu_irudiak/;
        expires 7d;
        add_header Cache-Control "public";
        add_header X-Content-Type-Options "nosniff" always;
        try_files \$uri =404;
    }

    location = /sw.js {
        add_header Cache-Control "no-cache, no-store, must-revalidate";
        add_header Service-Worker-Allowed "/";
        add_header X-Content-Type-Options "nosniff" always;
        try_files \$uri =404;
    }

    location = /manifest.json {
        add_header Cache-Control "no-cache";
        add_header X-Content-Type-Options "nosniff" always;
        try_files \$uri =404;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

    cat > /etc/nginx/sites-available/galdutakoak-portal.conf <<EOF
server {
    listen 80;
    server_name ${DOMINIO_PORTAL};
    root ${APP_DIR}/frontend;
    index index.html;

${HSTS_HEADER}
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self';" always;

    # RGPD: en el portal publico SOLO se expone artikuluak.xml (sinadurak y SQL bloqueados)
    location = /datuak/artikuluak.xml {
        alias ${APP_DIR}/partekatutako_datuak/artikuluak.xml;
        add_header Cache-Control "no-cache";
        add_header X-Content-Type-Options "nosniff" always;
    }

    location ^~ /datuak/ {
        return 403;
    }

    location /irudiak/ {
        alias ${APP_DIR}/artikulu_irudiak/;
        expires 7d;
        add_header Cache-Control "public";
        add_header X-Content-Type-Options "nosniff" always;
        try_files \$uri =404;
    }

    location / {
        try_files \$uri \$uri/ =404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

    ln -sf /etc/nginx/sites-available/galdutakoak-backoffice.conf /etc/nginx/sites-enabled/
    ln -sf /etc/nginx/sites-available/galdutakoak-portal.conf /etc/nginx/sites-enabled/
    rm -f /etc/nginx/sites-enabled/default
    nginx -t
    systemctl enable --now nginx
    systemctl reload php8.3-fpm nginx

    configurar_tls

    # 6. Script de backup diario + Cron
    cat > /usr/local/sbin/galdutakoak-backup.sh <<EOF
#!/usr/bin/env bash
set -euo pipefail
umask 077
STAMP="\$(date +%Y%m%d_%H%M)"
DEST="${BACKUP_DIR}/\${STAMP}"
mkdir -p "\$DEST"
chmod 700 "\$DEST"
mariadb-dump --routines --triggers erronka_galduak | gzip > "\$DEST/erronka_galduak.sql.gz"
tar -czf "\$DEST/archivos.tar.gz" -C "${APP_DIR}" artikulu_irudiak partekatutako_datuak/sinadurak
find "${BACKUP_DIR}" -mindepth 1 -maxdepth 1 -type d -mtime +30 -exec rm -rf {} +
EOF
    chmod 700 /usr/local/sbin/galdutakoak-backup.sh

    cat > /etc/cron.d/galdutakoak <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
0 3 * * * www-data php ${APP_DIR}/laravel-app/artisan galdutakoak:eguneratu-iraungituak >> /var/log/galdutakoak-cron.log 2>&1
30 3 * * * root /usr/local/sbin/galdutakoak-backup.sh >> /var/log/galdutakoak-backup.log 2>&1
EOF
    chmod 644 /etc/cron.d/galdutakoak
    ok "Cron de caducidad (03:00) y backup rotativo 30 dias (03:30) configurados."
}

# =============================================================================
# EJECUCION PRINCIPAL
# =============================================================================
if [[ "$MODO" == "docker" ]]; then
    desplegar_docker
else
    desplegar_lemp
fi

# Guardar credenciales generadas de forma segura (solo root, sin sobreescribir en re-ejecuciones idempotentes)
if [[ "$ROTATED_PASSWORDS" == "true" || ! -f "$CREDS_FILE" ]]; then
cat > "$CREDS_FILE" <<EOF
================================================================
  BERMEOKO UDALA — CREDENCIALES DE DESPLIEGUE (${MODO^^})
  Fecha: $(date '+%Y-%m-%d %H:%M:%S')
================================================================
Back-office (PWA):  ${SCHEME}://${DOMINIO_BO}
Portal ciudadano:   ${SCHEME}://${DOMINIO_PORTAL}
Directorio app:     ${APP_DIR}
Backups diarios:    ${BACKUP_DIR} (retencion 30 dias)

--- USUARIOS DE LA APLICACION (Back-office) ---
admin    (Administratzailea): ${APP_ADMIN_PASS}
langile1 (Langilea):          ${APP_LANGILE_PASS}
ikusle1  (Ikuslea):           ${APP_IKUSLE_PASS}

--- BASE DE DATOS (MariaDB: erronka_galduak) ---
Usuario SQL 'admin':          ${DB_ADMIN_PASS}
Usuario SQL 'root' (Docker):  ${DB_ROOT_PASS}
================================================================
EOF
chmod 600 "$CREDS_FILE"
else
    ok "Credenciales existentes preservadas en ${CREDS_FILE}."
fi

echo ""
echo "================================================================"
ok "DESPLIEGUE COMPLETADO EN MODO: ${MODO^^}"
echo "  Back-office (PWA):  ${SCHEME}://${DOMINIO_BO}"
echo "  Portal ciudadano:   ${SCHEME}://${DOMINIO_PORTAL}"
echo "  Credenciales (600): ${CREDS_FILE}"
echo "  Backups diarios:    ${BACKUP_DIR}"
echo "================================================================"
echo "NOTA: Si elegiste certificado autofirmado, sustituye"
echo "  /etc/ssl/galdutakoak/fullchain.pem y privkey.pem"
echo "  por el certificado de la CA del Ayuntamiento y ejecuta:"
echo "  sudo systemctl reload nginx"
