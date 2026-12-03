CREATE TEMPORARY TABLE calendar_assertion (ok INT NOT NULL CHECK(ok=1));
INSERT INTO calendar_assertion SELECT COUNT(*)=0 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('calendar_sync_logs','calendar_feed_events','property_calendar_feeds','calendar_sync_credentials');
INSERT INTO calendar_assertion SELECT (SELECT COUNT(*) FROM availability)=(SELECT COUNT(*) FROM calendar_test_snapshot);
INSERT INTO calendar_assertion SELECT COUNT(*)=0 FROM calendar_test_snapshot s LEFT JOIN availability a ON a.id=s.id WHERE a.id IS NULL OR NOT (a.property_id <=> s.property_id AND a.date_from <=> s.date_from AND a.date_to <=> s.date_to AND a.status <=> s.status AND a.nightly_price <=> s.nightly_price);
DROP TABLE calendar_test_snapshot;
