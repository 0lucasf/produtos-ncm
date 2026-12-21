# Produtos NCM

Sistema web em Laravel para cadastro de produtos com código NCM validado
na tabela oficial da Receita Federal / Portal Único Siscomex.

## Funcionalidades

- Tela de login (usuário único criado no seeder, sem CRUD de usuário)
- Painel com a lista de produtos cadastrados e busca por nome ou NCM
- CRUD completo de produto: criar, listar, editar e excluir
- Cadastro com nome + NCM, aceitando o código com ou sem pontuação
  (ex.: `0901.21.00` ou `09012100`)
- Validação do NCM contra a tabela oficial: código que não existe na base
  da Receita é recusado
- Sugestão (autocomplete) no formulário: digitar parte do código ou da
  descrição lista os NCMs correspondentes para selecionar

## A base de NCMs

Os códigos vêm da base oficial do Portal Único Siscomex
(https://portalunico.siscomex.gov.br/classif/api/publico/nomenclatura/download/json).
O arquivo `database/seeders/ncms.json` já traz os **10.516 códigos de
8 dígitos** filtrados dessa base, e o seeder importa todos para a tabela
`ncms` na instalação. Para atualizar a base, baixe o JSON oficial de novo,
filtre os códigos com 8 dígitos para esse arquivo e rode
`php artisan migrate:fresh --seed`.

## Tecnologias

- PHP 8.3 / Laravel 13
- SQLite
- Blade + CSS puro (sem framework de front-end)

## Como rodar

Pré-requisitos: PHP 8.3+ (com `pdo_sqlite`) e Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

Acesse http://127.0.0.1:8000 e entre com:

- **E-mail:** admin@admin.com
- **Senha:** admin123

O seeder também cadastra três produtos de exemplo.

## Estrutura principal

- `app/Http/Controllers/AuthController.php` — login e logout
- `app/Http/Controllers/ProdutoController.php` — CRUD de produtos e a
  busca de sugestão de NCM (`GET /ncm/buscar?q=...`)
- `app/Models/Produto.php` e `app/Models/Ncm.php`
- `database/migrations/` — tabelas `produtos` e `ncms`
- `database/seeders/DatabaseSeeder.php` — usuário de acesso, importação
  dos NCMs e produtos de exemplo
- `resources/views/` — telas de login, painel e formulário
