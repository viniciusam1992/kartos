-- Banco usado pela suíte de testes (phpunit.xml força DB_DATABASE=kanban_test).
CREATE DATABASE IF NOT EXISTS kanban_test;
GRANT ALL PRIVILEGES ON kanban_test.* TO 'kanban'@'%';
