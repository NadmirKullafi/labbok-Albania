# Ngritja në server (WinSCP)

200 MB, 429 skedarë. Rreth 20 minuta.

---

## 1. Ngarko skedarët

**Me dorë:** në WinSCP tërhiq dosjen `labbok-store/` te web root i hostit (`public_html` ose
`htdocs`), **por pa** këto:

| Mos ngarko | Pse |
|---|---|
| `database/` | Dump-i përmban email-e, hash-e fjalëkalimesh, porosi. Bazën importoje nga phpMyAdmin. |
| `assets/products-source/`, `-original/`, `-clean/`, `-canva/` | Kopje rezervë, 267 MB të panevojshme |
| `.git/` | Historiku i kodit — nëse del në web, zbulon gjithçka |
| `scripts/`, `tests/`, `docs/` | Vetëm për zhvillim |
| `*.bat`, `SETUP-FOR-FRIEND.md`, `deploy-winscp.txt` | Ndihmëse lokale |

**Me skript:** ruaj sesionin në WinSCP, pastaj:

```
"C:\Program Files (x86)\WinSCP\WinSCP.com" /script="deploy-winscp.txt" /log=deploy.log
```

## 2. Krijo bazën — nga paneli i hostit, JO nga web root

Në cPanel/Plesk: krijo një bazë + përdorues, pastaj **phpMyAdmin → Import** dhe zgjidh
`database/labbok_full_dump.sql` nga kompjuteri.

> Dump-i nis me `DROP DATABASE IF EXISTS labbok` dhe krijon bazën `labbok`. Nëse hosti kërkon
> emër të caktuar (p.sh. `user_labbok`), hiq rreshtat `DROP DATABASE` / `CREATE DATABASE` / `USE`
> dhe importo brenda bazës që krijoi hosti.

Kodimi duhet të jetë **utf8mb4**, përndryshe `ë` prishet.

## 3. Rregullo `config/config.php` — hapi që harrohet më shpesh

```php
define('DB_HOST', 'localhost');        // shpesh 'localhost' te hostet
define('DB_NAME', 'user_labbok');      // emri që dha hosti
define('DB_USER', 'user_labbok');      // përdoruesi i bazës
define('DB_PASS', 'fjalekalimi_i_bazes'); // TE DETYRUESHEM ne server
define('BASE_URL', '');                // '' për domain rrënjë, '/labbok-store' për nëndosje
```

`BASE_URL` i gabuar = faqja hapet por **pa foto dhe pa CSS**. Kjo është shkaku #1.

## 4. Kontrolle pas ngritjes

| Kontrolli | Pritet |
|---|---|
| `https://domeni.com/` | Hero + karusel |
| `.../shop.php` | 62 produkte me foto |
| Shkronjat shqipe | "Qetësues" — jo `Qet├½sues` |
| `.../database/labbok_full_dump.sql` | **403 ose 404** — nëse shkarkohet, hiqe menjëherë nga serveri |

## 5. Siguria

- **HTTPS** — aktivizo certifikatën (Let's Encrypt te shumica e hosteve). Faqja vendos cookie
  sesioni; pa HTTPS ato dërgohen të pambrojtura.
- **`install.php`** — pas krijimit të adminit çaktivizohet vetë, por më e sigurt është ta fshish
  nga serveri.
- **`.htaccess`** — duhet të ngarkohet (është skedar i fshehur; në WinSCP aktivizo shfaqjen e
  skedarëve të fshehur). Ai bllokon `.sql` dhe vendos cache-in e fotove.
- **Fjalëkalimi i bazës** — mos e lër bosh në server.
