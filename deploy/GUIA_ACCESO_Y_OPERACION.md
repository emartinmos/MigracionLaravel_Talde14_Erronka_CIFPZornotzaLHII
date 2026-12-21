# Guía de Puesta en Marcha, Acceso y Operación — Galdutakoak (Ayuntamiento de Bermeo)

Documento práctico dirigido al **equipo de Informática del Ayuntamiento de Bermeo** y al **personal municipal** para desplegar la aplicación de Objetos Perdidos (*Galdutakoak*), habilitar el acceso seguro de los trabajadores y ciudadanos, y realizar las tareas habituales de operación.

---

## 1. Arquitectura de acceso (resumen)

Una vez instalada en el servidor Linux del Ayuntamiento, la aplicación publica **dos direcciones web separadas** servidas por Nginx con HTTPS:

| Servicio | Público destinatario | Autenticación | Ejemplo de URL |
|---|---|:---:|---|
| **Back-office (PWA)** | Personal municipal (Policía Local / Oficina de Objetos Perdidos / Administración) | Sí (usuario, contraseña y rol) | `https://kudeaketa.bermeo.eus` *(o `kudeaketa.bermeo.local` en intranet)* |
| **Portal ciudadano** | Ciudadanía general | No (solo lectura) | `https://objetugalduak.bermeo.eus` |

> **Sin instalación en los puestos de trabajo:** a diferencia de la antigua aplicación de escritorio JavaFX, los trabajadores **no necesitan instalar Java ni ningún programa cliente**. Basta con un navegador moderno (Chrome, Edge o Firefox) en cualquier PC, portátil o tablet.

---

## 2. Qué debe hacer Informática del Ayuntamiento (una sola vez)

### 2.1. Requisitos mínimos del servidor
- **Sistema operativo:** Ubuntu 22.04 / 24.04 LTS o Debian 12 (64 bits).
- **Recursos recomendados:** 2 vCPU, 2 GB de RAM, 20 GB de disco (ampliable según volumen de fotografías y copias de seguridad).
- **Puertos abiertos en red/firewall perimetral:** `80/TCP` y `443/TCP` hacia el servidor (y `22/TCP` solo para administración interna por SSH). El instalador configura automáticamente **UFW** y **Fail2ban**.

### 2.2. Despliegue automático en el servidor
Conectar por SSH al servidor y ejecutar:

```bash
git clone -b migracion-laravel https://github.com/emartinmos/MigracionLaravel_Talde14_Erronka_CIFPZornotzaLHII.git /opt/galdutakoak
cd /opt/galdutakoak
chmod +x deploy/instalar-servidor.sh
sudo ./deploy/instalar-servidor.sh
```

El instalador permite elegir entre:
- **Modo Docker:** contenedores aislados (recomendado si el Ayuntamiento ya utiliza Docker).
- **Modo LEMP clásico:** instalación nativa sobre Nginx + PHP 8.3-FPM + MariaDB (sin Docker).

*(También admite ejecución desatendida con flags; ver ejemplos en `deploy/README_DESPLIEGUE.md`.)*

### 2.3. Configuración de DNS
Crear dos registros **A** (o **CNAME**) apuntando a la IP del servidor:
1. **Back-office** (`kudeaketa.bermeo.eus` o dominio interno): visible al menos desde el DNS interno municipal / VPN.
2. **Portal ciudadano** (`objetugalduak.bermeo.eus`): visible en el DNS público si se desea acceso desde Internet.

Con el DNS configurado, ningún usuario tendrá que escribir IPs ni modificar archivos `hosts`.

### 2.4. Restricción de red del Back-office (recomendado)
Para que el panel de gestión solo sea accesible desde la red del Ayuntamiento o VPN (mientras el portal ciudadano permanece público), ejecutar el instalador con `--ips-permitidas` indicando los rangos CIDR internos:

```bash
--ips-permitidas "10.0.0.0/8 192.168.0.0/16"
```

### 2.5. Certificado HTTPS de confianza (necesario para PWA Offline)
- **Si el servidor es accesible desde Internet:** seleccionar `--https certbot` durante la instalación para obtener y renovar automáticamente certificados Let's Encrypt.
- **Si opera en red interna / intranet:** elegir `--https autofirmado` y sustituir después los archivos temporales por el certificado emitido por la CA del Ayuntamiento:

