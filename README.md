# Data Migration & Processing Service

Symfony CLI application for staged invoice import, validation, normalization, and export.

Pipeline:

`CSV -> Import -> staging DB -> Validate -> Transform -> Export -> target DB`

## English

### Stack

- PHP 8.5
- Symfony 8.0
- Doctrine ORM 3.6
- Doctrine Migrations Bundle 4.0
- MySQL 9.3
- PHPUnit 13
- Docker Compose

Versions were selected against current stable releases as of April 8, 2026.

### Architecture

The application follows a console-first layered structure:

- `Command` handles CLI input and execution flow
- `Service` implements use cases and pipeline orchestration
- `Processor` contains data-type-specific business logic
- `Repository` encapsulates persistence with Doctrine
- `Entity` defines staging and target models
- `DTO` carries normalized data between layers
- `Exception` contains application-specific errors

Project structure:

```text
src/
├── Command/
├── DTO/
├── Entity/
├── Exception/
├── Processor/
├── Repository/
└── Service/
```

### Data Model

#### Staging: `import_records`

- `id`
- `raw_data` (`json`)
- `status` (`new`, `validated`, `processed`, `error`)
- `error_message`
- `batch_id`
- `created_at`

#### Target: `invoices`

- `id`
- `number`
- `customer_name`
- `total_amount`
- `created_at`

### Batch Logic

- Every `app:import` run creates a new `batch_id` using `MAX(batch_id) + 1`
- Older staging data is preserved and never overwritten
- `app:cleanup` truncates `import_records`
- After cleanup, the next import starts again from `batch_id = 1`
- `app:export` always exports only records from the latest batch
- Older batches remain in staging as import history

### Running the Project

```bash
docker-compose up --build
docker-compose exec php bash
composer install
php bin/console doctrine:migrations:migrate
```

Modern compose syntax also works:

```bash
docker compose up --build
docker compose exec php bash
php bin/console doctrine:migrations:migrate
```

### Commands

```bash
php bin/console app:import data.csv
php bin/console app:import data.csv --limit=10
php bin/console app:import data.csv --dry-run

php bin/console app:validate
php bin/console app:transform

php bin/console app:export --type=invoice
php bin/console app:export --type=invoice --limit=50
php bin/console app:export --type=invoice --dry-run

php bin/console app:cleanup
```

`--quiet` and `--verbose` are available as standard Symfony Console global flags.

### Example Workflow

```bash
php bin/console doctrine:migrations:migrate
php bin/console app:import data.csv
php bin/console app:validate
php bin/console app:transform
php bin/console app:export --type=invoice
```

Expected result:

- valid rows move to `validated` and then to `processed`
- invalid rows receive `error` status and an error message
- export creates rows in `invoices` only from the latest batch
- repeated export does not duplicate invoices with the same number

### Data Processing

- import stores the raw CSV row in `raw_data.source`
- transform stores normalized payload in `raw_data.normalized`
- validation checks required fields, `Y-m-d` date format, numeric values, and negative amounts
- transformation calculates `total_amount`
- export runs in batches and uses retry logic on failures

### Batch Processing and Retry

- batch size is controlled by `IMPORT_BATCH_SIZE` and defaults to `50`
- `TransformService` and `ExportService` use `RETRY_ATTEMPTS`
- logging is handled through the Symfony logger
- the `Processor` layer allows additional export/import types in the future

### Tests

```bash
php bin/console doctrine:database:create --if-not-exists --env=test
php bin/console doctrine:migrations:migrate --env=test
./vendor/bin/phpunit
```

Covered services:

- `ValidationServiceTest`
- `TransformServiceTest`
- `ExportServiceTest`

### Demo CSV

The file [`data.csv`](/mnt/c/Users/sukka/Documents/cv/git/Data Migration & Processing Service/data.csv) contains 30 rows with:

- valid invoice data
- missing required fields
- invalid dates
- negative amounts
- invalid numeric values

### Symfony Kernel

`Kernel` is the standard Symfony application bootstrap. It initializes the container, loads bundles and configuration, and powers `bin/console`.

## Polski

### Stack

- PHP 8.5
- Symfony 8.0
- Doctrine ORM 3.6
- Doctrine Migrations Bundle 4.0
- MySQL 9.3
- PHPUnit 13
- Docker Compose

Wersje zostały dobrane na podstawie aktualnych stabilnych wydań na dzień 8 kwietnia 2026.

