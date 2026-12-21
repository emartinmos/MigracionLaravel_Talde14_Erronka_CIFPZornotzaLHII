# ERRONKA · Bermeoko Udala (Laravel 12 + PWA Offline)

## Galduen eta aurkituen kudeaketa-sistema

Bermeoko Udaleko objektu galduen back-office aplikazioaren **PHP / Laravel 12** bertsioa (jatorrizko JavaFX aplikaziotik migratua; jatorrizko bertsioa `main` adarrean gordeta dago).

---

## Ezaugarri nagusiak

- **Back-office Web (Laravel 12 + PHP 8.3-FPM):**
  - Autentifikazioa **BCrypt** bidez (`LANGILEA` taulako `$2a$` hash-ekin zuzenean bateragarria).
  - **3 rol bereiztu** (`Administratzailea`, `Langilea`, `Ikuslea`) middleware bidez babestuta.
  - **CSS natibo piramidala** (Tailwind eta Bootstrap gabe, HTML5 semantikoa, `>` konbinatzaile zuzenak eta tabulazio piramidala) + **Alpine.js** lokalki gordeta.
  - **Hizkuntza-euskarrria:** Euskera lehenetsita (`lang/eu/`) eta Gaztelania (`lang/es/`) goiburuko hautatzailearekin.
  - **Kudeaketa operatiboa:** Panela (KPIak), Inbentarioa (iragazkiak, argazki modala, CRUD, XML esportazio/inportazioa XXE babesarekin), Erregistroa (`G-NNN-AA`, +730 eguneko iraungitzea, `Aurkitzailea` eta antzeko erreklamazioen abisu automatikoa), Erreklamazioak (`bilatuBateragarriak` algoritmoa), Emanaldia (`Pertsona`/NAN eta `Erakundea`/IFZ, derrigorrezko sinadura agiria ruta babestuan), Galdu dabenak.
  - **Administrazio Panela (`/admin`):** Sistemaren egoera eta SQL babes-kopiak, Langileak CRUD, Kategoriak CRUD, Kokalekuak CRUD, Auditoria (+ CSV `;` UTF-8 BOM) eta Iraungitako artikuluen eskaintza (`Aurkitzailea` / `Erakundea`).
- **Offline modu erreala (PWA + IndexedDB):**
  - `manifest.json` + Service Worker (`sw.js`) + IndexedDB (`offline-db.js`) + FIFO sinkronizazio-ilara (`offline-sync.js`).
  - Sare gabe artikuluak (argazkiekin), erreklamazioak eta emanaldiak (sinadurekin `Blob` gisa) gordetzen ditu, eta konexioa itzultzean automatikoki sinkronizatzen ditu `client_uuid` idempotentziarekin.
- **Atari herritarra (`frontend/`):**
  - Aldaketarik gabe Nginx-en (`:8000`). Laravel-ek automatikoki eguneratzen du `partekatutako_datuak/artikuluak.xml`, [frontend/xsd/artikuluak.xsd](frontend/xsd/artikuluak.xsd) eskemarekin balioztatuta.
- **Datu-basea (`MariaDB 11`):**
  - `db/init/*.sql` jatorrizko 13 taula, 5 trigger, 2 gordetako prozedura eta rolak 100 % bere horretan mantentzen dira.

---

## Abiarazte azkarra (Docker)

Eskakizun bakarra **Docker Desktop** (Windows) edo **Docker + Docker Compose** (Linux) martxan izatea da.

### Windows
Exekutatu `Iniciar.bat` edo `start-windows.bat`, edo terminaletik:
```powershell
docker compose up -d --build
```

### Linux
```bash
./start-linux.sh
```

### Sarbideak
| Zerbitzua | URL | Oharrak |
|---|---|---|
| **Back-office (Laravel PWA)** | http://localhost:8080 | Hasierako erabiltzaileak (pasahitza `1234`): `admin`, `langile1`, `ikusle1` |
| **Atari herritarra** | http://localhost:8000 | Katalogo publikoa (`artikuluak.xml`-tik elikatua) |
| **Adminer (BD)** | http://localhost:8081 | Server: `db` · User: `admin` · Pass: `admin123` · DB: `erronka_galduak` |

---

## Testak eta egiaztapenak

PHPUnit suite osoa isolatutako `erronka_galduak_test` MariaDB datu-basearen aurka exekutatzen da (trigger eta prozedura errealekin, ekoizpeneko BD ukitu gabe):

```powershell
docker compose exec laravel-app php artisan test
```

Iraungitako artikuluen eguneraketa eta XML esportazioa eskuz exekutatzeko:
```powershell
docker compose exec laravel-app php artisan galdutakoak:eguneratu-iraungituak
```

---

## Karpeta-egitura

```text
.
├── db/init/                 # MariaDB 11 eskema, rolak, seed, triggerrak eta prozedurak
├── docker/                  # Nginx (:8080) eta PHP 8.3-FPM konfigurazioa
├── frontend/                # Atari herritarra (:8000) + XSD/DTD/XSLT/XPath/XQuery
├── laravel-app/             # Laravel 12 aplikazioa (Models, Services, Controllers, Blade, CSS piramidala, PWA, Tests)
├── partekatutako_datuak/    # artikuluak.xml, SQL babes-kopiak eta sinadurak/
├── artikulu_irudiak/        # Artikuluen argazkiak
├── dokumentazioa/           # Proiektuaren dokumentazio osagarria
├── gestion/ & web/          # Windows lasterbideak (.url)
└── docker-compose.yml       # Stack osoaren orkestrazioa
```
