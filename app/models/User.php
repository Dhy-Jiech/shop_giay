<?php
// app/models/User.php

class User extends Model
{
    protected $table = 'users';

    public function findByUsername($username)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail($email)
    {
        if (empty($email)) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Debug
        error_log("User::findById($id) - Found: " . ($user ? 'YES' : 'NO'));
        
        return $user;
    }

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (username, password, full_name, email, phone, role_id, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $data['username'],
            $data['password'],
            $data['full_name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            4, // role_id = 4 (Customer)
            1  // is_active = true
        ]);
        
        if ($result) {
            $id = $this->db->lastInsertId();
            error_log("User::create - Created user with ID: " . $id);
            return $id;
        }
        
        error_log("User::create - Failed to create user");
        return false;
    }

    public function updateProfile($id, $data)
    {
        $email = isset($data['email']) && trim($data['email']) !== '' ? trim($data['email']) : null;
        $phone = isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null;

        try {
            // Check if address column exists in users table
            $colCheck = $this->db->query("SHOW COLUMNS FROM {$this->table} LIKE 'address'");
            $hasAddress = $colCheck && $colCheck->rowCount() > 0;

            if ($hasAddress && array_key_exists('address', $data)) {
                $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                return $stmt->execute([
                    $data['full_name'],
                    $email,
                    $phone,
                    $data['address'],
                    $id
                ]);
            }

            $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
            return $stmt->execute([
                $data['full_name'],
                $email,
                $phone,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("User::updateProfile error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePassword($id, $hashedPassword)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}