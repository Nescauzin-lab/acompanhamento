-- Schema do sistema "controle" (MySQL/MariaDB)
-- Cria banco e tabelas necessárias para login e controle de acesso.

CREATE DATABASE IF NOT EXISTS controle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE controle;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'admin',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario padrao de desenvolvimento (admin@controle.com.br).
INSERT INTO users (name, email, password_hash, role)
VALUES (
    'Administrador',
    'admin@controle.com.br',
    '$2y$10$bzNrhMxtkYSUway.7mS1oemflyF0m9qEvZ7P5gifyb1k60aNpfy3G',
    'admin'
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = VALUES(role);
