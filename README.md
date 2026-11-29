# DocControle

Sistema web para criação, gerenciamento e edição colaborativa de relatórios avaliativos, com foco nos relatórios exigidos pela Comissão Própria de Avaliação (CPA) do MEC.

## Motivação

A elaboração de relatórios institucionais costuma envolver diversos colaboradores e setores, cada um responsável por partes diferentes do documento. Quando esse processo é feito em arquivos separados, sem uma estrutura centralizada, surgem problemas recorrentes: falta de padronização entre as seções, conflitos de versão quando duas pessoas editam a mesma parte, perda de conteúdo e longas etapas de revisão manual para consolidar tudo num único documento final.

No caso específico dos relatórios da CPA/MEC, esse problema é ainda mais crítico: o instrumento de avaliação institucional precisa seguir rigorosamente uma estrutura pré-definida, e qualquer desalinhamento pode comprometer o processo avaliativo. O DocControle nasce para resolver esse problema, oferecendo uma plataforma única onde a estrutura do relatório é definida previamente e as contribuições de cada colaborador são organizadas, rastreadas e consolidadas automaticamente.

## Objetivo geral

Desenvolver um sistema web que apoie comissões na criação, gestão e edição colaborativa de relatórios de avaliação institucional (CPA/MEC), garantindo a padronização estrutural do documento e o controle de concorrência entre os usuários.

## Objetivos específicos

- Autenticação e controle de permissões via API, para gerenciar o acesso dos usuários às diferentes seções do relatório.
- Importação e interpretação de uma estrutura de avaliação em CSV, gerando as seções do documento conforme as diretrizes da CPA.
- Controle de concorrência e acompanhamento de edições em tempo real, com indicadores visuais (ex.: cores) e registro de atividades (logs) para organizar o trabalho colaborativo.
- Geração de relatório consolidado, exportado em PDF na formatação estrutural exigida pelo MEC.
- Validação da solução por meio de testes de software, verificando a mitigação de conflitos de versão e a padronização do documento final.

## Módulos da disciplina aplicados

Os cinco módulos de Desenvolvimento de Aplicações Backend com Framework estão implementados na API (`/backend`) e cobertos por testes de feature (Pest).

| Módulo | Onde está no código | Testes que comprovam |
|---|---|---|
| **Autenticação com Sanctum** | `app/Http/Controllers/Api/AuthController.php`, rotas protegidas por `auth:sanctum` em `routes/api.php`, expiração de tokens (`SANCTUM_EXPIRATION`) e limpeza diária em `routes/console.php` | `tests/Feature/Auth/AuthenticationTest.php` |
| **Migrations e relacionamentos** | `database/migrations` (instrumentos, seções em árvore, relatórios, respostas, bloqueios, evidências), `app/Models`, `app/Enums`, factories com states | `tests/Feature/Database/IntegrityTest.php`, `tests/Feature/Models/RelationshipsTest.php` |
| **Forms / validação** | `app/Http/Requests` (`LoginRequest`, `RegisterRequest`, `StoreReportRequest`, `StoreEvidenceRequest`) | `tests/Feature/Reports/CreateReportTest.php`, `tests/Feature/Evidence/UploadEvidenceTest.php` (respostas 422) |
| **Policies e feature tests** | `app/Policies/ReportPolicy.php`, `app/Policies/EvidencePolicy.php`, autorização delegada pelos Form Requests (403 antes de 422) | `tests/Feature/Reports/*`, `tests/Feature/Evidence/*` (respostas 401/403) |
| **Upload de arquivos** | `app/Http/Controllers/Api/EvidenceController.php`: arquivos no disco privado, metadados no banco, download autorizado | `tests/Feature/Evidence/UploadEvidenceTest.php` (com `Storage::fake`) |

## Papéis e permissões

| Ação | Admin | Colaborador | Revisor |
|---|:-:|:-:|:-:|
| Listar e visualizar relatórios | ✅ | ✅ | ✅ |
| Criar relatório | ✅ | ❌ | ❌ |
| Anexar evidência (relatório não finalizado) | ✅ | ✅ | ❌ |
| Baixar evidência | ✅ | ✅ | ✅ |

Todo usuário cadastrado pela rota pública `/register` recebe o papel de colaborador. Numa implantação real, o cadastro seria feito por convite do administrador (melhoria futura).

## Como rodar o backend

### Pré-requisitos

- PHP 8.5 com as extensões `pdo_sqlite`, `mbstring` e `fileinfo`
- Composer 2

