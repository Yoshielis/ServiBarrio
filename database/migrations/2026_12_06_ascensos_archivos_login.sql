-- Documentos adjuntos a las solicitudes de ascenso.
CREATE TABLE IF NOT EXISTS `ascensos_archivos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ascenso_id` INT NOT NULL,
  `nombre_original` VARCHAR(160) NOT NULL,
  `ruta` VARCHAR(255) NOT NULL,
  `mime` VARCHAR(100) NOT NULL,
  `tamano` INT NOT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ascenso_id` (`ascenso_id`),
  CONSTRAINT `ascensos_archivos_ibfk_1` FOREIGN KEY (`ascenso_id`) REFERENCES `ascensos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentos de inicio de sesión para bloquear tras varios fallos.
CREATE TABLE IF NOT EXISTS `intentos_login` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `exito` TINYINT NOT NULL DEFAULT 0,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_creado` (`email`, `creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
