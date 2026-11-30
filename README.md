# Racha Aí

Split group expenses without the awkward math.

Racha Aí is a web application for groups of people who share costs, such as friends on a trip, roommates, or a team dinner. One person creates a group, any member records an expense, and the system works out how much each person owes.

**Status:** under development as the final project of the Web Development II course at CEFET-MG.

## Objective

Shared expenses usually end up in a messy spreadsheet or a chat full of "who paid for what?". Racha Aí replaces that with one place where:

* Every group keeps its own history of expenses.
* Each expense records who paid, who takes part in the split, and how much each participant owes.
* Balances are calculated from the recorded data, so nobody has to do the math by hand.

## Tech stack

* PHP 8.5
* MySQL
* HTML, CSS and JavaScript
* Composer with PSR 4 autoloading
* PHPUnit for automated tests

## Documentation

- [Architecture conventions](docs/architecture.md)
- [Business Rules](docs/business-rules.md)

## Local development

### Prerequisites

* PHP 8.5
* Composer
* Docker Compose

Install the PHP dependencies from the project root:

```sh
composer install
```

### Database

Start MySQL with the project configuration:

```sh
docker compose up -d
```

On the first start, Docker Compose creates the `mydatabase` database and runs
`database/schema.sql` to create its tables. This initialization runs only when
MySQL creates a new data directory; restarting the container does not reapply
the schema.

The connection settings are in `config/database.php`. `DB_HOST` is configurable
through an environment variable and defaults to `127.0.0.1`, which works when
PHP runs on the host. If PHP runs in a container on the same Compose network,
set `DB_HOST=mysql`, the MySQL service name.

The database name, username, and password are defined in
`config/database.php` and must match the values in `compose.yml`.

### Development server

From the project root, start the PHP built-in server:

```sh
php -S localhost:8000 -t .
```

Open <http://localhost:8000> in your browser.

### Tests

Run the PHPUnit test suite with the Composer script:

```sh
composer test
```

The script runs PHPUnit as configured in `phpunit.xml`, using
`vendor/autoload.php` and the `tests/Unit` test suite.
