PRAGMA journal_mode=WAL;
CREATE TABLE IF NOT EXISTS events (
 event_id TEXT PRIMARY KEY, visitor TEXT NOT NULL, session_id TEXT NOT NULL,
 page_id TEXT NOT NULL, occurred INTEGER NOT NULL, received INTEGER NOT NULL,
 kind TEXT NOT NULL, path TEXT NOT NULL, seconds INTEGER,
 product TEXT NOT NULL DEFAULT '', variation TEXT NOT NULL DEFAULT '',
 quantity INTEGER, source TEXT NOT NULL DEFAULT '', device TEXT NOT NULL DEFAULT '', browser TEXT NOT NULL DEFAULT '', test INTEGER NOT NULL DEFAULT 0,
 is_developer INTEGER NOT NULL DEFAULT 0 CHECK(is_developer IN (0,1))
);
CREATE INDEX IF NOT EXISTS trace_event_time ON events(occurred);
CREATE INDEX IF NOT EXISTS trace_session_time ON events(session_id, occurred);
CREATE UNIQUE INDEX IF NOT EXISTS trace_page_unique ON events(page_id) WHERE kind='page_view';
CREATE INDEX IF NOT EXISTS trace_received_time ON events(received);

CREATE TRIGGER IF NOT EXISTS trace_developer_inherit
AFTER INSERT ON events
WHEN NEW.is_developer=0 AND EXISTS (
    SELECT 1 FROM events WHERE session_id=NEW.session_id AND is_developer=1
)
BEGIN
    UPDATE events SET is_developer=1 WHERE event_id=NEW.event_id;
END;

CREATE TABLE IF NOT EXISTS page_master (
 page_code TEXT PRIMARY KEY, url_pattern TEXT NOT NULL UNIQUE,
 name_ja TEXT NOT NULL, name_vi TEXT NOT NULL, sort_order INTEGER NOT NULL
);
