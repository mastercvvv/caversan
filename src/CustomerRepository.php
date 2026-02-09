<?php

declare(strict_types=1);

namespace App;

use PDO;

final class CustomerRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM customers ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM customers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch();

        return $customer ?: null;
    }

    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO customers (name, document, email, phone, address, created_at, updated_at)
             VALUES (:name, :document, :email, :phone, :address, datetime("now"), datetime("now"))'
        );

        $stmt->execute([
            'name' => $data['name'],
            'document' => $data['document'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        return $this->find((int) $this->db->lastInsertId());
    }

    public function update(int $id, array $data): ?array
    {
        $stmt = $this->db->prepare(
            'UPDATE customers
             SET name = :name,
                 document = :document,
                 email = :email,
                 phone = :phone,
                 address = :address,
                 updated_at = datetime("now")
             WHERE id = :id'
        );

        $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'document' => $data['document'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM customers WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
