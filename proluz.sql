-- ProLuz — banco de dados
-- Importe este arquivo no phpMyAdmin (aba "Importar") ou rode: mysql -u root < proluz.sql

CREATE DATABASE IF NOT EXISTS proluz
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE proluz;

DROP TABLE IF EXISTS duvidas;
DROP TABLE IF EXISTS conteudos;
DROP TABLE IF EXISTS matriculas;
DROP TABLE IF EXISTS cursos;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(120) NOT NULL,
  email       VARCHAR(160) NOT NULL UNIQUE,
  senha_hash  VARCHAR(255) NOT NULL,
  perfil      ENUM('aluno','professor','admin') NOT NULL DEFAULT 'aluno',
  ativo       TINYINT(1) NOT NULL DEFAULT 1,
  criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE cursos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo        VARCHAR(160) NOT NULL,
  nivel         ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Beginner',
  professor_id  INT UNSIGNED NULL,
  CONSTRAINT fk_curso_prof FOREIGN KEY (professor_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE matriculas (
  aluno_id   INT UNSIGNED NOT NULL,
  curso_id   INT UNSIGNED NOT NULL,
  criado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (aluno_id, curso_id),
  CONSTRAINT fk_mat_aluno FOREIGN KEY (aluno_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_mat_curso FOREIGN KEY (curso_id) REFERENCES cursos(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- Conteúdos e dúvidas

CREATE TABLE IF NOT EXISTS conteudos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  curso_id      INT UNSIGNED NOT NULL,
  titulo        VARCHAR(160) NOT NULL,
  texto         TEXT NULL,
  arquivo_nome  VARCHAR(200) NULL,          -- nome original (para exibir)
  arquivo_path  VARCHAR(60)  NULL,          -- nome salvo na pasta uploads/
  arquivo_tipo  ENUM('pdf','imagem') NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cont_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS duvidas (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  curso_id        INT UNSIGNED NOT NULL,
  aluno_id        INT UNSIGNED NOT NULL,
  conteudo_id     INT UNSIGNED NULL,
  pergunta        TEXT NOT NULL,
  resposta        TEXT NULL,
  respondida_por  INT UNSIGNED NULL,
  criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  respondida_em   TIMESTAMP NULL,
  CONSTRAINT fk_duv_curso FOREIGN KEY (curso_id)       REFERENCES cursos(id)     ON DELETE CASCADE,
  CONSTRAINT fk_duv_aluno FOREIGN KEY (aluno_id)       REFERENCES usuarios(id)   ON DELETE CASCADE,
  CONSTRAINT fk_duv_cont  FOREIGN KEY (conteudo_id)    REFERENCES conteudos(id)  ON DELETE SET NULL,
  CONSTRAINT fk_duv_prof  FOREIGN KEY (respondida_por) REFERENCES usuarios(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- Usuários de teste (senha de todos: Proluz@123) — TROQUE antes de publicar na internet!
INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES
('Administrador ProLuz', 'admin@proluz.com',     '$2y$10$N5dyfzoJ6K/28ozLFVqT0.oPOXvY7RGpi.stHtz5d3FKn9P1NfIQO', 'admin'),
('Professor Teste',      'professor@proluz.com', '$2y$10$N5dyfzoJ6K/28ozLFVqT0.oPOXvY7RGpi.stHtz5d3FKn9P1NfIQO', 'professor'),
('Aluno Teste',          'aluno@proluz.com',     '$2y$10$N5dyfzoJ6K/28ozLFVqT0.oPOXvY7RGpi.stHtz5d3FKn9P1NfIQO', 'aluno');

INSERT INTO cursos (titulo, nivel, professor_id) VALUES
('Desenvolvimento Web', 'Beginner',     2),
('Python para IA',      'Intermediate', 2),
('DevOps & Cloud',      'Advanced',     NULL);

INSERT INTO matriculas (aluno_id, curso_id) VALUES (3, 1);
