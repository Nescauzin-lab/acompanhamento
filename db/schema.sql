-- Schema do sistema "controle" (MySQL/MariaDB)
-- Cria banco e tabelas necessarias para login e controle de acesso.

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

-- Tabela de professores (cadastro por usuario)
CREATE TABLE IF NOT EXISTS professores (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(190) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_professores_usuario (usuario_id),
    CONSTRAINT fk_professores_usuario FOREIGN KEY (usuario_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Disciplinas (suporte ao vinculo de atividades)
CREATE TABLE IF NOT EXISTS disciplinas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(30) NOT NULL,
    nome VARCHAR(120) NOT NULL,
    situacao VARCHAR(20) NOT NULL DEFAULT 'ATIVA',
    arquivada_em DATETIME NULL,
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_disciplinas_usuario_codigo (usuario_id, codigo),
    KEY idx_disciplinas_usuario (usuario_id),
    CONSTRAINT fk_disciplinas_usuario FOREIGN KEY (usuario_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Atividades/Tarefas (entidade dependente de usuario e disciplina)
CREATE TABLE IF NOT EXISTS atividades (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    disciplina_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NOT NULL,
    prazo_em DATETIME NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'PENDENTE',
    concluida_em DATETIME NULL,
    concluida_por_usuario_id INT UNSIGNED NULL,
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_atividades_usuario (usuario_id),
    KEY idx_atividades_disciplina (disciplina_id),
    KEY idx_atividades_status_prazo (status, prazo_em),
    CONSTRAINT fk_atividades_usuario FOREIGN KEY (usuario_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_atividades_disciplina FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_atividades_concluida_por FOREIGN KEY (concluida_por_usuario_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entidade associativa Disciplina_Professor (N:N)
CREATE TABLE IF NOT EXISTS disciplina_professores (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    disciplina_id INT UNSIGNED NOT NULL,
    professor_id INT UNSIGNED NOT NULL,
    vinculado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_disciplina_professor (disciplina_id, professor_id),
    KEY idx_disciplina_professores_disciplina (disciplina_id, vinculado_em),
    KEY idx_disciplina_professores_professor (professor_id),
    CONSTRAINT fk_disciplina_professores_disciplina FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_disciplina_professores_professor FOREIGN KEY (professor_id) REFERENCES professores(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
