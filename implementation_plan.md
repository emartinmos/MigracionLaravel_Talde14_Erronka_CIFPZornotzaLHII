# Plan de Implementación — Migración de JavaFX a Laravel 12 (con PWA Offline)

> **Documento autocontenido para ejecución directa en cualquier nueva sesión.**
> Todas las decisiones de arquitectura, stack, alcance offline y estilo CSS recogidas aquí **ya han sido validadas y aprobadas por el usuario**. No es necesario volver a preguntarlas salvo que el usuario indique cambios explícitos.

---

## 1. Objetivo y Alcance Aprobado

Migrar el back-office de gestión de objetos perdidos de Bermeoko Udala (**ERRONKA · Galdutakoak**) desde la aplicación de escritorio **JavaFX (`java-app/`)** a una aplicación web **Laravel 12** con:

- **Backend:** Laravel 12 sobre **PHP 8.3-FPM** en Docker (sin depender de PHP local ni Composer en Windows).
- **Vistas e interactividad:** **Blade** + **CSS nativo puro con estructuración piramidal** (sin Tailwind ni Bootstrap) + **Alpine.js vendored en local**.
- **Idioma:** Interfaz en **Euskera** fiel a la app JavaFX original, con todas las cadenas externalizadas en `lang/eu/` y estructura preparada para `lang/es/`.
- **Modo Offline Real:** **PWA instalable + Service Worker + IndexedDB + cola de sincronización FIFO** (reemplazando `java-app/src/main/java/utils/BiltegiLokala.java` y `store.dat`).
- **Base de datos:** **MariaDB 11** (`db/init/*.sql`) **100 % intacta** (12 tablas, 5 triggers, 2 procedimientos almacenados, 3 roles y hashes BCrypt `$2a$10$...`). Laravel usará `SESSION_DRIVER=file` y `CACHE_STORE=file` para no añadir tablas extra a `erronka_galduak`.
- **Portal ciudadano (`frontend/`):** Se mantiene **intacto** en Nginx (`:8000`). Laravel regenerará automáticamente `partekatutako_datuak/artikuluak.xml` cumpliendo estrictamente [frontend/xsd/artikuluak.xsd](frontend/xsd/artikuluak.xsd).
- **Código Java heredado (`java-app/`):** Se mantiene archivado en el repositorio únicamente como referencia funcional/terminológica; su servicio noVNC (`:6080`) se reemplaza en [docker-compose.yml](docker-compose.yml) por `laravel-app` + `laravel-web` (`:8080`).

---

## 2. Arquitectura del Sistema

```mermaid
flowchart LR
    subgraph Browser["Navegador (Back-Office PWA)"]
        UI["Blade + CSS Nativo Piramidal + Alpine.js"]
        SW["Service Worker (sw.js)"]
        IDB["IndexedDB (Snapshot + Sync Queue)"]
        UI <--> SW
        UI <--> IDB
    end

    subgraph Citizen["Navegador (Portal Ciudadano)"]
        Portal["frontend/ HTML+JS (intacto)"]
    end

    subgraph Docker["Docker Compose (erronka-net)"]
        NginxBO["laravel-web Nginx :8080"]
        PHP["laravel-app PHP 8.3-FPM"]
        NginxPub["web Nginx :8000"]
        DB["erronka_db MariaDB 11 :3306"]
        Adm["erronka_adminer :8081"]
        VolShared["Volumen: partekatutako_datuak/"]
        VolImg["Volumen: artikulu_irudiak/"]
    end

    UI -->|"HTTP/HTTPS :8080"| NginxBO
    NginxBO -->|"FastCGI :9000"| PHP
    PHP -->|"PDO + Triggers + SP"| DB
    PHP -->|"XML + Backups + Sinadurak"| VolShared
    PHP -->|"Argazkiak"| VolImg
    Portal -->|"HTTP :8000"| NginxPub
    NginxPub -->|"/datuak (ro)"| VolShared
    NginxPub -->|"/irudiak (ro)"| VolImg
    Adm --> DB
```