```bash
sudo cp certificado_ayuntamiento.crt /etc/ssl/galdutakoak/fullchain.pem
sudo cp clave_privada.key /etc/ssl/galdutakoak/privkey.pem
sudo chmod 600 /etc/ssl/galdutakoak/privkey.pem
sudo nginx -t && sudo systemctl reload nginx
```

> **Importante:** los navegadores exigen un certificado **HTTPS válido y de confianza** para habilitar el *Service Worker* (instalación como app de escritorio y trabajo sin conexión).

### 2.6. Entrega de credenciales iniciales al responsable
Al terminar, el instalador reemplaza automáticamente las contraseñas de desarrollo por claves aleatorias de 24 caracteres y las guarda con permisos `600` (solo `root`) en:

```bash
sudo cat /root/galdutakoak-credenciales.txt
```

Informática entrega al responsable del servicio únicamente las credenciales iniciales de `admin` (y recomienda conservar el archivo o trasladar las claves al gestor de contraseñas institucional).

---

## 3. Cómo acceden y trabajan los empleados municipales

### 3.1. Acceso diario desde el navegador
1. Abrir **Chrome, Edge o Firefox** en cualquier ordenador o tablet de la red municipal.
2. Acceder a la dirección del back-office (ej. `https://kudeaketa.bermeo.eus`).
3. Introducir usuario y contraseña.
   - Si se cometen **5 intentos fallidos consecutivos**, la cuenta/IP se bloquea temporalmente durante 60 segundos (protección frente a fuerza bruta).
4. El idioma de la interfaz puede alternarse entre **Euskera (`EU`)** y **Castellano (`ES`)** en la esquina inferior izquierda.

### 3.2. Instalar como "aplicación de escritorio" (PWA) — Opcional
Para que el personal tenga un icono en el escritorio o barra de tareas igual que el antiguo programa Java:
1. Abrir la URL del back-office en **Google Chrome** o **Microsoft Edge**.
2. Hacer clic en el icono **«Instalar aplicación»** situado en la parte derecha de la barra de direcciones (o en menú `⋮` → *Guardar y compartir / Aplicaciones* → *Instalar página como aplicación*).
3. Confirmar **Instalar**. A partir de ese momento se abrirá en ventana independiente sin barras del navegador.

### 3.3. Trabajo sin conexión (Modo Offline)
Si se produce un corte puntual de red o Wi-Fi en el puesto:
- El indicador superior derecho cambia automáticamente de **Online** a **Offline**.
- Se puede seguir consultando el inventario en caché y registrando altas/operaciones en la cola local del navegador.
- En cuanto vuelve la conexión, las operaciones pendientes se sincronizan automáticamente con el servidor (o manualmente pulsando el botón de sincronización).

### 3.4. Gestión de usuarios y roles (solo `Administratzailea`)
Desde el botón inferior izquierdo **«Admin-era aldatu» → Langileak**, el administrador debe crear una cuenta nominal para cada empleado (evitando cuentas compartidas) asignándole el rol mínimo necesario:

| Rol | Permisos |
|---|---|
| **Administratzailea** | Acceso total: gestión de inventario, reclamaciones, entregas, backups, auditoría CSV y administración de empleados y categorías. |
| **Langilea** | Operativa diaria: registro y edición de objetos, reclamaciones, formalización de entregas con firma y descargas de justificantes. Sin acceso al panel de administración. |
| **Ikuslea** | Solo consulta de inventario, panel y objetos perdidos. No puede crear, modificar ni eliminar datos. |

> **Política de contraseñas:** las nuevas contraseñas deben tener un mínimo de **10 caracteres** combinando **letras y números**.

### 3.5. Cierre de sesión seguro en ordenadores compartidos (RGPD)
Al finalizar el turno en un PC compartido, pulsar siempre **Irten** (abajo a la izquierda). Al hacerlo:
- Se invalida la sesión en el servidor.
- La aplicación borra automáticamente los datos cacheados en el navegador (IndexedDB y caché de páginas) para que el siguiente usuario del equipo no vea datos personales previos.
- Si quedan cambios pendientes de sincronizar sin conexión, la aplicación pedirá confirmación antes de cerrar.

