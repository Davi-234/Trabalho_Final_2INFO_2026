
-- =====================================================
-- DEV_SHARE - CRIAÇÃO DO BANCO DE DADOS
-- =====================================================

SET @OLD_UNIQUE_CHECKS = @@UNIQUE_CHECKS;
SET UNIQUE_CHECKS = 0;

SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

<<<<<<< HEAD
SET @OLD_SQL_MODE = @@SQL_MODE;
SET SQL_MODE = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
=======
-- -----------------------------------------------------
-- Table `dev_share`.`usuario`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `dev_share`.`usuario` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `senha_hash` VARCHAR(255) NOT NULL,
  `link_github` VARCHAR(255) NULL,
  `link_linkedin` VARCHAR(255) NULL,
  `perfil_lattes` VARCHAR(300) NULL,
  `tipo` ENUM('adm', 'comum') NOT NULL,
  `foto_perfil` VARCHAR(300) NULL DEFAULT NULL,
  `email_confirmado` TINYINT(1) NOT NULL DEFAULT 1,
  `token_confirmacao_hash` CHAR(64) NULL,
  `token_confirmacao_expira_em` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `email_unique` (`email` ASC) VISIBLE,
  UNIQUE INDEX `link_github_unique` (`link_github` ASC) VISIBLE,
  UNIQUE INDEX `link_linkedin_unique` (`link_linkedin` ASC) VISIBLE,
  UNIQUE INDEX `token_confirmacao_hash_unique` (`token_confirmacao_hash` ASC) VISIBLE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb3;
>>>>>>> origin/joao-feature

-- =====================================================
-- SCHEMA
-- =====================================================