### Puertos y Volúmenes
| Servicio | Contenedor | Puerto Host | Rol |
|---|---|---|---|
| `db` | `erronka_db` | `3306` | MariaDB 11 (`erronka_galduak`) |
| `laravel-app` | `erronka_laravel` | interno `9000` | PHP 8.3-FPM + Composer + Artisan |
| `laravel-web` | `erronka_backoffice` | `8080` | Nginx sirviendo Laravel y `/irudiak` |
| `web` | `erronka_web` | `8000` | Portal ciudadano estático (`frontend/`, intacto) |
| `adminer` | `erronka_adminer` | `8081` | Administración web de BD |

- **Volúmenes compartidos montados en `laravel-app`:**
  - `./partekatutako_datuak:/var/www/shared/partekatutako_datuak` (XML, backups SQL, `azken_kopia.txt`, `sinadurak/`)
  - `./artikulu_irudiak:/var/www/shared/artikulu_irudiak` (fotos de artículos)
  - `./logs:/var/www/shared/logs` (logs de aplicación)
  - `./frontend/xsd:/var/www/shared/xsd:ro` (validación XSD en tests)
- **Nota de entorno local:** El equipo host (Windows) dispone de **Docker** y **Node**, pero el PHP local de XAMPP es 8.1 sin Composer. Por tanto, **todo comando `composer`, `php artisan` y `phpunit` debe ejecutarse dentro del contenedor `laravel-app`**.

---

## 3. Referencia Exacta de Base de Datos y Reglas de Negocio

> **Atención crítica (MariaDB en Linux):** En Docker, los nombres de tabla distinguen mayúsculas (`lower_case_table_names=0`). Todos los modelos Eloquent **deben declarar `$table` en MAYÚSCULAS**, `$primaryKey` exacto y `public $timestamps = false;`.

### 3.1 Tablas y Modelos Eloquent ([db/init/01-schema.sql](db/init/01-schema.sql))

| Modelo Eloquent | Tabla MariaDB | Clave Primaria | Detalles clave |
|---|---|---|---|
| `Rola` | `ROLA` | `id_rola` | `deskribapena` (`Administratzailea`, `Langilea`, `Ikuslea`) |
| `Langilea` | `LANGILEA` | `id_langile` | Extiende `Authenticatable`; `erabiltzailea` (unique), `pasahitza_hash` (BCrypt `$2a$10$`), `id_rola`; sobrescribir `getAuthPassword()` → `$this->pasahitza_hash` y `getRememberTokenName()` → `''` |
| `Kategoria` | `KATEGORIA` | `id_kategoria` | `izena` |
| `Kokalekua` | `KOKALEKUA` | `id_kokalekua` | `armairua`, `apala` (nullable), `bha_da` (bool). Accesor `kokaleku_osoa`: si `bha_da` y sin `apala` → `armairua`, si no → `armairua-apala` |
| `Hartzailea` | `HARTZAILEA` | `id_hartzailea` | Base 1:1 de herencia (`helbidea`, `telefonoa`, `emaila`) |
| `Jabea` | `JABEA` | `id_hartzailea` | `incrementing = false`; `nan` (unique), `izena`, `abizena`, `herria`, `pk`, `probintzia` |
| `Erakundea` | `ERAKUNDEA` | `id_hartzailea` | `incrementing = false`; `ift` (unique), `izen_ofiziala` |
| `Artikulua` | `ARTIKULUA` | `id_artikulua` | `incrementing = false`, `$keyType = 'string'` (`G-NNN-AA`), `a_izena`, `a_deskribapena`, `egoera`, `iragankorra`, `sarrera_data`, `iraungitze_data`, `argazkia`, `id_kategoria`, `id_kokalekua` |
| `Aurkitzailea` | `AURKITZAILEA` | `id_aurkitzailea` | `izena`, `abizena`, `telefonoa`, `emaila`, `aurkipen_lekua`, `id_artikulua` |
| `Erreklamazioa` | `ERREKLAMAZIOA` | `id_erreklamazio` | `erreklamazio_data`, `errek_egoera`, `deskribapen_bilatua`, `id_hartzailea`, `id_langile`, `id_kategoria` |
| `Emanaldia` | `EMANALDIA` | `id_emanaldia` | `emate_data`, `oharrak`, `dokumentu_bidea`, `id_artikulua` (unique), `id_hartzailea`, `id_langile` |
| `Mugimendua` | `MUGIMENDUA` | `id_mugimendua` | `data` (DATETIME), `mota`, `deskribapena`, `id_artikulua`, `id_langile` |
| `Jakinarazpena` | `JAKINARAZPENA` | `id_jakinarazpena` | `bidaltze_data`, `kanala`, `mezua`, `irakurrita`, `id_erreklamazio`, `id_artikulua` |

