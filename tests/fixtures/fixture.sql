-- Schema for the engine cross-check (see tests/Unit/EngineCrossCheckTest.php).
--
-- Loaded into a throwaway in-memory database per corpus statement. The
-- harness only PREPARES statements against it (never executes), so no seed
-- data is required and no database file is ever mutated.

CREATE TABLE t (
    id INTEGER PRIMARY KEY,
    a UNIQUE,
    b UNIQUE,
    c, d, e, f, g, h, i, j, k, l, m, n, o, p, q, r, s,
    t, u, v, w, x, y, z,
    over, like, match, current, row,
    amount, name, cond,
    UNIQUE (a, b)
);

CREATE TABLE a (id INTEGER PRIMARY KEY, b, c, x, y);
CREATE TABLE b (id INTEGER PRIMARY KEY, a, c, x, y);
CREATE TABLE c (id INTEGER PRIMARY KEY, b, y);
CREATE TABLE s (id INTEGER PRIMARY KEY, a, i, j, x, y);
CREATE TABLE u (id INTEGER PRIMARY KEY, x);
CREATE TABLE x (id INTEGER PRIMARY KEY);
CREATE TABLE t2 (id INTEGER PRIMARY KEY);
CREATE TABLE tab ("a b", c);
CREATE TABLE o (id INTEGER PRIMARY KEY);
CREATE TABLE replace (id INTEGER PRIMARY KEY);
CREATE TABLE left (id INTEGER PRIMARY KEY);
CREATE TABLE true (id INTEGER PRIMARY KEY);
CREATE TABLE false (id INTEGER PRIMARY KEY);

CREATE INDEX i ON t (a);
CREATE INDEX idx ON t (a);

CREATE VIEW v (a, b, id) AS SELECT a, b, id FROM t;

CREATE TRIGGER trg AFTER INSERT ON t BEGIN SELECT 1; END;
CREATE TRIGGER g AFTER INSERT ON t BEGIN SELECT 1; END;

ATTACH ':memory:' AS d;
CREATE TABLE d.t (a);
