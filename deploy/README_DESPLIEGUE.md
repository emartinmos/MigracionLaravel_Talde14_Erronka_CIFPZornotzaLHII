# Guía de Despliegue Automático (Ayuntamiento de Bermeo)

El repositorio incluye el instalador ejecutable `deploy/instalar-servidor.sh` para servidores Linux (**Ubuntu 22.04/24.04** o **Debian 12**), capaz de instalar y dejar en producción la aplicación automáticamente tanto en **modo Docker** como en **modo LEMP clásico (sin Docker)**.

---

## 1. Instalación rápida en el servidor (interactiva)

```bash
git clone -b migracion-laravel https://github.com/emartinmos/MigracionLaravel_Talde14_Erronka_CIFPZornotzaLHII.git /opt/galdutakoak
cd /opt/galdutakoak
chmod +x deploy/instalar-servidor.sh
sudo ./deploy/instalar-servidor.sh
```

El asistente preguntará únicamente:
1. **Modo:** `1) Docker` (recomendado) o `2) LEMP clásico (Nginx + PHP 8.3 + MariaDB sin Docker)`.
2. **Dominio/IP del Back-office** (ej. `kudeaketa.bermeo.eus`) y **Portal Ciudadano** (ej. `objetugalduak.bermeo.eus`).
3. **HTTPS:** Let's Encrypt automático (`certbot`), certificado interno autofirmado (reemplazable por la CA municipal) o solo HTTP.
4. **Restricción IP opcional** para limitar el Back-office a la red interna/VPN municipal (ej. `10.0.0.0/8 192.168.0.0/16`).

---

## 2. Ejemplo en modo desatendido (un solo comando)

### Con Docker + Let's Encrypt
```bash
sudo ./deploy/instalar-servidor.sh \
  --modo docker \
  --dominio-backoffice kudeaketa.bermeo.eus \
  --dominio-portal objetugalduak.bermeo.eus \
  --https certbot \
  --email informatica@bermeo.eus \
  --ips-permitidas "10.0.0.0/8 192.168.0.0/16" \
  --no-interactivo
```

### Sin Docker (LEMP clásico) + Certificado interno (intranet)
```bash
sudo ./deploy/instalar-servidor.sh \
  --modo lemp \
  --dominio-backoffice kudeaketa.bermeo.local \
  --dominio-portal objetugalduak.bermeo.local \
  --https autofirmado \
  --no-interactivo
```

---

## 3. Qué configura automáticamente el instalador

- **Dependencias:** Docker + Compose (modo Docker) o Nginx + PHP 8.3-FPM + todas las extensiones + Composer 2 + MariaDB (modo LEMP).
- **Seguridad y RGPD:**
  - Genera contraseñas aleatorias fuertes para MariaDB y **reemplaza las contraseñas semilla (`1234`)** de `admin`, `langile1` e `ikusle1`. Guarda el resumen con permisos `600` en `/root/galdutakoak-credenciales.txt`.
  - Activa `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=127.0.0.1` (LEMP) / `127.0.0.1,172.16.0.0/12` (Docker), cabeceras de seguridad HTTP (HSTS, CSP, `X-Frame-Options: DENY`, `nosniff`), `server_tokens off`, `expose_php = Off` y `disable_functions` en PHP-FPM.
  - Endurece el sistema con parches de seguridad (`apt-get upgrade`), firewall **UFW** (`22/80/443`), **Fail2ban** (`sshd`), SSH reforzado y copias de seguridad con permisos estrictos (`700`/`600`).
  - En el **portal público**, Nginx permite **únicamente `/datuak/artikuluak.xml`** y devuelve **`403`** para `/datuak/sinadurak/` y archivos `*.sql`.
  - En modo Docker, usa `docker-compose.prod.yml` (puertos cerrados a `127.0.0.1` y Adminer desactivado).
- **Automatización (`cron` en `/etc/cron.d/galdutakoak`):**
  - `03:00` todos los días: marca artículos caducados a los 2 años y regenera `artikuluak.xml`.
  - `03:30` todos los días: volcado comprimido de MariaDB + fotos + firmas en `/var/backups/galdutakoak/` (permisos `700`/`600`, retención de 30 días).

> Para el manual completo de **acceso de trabajadores, ciudadanía, DNS, PWA Offline, roles y operación diaria**, consulta [`deploy/GUIA_ACCESO_Y_OPERACION.md`](GUIA_ACCESO_Y_OPERACION.md).

---

## 4. Sustituir el certificado interno por el de la CA municipal

Si instalaste con `--https autofirmado`, basta con copiar el certificado oficial del Ayuntamiento y recargar Nginx:
```bash
sudo cp mi_certificado.crt /etc/ssl/galdutakoak/fullchain.pem
sudo cp mi_clave.key /etc/ssl/galdutakoak/privkey.pem
sudo chmod 600 /etc/ssl/galdutakoak/privkey.pem
sudo nginx -t && sudo systemctl reload nginx
```