### 3.2 Triggers y Procedimientos Activos (NO duplicar su efecto en PHP)
- **[db/init/04-trigger.sql](db/init/04-trigger.sql):**
  1. `trg_emanaldia_eguneratu_artikulua` (`AFTER INSERT ON EMANALDIA`): cambia automáticamente `ARTIKULUA.egoera = 'bueltatua'`. **No hacer `UPDATE ARTIKULUA` manual al formalizar una entrega.**
  2. `trg_historial_estado_artikulua` (`AFTER UPDATE ON ARTIKULUA`): cuando cambia `egoera`, inserta automáticamente un registro en `MUGIMENDUA` (`irteera_jabea`, `iraungitze_alerta` o `barne_mugimendua`).
  3. `trg_blokeatu_bueltatuak` (`BEFORE UPDATE ON ARTIKULUA`): lanza `SQLSTATE '45000'` si se intenta cambiar `egoera` de un artículo ya `'bueltatua'`. Capturar `QueryException` y devolver mensaje claro en Euskera.
  4. `trg_validar_fechas_ins` y `trg_validar_fechas_upd`: lanzan `SQLSTATE '45000'` si `iraungitze_data < sarrera_data`.
- **[db/init/05-procedures.sql](db/init/05-procedures.sql):**
  - `sp_iraungitakoak_kudeatu(OUT p_eguneratutako_kopurua INT)`: pasa a `'iraungita'` los artículos `'aurkitua'` con `iraungitze_data < CURDATE()`. Invocar al cargar `/panela`, `/erregistroa` (tras alta) y `/admin/iraungitakoak`.
  - `sp_erreklamazioa_ebatzi(...)`: disponible en BD (nota: `EmanaldiaService` gestiona la transacción completa con `dokumentu_bidea` y `MUGIMENDUA` con `id_langile`, y luego marca `ERREKLAMAZIOA.errek_egoera = 'ebatzita'`).

### 3.3 Credenciales Seed y Compatibilidad BCrypt ([db/init/03-seed.sql](db/init/03-seed.sql))
Todos los usuarios semilla tienen contraseña `'1234'` con hash jBCrypt `$2a$10$oFl.yJsTOmztwUCT0ov7K.VoNDHioYD/wGpqbNP2U3kTwgB4B7Ica`:
- `admin` → Rol `Administratzailea` (`id_rola = 1`)
- `langile1` → Rol `Langilea` (`id_rola = 2`)
- `ikusle1` → Rol `Ikuslea` (`id_rola = 3`)

`Hash::check()` (`password_verify()` de PHP) verifica directamente hashes `$2a$` sin migración previa.

### 3.4 Matriz de Permisos por Rol ([db/init/02-roles.sql](db/init/02-roles.sql) y [MainController.java](java-app/src/main/java/controller/MainController.java))

| Ruta / Funcionalidad | `Administratzailea` | `Langilea` | `Ikuslea` |
|---|:---:|:---:|:---:|
| `/panela` (KPIs y resúmenes) | Sí | Sí | Sí |
| `/inbentarioa` (Ver listado, filtros y foto) | Sí | Sí | Sí |
| `/inbentarioa` (Editar, borrar, exportar/importar XML) | Sí | Sí | **No (403 + oculto)** |
| `/erregistroa` (Alta artículo + aurkitzailea) | Sí | Sí | Sí |
| `/erreklamazioak` (Listado, alta, resolver, rechazar, reabrir) | Sí | Sí | **No (403 + oculto)** |
| `/emanaldia` (Formalizar entregas + firmas) | Sí | Sí | **No (403 + oculto)** |
| `/galdu-dabenak` (Historial reclamaciones) | Sí | Sí | **No (403 + oculto)** |
| `/babes-kopia` (Backup SQL) y `/sinadurak/{file}` | Sí | Sí | **No (403 + oculto)** |
| `/admin/*` (Panel admin, langileak, kategoriak, kokalekuak, auditoria, iraungitakoak) | **Sí** | **No (403)** | **No (403)** |

