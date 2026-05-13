-- Tabela de utilizadores
CREATE TABLE IF NOT EXISTS `users` (
  `id`       INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email`    VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role`     ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `active`   TINYINT(1) NOT NULL DEFAULT 0,
  `token`    VARCHAR(255) DEFAULT NULL
);

-- Tabela de configuração de email (igual ao exemplo de aula)
CREATE TABLE IF NOT EXISTS `email-accounts` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `accountName` VARCHAR(32) NOT NULL,
  `smtpServer`  VARCHAR(32) NOT NULL,
  `port`        INT NOT NULL,
  `useSSL`      TINYINT NOT NULL,
  `timeout`     INT NOT NULL,
  `loginName`   VARCHAR(128) NOT NULL,
  `password`    VARCHAR(128) NOT NULL,
  `email`       VARCHAR(128) NOT NULL,
  `displayName` VARCHAR(128) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

-- Artistas
CREATE TABLE IF NOT EXISTS `artists` (
  `id`   INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL UNIQUE
);

-- Géneros musicais
CREATE TABLE IF NOT EXISTS `genres` (
  `id`   INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
);

-- Músicas
CREATE TABLE IF NOT EXISTS `songs` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `title`     VARCHAR(255) NOT NULL,
  `artist_id` INT NOT NULL,
  `genre_id`  INT NOT NULL,
  `album`     VARCHAR(255),
  `year`      YEAR,
  `cover`     VARCHAR(255),
  `audio`     VARCHAR(255),
  FOREIGN KEY (`artist_id`) REFERENCES `artists`(`id`),
  FOREIGN KEY (`genre_id`)  REFERENCES `genres`(`id`)
);

-- Reviews
CREATE TABLE IF NOT EXISTS `reviews` (
  `id`      INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `song_id` INT NOT NULL,
  `rating`  TINYINT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `text`    TEXT,
  `created` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`song_id`) REFERENCES `songs`(`id`)
);
