CREATE TABLE IF NOT EXISTS rental_delivery_policies (
 owner_id BIGINT UNSIGNED PRIMARY KEY,
 address VARCHAR(500) NOT NULL,
 latitude DECIMAL(10,7) NOT NULL,
 longitude DECIMAL(10,7) NOT NULL,
 radius_km DECIMAL(8,2) NULL,
 weekly_hours JSON NOT NULL,
 holidays JSON NOT NULL,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS rental_delivery_addresses (
 reservation_id BIGINT UNSIGNED PRIMARY KEY,
 address VARCHAR(500) NOT NULL,
 latitude DECIMAL(10,7) NOT NULL,
 longitude DECIMAL(10,7) NOT NULL,
 distance_km DECIMAL(10,4) NOT NULL,
 origin_address VARCHAR(500) NOT NULL,
 radius_km DECIMAL(8,2) NULL,
 CONSTRAINT fk_delivery_reservation FOREIGN KEY(reservation_id) REFERENCES vehicle_reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
