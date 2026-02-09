<?php

declare(strict_types=1);

namespace App;

use PDO;

final class InvoiceRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM invoices ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoices WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            return null;
        }

        $invoice['items'] = $this->items($id);

        return $invoice;
    }

    public function create(array $data): array
    {
        $total = array_reduce($data['items'], fn(float $carry, array $item) => $carry + ($item['quantity'] * $item['unit_price']), 0.0);

        $stmt = $this->db->prepare(
            'INSERT INTO invoices (customer_id, status, total, created_at, updated_at)
             VALUES (:customer_id, :status, :total, datetime("now"), datetime("now"))'
        );

        $stmt->execute([
            'customer_id' => $data['customer_id'],
            'status' => 'draft',
            'total' => $total,
        ]);

        $invoiceId = (int) $this->db->lastInsertId();

        $itemStmt = $this->db->prepare(
            'INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total)
             VALUES (:invoice_id, :description, :quantity, :unit_price, :total)'
        );

        foreach ($data['items'] as $item) {
            $itemTotal = $item['quantity'] * $item['unit_price'];
            $itemStmt->execute([
                'invoice_id' => $invoiceId,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total' => $itemTotal,
            ]);
        }

        return $this->find($invoiceId);
    }

    public function markIssued(int $id, string $protocol): void
    {
        $stmt = $this->db->prepare(
            'UPDATE invoices SET status = :status, protocol = :protocol, updated_at = datetime("now") WHERE id = :id'
        );

        $stmt->execute([
            'id' => $id,
            'status' => 'issued',
            'protocol' => $protocol,
        ]);
    }

    private function items(int $invoiceId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoice_items WHERE invoice_id = :invoice_id');
        $stmt->execute(['invoice_id' => $invoiceId]);

        return $stmt->fetchAll();
    }
}
