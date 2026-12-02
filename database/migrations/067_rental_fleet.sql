CREATE TABLE IF NOT EXISTS vehicle_models (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 vendor_id BIGINT UNSIGNED NULL,
 make VARCHAR(100) NOT NULL,
 model VARCHAR(100) NOT NULL,
 model_year SMALLINT UNSIGNED NOT NULL,
 segment VARCHAR(80) NOT NULL,
 transmission VARCHAR(30) NOT NULL,
 fuel_type VARCHAR(30) NOT NULL,
 seats TINYINT UNSIGNED NOT NULL,
 daily_rate DECIMAL(12,2) NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'TRY',
 status VARCHAR(24) NOT NULL DEFAULT 'draft',
 CONSTRAINT fk_vehicle_model_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fleet_units (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 vehicle_model_id BIGINT UNSIGNED NOT NULL,
 registration_plate VARCHAR(32) NOT NULL UNIQUE,
 odometer_km INT UNSIGNED NOT NULL DEFAULT 0,
 status VARCHAR(24) NOT NULL DEFAULT 'active',
 CONSTRAINT fk_fleet_model FOREIGN KEY (vehicle_model_id) REFERENCES vehicle_models(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rental_allocations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 fleet_unit_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
 pickup_at DATETIME NOT NULL,
 return_at DATETIME NOT NULL,
 status VARCHAR(24) NOT NULL DEFAULT 'held',
 INDEX idx_rental_overlap (fleet_unit_id, status, pickup_at, return_at),
 CONSTRAINT fk_rental_unit FOREIGN KEY (fleet_unit_id) REFERENCES fleet_units(id),
 CONSTRAINT fk_rental_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
 CONSTRAINT chk_rental_period CHECK (return_at > pickup_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
