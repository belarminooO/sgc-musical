USE `smi`;

-- Utilizador administrador.
-- Troque PASSWORD_HASH pelo resultado de:
--   php -r "echo password_hash('a_sua_password', PASSWORD_DEFAULT);"
INSERT INTO `users` (`idUser`, `username`, `email`, `password`, `role`, `active`, `token`)
VALUES
  (1, 'admin', 'admin@example.com', 'PASSWORD_HASH', 'administrador', 1, NULL);

-- Conta SMTP usada para envio de notificacoes e ativacao de conta.
-- Preencha com a sua conta e nunca envie estes dados para o GitHub.
INSERT INTO `smi`.`email-accounts`
  (`accountName`, `smtpServer`, `useSSL`, `port`, `timeout`, `loginName`, `password`, `email`, `displayName`)
VALUES
  ('Gmail', 'smtp.gmail.com', 1, 465, 30, 'your_account@example.com', 'your_app_password', 'your_account@example.com', 'SMI App');
