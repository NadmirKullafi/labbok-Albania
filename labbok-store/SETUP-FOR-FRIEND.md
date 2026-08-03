# LABBOK store — ngritja në një PC tjetër

PHP + MySQL, pa build, pa Composer. Nga zeroja në faqe funksionale në ~10 minuta.

---

## 1. Çfarë duhet

**XAMPP** (Apache + PHP 8 + MySQL/MariaDB) — https://www.apachefriends.org

Asgjë tjetër. Node.js duhet vetëm nëse do të rigjenerosh katalogun nga mirror-i; `.sql`-të janë gati.

## 2. Vendos skedarët

Kopjo dosjen `labbok-store/` te web root, p.sh.:

```
C:\xampp\htdocs\labbok-store
```

> **Emri i dosjes ka rëndësi.** Nëse e quan ndryshe, ndrysho `BASE_URL` te hapi 4.

## 3. Krijo bazën e të dhënave — një skedar i vetëm

Nis **MySQL** nga XAMPP Control Panel, pastaj:

```
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\labbok_full_dump.sql
```

Ose thjesht kliko dy herë **`install-database.bat`** në këtë dosje.

Kaq. Ky skedar përmban strukturën e plotë (14 tabela) dhe katalogun: 62 produkte, 343 foto,
shqetësimet, lokacionet dhe cilësimet.

Nuk përmban **përdorues, porosi apo audit** — ato dalin bosh me qëllim, sepse skedari ndodhet
në një repo publik. Adminin e krijon te hapi 6.

> ⚠️ **Dy gjëra që s'duhen harruar:**
>
> - **`--default-character-set=utf8mb4` është i detyrueshëm.** Pa të, klienti i Windows-it e
>   lexon skedarin përmes codepage-it të konsolës dhe `ë` bëhet `├½`. Kjo e ka prishur
>   katalogun një herë më parë.
> - **Skedari fillon me `DROP DATABASE IF EXISTS labbok`.** Nëse në atë PC ekziston tashmë një
>   bazë `labbok` me të dhëna, ato **fshihen**. Në një PC të pastër s'ka problem.

*(Migrimet e veçanta `labbok_migration_*.sql` nuk duhen — dump-i i ka të gjitha brenda.
Ato mbeten vetëm si historik për baza ekzistuese.)*

## 4. Konfiguro

Hap `config/config.php`:

| Cilësim | Vlera e parazgjedhur | Kur duhet ndryshuar |
|---|---|---|
| `DB_HOST` / `DB_USER` / `DB_PASS` | `127.0.0.1` / `root` / *bosh* | XAMPP standard — zakonisht s'preket |
| `BASE_URL` | `/labbok-store` | Duhet të përputhet me emrin e dosjes te htdocs |

Çelësat e integrimeve (Anthropic, tawk.to, reCAPTCHA) janë opsionalë — faqja punon me to bosh.

## 5. Nise

Nis **Apache** dhe **MySQL** nga XAMPP, pastaj hap:

```
http://localhost/labbok-store/
```

## 6. Krijo adminin

Dump-i **nuk përmban llogari** — përdoruesit, porositë dhe audit-i dalin bosh me qëllim, sepse
ky skedar ndodhet në një repo publik. Ndaj hapi i parë është krijimi i superadminit:

```
http://localhost/labbok-store/install.php
```

Të kërkon emrin, email-in dhe një fjalëkalim (min. 8 shenja), të bën superadmin dhe të fut
direkt në panel. Pas kësaj `install.php` **çaktivizohet vetë** dhe s'mund të keqpërdoret.

Më pas paneli hapet te:

```
http://localhost/labbok-store/admin/
```

> Katalogu (62 produkte, 343 foto), shqetësimet, lokacionet dhe cilësimet janë të gjitha
> brenda dump-it — mungojnë vetëm të dhënat personale.

---

## Kontroll i shpejtë pas ngritjes

| Kontrolli | Pritet |
|---|---|
| `http://localhost/labbok-store/` | Hero me video, karusel me produkte |
| `.../shop.php` | **62 produkte**, foto pa sfond mbi ngjyrën e faqes |
| Shkronjat shqipe | "Qetësues", "Shkëlqim" — jo `Qet├½sues` |
| Një faqe produkti | Foto kryesore + galeria poshtë |

Nëse shfaqet *"Baza e të dhënave s'është gati"* — MySQL s'është nisur, ose importi dështoi.

## Probleme të njohura

**Shkronjat shqipe dalin të prishura** — importi u bë pa `--default-character-set=utf8mb4`.
Rifutja e dump-it me flamurin e saktë e rregullon.

**Fotot nuk shfaqen** — dosja e faqes s'quhet `labbok-store`, kurse `BASE_URL` thotë ndryshe.

**Fotot nuk përditësohen pas zëvendësimit** — `img_url()` shton `?v=<mtime>`, ndaj mjafton të
zëvendësosh skedarin me të njëjtin emër; nëse prapë s'ndryshon, bëj hard-refresh (`Ctrl+F5`).

**Cache-i i fotove** — `.htaccess` kërkon `mod_headers` (XAMPP e ka aktiv). Pa të faqja punon
njësoj, thjesht fotot rishkarkohen më shpesh.

---

## Punët e përditshme (nga web-i)

- **Cilësimet** (`/admin/settings.php`) — monedha, transporti, pragu i transportit falas, stina e ballinës
- **Produktet** — editor i plotë: foto (ngarko/hiq/rendit), flamurat (bundle / exclusive / e re / ofertë), dhe **"Skin concerns"** për "Bli sipas shqetësimit"
- **Porositë** — regjistro shitje nga dyqani/Instagram/telefon me emër e telefon, dhe printo faturë
- **Lokacionet** (`/admin/locations.php`) — dyqanet që dalin te "Ku të na gjeni"