<<<<<<< HEAD
CREATE SCHEMA IF NOT EXISTS `dev_share`
DEFAULT CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `dev_share`;
=======
-- -----------------------------------------------------
-- Table `dev_share`.`projeto`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `dev_share`.`projeto` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `visibilidade` TINYINT NOT NULL,
  `data_criacao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `descricao` VARCHAR(500) NOT NULL,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `nome` VARCHAR(200) NOT NULL,
  `status` ENUM('em_desenvolvimento', 'completo', 'pausado') NOT NULL,
  `nivel` ENUM('iniciante', 'intermediario', 'avancado') NOT NULL,
  `imagem_projeto` VARCHAR(300) NULL,
  `views` INT NOT NULL,
  `link_repositorio` VARCHAR(255) NOT NULL,
  `usuario_id` INT NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `fk_projeto_usuario_idx` (`usuario_id` ASC) VISIBLE,
  UNIQUE INDEX `uk_projeto_usuario_nome` (`usuario_id` ASC, `nome` ASC) VISIBLE,
  CONSTRAINT `fk_projeto_usuario`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `dev_share`.`usuario` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb3;
>>>>>>> origin/joao-feature

-- =====================================================
-- TABELA: USUARIO
-- =====================================================

<<<<<<< HEAD
CREATE TABLE IF NOT EXISTS `usuario` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `senha_hash` VARCHAR(255) NOT NULL,
    `link_github` VARCHAR(255) NULL,
    `link_linkedin` VARCHAR(255) NULL,
    `perfil_lattes` VARCHAR(300) NULL,
    `tipo` ENUM('adm', 'comum') NOT NULL,
    `foto_perfil` VARCHAR(300) NULL DEFAULT NULL,
=======
-- -----------------------------------------------------
-- Table `dev_share`.`avaliacao`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `dev_share`.`avaliacao` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nota` INT UNSIGNED NOT NULL CHECK (`nota` BETWEEN 1 AND 5),
  `data_criacao` TIMESTAMP NOT NULL DEFAULT  CURRENT_TIMESTAMP,
  `projeto_id` INT NOT NULL,
  `usuario_id` INT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `uk_avaliacao_usuario_projeto` (`usuario_id` ASC, `projeto_id` ASC) VISIBLE,
  INDEX `fk_avaliacao_projeto1_idx` (`projeto_id` ASC) VISIBLE,
  INDEX `fk_avaliacao_usuario_idx` (`usuario_id` ASC) VISIBLE,
  CONSTRAINT `fk_avaliacao_projeto`
    FOREIGN KEY (`projeto_id`)
    REFERENCES `dev_share`.`projeto` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_avaliacao_usuario`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `dev_share`.`usuario` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb3;
>>>>>>> origin/joao-feature

    PRIMARY KEY (`id`),
    UNIQUE KEY `email_unique` (`email`),
    UNIQUE KEY `link_github_unique` (`link_github`),
    UNIQUE KEY `link_linkedin_unique` (`link_linkedin`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: RECUPERACAO_SENHA
-- =====================================================

CREATE TABLE IF NOT EXISTS `recuperacao_senha` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `usuario_id` INT NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expira_em` DATETIME NOT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `token_hash_unique` (`token_hash`),
    KEY `fk_recuperacao_senha_usuario_idx` (`usuario_id`),

    CONSTRAINT `fk_recuperacao_senha_usuario`
        FOREIGN KEY (`usuario_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: PROJETO
-- =====================================================

CREATE TABLE IF NOT EXISTS `projeto` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `visibilidade` TINYINT NOT NULL DEFAULT 1,
    `data_criacao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `descricao` VARCHAR(500) NOT NULL,
    `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `nome` VARCHAR(200) NOT NULL,
    `status` ENUM('em_desenvolvimento', 'completo', 'pausado') NOT NULL,
    `nivel` ENUM('iniciante', 'intermediario', 'avancado') NOT NULL,
    `imagem_projeto` VARCHAR(300) NULL,
    `views` INT UNSIGNED NOT NULL DEFAULT 0,
    `link_repositorio` VARCHAR(255) NOT NULL,
    `usuario_id` INT NOT NULL,

    PRIMARY KEY (`id`),
    KEY `fk_projeto_usuario_idx` (`usuario_id`),

    CONSTRAINT `fk_projeto_usuario`
        FOREIGN KEY (`usuario_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: AVALIACAO
-- =====================================================

CREATE TABLE IF NOT EXISTS `avaliacao` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nota` INT UNSIGNED NOT NULL,
    `data_criacao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `curtiu` INT NULL,
    `projeto_id` INT NOT NULL,
    `usuario_id` INT NOT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_avaliacao_usuario_projeto` (`usuario_id`, `projeto_id`),
    KEY `fk_avaliacao_projeto_idx` (`projeto_id`),
    KEY `fk_avaliacao_usuario_idx` (`usuario_id`),

    CONSTRAINT `chk_avaliacao_nota`
        CHECK (`nota` <= 10),

    CONSTRAINT `fk_avaliacao_projeto`
        FOREIGN KEY (`projeto_id`)
        REFERENCES `projeto` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_avaliacao_usuario`
        FOREIGN KEY (`usuario_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: COMENTARIO
-- =====================================================

CREATE TABLE IF NOT EXISTS `comentario` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `descricao` VARCHAR(500) NOT NULL,
    `data` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `usuario_id` INT NOT NULL,
    `projeto_id` INT NOT NULL,
    `comentario_pai_id` INT NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    KEY `fk_comentario_usuario_idx` (`usuario_id`),
    KEY `fk_comentario_projeto_idx` (`projeto_id`),
    KEY `fk_comentario_comentario_idx` (`comentario_pai_id`),

    CONSTRAINT `fk_comentario_comentario`
        FOREIGN KEY (`comentario_pai_id`)
        REFERENCES `comentario` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_comentario_projeto`
        FOREIGN KEY (`projeto_id`)
        REFERENCES `projeto` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_comentario_usuario`
        FOREIGN KEY (`usuario_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: DENUNCIA
-- =====================================================

CREATE TABLE IF NOT EXISTS `denuncia` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `motivo` VARCHAR(100) NOT NULL,
    `data` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('pendente', 'removida', 'analisando') NOT NULL,
    `tipo` ENUM('projeto', 'usuario', 'comentario') NOT NULL,

    `denunciante_id` INT NULL,
    `comentario_denunciado_id` INT NULL,
    `projeto_denunciado_id` INT NULL,
    `usuario_denunciado_id` INT NULL,

    PRIMARY KEY (`id`),

    KEY `fk_denuncia_usuario1_idx` (`denunciante_id`),
    KEY `fk_denuncia_comentario1_idx` (`comentario_denunciado_id`),
    KEY `fk_denuncia_projeto1_idx` (`projeto_denunciado_id`),
    KEY `fk_denuncia_usuario2_idx` (`usuario_denunciado_id`),

    CONSTRAINT `fk_denuncia_usuario1`
        FOREIGN KEY (`denunciante_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_denuncia_comentario1`
        FOREIGN KEY (`comentario_denunciado_id`)
        REFERENCES `comentario` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_denuncia_projeto1`
        FOREIGN KEY (`projeto_denunciado_id`)
        REFERENCES `projeto` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_denuncia_usuario2`
        FOREIGN KEY (`usuario_denunciado_id`)
        REFERENCES `usuario` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: TAG
-- =====================================================

CREATE TABLE IF NOT EXISTS `tag` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(30) NOT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `nome_unique` (`nome`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: PROJETO_TAG
-- =====================================================

CREATE TABLE IF NOT EXISTS `projeto_tag` (
    `projeto_id` INT NOT NULL,
    `tag_id` INT NOT NULL,

    PRIMARY KEY (`projeto_id`, `tag_id`),
    KEY `fk_projeto_tag_tag_idx` (`tag_id`),

    CONSTRAINT `fk_projeto_tag_projeto`
        FOREIGN KEY (`projeto_id`)
        REFERENCES `projeto` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_projeto_tag_tag`
        FOREIGN KEY (`tag_id`)
        REFERENCES `tag` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: TECNOLOGIA
-- =====================================================

CREATE TABLE IF NOT EXISTS `tecnologia` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(50) NOT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `nome_unique` (`nome`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- TABELA: PROJETO_TECNOLOGIA
-- =====================================================

CREATE TABLE IF NOT EXISTS `projeto_tecnologia` (
    `tecnologias_id` INT NOT NULL,
    `projeto_id` INT NOT NULL,

    PRIMARY KEY (`tecnologias_id`, `projeto_id`),
    KEY `fk_tecnologias_projeto_projeto_idx` (`projeto_id`),

    CONSTRAINT `fk_tecnologias_projeto_projeto`
        FOREIGN KEY (`projeto_id`)
        REFERENCES `projeto` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_tecnologias_projeto_tecnologias`
        FOREIGN KEY (`tecnologias_id`)
        REFERENCES `tecnologia` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================
-- RESTAURAÇÃO DAS CONFIGURAÇÕES
-- =====================================================

SET SQL_MODE = @OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS = @OLD_UNIQUE_CHECKS;