<?php
require_once __DIR__ . '/../config/database.php';

class Book {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function getAll(string $search = '', string $category = '', int $limit = 0, int $offset = 0): array {
        $sql = "SELECT * FROM books WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
            $like = "%$search%";
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY created_at DESC";

        if ($limit > 0) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAll(string $search = '', string $category = ''): int {
        $sql = "SELECT COUNT(*) FROM books WHERE 1=1";
        $params = [];
        if (!empty($search)) {
            $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
            $like = "%$search%";
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM books WHERE id = ?");
        $stmt->execute([$id]);
        $book = $stmt->fetch();
        return $book ?: null;
    }

    public function findByIsbn(string $isbn, int $excludeId = 0): ?array {
        $stmt = $this->db->prepare("SELECT * FROM books WHERE isbn = ? AND id != ?");
        $stmt->execute([$isbn, $excludeId]);
        $book = $stmt->fetch();
        return $book ?: null;
    }

    public function create(array $data): int|false {
        $stmt = $this->db->prepare(
            "INSERT INTO books (isbn, title, author, category, publisher, published_year, total_copies, available_copies, description, softcopy_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['isbn'] ?? null,
            $data['title'],
            $data['author'],
            $data['category'],
            $data['publisher'] ?? null,
            $data['published_year'] ?? null,
            $data['total_copies'],
            $data['total_copies'], // available = total on creation
            $data['description'] ?? null,
            $data['softcopy_path'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE books SET isbn=?, title=?, author=?, category=?, publisher=?, published_year=?,
             total_copies=?, description=?, softcopy_path=? WHERE id=?"
        );
        return $stmt->execute([
            $data['isbn'] ?? null,
            $data['title'],
            $data['author'],
            $data['category'],
            $data['publisher'] ?? null,
            $data['published_year'] ?? null,
            $data['total_copies'],
            $data['description'] ?? null,
            $data['softcopy_path'] ?? null,
            $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM books WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function decrementAvailable(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0"
        );
        return $stmt->execute([$id]) && $stmt->rowCount() > 0;
    }

    public function incrementAvailable(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE books SET available_copies = available_copies + 1 WHERE id = ? AND available_copies < total_copies"
        );
        return $stmt->execute([$id]);
    }

    public function getCategories(): array {
        $stmt = $this->db->query("SELECT DISTINCT category FROM books ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getTotalCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM books")->fetchColumn();
    }

    public function getAvailableCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM books WHERE available_copies > 0")->fetchColumn();
    }
}
