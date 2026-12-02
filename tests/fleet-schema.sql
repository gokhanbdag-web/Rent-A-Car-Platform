INSERT INTO vehicle_models(make,model,model_year,segment,transmission,fuel_type,seats,daily_rate) VALUES ('Test','Compact',2026,'economy','automatic','petrol',5,1000);
INSERT INTO fleet_units(vehicle_model_id,registration_plate) VALUES (LAST_INSERT_ID(),'TEST-001');
INSERT INTO fleet_units(vehicle_model_id,registration_plate) SELECT id,'TEST-002' FROM vehicle_models WHERE make='Test';
CREATE TEMPORARY TABLE fleet_assertion (ok INT NOT NULL CHECK (ok=1));
INSERT INTO fleet_assertion SELECT COUNT(*)=2 FROM fleet_units;
INSERT INTO fleet_assertion SELECT COUNT(*)=1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rental_allocations';
