<?php
require_once __DIR__ . '/../config/database.php';

class Transaction {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ── Get all transactions (optionally filtered by status) ──
    public function getAll(string $status = '', int $limit = 0, int $offset = 0): array {
        $sql    = "SELECT t.*,
                          b.title  AS book_title,  b.author,
                          m.name   AS member_name, m.member_id AS member_code,
                          u.name   AS issued_by_name
                   FROM transactions t
                   JOIN books   b ON t.book_id   = b.id
                   JOIN members m ON t.member_id = m.id
                   JOIN users   u ON t.issued_by = u.id";
        $params = [];
        if ($status) {
            $sql    .= " WHERE t.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY t.created_at DESC";
        if ($limit > 0) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── Count all transactions ──
    public function countAll(string $status = ''): int {
        $sql    = "SELECT COUNT(*) FROM transactions t";
        $params = [];
        if ($status) {
            $sql    .= " WHERE t.status = ?";
            $params[] = $status;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // ── Find single transaction by ID ──
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title AS book_title, b.available_copies,
                    m.name AS member_name, m.member_id AS member_code
             FROM transactions t
             JOIN books   b ON t.book_id   = b.id
             JOIN members m ON t.member_id = m.id
             WHERE t.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ── Issue a book ──
    public function issue(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO transactions
                (book_id, member_id, issued_by, issue_date, due_date, status, notes)
             VALUES (?, ?, ?, ?, ?, 'issued', ?)"
        );
        $stmt->execute([
            $data['book_id'],
            $data['member_id'],
            $data['issued_by'],
            $data['issue_date'],
            $data['due_date'],
            $data['notes'] ?? null,
        ]);
        // Decrement available copies
        $this->db->prepare(
            "UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0"
        )->execute([$data['book_id']]);
        return (int)$this->db->lastInsertId();
    }

    // ── Return a book ──
    public function returnBook(int $txId, string $returnDate): array {
        $tx = $this->findById($txId);
        if (!$tx) return ['success' => false, 'message' => 'Transaction not found.'];
        if ($tx['status'] === 'returned') return ['success' => false, 'message' => 'Book already returned.'];

        // Calculate fine (ETB 1 per overdue day)
        $due     = new DateTime($tx['due_date']);
        $ret     = new DateTime($returnDate);
        $fine    = 0.00;
        if ($ret > $due) {
            $fine = (float)$due->diff($ret)->days * 1.00;
        }

        $this->db->prepare(
            "UPDATE transactions
             SET status = 'returned', return_date = ?, fine_amount = ?
             WHERE id = ?"
        )->execute([$returnDate, $fine, $txId]);

        // Increment available copies
        $this->db->prepare(
            "UPDATE books SET available_copies = available_copies + 1 WHERE id = ?"
        )->execute([$tx['book_id']]);

        return ['success' => true, 'fine' => $fine];
    }

    // ── Update overdue status ──
    public function updateOverdueStatus(): void {
        $this->db->exec(
            "UPDATE transactions
             SET status = 'overdue'
             WHERE status = 'issued' AND due_date < CURDATE()"
        );
    }

    // ── Stat counts ──
    public function getIssuedCount(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM transactions WHERE status IN ('issued','overdue')"
        )->fetchColumn();
    }

    public function getOverdueCount(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM transactions WHERE status = 'overdue'"
        )->fetchColumn();
    }

    public function getTotalFines(): float {
        return (float)$this->db->query(
            "SELECT COALESCE(SUM(fine_amount),0) FROM transactions WHERE fine_paid = 0 AND fine_amount > 0"
        )->fetchColumn();
    }

    // ── Recent transactions ──
    public function getRecentTransactions(int $limit = 8): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title AS book_title, m.name AS member_name
             FROM transactions t
             JOIN books   b ON t.book_id   = b.id
             JOIN members m ON t.member_id = m.id
             ORDER BY t.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    // ── Overdue transactions list ──
    public function getOverdueTransactions(): array {
        return $this->db->query(
            "SELECT t.*, b.title AS book_title,
                    m.name AS member_name, m.member_id AS member_code
             FROM transactions t
             JOIN books   b ON t.book_id   = b.id
             JOIN members m ON t.member_id = m.id
             WHERE t.status = 'overdue'
             ORDER BY t.due_date ASC"
        )->fetchAll();
    }

    // ── Monthly stats for charts ──
    public function getMonthlyStats(): array {
        return $this->db->query(
            "SELECT DATE_FORMAT(issue_date,'%Y-%m') AS month,
                    COUNT(*) AS issued,
                    SUM(CASE WHEN status='returned' THEN 1 ELSE 0 END) AS returned
             FROM transactions
             WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY month
             ORDER BY month ASC"
        )->fetchAll();
    }
}
