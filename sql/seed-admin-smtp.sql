USE `smi`;

-- Utilizador administrador de demonstracao.
INSERT INTO `users` (`idUser`, `username`, `email`, `password`, `role`, `active`, `token`)
VALUES
  (1, 'admin_demo', 'admin@example.com', 'PASSWORD_HASH', 'administrador', 1, NULL);

-- Conta SMTP usada para envio de notificacoes e ativacao de conta.
INSERT INTO `smi`.`email-accounts`
  (`accountName`, `smtpServer`, `useSSL`, `port`, `timeout`, `loginName`, `password`, `email`, `displayName`)
VALUES
  ('Gmail', 'smtp.gmail.com', 1, 465, 30, 'your_account@example.com', 'your_app_password', 'your_account@example.com', 'SMI App');
