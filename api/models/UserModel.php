<?php

namespace Api\Models;

class UserModel
{
    private $db;

    public function __construct($connection)
    {
        $this->db = $connection;
    }

    public function createUser($data)
    {
        $sql = "INSERT INTO user (
            first_name, last_name, image_url, email_address, password,
            contact_number, nickname, sex, birth_date, birth_place, address
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sssssssssss",
            $data['first_name'],
            $data['last_name'],
            $data['image_url'],
            $data['email_address'],
            $data['password'],
            $data['contact_number'],
            $data['nickname'],
            $data['sex'],
            $data['birth_date'],
            $data['birth_place'],
            $data['address']
        );

        return $stmt->execute();
    }

    public function getUserById($id)
    {
        $sql = "SELECT id, first_name, last_name, image_url, email_address, password,
                contact_number, nickname, sex, birth_date, birth_place, address,
                created_at, updated_at FROM user WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }

    public function getUserByEmail($email)
    {
        $sql = "SELECT id, first_name, last_name, image_url, email_address, password,
                contact_number, nickname, sex, birth_date, birth_place, address,
                created_at, updated_at FROM user WHERE email_address = ?";
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }

    public function updateUser($id, $data)
    {
        $sql = "UPDATE user SET
                first_name = ?, last_name = ?, password = ?,
                contact_number = ?, nickname = ?, sex = ?,
                birth_date = ?, birth_place = ?, address = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sssssssssi",
            $data['first_name'],
            $data['last_name'],
            $data['password'],
            $data['contact_number'],
            $data['nickname'],
            $data['sex'],
            $data['birth_date'],
            $data['birth_place'],
            $data['address'],
            $id
        );

        return $stmt->execute();
    }

    public function authenticateUser($email, $password)
    {
        $user = $this->getUserByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }

        return null;
    }

    public function emailExists($email)
    {
        $user = $this->getUserByEmail($email);
        return $user !== null;
    }
}