### 3.5 Reglas de Negocio Específicas
1. **Generación de código `G-NNN-AA` (`ArtikuluaService`):**
   - `AA` = dos últimos dígitos del año de `sarrera_data`.
   - Calcular secuencia con `SELECT COALESCE(MAX(CAST(SUBSTRING(id_artikulua, 3, 3) AS UNSIGNED)), 0) + 1 FROM ARTIKULUA WHERE id_artikulua LIKE 'G-%-AA'` dentro de `DB::transaction()` (corrige el riesgo de colisión tras borrados del antiguo `COUNT(*) + 1`).
2. **Caducidad:** `iraungitze_data = sarrera_data + 730 días`.
3. **KPI "Iraungitzear":** artículos con `egoera = 'aurkitua'` y `iraungitze_data BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)`.
4. **Mapeo de estados `ARTIKULUA` (`App\Enums\EgoeraArtikulua`):**
   | BD (`ARTIKULUA.egoera`) | UI Euskera | XML (`artikuluak.xml`) |
   |---|---|---|
   | `aurkitua` | `Biltegian` | `BILTEGIAN` |
   | `bueltatua` | `Itzulita` | `ITZULITA` |
   | `iraungita` | `Iraungita` | `IRAUNGITA` |
   | `artxibatua` | `Artxibatua` | `ARTXIBATUA` |
5. **Algoritmo de matching (`ErreklamazioaMatchingService`, réplica de `Erreklamazioa.bilatuBateragarriak`):**
   - Solo evalúa artículos con `egoera === 'aurkitua'`.
   - Normaliza `deskribapen_bilatua` a minúsculas, sustituye `[^\p{L}\p{N}\s]` por espacio (Unicode `/u`), divide por espacios y toma palabras de longitud **≥ 4 caracteres**.
   - Si alguna palabra aparece contenida en `mb_strtolower(a_izena . ' ' . a_deskribapena)` (ignorando `—`), el artículo es compatible.
   - Se ejecuta tanto en `/erreklamazioak` (panel derecho de coincidencias) como al registrar un artículo en `/erregistroa` (alerta modal si coincide con alguna reclamación `irekita`).
6. **Contrato XML ([frontend/xsd/artikuluak.xsd](frontend/xsd/artikuluak.xsd)):**
   - Archivo destino: `/var/www/shared/partekatutako_datuak/artikuluak.xml` (escritura atómica con fichero temporal + `rename`).
   - Patrones de validación obligatorios (con excepción personalizada `XmlPatroiException`, saltando artículos inválidos con log warning):
     - `id`: `/^G-\d{3}-\d{2}$/`
     - `izena`: `/^[^\x00-\x1F]{1,200}$/u`
     - `sarreraData`: `YYYY-MM-DD` o vacío
     - `argazkia`: nombre de archivo `.*\.(jpg|jpeg|png|gif|webp)` o vacío (las fotos se guardan en `artikulu_irudiak/` y se sirven en `/irudiak/{nombre}`)
   - Estructura exacta: `<artikuluak><artikulua><id/><izena/><deskribapena/><kategoria/><egoera/><sarreraData/><argazkia/></artikulua></artikuluak>`.
   - Importación XML (`XmlImportService`): `DOMDocument` con protección anti-XXE (`LIBXML_NONET`, rechazar cualquier `DOCTYPE`), mapea `BILTEGIAN→aurkitua`, `ITZULITA→bueltatua`, `IRAUNGITA→iraungita` solo para códigos existentes en BD y devuelve `{ eguneratuak, saltaturak, mezuak }`.
7. **Formalización de entregas (`EmanaldiaService`):**
   - Dos modos: **Pertsona** (`Jabea` identificado por `nan` único; busca o crea `HARTZAILEA` + `JABEA`) y **Erakundea** (`Erakundea` identificado por `ift` único; busca o crea `HARTZAILEA` + `ERAKUNDEA`).
   - Archivo de firma **obligatorio** (`.pdf`, `.jpg`, `.jpeg`, `.png`), guardado en `partekatutako_datuak/sinadurak/sinadura_{timestamp}.{ext}`; en BD se almacena únicamente el nombre de archivo.
   - Pre-relleno desde `/erreklamazioak` (`?erreklamazio_id=X`, marca la reclamación como `'ebatzita'` al finalizar) y desde `/admin/iraungitakoak` (`?iraungitakoa=G-XXX-XX&mota=pertsona|erakundea`, precarga datos del `Aurkitzailea` si es persona).
