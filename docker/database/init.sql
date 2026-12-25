-- The tests use their own database; see dbname_suffix in config/packages/doctrine.yaml.
CREATE DATABASE app_test;
GRANT ALL PRIVILEGES ON app_test.* TO 'app'@'%';
