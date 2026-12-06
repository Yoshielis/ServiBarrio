-- Categorías + subcategorías, orden, slug, descripción.
ALTER TABLE `categorias`
  ADD COLUMN `slug` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `descripcion` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `parent_id` INT DEFAULT NULL,
  ADD COLUMN `orden` INT NOT NULL DEFAULT 0;
ALTER TABLE `categorias` ADD UNIQUE KEY `slug` (`slug`);
ALTER TABLE `categorias` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `categorias` ADD KEY `orden` (`orden`);
ALTER TABLE `categorias` ADD CONSTRAINT `categorias_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL;

ALTER TABLE `profesionales` MODIFY `categoria_id` INT DEFAULT NULL;
ALTER TABLE `profesionales` DROP FOREIGN KEY `profesionales_ibfk_2`;
ALTER TABLE `profesionales` ADD CONSTRAINT `profesionales_ibfk_2` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL;

ALTER TABLE `ordenes_pago` DROP KEY `solicitud_id`;
ALTER TABLE `ordenes_pago` ADD UNIQUE KEY `solicitud_id` (`solicitud_id`);
