# Produtos NCM

[![CI](https://github.com/0lucasf/produtos-ncm/actions/workflows/ci.yml/badge.svg)](https://github.com/0lucasf/produtos-ncm/actions/workflows/ci.yml)

Sistema web em Laravel para cadastro de produtos com código NCM validado
na tabela oficial da Receita Federal / Portal Único Siscomex.

![Painel de produtos com NCM formatado e descrição oficial](docs/painel.png)

*Painel real da aplicação (produtos de exemplo do seeder).*

## Funcionalidades

- Tela de login (usuário único criado no seeder, sem CRUD de usuário;
  tentativas de login limitadas a 10 por minuto)
- Painel com a lista de produtos cadastrados e busca por nome ou NCM
  (20 por página)
- CRUD completo de produto: criar, listar, editar e excluir
- Cadastro com nome + NCM, aceitando o código com ou sem pontuação
  (ex.: `0901.21.00` ou `09012100`); no banco fica só os 8 dígitos
- Validação do NCM contra a tabela oficial: código que não existe na base
  da Receita é recusado
- Sugestão (autocomplete) no formulário: digitar parte do código ou da
  descrição lista os NCMs correspondentes para selecionar
  (`GET /ncm/buscar?q=...`, autenticado, até 15 sugestões)

## Validação do NCM

O campo aceita exatamente dois formatos — qualquer outra coisa é recusada
com mensagem de validação, sem erro 500:

| Entrada | Resultado |
|---|---|
| `09012100` | Aceito, guardado como `09012100` |
| `0901.21.00` | Aceito, guardado como `09012100` |
| `99999999` (não existe na tabela) | Recusado: "NCM não encontrado na tabela da Receita Federal" |
| `0901` (curto demais) | Recusado: formato inválido |
| `0901210A`, `ABC09012100XYZ` (letras) | Recusado: formato inválido |
| `0901-21-00`, `0901 21 00`, `0901.2100` | Recusado: formato inválido |
| campo vazio ou entrada malformada (ex.: array) | Recusado na validação, sem erro 500 |

O nome do produto é obrigatório, texto, até 255 caracteres. A tabela
`produtos` tem chave estrangeira para `ncms.codigo`, então nem direto no
banco dá para gravar produto com NCM inexistente.

## A base de NCMs: origem e versão

- **Fonte oficial:** Portal Único Siscomex —
  https://portalunico.siscomex.gov.br/classif/api/publico/nomenclatura/download/json
- **Versão incluída neste repositório:** base **vigente em 26/12/2026**,
  **Resolução Gecex nº 948/2026** (metadados `Data_Ultima_Atualizacao_NCM`
  e `Ato` do próprio JSON oficial), conferida por download direto e
  comparação código a código em 26/12/2026.
- O JSON oficial traz 15.157 nomenclaturas (capítulos, posições e
  subposições de 2 a 8 dígitos). O arquivo `database/seeders/ncms.json`
  guarda só os **10.516 códigos completos de 8 dígitos**, que são os que
  um produto pode usar, e o seeder importa todos para a tabela `ncms` na
  instalação.

## Atualizar a base de NCMs (sem apagar nada)

> **Nunca use `migrate:fresh` para atualizar a base**: ele apaga todas as
> tabelas, incluindo produtos e usuários. O comando abaixo atualiza só a
> tabela `ncms`, preservando produtos, usuários e relacionamentos.

1. Faça backup do banco (ver seção seguinte).
2. Baixe o JSON oficial novo e rode o comando apontando para ele — ele
   aceita o arquivo oficial bruto, sem precisar filtrar antes:

```bash
curl -L "https://portalunico.siscomex.gov.br/classif/api/publico/nomenclatura/download/json" \
  -o ncm-oficial.json

# primeiro veja o que mudaria, sem gravar nada:
php artisan ncm:atualizar --arquivo=ncm-oficial.json --dry-run

# depois aplique:
php artisan ncm:atualizar --arquivo=ncm-oficial.json
```

Sem `--arquivo`, o comando usa `database/seeders/ncms.json` (formato
filtrado `[{"codigo": "01012100", "descricao": "..."}]`, também aceito).

O que o comando faz, numa transação só:

- mostra a origem/vigência lida dos metadados do JSON oficial;
- valida o arquivo inteiro antes de gravar: código fora do padrão de
  8 dígitos, descrição vazia ou código duplicado abortam tudo, sem
  alterar nada;
- insere códigos novos e atualiza descrições alteradas no lugar;
- código que saiu da tabela oficial só é removido se **nenhum produto o
  usa**; se algum produto usa, ele é mantido e listado como aviso — edite
  esses produtos para um NCM vigente e rode o comando de novo;
- produtos e usuários nunca são tocados, e rodar duas vezes seguidas não
  muda nada na segunda (idempotente).

Saída real conferindo a base atual contra o JSON oficial de 26/12/2026:

```text
Origem: Vigente em 26/12/2026 (Resolução Gecex nº 948/2026)
[dry-run] Códigos no arquivo: 10516
[dry-run] Novos inseridos: 0
[dry-run] Descrições atualizadas: 0
[dry-run] Removidos (saíram da tabela e nenhum produto usa): 0
[dry-run] Total na tabela ncms: 10516
[dry-run] Produtos e usuários não foram tocados.
```

## Backup e recuperação

O banco é um arquivo SQLite único. Backup é copiar o arquivo com o
servidor parado (ou fora do horário de uso):

```bash
cp database/database.sqlite "backup-$(date +%F).sqlite"
```

Para recuperar, pare o servidor, copie o backup de volta por cima de
`database/database.sqlite` e suba o servidor de novo. Guarde os backups
fora da pasta do projeto e nunca commite o banco nem o `.env`.

## Tecnologias

- PHP 8.3 / Laravel 13
- SQLite
- Blade + CSS puro (sem framework de front-end)

## Como rodar

Pré-requisitos: PHP 8.3+ (com `pdo_sqlite`, `mbstring` e `xml`) e Composer.

```bash
git clone https://github.com/0lucasf/produtos-ncm.git
cd produtos-ncm
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Acesse http://127.0.0.1:8000 e entre com o usuário de demonstração:

- **E-mail:** admin@admin.com
- **Senha:** admin123

> Essa senha é pública e serve só para testar localmente. Antes de
> qualquer uso real, troque a senha do usuário (ou crie outro e apague o
> de demonstração) e rode com `APP_DEBUG=false`.

O seeder importa os 10.516 NCMs e cadastra três produtos de exemplo.
`migrate --seed` numa base já instalada não apaga produtos existentes;
para atualizar só os NCMs depois, use `ncm:atualizar` (acima).

## Testes

```bash
php artisan test
```

25 testes (Feature) cobrem: visitante redirecionado ao login, login
certo/errado, cadastro com NCM pontuado e sem pontuação, recusa de NCM
inexistente, curto, com letras e em formatos malformados, entrada
malformada sem erro 500 (cadastro, edição e busca), edição e exclusão,
sugestão por código e por descrição, busca no painel (sem acento e
sem curinga: `cafe` encontra `Café`, `%` não lista tudo) e o comando
`ncm:atualizar` (preservação de produtos/usuários/relacionamentos, JSON
oficial bruto, `--dry-run`, arquivo inválido sem alterar nada, arquivo
inexistente e idempotência).

## Estrutura principal

- `app/Http/Controllers/AuthController.php` — login e logout
- `app/Http/Controllers/ProdutoController.php` — CRUD de produtos e a
  busca de sugestão de NCM (`GET /ncm/buscar?q=...`)
- `app/Console/Commands/AtualizarNcms.php` — comando `ncm:atualizar`
- `app/Models/Produto.php` e `app/Models/Ncm.php`
- `database/migrations/` — tabelas `produtos` e `ncms`
- `database/seeders/DatabaseSeeder.php` — usuário de acesso, importação
  dos NCMs e produtos de exemplo
- `database/seeders/ncms.json` — os 10.516 códigos de 8 dígitos filtrados
  da base oficial vigente em 26/12/2026
- `resources/views/` — telas de login, painel e formulário

## Licença

[MIT](LICENSE) © Lucas França
