<?php
/**
 * Reservation Model
 * Handles book hold/reservation queue
 */
require_once __DIR__ . '/../config/database.php';

class Reservation {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
        $this->ensureTable();
    }

    // ── Auto-create table if not exists ──
    private function ensureTable(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS reservations (
                id           INT AUTO_INCREMENT PRIMARY KEY,
                book_id      INT NOT NULL,
                member_id    INT NOT NULL,
                reserved_by  INT NOT NULL,
                queue_position INT NOT NULL DEFAULT 1,
                status       ENUM('waiting','notified','collected','cancelled','expired') DEFAULT 'waiting',
                note         TEXT DEFAULT NULL,
                notified_at  TIMESTAMP NULL DEFAULT NULL,
                expires_at   TIMESTAMP NULL DEFAULT NULL,
                created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (book_id)     REFERENCES books(id)   ON DELETE CASCADE,
                FOREIGN KEY (member_id)   REFERENCES members(id) ON DELETE CASCADE,
                FOREIGN KEY (reserved_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // ── Place a new reservation ──
    public function create(array $data): int {
        // Calculate queue position for this book
        $pos = $this->getQueueLength($data['book_id']) + 1;

        $stmt = $this->db->prepare(
            "INSERT INTO reservations
                (book_id, member_id, reserved_by, queue_position, note, status)
             VALUES (?, ?, ?, ?, ?, 'waiting')"
        );
        $stmt->execute([
            $data['book_id'],
            $data['member_id'],
            $data['reserved_by'],
            $pos,
            $data['note'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    // ── Check if a user already has an active reservation for a book ──
    public function hasDuplicate(int $bookId, int $reservedBy): bool {
        $stmt = $this->db->prepare(
            "SELECT id FROM reservations
             WHERE book_id = ? AND reserved_by = ?
               AND status IN ('waiting','notified')"
        );
        $stmt->execute([$bookId, $reservedBy]);
        return (bool)$stmt->fetch();
    }

    // ── Get all reservations for a book (queue order) ──
    public function getQueueForBook(int $bookId): array {
        $stmt = $this->db->prepare(
            "SELECT r.*,
                    m.name AS member_name, m.member_id AS member_code, m.email AS member_email,
                    u.name AS reserved_by_name,
                    b.title AS book_title
             FROM reservations r
             JOIN members m ON r.member_id  = m.id
             JOIN users   u ON r.reserved_by = u.id
             JOIN books   b ON r.book_id    = b.id
             WHERE r.book_id = ? AND r.status IN ('waiting','notified')
             ORDER BY r.queue_position ASC"
        );
        $stmt->execute([$bookId]);
        return $stmt->fetchAll();
    }

    // ── Get all reservations by a specific user ──
    public function getByUser(int $userId, string $status = ''): array {
        $sql    = "SELECT r.*,
                          b.title AS book_title, b.author, b.category,
                          b.available_copies,
                          m.name AS member_name, m.member_id AS member_code
                   FROM reservations r
                   JOIN books   b ON r.book_id   = b.id
                   JOIN members m ON r.member_id = m.id
                   WHERE r.reserved_by = ?";
        $params = [$userId];
        if ($status) {
            $sql    .= " AND r.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── Get all reservations (admin view) ──
    public function getAll(string $status = '', int $limit = 0, int $offset = 0): array {
        $sql    = "SELECT r.*,
                          b.title AS book_title, b.author,
                          m.name AS member_name, m.member_id AS member_code, m.email AS member_email,
                          u.name AS reserved_by_name
                   FROM reservations r
                   JOIN books   b ON r.book_id    = b.id
                   JOIN members m ON r.member_id  = m.id
                   JOIN users   u ON r.reserved_by = u.id";
        $params = [];
        if ($status) {
            $sql    .= " WHERE r.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY r.created_at DESC";
        if ($limit > 0) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── Count all reservations ──
    public function countAll(string $status = ''): int {
        $sql    = "SELECT COUNT(*) FROM reservations r";
        $params = [];
        if ($status) {
            $sql    .= " WHERE r.status = ?";
            $params[] = $status;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // ── Find single reservation ──
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT r.*,
                    b.title AS book_title, b.author, b.available_copies,
                    m.name AS member_name, m.member_id AS member_code, m.email AS member_email,
                    u.name AS reserved_by_name
             FROM reservations r
             JOIN books   b ON r.book_id    = b.id
             JOIN members m ON r.member_id  = m.id
             JOIN users   u ON r.reserved_by = u.id
             WHERE r.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ── Get the next waiting reservation for a book ──
    public function getNextInQueue(int $bookId): ?array {
        $stmt = $this->db->prepare(
            "SELECT r.*,
                    m.name AS member_name, m.email AS member_email, m.member_id AS member_code,
                    u.name AS reserved_by_name,
                    b.title AS book_title
             FROM reservations r
             JOIN members m ON r.member_id  = m.id
             JOIN users   u ON r.reserved_by = u.id
             JOIN books   b ON r.book_id    = b.id
             WHERE r.book_id = ? AND r.status = 'waiting'
             ORDER BY r.queue_position ASC
             LIMIT 1"
        );
        $stmt->execute([$bookId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ── Notify the next person in queue (called when a book is returned) ──
    public function notifyNext(int $bookId): ?array {
        $next = $this->getNextInQueue($bookId);
        if (!$next) return null;

        // Set expires_at to 3 days from now
        $expiresAt = date('Y-m-d H:i:s', strtotime('+3 days'));

        $this->db->prepare(
            "UPDATE reservations
             SET status = 'notified', notified_at = NOW(), expires_at = ?
             WHERE id = ?"
        )->execute([$expiresAt, $next['id']]);

        return $next;
    }

    // ── Mark reservation as collected ──
    public function markCollected(int $id): bool {
        $res = $this->findById($id);
        if (!$res) return false;

        $this->db->prepare(
            "UPDATE reservations SET status = 'collected' WHERE id = ?"
        )->execute([$id]);

        // Re-number remaining queue positions for this book
        $this->reorderQueue($res['book_id']);
        return true;
    }

    // ── Cancel a reservation ──
    public function cancel(int $id): bool {
        $res = $this->findById($id);
        if (!$res) return false;

        $this->db->prepare(
            "UPDATE reservations SET status = 'cancelled' WHERE id = ?"
        )->execute([$id]);

        $this->reorderQueue($res['book_id']);
        return true;
    }

    // ── Expire notifications that passed their deadline ──
    public function expireOldNotifications(): void {
        // Get reservations that expired
        $expired = $this->db->query(
            "SELECT id, book_id FROM reservations
             WHERE status = 'notified' AND expires_at < NOW()"
        )->fetchAll();

        foreach ($expired as $r) {
            $this->db->prepare(
                "UPDATE reservations SET status = 'expired' WHERE id = ?"
            )->execute([$r['id']]);
            $this->reorderQueue($r['book_id']);
        }
    }

    // ── Re-number queue positions after a cancellation/collection ──
    private function reorderQueue(int $bookId): void {
        $waiting = $this->db->prepare(
            "SELECT id FROM reservations
             WHERE book_id = ? AND status IN ('waiting','notified')
             ORDER BY queue_position ASC, created_at ASC"
        );
        $waiting->execute([$bookId]);
        $rows = $waiting->fetchAll();

        $pos = 1;
        foreach ($rows as $row) {
            $this->db->prepare(
                "UPDATE reservations SET queue_position = ? WHERE id = ?"
            )->execute([$pos, $row['id']]);
            $pos++;
        }
    }

    // ── How many active reservations are in queue for a book ──
    public function getQueueLength(int $bookId): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE book_id = ? AND status IN ('waiting','notified')"
        );
        $stmt->execute([$bookId]);
        return (int)$stmt->fetchColumn();
    }

    // ── Stat counts ──
    public function getWaitingCount(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM reservations WHERE status = 'waiting'"
        )->fetchColumn();
    }

    public function getNotifiedCount(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM reservations WHERE status = 'notified'"
        )->fetchColumn();
    }

    public function getTotalCount(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM reservations"
        )->fetchColumn();
    }
}