8. **CSV de Auditoría (`/admin/auditoria/csv`):**
   - Separador `;`, UTF-8 con BOM (`\xEF\xBB\xBF`), cabecera `DATA;LANGILEA;EKINTZA;XEHETASUNAK`, comillas dobles escapadas (`""`).
9. **Backup SQL (`BackupService`):**
   - Recorre las 13 tablas (`ROLA`, `LANGILEA`, `KATEGORIA`, `KOKALEKUA`, `HARTZAILEA`, `JABEA`, `ERAKUNDEA`, `ARTIKULUA`, `AURKITZAILEA`, `ERREKLAMAZIOA`, `EMANALDIA`, `MUGIMENDUA`, `JAKINARAZPENA`) envuelto en `SET FOREIGN_KEY_CHECKS=0;` / `SET FOREIGN_KEY_CHECKS=1;` usando `PDO::quote()`, guarda `backup_YYYYMMDD_HHmm.sql` en `partekatutako_datuak/`, actualiza `azken_kopia.txt` (`dd/MM/yyyy HH:mm`) y ofrece descarga directa.
10. **Activos visuales heredados:**
    - Logotipo oficial disponible en [java-app/src/main/resources/bermeoko_udala_logotipoa.jpeg](java-app/src/main/resources/bermeoko_udala_logotipoa.jpeg) — copiar a `laravel-app/public/img/bermeoko_udala_logotipoa.jpeg` y derivar iconos PNG para el manifiesto PWA.

---

## 4. Convención Obligatoria de CSS Nativo (Estructura Piramidal)

> **Requisito estricto del usuario:** Todo el CSS debe ser **CSS nativo puro** (cero Tailwind, cero Bootstrap), muy limpio, modular y siguiendo **sin excepciones** estas reglas:

1. **División clara por archivos:**
   - `public/css/variables.css` — Variables `:root` (paleta Bermeo `#3457D5`, `#F4F6F9`, `#FFFFFF`, `#E5E7EB`, `#111827`, `#4B5563`, colores semánticos y tipografía) + reset mínimo.
   - `public/css/layout.css` — Estructura global (`body > aside`, `body > main`, cabecera, barra offline, menú responsive móvil).
   - `public/css/components.css` — Tarjetas KPI, tablas, formularios, `<dialog>` modales, toasts y badges mediante atributos `data-*`.
   - `public/css/pages/login.css`, `panela.css`, `inbentarioa.css`, `erreklamazioak.css`, `emanaldia.css`, `admin.css` — Estilos propios de cada pantalla.
2. **HTML5 semántico con mínimas clases e IDs:**
   - Construir las vistas Blade con etiquetas semánticas (`aside`, `header`, `nav`, `main`, `section`, `article`, `form`, `fieldset`, `legend`, `table`, `thead`, `tbody`, `dialog`, `dl`, `dt`, `dd`, `figure`, `figcaption`, `footer`) y atributos de estado (`aria-current="page"`, `data-egoera="biltegian"`, `data-mota="arrakasta"`, `data-orria="panela"`).
   - Evitar clases utilitarias e IDs innecesarios.
3. **Solo combinadores hijo directo (`>`):**
   - **Prohibido** usar selectores descendientes separados por espacio (`a b`). Usar siempre flechas explícitas (`parent > child > grandchild`).
4. **Indentación piramidal con tabulaciones reales (`\t`):**
   - Padre raíz: `0` tabulaciones.
   - Hijo directo (`padre > hijo`): `1` tabulación.
   - Nieto (`padre > hijo > nieto`): `2` tabulaciones (y así sucesivamente).

```css
/* =========================================================================
 * BARRA LATERAL — Ejemplo normativo de estructura piramidal
 * ========================================================================= */
body > aside {
	width: 260px;
	background-color: var(--surface);
	border-right: 1px solid var(--border);
}

	body > aside > header {
		padding: 1.25rem;
		border-bottom: 1px solid var(--border);
	}

		body > aside > header > h1 {
			font-size: 1.15rem;
			color: var(--primary);
		}

	body > aside > nav {
		display: flex;
		flex-direction: column;
		gap: 0.25rem;
	}

		body > aside > nav > a {
			display: flex;
			align-items: center;
			gap: 0.75rem;
			padding: 0.65rem 1rem;
			color: var(--text-muted);
		}

		body > aside > nav > a[aria-current="page"] {
			background-color: var(--primary-soft);
			color: var(--primary);
		}
```

