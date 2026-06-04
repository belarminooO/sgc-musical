CREATE DATABASE IF NOT EXISTS `smi`
  CHARACTER SET utf8
  COLLATE utf8_unicode_ci;

USE `smi`;

-- Tabela de utilizadores
CREATE TABLE `smi`.`users` (
  `idUser`   INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR( 100 ) NOT NULL UNIQUE,
  `email`    VARCHAR( 255 ) NOT NULL UNIQUE,
  `password` VARCHAR( 255 ) NOT NULL,
  `role`     ENUM( 'administrador', 'simpatizante', 'utilizador' ) NOT NULL DEFAULT 'utilizador',
  `active`   BOOLEAN NOT NULL DEFAULT 0,
  `token`    VARCHAR( 255 ) DEFAULT NULL,
  PRIMARY KEY ( `idUser` )
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Tabela de configuracao de email (gerida pelo administrador)
CREATE TABLE `smi`.`email-accounts` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `accountName` VARCHAR( 32 ) NOT NULL,
  `smtpServer`  VARCHAR( 32 ) NOT NULL,
  `port`        INT NOT NULL,
  `useSSL`      TINYINT NOT NULL,
  `timeout`     INT NOT NULL,
  `loginName`   VARCHAR( 128 ) NOT NULL,
  `password`    VARCHAR( 128 ) NOT NULL,
  `email`       VARCHAR( 128 ) NOT NULL,
  `displayName` VARCHAR( 128 ) NOT NULL,
  PRIMARY KEY ( `id` )
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Artistas
CREATE TABLE `smi`.`artists` (
  `idArtist` INT NOT NULL AUTO_INCREMENT,
  `name`     VARCHAR( 255 ) NOT NULL UNIQUE,
  PRIMARY KEY ( `idArtist` )
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Generos musicais
CREATE TABLE `smi`.`genres` (
  `idGenre` INT NOT NULL AUTO_INCREMENT,
  `name`    VARCHAR( 100 ) NOT NULL UNIQUE,
  PRIMARY KEY ( `idGenre` )
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Musicas
CREATE TABLE `smi`.`songs` (
  `idSong`      INT NOT NULL AUTO_INCREMENT,
  `idUser`      INT NOT NULL,
  `title`       VARCHAR( 255 ) NOT NULL,
  `idArtist`    INT NOT NULL,
  `idGenre`     INT NOT NULL,
  `album`       VARCHAR( 255 ),
  `year`        YEAR,
  `cover`       VARCHAR( 255 ),
  `audio`       VARCHAR( 255 ),
  `description` TEXT,
  `visibility`  ENUM( 'public', 'private' ) NOT NULL DEFAULT 'public',
  `createdAt`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY ( `idSong` ),
  FOREIGN KEY ( `idUser` )   REFERENCES `smi`.`users` (`idUser`),
  FOREIGN KEY ( `idArtist` ) REFERENCES `smi`.`artists` (`idArtist`),
  FOREIGN KEY ( `idGenre` )  REFERENCES `smi`.`genres` (`idGenre`)
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Categorias
CREATE TABLE `smi`.`categories` (
  `idCategory`   INT NOT NULL AUTO_INCREMENT,
  `nameCategory` VARCHAR( 100 ) NOT NULL UNIQUE,
  `typeCategory` ENUM( 'primary', 'secondary' ) NOT NULL,
  `idUser`       INT NOT NULL,
  PRIMARY KEY ( `idCategory` ),
  FOREIGN KEY ( `idUser` ) REFERENCES `smi`.`users` (`idUser`)
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Associacao de musicas a categorias
CREATE TABLE `smi`.`songs-categories` (
  `idSong`     INT NOT NULL,
  `idCategory` INT NOT NULL,
  PRIMARY KEY ( `idSong`, `idCategory` ),
  FOREIGN KEY ( `idSong` )     REFERENCES `smi`.`songs` (`idSong`) ON DELETE CASCADE,
  FOREIGN KEY ( `idCategory` ) REFERENCES `smi`.`categories` (`idCategory`) ON DELETE CASCADE
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Meta informacao associada a musicas
CREATE TABLE `smi`.`songs-meta` (
  `idMeta` INT NOT NULL AUTO_INCREMENT,
  `idSong` INT NOT NULL,
  `value`  VARCHAR( 255 ) NOT NULL,
  PRIMARY KEY ( `idMeta` ),
  FOREIGN KEY ( `idSong` ) REFERENCES `smi`.`songs` (`idSong`) ON DELETE CASCADE
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Subscricoes para receber notificacoes
CREATE TABLE `smi`.`users-subscriptions` (
  `idUser`     INT NOT NULL,
  `idCategory` INT NOT NULL,
  PRIMARY KEY ( `idUser`, `idCategory` ),
  FOREIGN KEY ( `idUser` )     REFERENCES `smi`.`users` (`idUser`) ON DELETE CASCADE,
  FOREIGN KEY ( `idCategory` ) REFERENCES `smi`.`categories` (`idCategory`) ON DELETE CASCADE
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Reviews de musicas por utilizadores
CREATE TABLE `smi`.`reviews` (
  `idReview` INT NOT NULL AUTO_INCREMENT,
  `idUser`   INT NOT NULL,
  `idSong`   INT NOT NULL,
  `rating`   TINYINT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `text`     TEXT,
  `created`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY ( `idReview` ),
  FOREIGN KEY ( `idUser` ) REFERENCES `smi`.`users` (`idUser`),
  FOREIGN KEY ( `idSong` ) REFERENCES `smi`.`songs` (`idSong`)
) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Conta de email para envio de notificacoes e activacao de conta
-- Este registo serve apenas de exemplo.
-- Antes de usar o envio real de emails, o administrador deve substituir
-- estes valores por uma conta SMTP valida.
INSERT INTO `smi`.`email-accounts`
  (`accountName`, `smtpServer`, `port`, `useSSL`, `timeout`, `loginName`, `password`, `email`, `displayName`)
VALUES
  ('Conta SMTP por configurar', 'smtp.exemplo.com', 465, 1, 30,
   'utilizador@example.com', 'ALTERAR_PASSWORD_SMTP', 'utilizador@example.com', 'SMI App');
