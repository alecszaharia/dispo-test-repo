# Dispo Test

## Environment

- PHP 8.2 and Composer are installed. MariaDB runs on the host `database`.
- Run `composer install` first.
- Run the tests with `composer test`, and run them before you finish.
- `php bin/console doctrine:migrations:migrate` applies the migrations to the development
  database, and `php bin/console doctrine:schema:validate` compares it with the entities.
