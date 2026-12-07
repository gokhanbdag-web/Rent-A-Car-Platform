CREATE TABLE IF NOT EXISTS vehicle_pricing_rules (
 vehicle_model_id BIGINT UNSIGNED PRIMARY KEY,
 rules JSON NOT NULL,
 updated_at DATETIME NOT NULL,
 CONSTRAINT fk_vehicle_pricing_model FOREIGN KEY(vehicle_model_id) REFERENCES vehicle_models(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS vehicle_reservation_quotes (
 reservation_id BIGINT UNSIGNED NOT NULL,
 revision SMALLINT UNSIGNED NOT NULL,
 quote JSON NOT NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY(reservation_id,revision),
 CONSTRAINT fk_reservation_quote FOREIGN KEY(reservation_id) REFERENCES vehicle_reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
