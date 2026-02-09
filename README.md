# ERP Básico (Clientes + NF-e)

Aplicação PHP simples para iniciar um ERP básico com:

- Cadastro de clientes (CRUD)
- Emissão de NF-e em fluxo inicial (rascunho e preparação de payload)
- Estrutura de serviço para integração com `nfephp-org/sped-nfe`

## Requisitos

- PHP 8.1+
- Composer

## Instalação

```bash
composer install
cp .env.example .env
php scripts/migrate.php
php -S localhost:8080 -t public
```

## Endpoints

### Healthcheck

- `GET /health`

### Clientes

- `GET /customers`
- `GET /customers/{id}`
- `POST /customers`
- `PUT /customers/{id}`
- `DELETE /customers/{id}`

Exemplo de payload para `POST /customers`:

```json
{
  "name": "Cliente Exemplo LTDA",
  "document": "12345678000195",
  "email": "financeiro@cliente.com",
  "phone": "11999999999",
  "address": "Rua Exemplo, 100 - São Paulo/SP"
}
```

### NF-e

- `POST /invoices` cria uma nota em rascunho para um cliente
- `GET /invoices`
- `GET /invoices/{id}`
- `POST /invoices/{id}/issue` prepara a emissão (estrutura para integrar com NFePHP)

Exemplo de payload para `POST /invoices`:

```json
{
  "customer_id": 1,
  "items": [
    {"description":"Produto A","quantity":2,"unit_price":10.5},
    {"description":"Produto B","quantity":1,"unit_price":25.0}
  ]
}
```

## Fluxo fiscal (resumo)

O endpoint `POST /invoices/{id}/issue` valida dados e prepara um payload estruturado para emissão com NFePHP.
No método `NfeService::issueInvoice` está o ponto de extensão para:

1. montar XML da NF-e;
2. assinar com certificado A1;
3. enviar para SEFAZ;
4. consultar recibo/protocolo;
5. persistir XML autorizado e protocolo.

## Observação

Este projeto é um starter didático: ele implementa o núcleo de cadastro/faturamento e deixa os detalhes fiscais avançados em camada de serviço para evolução segura.
