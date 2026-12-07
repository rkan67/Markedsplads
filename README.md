# Markedsplads

En enkel markedsplads i ren PHP (ingen framework) med MySQL/MariaDB og dansk brugerflade.

## Funktioner

- Brugeroprettelse og login (`password_hash`, sessioner)
- Opret, rediger og slet egne annoncer
- Op til 5 billeder pr. annonce (sikker upload)
- Kategorier, fritekstsøgning og sidedeling
- Beskeder mellem købere og sælgere (samtaler pr. annonce)
- Admin-panel: administrer kategorier, bloker brugere, slet annoncer

## Mappestruktur

```
public/        Webroot (index.php, css/, uploads/)
src/           Kernekode: Router, Db (PDO), Auth, Csrf, Upload, Controllers/
templates/     PHP-skabeloner
bin/           CLI-scripts (create-admin.php)
schema.sql     Databaseskema + standardkategorier
.env.example   Eksempel på konfiguration
```

## Krav

- PHP 8.1+ med udvidelserne `pdo_mysql`, `fileinfo` og `mbstring`
- MySQL 5.7+ eller MariaDB 10.3+

## Opsætning

1. Opret database og bruger:
   ```sql
   CREATE DATABASE markedsplads CHARACTER SET utf8mb4 COLLATE utf8mb4_danish_ci;
   CREATE USER 'markedsplads'@'localhost' IDENTIFIED BY 'skift-mig';
   GRANT ALL ON markedsplads.* TO 'markedsplads'@'localhost';
   ```
2. Importér skemaet:
   ```
   mysql -u markedsplads -p markedsplads < schema.sql
   ```
3. Kopiér konfigurationen og ret værdierne:
   ```
   cp .env.example .env
   ```
4. Opret en administrator:
   ```
   php bin/create-admin.php "Dit Navn" admin@eksempel.dk
   ```
5. Sørg for at `public/uploads/` er skrivbar for webserveren.

## Kørsel (udvikling)

```
php -S localhost:8000 -t public public/index.php
```

Åbn derefter <http://localhost:8000>. Routeren `public/index.php` angives, så alle URL'er håndteres af appen; statiske filer og uploads serveres stadig direkte.

## Kørsel (Apache/nginx)

Peg dokumentroden på `public/`. Apache bruger den medfølgende `.htaccess` (kræver `mod_rewrite`). For nginx: `try_files $uri /index.php?$query_string;`. Brug HTTPS i produktion. Hvis appen ligger i en undermappe, sættes `BASE_PATH` i `.env`.

## Sikkerhed

- Alle databaseforespørgsler bruger PDO med prepared statements
- Adgangskoder gemmes med `password_hash`; session-ID fornyes ved login
- CSRF-token kontrolleres på alle POST-forespørgsler
- Al output HTML-escapes via `e()` (XSS)
- Billedupload: MIME tjekkes med `finfo`, indholdet valideres med `getimagesize`, størrelse begrænses, filer gemmes med tilfældigt navn og ny endelse, og PHP-udførsel er blokeret i `uploads/`
- Ejerskabs- og rollekontrol på redigering, sletning, beskeder og admin
- `.env` er ekskluderet fra git
