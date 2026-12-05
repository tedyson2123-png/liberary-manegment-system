<?php
require_once __DIR__ . '/../config/database.php';

class Member {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function getAll(string $search = '', string $status = '', int $limit = 0, int $offset = 0): array {
        $sql = "SELECT * FROM members WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (name LIKE ? OR email LIKE ? OR member_id LIKE ? OR phone LIKE ?)";
            $like = "%$search%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($status)) {
            $sql .= " AND status = ?";
            $params[] = $status;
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

    public function countAll(string $search = '', string $status = ''): int {
        $sql = "SELECT COUNT(*) FROM members WHERE 1=1";
        $params = [];
        if (!empty($search)) {
            $sql .= " AND (name LIKE ? OR email LIKE ? OR member_id LIKE ? OR phone LIKE ?)";
            $like = "%$search%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($status)) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->execute([$id]);
        $member = $stmt->fetch();
        return $member ?: null;
    }

    public function create(array $data): int|false {
        $memberId = $this->generateMemberId();
        $stmt = $this->db->prepare(
            "INSERT INTO members (member_id, name, email, phone, address, gender, date_of_birth,
             membership_type, membership_start, membership_end, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $memberId,
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['gender'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['membership_type'] ?? 'student',
            $data['membership_start'],
            $data['membership_end'],
            $data['status'] ?? 'active',
        ]);
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE members SET name=?, email=?, phone=?, address=?, gender=?, date_of_birth=?,
             membership_type=?, membership_start=?, membership_end=?, status=? WHERE id=?"
        );
        return $stmt->execute([
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['gender'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['membership_type'] ?? 'student',
            $data['membership_start'],
            $data['membership_end'],
            $data['status'] ?? 'active',
            $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM members WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getTotalCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM members")->fetchColumn();
    }

    public function getActiveCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
    }

    private function generateMemberId(): string {
        $stmt = $this->db->query("SELECT MAX(CAST(SUBSTRING(member_id, 4) AS UNSIGNED)) as max_id FROM members");
        $row = $stmt->fetch();
        $nextId = ($row['max_id'] ?? 0) + 1;
        return 'MEM' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
    }

    public function getActiveMembers(): array {
        $stmt = $this->db->query("SELECT id, member_id, name, email FROM members WHERE status = 'active' ORDER BY name");
        return $stmt->fetchAll();
    }
}
