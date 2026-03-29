<?php
// includes/db.php — Space Chat Database
$db_file = __DIR__ . '/../space_chat.sqlite';
$is_new  = !file_exists($db_file);

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA journal_mode=WAL");

    /* ─── Schema ─────────────────────────────────────────────── */
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        username      TEXT    NOT NULL,
        phone         TEXT    UNIQUE NOT NULL,
        password      TEXT    NOT NULL,
        avatar_icon   TEXT    DEFAULT 'user',
        avatar_path   TEXT    DEFAULT NULL,
        bio           TEXT    DEFAULT '',
        status        TEXT    DEFAULT 'online',
        registered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_login    DATETIME DEFAULT NULL
    )");

    // Ensure columns exist (SQLite doesn't support IF NOT EXISTS in ALTER TABLE)
    try { $db->exec("ALTER TABLE users ADD COLUMN registered_at DATETIME DEFAULT CURRENT_TIMESTAMP"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE users ADD COLUMN last_login    DATETIME DEFAULT NULL"); } catch(Exception $e) {}

    $db->exec("CREATE TABLE IF NOT EXISTS contacts (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id     INTEGER NOT NULL,
        contact_id  INTEGER NOT NULL,
        status      TEXT    DEFAULT 'pending',
        UNIQUE(user_id, contact_id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS messages (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        sender_id   INTEGER NOT NULL,
        receiver_id INTEGER,
        group_id    INTEGER DEFAULT NULL,
        message     TEXT    DEFAULT '',
        type        TEXT    DEFAULT 'text',
        file_path   TEXT    DEFAULT NULL,
        file_name   TEXT    DEFAULT NULL,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    try { $db->exec("ALTER TABLE messages ADD COLUMN group_id INTEGER DEFAULT NULL"); } catch(Exception $e) {}

    $db->exec("CREATE TABLE IF NOT EXISTS groups (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        name          TEXT    NOT NULL,
        description   TEXT    DEFAULT '',
        created_by    INTEGER NOT NULL,
        avatar_icon   TEXT    DEFAULT 'users-three',
        avatar_path   TEXT    DEFAULT NULL,
        created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS group_members (
        group_id      INTEGER NOT NULL,
        user_id       INTEGER NOT NULL,
        joined_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(group_id, user_id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS calls (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        caller_id   INTEGER NOT NULL,
        callee_id   INTEGER NOT NULL,
        type        TEXT    DEFAULT 'audio',
        status      TEXT    DEFAULT 'ringing',
        offer       TEXT    DEFAULT NULL,
        answer      TEXT    DEFAULT NULL,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS call_candidates (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        call_id     INTEGER NOT NULL,
        user_id     INTEGER NOT NULL,
        candidate   TEXT    NOT NULL
    )");

    /* ─── Seed (only on fresh DB) ───────────────────────────── */
    if ($is_new) {
        $pwd = password_hash('password123', PASSWORD_DEFAULT);

        $ins = $db->prepare("INSERT INTO users (username, phone, password, avatar_icon) VALUES (?,?,?,?)");
        $ins->execute(['Commander',      '0000000000', $pwd, 'user-astronaut']);
        $ins->execute(['Nova Orion',     '1111111111', $pwd, 'alien']);
        $ins->execute(['Lyra Bot',       '2222222222', $pwd, 'robot']);
        $ins->execute(['Zeta Team',      '3333333333', $pwd, 'astronaut']);

        // Auto-accept contacts between all seed users
        $ids = [1,2,3,4];
        $loc = $db->prepare("INSERT OR IGNORE INTO contacts (user_id, contact_id, status) VALUES (?,?,'accepted')");
        foreach ($ids as $a) {
            foreach ($ids as $b) {
                if ($a !== $b) $loc->execute([$a, $b]);
            }
        }

        // Seed initial messages
        $msg = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)");
        $msg->execute([2, 1, 'Commander, the plasma coils are fully charged.']);
        $msg->execute([1, 2, 'Excellent. Prepare for orbital insertion in T-minus 10 minutes.']);
        $msg->execute([2, 1, 'Are the plasma coils ready for launch?']);
    }
} catch(PDOException $e) {
    die(json_encode(['error' => 'DB Error: ' . $e->getMessage()]));
}
?>
