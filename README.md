# BookEasy

**BookEasy** je multi-tenant webová rezervační aplikace postavená na **PHP (Nette Framework)**, **MariaDB** a **Dockeru**. Vznikla jako maturitní projekt na OSŠP Kolín.

Umožňuje provozovat více nezávislých organizací s vlastní veřejnou rezervační URL, nastavitelnou otevírací dobou, barevným tématem a správou rezervací.

---

## Hlavní funkce

* **Správa organizací (multi-tenant):** každá organizace má vlastní profil, unikátní veřejný odkaz (`slug`), nastavitelnou barvu motivu (`theme_color`) a přepínač pro automatické nebo manuální schvalování rezervací.
* **Otevírací doba:** nastavení otevíracích časů pro jednotlivé dny v týdnu (`monday`–`sunday`) s návazností na organizaci.
* **Rezervační systém:** vytváření rezervací pro přihlášené i nepřihlášené zákazníky (jméno, e-mail, telefon, počet osob, poznámka, časový rozsah) a správa stavů (`pending`, `approved`, `cancelled`).
* **Uživatelské účty a role:** oddělené role (`user`, `admin`), přičemž organizace má svého přiřazeného správce (`manager_id`).
* **Snadné nasazení:** kompletní běh aplikace, databáze i Admineru přes Docker Compose.

## Použité technologie

* **Backend:** PHP, Nette Framework, Composer
* **Databáze:** MariaDB 10.11, Adminer
* **Frontend & tooling:** Node.js / npm (`package.json`)
* **Kontejnerizace:** Docker (`Dockerfile`, `docker-compose.yml`), image `pavel/bookeasy:latest`
* **Kvalita a formátování kódu:** PHPStan (`phpstan.neon`), Prettier (`.prettierrc`), `phpsc.xml`

## Struktura projektu

```text
bookeasy/
├── app/                 # Zdrojový kód aplikace (Nette)
├── bin/                 # CLI skripty a pomocné nástroje
├── config/              # Konfigurační soubory aplikace
├── data/                # Inicializační SQL skript (mysql.sql)
├── www/                 # Veřejný adresář (entry point, assety)
├── .dockerignore
├── .gitignore
├── .htaccess
├── .prettierrc          # Nastavení formátování kódu
├── composer.json        # PHP závislosti
├── composer.lock
├── docker-compose.yml   # Orchestrace webu, MariaDB a Admineru
├── Dockerfile           # Sestavení Docker image aplikace
├── package.json         # npm závislosti a skripty
├── package-lock.json
├── phpsc.xml
└── phpstan.neon         # Konfigurace statické analýzy (PHPStan)
```

## Databázový model

Inicializační skript `data/mysql.sql` vytváří čtyři hlavní tabulky:

| Tabulka | Účel |
| --- | --- |
| `user` | Uživatelské účty, kontaktní údaje a role (`user` / `admin`) |
| `organization` | Provozovny/organizace, veřejný `slug`, `theme_color`, režim schvalování a vazba na správce |
| `organization_opening_hours` | Otevírací časy podle dne v týdnu (`ON DELETE CASCADE` k organizaci) |
| `reservation` | Rezervace s údaji o zákazníkovi, počtem osob, časem a stavem (`pending`, `approved`, `cancelled`) |

## Spuštění pomocí Dockeru

### 1. Připravte složkovou strukturu

Například v adresáři `/opt/bookeasy/`:

```text
/opt/bookeasy/
├── docker-compose.yml
└── data/
    └── mysql.sql
```

### 2. Vytvořte `docker-compose.yml`

Před nasazením změňte výchozí hesla u služby `db`:

```yaml
version: '3.8'

services:
  web:
    image: pavel/bookeasy:latest
    container_name: bookeasy-web
    restart: always
    ports:
      - '80:80'
    depends_on:
      - db
    network_mode: "host"

  db:
    image: mariadb:10.11
    container_name: bookeasy-db
    restart: always
    environment:
      MYSQL_ROOT_PASSWORD: zmen_root_heslo
      MYSQL_DATABASE: bookeasy_db
      MYSQL_USER: bookeasy_user
      MYSQL_PASSWORD: zmen_db_heslo
    ports:
      - "127.0.0.1:3306:3306"
    volumes:
      - db_data:/var/lib/mysql
      - ./data/mysql.sql:/docker-entrypoint-initdb.d/init.sql

  adminer:
    image: adminer
    container_name: bookeasy-adminer
    restart: always
    ports:
      - '8081:8080'
    depends_on:
      - db

volumes:
  db_data:
```

### 3. Připravte databázový skript

Umístěte soubor `mysql.sql` z tohoto repozitáře do složky `data/mysql.sql`. Při prvním spuštění kontejneru MariaDB se databáze automaticky inicializuje a založí se výchozí administrátorský účet.

> Nezapomeňte si v `data/mysql.sql` změnit e-mail (`<your-mail>@gmail.com`) i bcrypt hash hesla výchozího administrátora.

### 4. Spusťte kontejnery

V adresáři s `docker-compose.yml`:

```bash
sudo docker compose up -d
```

*(U starší verze Docker Compose použijte `sudo docker-compose up -d`.)*

### 5. Přístup k aplikaci

* **Webová aplikace:** `http://localhost` (port `80`)
* **Adminer (správa databáze):** `http://localhost:8081` (port `8081`, server: `db`, databáze: `bookeasy_db`)

### Řešení problémů s právy

Pokud aplikace narazí na chybu oprávnění při zápisu do adresářů `temp` nebo `log`, upravte jejich vlastníka a práva (např. uvnitř kontejneru `docker exec -it bookeasy-web ...`):

```bash
chown -R www-data:www-data temp log && chmod -R 775 temp log
```

*(V krajním případě při lokálním testování lze použít `chmod -R 777 temp log`, v produkčním prostředí se mu však vyhněte.)*

## Screenshoty

<!-- Sem přidej 2–3 obrázky aplikace ze složky docs/ nebo nahrané přes GitHub editor -->

## Bezpečnostní doporučení

* Nepoužívejte v produkci ukázková hesla z `docker-compose.yml` ani výchozí heslo administrátora.
* Do veřejného repozitáře neumisťujte skutečné e-maily, telefonní čísla ani adresy.

## Autor

**Pavel Cyrani** – [GitHub @PavelCyr](https://github.com/PavelCyr)
