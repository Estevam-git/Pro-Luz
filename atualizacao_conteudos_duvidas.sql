-- Atualização: conteúdos de aula + dúvidas.
-- Use este arquivo se você JÁ importou o proluz.sql antes (ele NÃO apaga usuários nem cursos).
USE proluz;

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