### Architektura

Aplikacja ma strukturę warstwową typu console-first:

- `Command` obsługuje wejście CLI i przebieg wykonania
- `Service` implementuje use case'y oraz orkiestrację pipeline
- `Processor` zawiera logikę biznesową specyficzną dla typu danych
- `Repository` izoluje warstwę persistence przy użyciu Doctrine
- `Entity` definiuje modele staging i target
- `DTO` przenosi znormalizowane dane między warstwami
- `Exception` zawiera błędy specyficzne dla aplikacji

Struktura projektu:

```text
src/
├── Command/
├── DTO/
├── Entity/
├── Exception/
├── Processor/
├── Repository/
└── Service/
```

### Model Danych

#### Staging: `import_records`

- `id`
- `raw_data` (`json`)
- `status` (`new`, `validated`, `processed`, `error`)
- `error_message`
- `batch_id`
- `created_at`

#### Target: `invoices`

- `id`
- `number`
- `customer_name`
- `total_amount`
- `created_at`

### Logika Batchy

- Każde uruchomienie `app:import` tworzy nowy `batch_id` według `MAX(batch_id) + 1`
- Starsze dane w staging pozostają bez nadpisywania
- `app:cleanup` czyści tabelę `import_records`
- Po cleanup następny import znowu zaczyna się od `batch_id = 1`
- `app:export` zawsze eksportuje tylko rekordy z najnowszego batcha
- Starsze batche pozostają w staging jako historia poprzednich importów

### Uruchomienie Projektu

```bash
docker-compose up --build
docker-compose exec php bash
composer install
php bin/console doctrine:migrations:migrate
```

Można też użyć nowej składni compose:

```bash
docker compose up --build
docker compose exec php bash
php bin/console doctrine:migrations:migrate
```

### Komendy

```bash
php bin/console app:import data.csv
php bin/console app:import data.csv --limit=10
php bin/console app:import data.csv --dry-run

php bin/console app:validate
php bin/console app:transform

php bin/console app:export --type=invoice
php bin/console app:export --type=invoice --limit=50
php bin/console app:export --type=invoice --dry-run

php bin/console app:cleanup
```

`--quiet` i `--verbose` są dostępne jako standardowe globalne flagi Symfony Console.

### Przykładowy Przepływ

```bash
php bin/console doctrine:migrations:migrate
php bin/console app:import data.csv
php bin/console app:validate
php bin/console app:transform
php bin/console app:export --type=invoice
```

Oczekiwany rezultat:

- poprawne wiersze przechodzą do `validated`, a następnie do `processed`
- niepoprawne wiersze otrzymują status `error` i komunikat błędu
- eksport tworzy rekordy w `invoices` tylko z najnowszego batcha
- ponowny eksport nie duplikuje faktur z tym samym numerem

### Przetwarzanie Danych

- import zapisuje surowy wiersz CSV w `raw_data.source`
- transform zapisuje znormalizowany payload w `raw_data.normalized`
- walidacja sprawdza wymagane pola, format daty `Y-m-d`, wartości numeryczne i kwoty ujemne
- transformacja oblicza `total_amount`
- eksport działa batchami i używa mechanizmu retry przy błędach

### Batch Processing i Retry

- rozmiar batcha kontroluje `IMPORT_BATCH_SIZE`, domyślnie `50`
- `TransformService` oraz `ExportService` używają `RETRY_ATTEMPTS`
- logowanie jest realizowane przez Symfony logger
- warstwa `Processor` pozwala w przyszłości rozszerzyć projekt o kolejne typy danych

### Testy

```bash
php bin/console doctrine:database:create --if-not-exists --env=test
php bin/console doctrine:migrations:migrate --env=test
./vendor/bin/phpunit
```

Objęte testami:

- `ValidationServiceTest`
- `TransformServiceTest`
- `ExportServiceTest`

### Demo CSV

Plik [`data.csv`](/mnt/c/Users/sukka/Documents/cv/git/Data Migration & Processing Service/data.csv) zawiera 30 wierszy z:

- poprawnymi danymi faktur
- brakującymi polami wymaganymi
- niepoprawnymi datami
- ujemnymi kwotami
- niepoprawnymi wartościami numerycznymi

### Symfony Kernel

`Kernel` to standardowy bootstrap aplikacji Symfony. Inicjalizuje kontener, ładuje bundla i konfigurację oraz uruchamia `bin/console`.
