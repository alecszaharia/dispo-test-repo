# Dispo Test

A small Symfony 7.4 application for testing the environment manager: a JSON API for
tasks with a MariaDB database.

| Request | Result |
|---|---|
| `GET /tasks` | All tasks, ordered by ID |
| `GET /tasks?done=true` or `?done=false` | Only done or only open tasks. Any other value gives 400 |
| `GET /tasks/{id}` | A single task, 404 if it does not exist |
| `POST /tasks` with `{"title": "...", "authorName": "..."}` | Creates a task |
| `POST /tasks/{id}/complete` | Marks a task as done |

`title` is required, up to 255 characters. `authorName` is required, must not be blank
and may have up to 128 characters. Both are returned for each task.

## Environment

The environment manager starts the containers in `compose.agent.yaml`. It builds the
container `agent`, in which Claude Code works, from `.devcontainer/Dockerfile`: PHP 8.2 with
the extensions `curl`, `intl`, `mbstring`, `mysql`, `xml` and `zip`, and Composer.

In the agent container:

```bash
composer install
composer test
```

`composer test` first applies the migrations to the test database. For the development
database, run `php bin/console doctrine:migrations:migrate`.

## Authors

- Alex Zaharia
