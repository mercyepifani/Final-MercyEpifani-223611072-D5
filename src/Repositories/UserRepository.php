<?php
namespace Src\Repositories;

use PDO;
use Src\Config\Database;

class UserRepository {
    private PDO $db;

   public function __construct(array $cfg) {
    $db = new Database($cfg);
    $this->db = $db->connect();
}

    public function paginate($page, $per, $search = null, $sort_by = 'id', $sort_order = 'DESC') {
        $off = ($page - 1) * $per;

        // Validasi kolom sort agar aman
        $allowed_sort = ['id', 'name', 'email', 'role', 'created_at'];
        if (!in_array($sort_by, $allowed_sort)) {
            $sort_by = 'id';
        }

        // Validasi arah sort
        $sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

        // Tambahkan kondisi pencarian jika ada
        $where = '';
        $params = [];

        if (!empty($search)) {
            $where = "WHERE name LIKE :search OR email LIKE :search OR role LIKE :search";
            $params[':search'] = "%$search%";
        }

        // Hitung total data
        $count_sql = "SELECT COUNT(*) FROM users $where";
        $stmt_count = $this->db->prepare($count_sql);
        foreach ($params as $k => $v) $stmt_count->bindValue($k, $v);
        $stmt_count->execute();
        $total = (int)$stmt_count->fetchColumn();

        // Query data utama dengan sort, search, limit, offset
        $sql = "SELECT id, name, email, role, created_at, updated_at 
                FROM users $where 
                ORDER BY $sort_by $sort_order 
                LIMIT :per OFFSET :off";
        $stmt = $this->db->prepare($sql);

        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':per', $per, PDO::PARAM_INT);
        $stmt->bindValue(':off', $off, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'total' => $total,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'per_page' => $per,
            'last_page' => ceil($total / $per)
        ];
    }

    public function find($id) {
        $stmt = $this->db->prepare("SELECT id, name, email, role, created_at, updated_at 
                                    FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function insert($name, $email, $hash, $role) {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role]);
            $id = $this->db->lastInsertId();
            $this->db->commit();
            return $this->find($id);
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update($id, $name, $email, $role) {
        $s=$this->db->prepare('UPDATE users SET name=?,email=?,role=? WHERE id=?'); 
        $s->execute([$name,$email,$role,$id]); 
        return $this->find($id);
    }

    public function delete($id){ 
        $s=$this->db->prepare('DELETE FROM users WHERE id=?'); 
        return $s->execute([$id]); 
    }
}