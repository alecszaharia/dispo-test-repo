# Dispo Test

A small Symfony 7.4 application for testing the environment manager: a JSON API for
tasks with a MariaDB database.

| Request | Result |
|---|---|
| `GET /tasks` | All tasks |
| `POST /tasks` with `{"title": "..."}` | Creates a task |
| `POST /tasks/{id}/complete` | Marks a task as done |

## Environment

The environment manager starts the containers in `compose.agent.yaml`. Its agent image
needs PHP 8.2 or later with the extensions `curl`, `intl`, `mbstring`, `mysql`, `xml`
and `zip`, and Composer.

In the agent container:

```bash
composer install
composer test
```

`composer test` first applies the migrations to the test database. For the development
database, run `php bin/console doctrine:migrations:migrate`.

## Tests

Run the test suite, which first migrates the test database, with:

```bash
composer test
```
