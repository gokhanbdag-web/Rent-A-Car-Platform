-- Preserve all existing availability blocks; remove external synchronization metadata only.
DROP TABLE IF EXISTS calendar_sync_logs;
DROP TABLE IF EXISTS calendar_feed_events;
DROP TABLE IF EXISTS property_calendar_feeds;
DROP TABLE IF EXISTS calendar_sync_credentials;
