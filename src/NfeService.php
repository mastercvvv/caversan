<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class NfeService
{
    /**
     * Ponto de integração com NFePHP.
     *
     * Aqui você conecta com classes da biblioteca `nfephp-org/sped-nfe`
     * para montar XML, assinar, validar e transmitir.
     */
    public function issueInvoice(array $invoice, array $customer): array
    {
        if (empty($invoice['items'])) {
            throw new RuntimeException('Não é possível emitir NF-e sem itens.');
        }

        $payload = [
            'ide' => [
                'natOp' => 'VENDA DE MERCADORIA',
                'mod' => 55,
                'serie' => 1,
                'nNF' => $invoice['id'],
            ],
            'emit' => [
                'xNome' => 'EMPRESA EMITENTE LTDA',
                'CNPJ' => '00000000000191',
            ],
            'dest' => [
                'xNome' => $customer['name'],
                'doc' => $customer['document'],
                'xLgr' => $customer['address'] ?? 'ENDERECO NAO INFORMADO',
            ],
            'det' => $invoice['items'],
            'total' => [
                'vNF' => $invoice['total'],
            ],
        ];

        // Simulação de protocolo retornado após autorização.
        return [
            'status' => 'authorized',
            'protocol' => 'PROTOCOLO-' . str_pad((string) $invoice['id'], 10, '0', STR_PAD_LEFT),
            'payload' => $payload,
        ];
    }
}
