CREATE TABLE IF NOT EXISTS `users` (
	`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	`username` VARCHAR(50) NOT NULL,
	`email` VARCHAR(100) NOT NULL,
	`password` VARCHAR(255) NOT NULL,
	`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	UNIQUE KEY `uq_users_username` (`username`),
	UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `pitches` (
	`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	`name` VARCHAR(100) NOT NULL,
	`location` VARCHAR(255) NOT NULL,
	`price_per_hour` DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `bookings` (
	`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	`user_id` INT UNSIGNED NOT NULL,
	`pitch_id` INT UNSIGNED NOT NULL,
	`booking_date` DATE NOT NULL,
	`start_hour` TINYINT UNSIGNED NOT NULL,
	CONSTRAINT `chk_bookings_start_hour` CHECK (`start_hour` BETWEEN 0 AND 23),
	CONSTRAINT `fk_bookings_user`
		FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
		ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT `fk_bookings_pitch`
		FOREIGN KEY (`pitch_id`) REFERENCES `pitches` (`id`)
		ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO `pitches` (`name`, `location`, `price_per_hour`) VALUES
('Yeşil Vadi Halı Saha', 'Kadıköy, İstanbul', 850.00),
('Merkez Arena', 'Çankaya, Ankara', 700.00),
('Sahil Spor Tesisleri', 'Karşıyaka, İzmir', 780.00);