- **Alpine.js:** Descargar/vendorear en `public/js/vendor/alpine.min.js` (sin CDN externo para garantizar funcionamiento offline total).

---

## 5. Diseño del Modo Offline Real (PWA + IndexedDB + Sync Queue)

```mermaid
sequenceDiagram
    participant U as Agente (Navegador)
    participant App as Alpine + offline-sync.js
    participant IDB as IndexedDB
    participant SW as Service Worker
    participant API as Laravel /api/offline/*

    Note over U,API: Con conexión (Online)
    U->>App: Inicia sesión / navega
    App->>API: GET /api/offline/snapshot
    API-->>App: JSON (artikuluak, kategoriak, kokalekuak, erreklamazioak, mugimenduak)
    App->>IDB: Actualiza snapshot local

    Note over U,API: Sin conexión (Offline)
    U->>SW: Abre /inbentarioa o /erregistroa
    SW-->>U: Sirve shell HTML + CSS piramidal + JS desde caché
    U->>App: Registra artículo (con foto) o formaliza entrega (con firma)
    App->>IDB: Guarda operación + Blob archivo en sync_queue (pending)
    App->>IDB: Aplica actualización optimista en caché local
    App-->>U: Toast "Offline moduan gordeta (sinkronizatzeko zain)"

    Note over U,API: Recupera conexión (Online)
    App->>API: POST /api/offline/sync (multipart con client_uuid + Blobs FIFO)
    API->>API: Valida idempotencia, ejecuta Services en transacción, regenera XML
    API-->>App: Resultados por client_uuid (synced / failed + código G-NNN-AA)
    App->>IDB: Limpia synced, muestra conflictos si hay, refresca snapshot
```

### Componentes PWA
- **`public/manifest.json`:** PWA instalable (`Galdutakoak · Bermeoko Udala`, `start_url: "/panela"`, `display: "standalone"`, `theme_color: "#3457D5"`).
- **`public/sw.js`:**
  - Precaché de assets estáticos: `css/variables.css`, `css/layout.css`, `css/components.css`, `css/pages/*.css`, `js/vendor/alpine.min.js`, `js/offline-db.js`, `js/offline-sync.js`, logo e iconos.
  - Estrategia *Cache-First* para assets estáticos y *Network-First con fallback a caché* para vistas Blade autenticadas.
- **`public/js/offline-db.js`:** Wrapper IndexedDB (`galdutakoak_offline_v1`) con stores `snapshot` y `sync_queue` (`{ id, client_uuid, entity, action, payload, files: Blob[], created_at, status, error }`).
- **`public/js/offline-sync.js`:**
  - Detecta `online`/`offline`, sincroniza snapshot al entrar online, intercepta formularios offline para guardar en `sync_queue` (incluyendo `File`/`Blob` de fotos y firmas) y dispara sincronización automática al reconectar + botón manual *"Sinkronizatu orain"*.
  - Si el servidor responde `401`/`419` (sesión caducada tras reconectar), **conserva intacta la cola en IndexedDB** y solicita re-login para reintentar.
  - Deshabilita visualmente las operaciones solo-online cuando no hay red (backup SQL, importación XML, gestión de empleados).
- **`app/Http/Controllers/Api/OfflineSyncController.php`:**
  - `GET /api/offline/snapshot`: devuelve datos filtrados según el rol autenticado.
  - `POST /api/offline/sync`: procesa en orden FIFO con idempotencia por `client_uuid` (registro en archivo de caché), reutiliza exactamente los mismos `Services` del backend, captura conflictos por operación sin abortar el lote y regenera `artikuluak.xml` una sola vez al final.
- **Nota HTTPS:** `http://localhost:8080` es contexto seguro nativo en Chrome/Edge/Firefox. En futuros despliegues en red local (IP/dominio distinto de `localhost`), será necesario servir el back-office sobre HTTPS mediante proxy inverso para activar el Service Worker.

---

## 6. Fases de Ejecución y Archivos a Crear/Modificar

