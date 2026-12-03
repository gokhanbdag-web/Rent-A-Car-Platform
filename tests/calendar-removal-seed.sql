INSERT INTO properties(title,slug,created_at) VALUES ('Calendar test','calendar-test',NOW());
SET @p=LAST_INSERT_ID();
INSERT INTO availability(property_id,date_from,date_to,status,nightly_price) VALUES (@p,'2030-01-01','2030-01-03','blocked',NULL),(@p,'2030-02-01','2030-02-03','available',125);
INSERT INTO property_calendar_feeds(property_id,label,direction,created_at) VALUES (@p,'Legacy','import',NOW());
SET @f=LAST_INSERT_ID();
INSERT INTO calendar_feed_events(feed_id,property_id,external_uid,availability_id,date_from,date_to,last_seen_at,created_at) SELECT @f,@p,'legacy',id,date_from,date_to,NOW(),NOW() FROM availability WHERE property_id=@p AND status='blocked';
CREATE TABLE calendar_test_snapshot AS SELECT * FROM availability;