### Instalação

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

A API fica disponível em `http://localhost:8000/api`.

### Limite de upload do PHP

A API aceita evidências de até **50 MB**, mas a configuração padrão do PHP barra uploads acima de 2 MB **antes** de a requisição chegar ao Laravel (a resposta é `422 The file failed to upload.`). Ajuste o `php.ini` usado pela linha de comando (`php --ini` mostra o caminho):

```ini
upload_max_filesize = 50M
post_max_size = 55M
```

Reinicie o `php artisan serve` depois da alteração.

### Produção

O `.env.example` vem com `APP_DEBUG=true`, adequado apenas para desenvolvimento. Em produção, use `APP_ENV=production` e `APP_DEBUG=false`. Com o debug ligado, as respostas de erro expõem stack traces e caminhos de arquivos do servidor.

## Testes

```bash
cd backend
php artisan test
```

A suíte atual tem **62 testes** (185 asserções), cobrindo autenticação, integridade do banco, relacionamentos, autorização por papel, validação e upload/download de arquivos.

## Endpoints da API

Todas as rotas usam o prefixo `/api`. As rotas protegidas exigem o cabeçalho `Authorization: Bearer <token>` e `Accept: application/json`.

| Método | Rota | Acesso | Respostas |
|---|---|---|---|
| `POST` | `/register` | público | 201, 422 |
| `POST` | `/login` | público | 200, 422 |
| `GET` | `/me` | autenticado | 200, 401 |
| `POST` | `/logout` | autenticado | 200, 401 |
| `GET` | `/reports` | autenticado | 200 (paginado, 15 por página), 401 |
| `POST` | `/reports` | admin | 201, 401, 403, 422 |
| `GET` | `/reports/{report}` | autenticado | 200, 401, 404 |
| `POST` | `/answers/{answer}/evidence` | admin, colaborador | 201, 401, 403, 404, 422 |
| `GET` | `/evidence/{evidence}/download` | autenticado | 200 (arquivo), 401, 404 |

### Exemplo de uso

```bash
# Login: devolve o token
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -d "email=admin@exemplo.com" -d "password=sua-senha"

# Criar relatório (somente admin)
curl -X POST http://localhost:8000/api/reports \
  -H "Accept: application/json" -H "Authorization: Bearer <token>" \
  -d "instrument_id=1" -d "title=Relatório CPA 2024-2026" -d "cycle=2024-2026"

# Anexar evidência a uma resposta
curl -X POST http://localhost:8000/api/answers/1/evidence \
  -H "Accept: application/json" -H "Authorization: Bearer <token>" \
  -F "file=@ata-reuniao.pdf"
```

## Funcionalidades

- [x] Autenticação via API com tokens (Sanctum) e permissões por papel (administrador, colaborador, revisor)
- [x] Criação, listagem e visualização de relatórios, com validação e controle de acesso
- [x] Upload e download de evidências vinculadas às respostas do relatório
- [x] Testes automatizados de autenticação, autorização, validação, integridade do banco e upload
- [ ] Importação de estrutura CSV da CPA e geração automática das seções do relatório
- [ ] Editor colaborativo de seções com indicadores visuais de quem está editando
- [ ] Log de atividades por seção/documento
- [ ] Exportação do relatório consolidado em PDF, na formatação exigida pelo MEC

## Arquitetura

Monorepo com front-end e back-end desacoplados:

- [`/backend`](backend): API Laravel 13 (PHP 8.5, SQLite), autenticação via Laravel Sanctum.
- [`/frontend`](frontend): Next.js + React + TypeScript + Tailwind CSS, consumindo a API do back-end. Perspectiva futura, ainda não implementado.
- [`/docs`](docs): artefatos de planejamento técnico:
  - [Diagramas UML do domínio](docs/diagramas-uml-tcc-moscow) (visão geral, estrutura composite, conteúdo/respostas, colaboração/bloqueio)
  - [Modelagem do banco (DER)](docs/modelagemBD/der.png)
  - [Protótipo base das telas](<docs/protótipo-base>)

## Status

O projeto é baseado no desenvolvimento do Trabalho de Conclusão de Curso / Prática de Implementação, com a ideia reaproveitada para a matéria de Desenvolvimento de Aplicações Backend com Framework. Este repositório é evoluído ao longo do semestre até o Checkpoint Final.

Link video
https://youtu.be/enFl9f1YKXo