---

## 4. Cómo accede la ciudadanía (Portal público)

1. Los ciudadanos acceden desde cualquier móvil u ordenador a la URL pública del portal (ej. `https://objetugalduak.bermeo.eus`), **sin necesidad de registrarse ni iniciar sesión**.
2. Pueden filtrar por categoría o palabra clave para comprobar si su objeto perdido ha sido encontrado.
3. **Garantías de privacidad (RGPD):**
   - El portal muestra únicamente artículos en estado disponible en almacén (**`BILTEGIAN`**); los objetos ya devueltos o caducados no aparecen.
   - No se publican datos personales (ni nombre, DNI, teléfono ni correo de quien lo encontró ni de reclamantes).
   - Nginx bloquea con `403 Forbidden` cualquier acceso externo a firmas digitalizadas (`/datuak/sinadurak/`) o copias SQL.

---

## 5. Operación, mantenimiento y copias de seguridad (Informática)

### 5.1. Tareas automáticas configuradas (`/etc/cron.d/galdutakoak`)
- **03:00 diario:** ejecución de `php artisan galdutakoak:eguneratu-iraungituak` (marca automáticamente como caducados los artículos con más de 2 años en almacén y actualiza `artikuluak.xml`).
- **03:30 diario:** copia de seguridad automática mediante `/usr/local/sbin/galdutakoak-backup.sh` en `/var/backups/galdutakoak/AAAAMMDD_HHMM/` (permisos `700` en directorio y `600` en archivos):
  - `erronka_galduak.sql.gz` (base de datos MariaDB con rutinas y triggers).
  - `archivos.tar.gz` (fotografías de artículos y firmas de entrega).
  - Retención automática de **30 días**. Se recomienda replicar `/var/backups/galdutakoak/` al servidor de backups institucional del Ayuntamiento.

### 5.2. Registros de seguridad y auditoría (ENS / RGPD)
- **Log de eventos de seguridad:** `/opt/galdutakoak/laravel-app/storage/logs/security-AAAA-MM-DD.log` (rotación diaria, retención de 180 días). Registra inicios de sesión, fallos y bloqueos, cierres de sesión, altas/bajas/ediciones de empleados, backups SQL, exportaciones CSV y descargas de firmas.
- **Log de aplicación:** `/opt/galdutakoak/laravel-app/storage/logs/laravel.log`.
- **Log de cron y backups:** `/var/log/galdutakoak-cron.log` y `/var/log/galdutakoak-backup.log`.

### 5.3. Actualizar la aplicación sin perder datos
El instalador es **idempotente** (no sobreescribe la base de datos existente, el certificado TLS ni las contraseñas ya rotadas):

```bash
cd /opt/galdutakoak
sudo git pull --ff-only origin migracion-laravel
sudo ./deploy/instalar-servidor.sh \
  --modo lemp \
  --dominio-backoffice kudeaketa.bermeo.eus \
  --dominio-portal objetugalduak.bermeo.eus \
  --https autofirmado \
  --no-interactivo
```
*(Ajustar `--modo` y `--https` al modo elegido inicialmente.)*

---

## 6. Checklist rápido antes de abrir al personal

- [ ] Registros DNS del back-office y del portal ciudadano resuelven a la IP del servidor.
- [ ] Certificado HTTPS válido instalado (sin avisos de seguridad en navegador).
- [ ] Back-office accesible desde los PCs del Ayuntamiento y bloqueado desde fuera si se aplicó `--ips-permitidas`.
- [ ] Portal ciudadano accesible y devolviendo `403` al intentar abrir `/datuak/sinadurak/`.
- [ ] Inicio de sesión probado con `admin` y cuentas nominales creadas para cada trabajador.
- [ ] Contraseña inicial de `admin` custodiada y cuentas de ejemplo no utilizadas (`langile1`, `ikusle1`) renombradas o eliminadas.
- [ ] Verificado que existe una copia reciente en `/var/backups/galdutakoak/` y que está incluida en la copia externa del Ayuntamiento.
