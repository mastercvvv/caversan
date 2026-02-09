<?php

declare(strict_types=1);

use App\CustomerRepository;
use App\Database;
use App\InvoiceRepository;
use App\JsonResponse;
use App\NfeService;

require __DIR__ . '/../src/bootstrap.php';

$db = Database::connection();
$customerRepo = new CustomerRepository($db);
$invoiceRepo = new InvoiceRepository($db);
$nfeService = new NfeService();

$method = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?') ?: '/';
$body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];

if ($method === 'GET' && $uri === '/health') {
    JsonResponse::send(['status' => 'ok']);
    exit;
}

if ($uri === '/customers' && $method === 'GET') {
    JsonResponse::send(['data' => $customerRepo->all()]);
    exit;
}

if ($uri === '/customers' && $method === 'POST') {
    foreach (['name', 'document'] as $required) {
        if (empty($body[$required])) {
            JsonResponse::send(['error' => "Campo obrigatório: {$required}"], 422);
            exit;
        }
    }

    JsonResponse::send(['data' => $customerRepo->create($body)], 201);
    exit;
}

if (preg_match('#^/customers/(\d+)$#', $uri, $matches)) {
    $id = (int) $matches[1];

    if ($method === 'GET') {
        $customer = $customerRepo->find($id);
        if (!$customer) {
            JsonResponse::send(['error' => 'Cliente não encontrado'], 404);
            exit;
        }

        JsonResponse::send(['data' => $customer]);
        exit;
    }

    if ($method === 'PUT') {
        foreach (['name', 'document'] as $required) {
            if (empty($body[$required])) {
                JsonResponse::send(['error' => "Campo obrigatório: {$required}"], 422);
                exit;
            }
        }

        JsonResponse::send(['data' => $customerRepo->update($id, $body)]);
        exit;
    }

    if ($method === 'DELETE') {
        $customerRepo->delete($id);
        JsonResponse::send(['message' => 'Cliente removido']);
        exit;
    }
}

if ($uri === '/invoices' && $method === 'GET') {
    JsonResponse::send(['data' => $invoiceRepo->all()]);
    exit;
}

if ($uri === '/invoices' && $method === 'POST') {
    if (empty($body['customer_id']) || empty($body['items']) || !is_array($body['items'])) {
        JsonResponse::send(['error' => 'Informe customer_id e items'], 422);
        exit;
    }

    $customer = $customerRepo->find((int) $body['customer_id']);
    if (!$customer) {
        JsonResponse::send(['error' => 'Cliente não encontrado'], 404);
        exit;
    }

    JsonResponse::send(['data' => $invoiceRepo->create($body)], 201);
    exit;
}

if (preg_match('#^/invoices/(\d+)$#', $uri, $matches) && $method === 'GET') {
    $invoice = $invoiceRepo->find((int) $matches[1]);

    if (!$invoice) {
        JsonResponse::send(['error' => 'Nota não encontrada'], 404);
        exit;
    }

    JsonResponse::send(['data' => $invoice]);
    exit;
}

if (preg_match('#^/invoices/(\d+)/issue$#', $uri, $matches) && $method === 'POST') {
    $invoiceId = (int) $matches[1];
    $invoice = $invoiceRepo->find($invoiceId);

    if (!$invoice) {
        JsonResponse::send(['error' => 'Nota não encontrada'], 404);
        exit;
    }

    $customer = $customerRepo->find((int) $invoice['customer_id']);
    if (!$customer) {
        JsonResponse::send(['error' => 'Cliente da nota não encontrado'], 404);
        exit;
    }

    try {
        $result = $nfeService->issueInvoice($invoice, $customer);
        $invoiceRepo->markIssued($invoiceId, $result['protocol']);
        JsonResponse::send(['data' => $result]);
    } catch (Throwable $exception) {
        JsonResponse::send(['error' => $exception->getMessage()], 422);
    }

    exit;
}

JsonResponse::send(['error' => 'Rota não encontrada'], 404);
