<?php
/**
 * Setting Model
 * Manages site-wide settings stored in the `settings` table.
 * Settings are key-value pairs (e.g. site_name = "LibraryMS").
 */
require_once __DIR__ . '/../config/database.php';

class Setting {
    private PDO $db;

    // Default values used if a setting has never been saved
    private static array $defaults = [
        'site_name'        => 'LibraryMS',
        'site_subtitle'    => 'Online Library System',
        'site_email'       => 'library@libraryms.edu',
        'site_phone'       => '+251 000 000 000',
        'site_address'     => 'Main Campus',
        'fine_per_day'     => '10',
        'max_borrow_days'  => '30',
        'pickup_days'      => '3',
        'footer_text'      => 'LibraryMS — Online Library System. All rights reserved.',
    ];

    public function __construct() {
        $this->db = getDB();
        $this->ensureTable();
    }

    // ── Auto-create settings table ──
    private function ensureTable(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS settings (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                key_name   VARCHAR(100) NOT NULL UNIQUE,
                value      TEXT DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // ── Get a single setting value ──
    public function get(string $key): string {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if ($row) return (string)$row['value'];
        return self::$defaults[$key] ?? '';
    }

    // ── Get all settings as key => value array ──
    public function getAll(): array {
        $stmt = $this->db->query("SELECT key_name, value FROM settings");
        $rows = $stmt->fetchAll();
        $result = self::$defaults; // start with defaults
        foreach ($rows as $row) {
            $result[$row['key_name']] = $row['value'];
        }
        return $result;
    }

    // ── Save / update a single setting ──
    public function set(string $key, string $value): void {
        $stmt = $this->db->prepare(
            "INSERT INTO settings (key_name, value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)"
        );
        $stmt->execute([$key, $value]);
    }

    // ── Save multiple settings at once ──
    public function saveMany(array $data): void {
        foreach ($data as $key => $value) {
            $this->set($key, (string)$value);
        }
    }

    // ── Static helper: get a setting without instantiating ──
    public static function fetch(string $key): string {
        static $instance = null;
        if ($instance === null) $instance = new self();
        return $instance->get($key);
    }
}