### Fase 1 — Infraestructura Docker y Scaffolding Laravel 12
- `[MODIFY]` `docker-compose.yml` (sustituir `java-app` por `laravel-app` + `laravel-web` en `:8080`, manteniendo `db`, `web` `:8000` y `adminer` `:8081`).
- `[NEW]` `laravel-app/Dockerfile` (`php:8.3-fpm-alpine` + extensiones `pdo_mysql`, `mbstring`, `xml`, `dom`, `fileinfo`, `gd`, `opcache`, `zip` + Composer 2).
- `[NEW]` `docker/nginx/backoffice.conf` (FastCGI a `laravel-app:9000`, `/irudiak` desde volumen compartido, `sinadurak/` bloqueado públicamente y servido solo por Laravel autenticado).
- `[NEW]` Proyecto Laravel 12 en `laravel-app/` con `.env` y `.env.example` configurados (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `APP_LOCALE=eu`).

### Fase 2 — Dominio, Modelos Eloquent, Autenticación y Servicios
- `[NEW]` `laravel-app/app/Enums/`: `EgoeraArtikulua.php`, `EgoeraErreklamazioa.php`, `RolaMota.php`.
- `[NEW]` `laravel-app/app/Models/`: los 13 modelos mapeados a las tablas `UPPERCASE` de MariaDB.
- `[NEW]` `laravel-app/app/Http/Middleware/CheckRole.php` + configuración `config/auth.php` usando `Langilea`.
- `[NEW]` `laravel-app/app/Exceptions/XmlPatroiException.php`.
- `[NEW]` `laravel-app/app/Services/`: `ArtikuluaService.php`, `ErreklamazioaMatchingService.php`, `EmanaldiaService.php`, `XmlExportService.php`, `XmlImportService.php`, `BackupService.php`.

### Fase 3 — CSS Piramidal, Layouts y Módulo Operativo
- `[NEW]` `laravel-app/public/css/`: `variables.css`, `layout.css`, `components.css`, `pages/{login,panela,inbentarioa,erreklamazioak,emanaldia,admin}.css`.
- `[NEW]` `laravel-app/public/js/vendor/alpine.min.js` + `public/img/bermeoko_udala_logotipoa.jpeg`.
- `[NEW]` `laravel-app/lang/eu/app.php` y `lang/es/app.php`.
- `[NEW]` Layouts `resources/views/layouts/app.blade.php` y `layouts/guest.blade.php`.
- `[NEW]` Controladores y vistas Blade para:
  - `/login` (`LoginController`)
  - `/panela` (`PanelaController`)
  - `/inbentarioa` + edición + foto modal + export/import XML (`InbentarioaController`)
  - `/erregistroa` + alerta de reclamaciones coincidentes (`ErregistroaController`)
  - `/erreklamazioak` + nueva reclamación + cambio estado (`ErreklamazioaController`)
  - `/emanaldia` + pre-relleno desde reclamación o caducados + descarga protegida `/sinadurak/{fitxategia}` (`EmanaldiaController`)
  - `/galdu-dabenak` (`GalduDabenakController`)
  - `/babes-kopia` (`BackupController`)

### Fase 4 — Panel de Administración (`/admin/*`)
- `[NEW]` Layout `resources/views/layouts/admin.blade.php` (middleware `role:Administratzailea`).
- `[NEW]` Controladores y vistas Blade para:
  - `/admin` (`Admin\AdminPanelaController`: 4 KPIs, health check MariaDB, última copia, backup SQL, accesos directos)
  - `/admin/langileak` (`Admin\LangileaController`: búsqueda y CRUD, sin auto-borrado)
  - `/admin/kategoriak` (`Admin\KategoriaController`: tarjetas con conteo + CRUD)
  - `/admin/kokalekuak` (`Admin\KokalekuaController`: tabla con `bha_da` y conteo + CRUD)
  - `/admin/auditoria` + `/admin/auditoria/csv` (`Admin\AuditoriaController`)
  - `/admin/iraungitakoak` (`Admin\IraungitakoakController`: caducados + `Aurkitzailea` + enlaces pre-rellenados a `/emanaldia`)

