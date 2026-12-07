CREATE TABLE IF NOT EXISTS fleet_maintenance_blocks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 fleet_unit_id BIGINT UNSIGNED NOT NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 reason VARCHAR(200) NOT NULL,
 created_at DATETIME NOT NULL,
 INDEX idx_fleet_maintenance(fleet_unit_id,starts_at,ends_at),
 CONSTRAINT fk_maintenance_unit FOREIGN KEY(fleet_unit_id) REFERENCES fleet_units(id),
 CONSTRAINT chk_maintenance_period CHECK(ends_at>starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
