CREATE TABLE IF NOT EXISTS rental_coupons (
 vehicle_model_id BIGINT UNSIGNED NOT NULL,
 code VARCHAR(40) NOT NULL,
 discount_bp SMALLINT UNSIGNED NOT NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 enabled TINYINT(1) NOT NULL DEFAULT 1,
 PRIMARY KEY(vehicle_model_id,code),
 CONSTRAINT fk_coupon_model FOREIGN KEY(vehicle_model_id) REFERENCES vehicle_models(id),
 CONSTRAINT chk_coupon_discount CHECK(discount_bp BETWEEN 1 AND 10000),
 CONSTRAINT chk_coupon_dates CHECK(ends_at>starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS rental_price_offers (
 token CHAR(32) PRIMARY KEY,
 customer_id BIGINT UNSIGNED NOT NULL,
 vehicle_model_id BIGINT UNSIGNED NOT NULL,
 payload JSON NOT NULL,
 expires_at DATETIME NOT NULL,
 accepted_reservation_id BIGINT UNSIGNED NULL UNIQUE,
 created_at DATETIME NOT NULL,
 INDEX idx_offer_customer(customer_id,expires_at),
 CONSTRAINT fk_offer_customer FOREIGN KEY(customer_id) REFERENCES users(id),
 CONSTRAINT fk_offer_model FOREIGN KEY(vehicle_model_id) REFERENCES vehicle_models(id),
 CONSTRAINT fk_offer_reservation FOREIGN KEY(accepted_reservation_id) REFERENCES vehicle_reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS rental_mileage_assessments (
 reservation_id BIGINT UNSIGNED PRIMARY KEY,
 pickup_odometer INT UNSIGNED NOT NULL,
 return_odometer INT UNSIGNED NOT NULL,
 assessment JSON NOT NULL,
 created_at DATETIME NOT NULL,
 CONSTRAINT fk_mileage_reservation FOREIGN KEY(reservation_id) REFERENCES vehicle_reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