### Fase 5 — Modo Offline Real (PWA + IndexedDB + Sync Queue)
- `[NEW]` `laravel-app/public/manifest.json`, iconos PWA y `laravel-app/public/sw.js`.
- `[NEW]` `laravel-app/public/js/offline-db.js` y `laravel-app/public/js/offline-sync.js`.
- `[NEW]` `laravel-app/app/Http/Controllers/Api/OfflineSyncController.php` (`GET /api/offline/snapshot`, `POST /api/offline/sync`).
- `[MODIFY]` Layouts y formularios operativos para integrarse con la barra de estado offline, caché local e intercepción de envíos sin conexión.

### Fase 6 — Pruebas Automatizadas y Verificación End-to-End
- `[NEW]` Suite PHPUnit en `laravel-app/tests/Feature/` y `Unit/`:
  1. `AuthAndRolesTest` (login `$2a$` BCrypt + matriz 200/403 para los 3 roles)
  2. `ArtikuluaFlowTest` (código `G-NNN-AA`, +730 días, `AURKITZAILEA`, `MUGIMENDUA`, foto, trigger `trg_blokeatu_bueltatuak`)
  3. `ErreklamazioaMatchingTest` (`bilatuBateragarriak` Unicode + ciclo de estados)
  4. `EmanaldiaFlowTest` (`Jabea` NAN y `Erakundea` IFZ, firma obligatoria, triggers BD, cierre reclamación)
  5. `XmlAndBackupTest` (validación `artikuluak.xml` contra `frontend/xsd/artikuluak.xsd`, importación anti-XXE, CSV auditoría, backup SQL)
  6. `OfflineSyncApiTest` (snapshot, sync lote con archivos, idempotencia `client_uuid`, gestión de conflictos)

---

## 7. Mapa de Referencia en `java-app/` (por si hace falta contrastar etiquetas)

- **Navegación y roles:** `java-app/src/main/java/controller/MainController.java`, `AdminController.java`
- **Estilos originales:** `java-app/src/main/java/view/style.css`
- **Vistas FXML (23 archivos):** `java-app/src/main/java/view/*.fxml`
- **Matching reclamaciones:** `java-app/src/main/java/model/Erreklamazioa.java` (`bilatuBateragarriak`)
- **XML:** `java-app/src/main/java/utils/XMLExportazioa.java`, `XMLInportazioa.java`
- **Entregas y transacciones:** `java-app/src/main/java/dao/EmanaldiaDAO.java`, `controller/EmanaldiaController.java`
- **Modo offline original:** `java-app/src/main/java/utils/BiltegiLokala.java`

---

## 8. Plan de Verificación Final

### Comandos de Verificación Automatizada
```powershell
# Levantar stack completo
docker compose up -d --build

# Ejecutar suite completa de PHPUnit dentro del contenedor
docker compose exec laravel-app php artisan test

# Validar el XML generado contra el XSD oficial del portal ciudadano
docker compose exec laravel-app php -r '$d=new DOMDocument(); $d->load("/var/www/shared/partekatutako_datuak/artikuluak.xml"); var_dump($d->schemaValidate("/var/www/shared/xsd/artikuluak.xsd"));'
```

### Checklist de Verificación Manual en Navegador
1. Login con `admin`/`1234`, `langile1`/`1234` e `ikusle1`/`1234` comprobando la matriz de permisos y vistas laterales.
2. Registrar un artículo nuevo con foto y *Aurkitzailea* coincidente con una reclamación abierta (ej. `"Kartera"`) → comprobar alerta de coincidencia y código `G-008-26`.
3. Abrir el portal ciudadano (`http://localhost:8000/html/objektu-zerrenda.html`) y confirmar que aparece el nuevo artículo con su imagen desde `artikuluak.xml`.
4. Resolver una reclamación desde `/erreklamazioak` → formalizar entrega en `/emanaldia` con firma → verificar estado `'bueltatua'`, registro en `/admin/auditoria` y descarga CSV.
5. Probar `/admin/iraungitakoak` → pre-relleno de `/emanaldia` (persona y entidad) y backup SQL desde `/admin`.
6. **PWA Offline:** comprobar `manifest.json`, `sw.js` e `IndexedDB` en DevTools → activar modo *Offline* → navegar y registrar un artículo con foto → volver a *Online* y verificar sincronización automática, código oficial `G-NNN-AA` y actualización de `artikuluak.xml`.
7. **Auditoría CSS:** revisar que todas las hojas en `laravel-app/public/css/` usan exclusivamente combinadores `>`, indentación piramidal por tabulaciones y mínimo uso de clases/IDs.
