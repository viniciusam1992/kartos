# kartos

Quadro Kanban colaborativo para organizar tarefas em equipe, com permissões por quadro, comentários, anexos e relatórios. Interface em português, com tema claro/escuro e layout responsivo.

## Funcionalidades

- Quadros com colunas arrastáveis, cartões, versões e arquivamento.
- Listas de tarefas com conclusão e ordenação por prioridade.
- Etiquetas, sistemas, prioridades e tipos configuráveis por quadro.
- Atribuição de desenvolvedores e testadores, com papéis e permissões por quadro.
- Comentários com Markdown, menções, reações e notificações em tempo real.
- Anexos de imagem, vídeo e documentos.
- Relatórios de cartões em CSV e PDF.
- Papéis de parede e modo compacto para os cartões.
- Páginas de privacidade, termos de serviço e sobre.

## Stack

PHP 8.3, Laravel 13, Livewire 4, Tailwind CSS 4, Vite 8, MariaDB, Laravel Reverb e Docker.

## Rodando com Docker

Requisitos: Docker Engine e Docker Compose v2.

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose restart app reverb
```

Acesse `http://localhost:8090`. O ambiente sobe MariaDB, PHP-FPM, nginx, Reverb e Vite em modo dev.

Para parar: `docker compose down`. Os dados do banco ficam no volume `kanban_db_data`.

## Rodando sem Docker

Requisitos: PHP 8.3 com extensões do Laravel, Composer, Node.js e MariaDB/MySQL.

```sh
composer install
cp .env.example .env
php artisan key:generate
# configure DB_* no .env
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Para notificações em tempo real, configure `REVERB_*` no `.env` e rode `php artisan reverb:start`.

## Testes

O banco de testes `kanban_test` é criado pelo init do MariaDB no Docker.

```sh
docker compose exec -e DB_DATABASE=kanban_test app php artisan test
npm run test:js
npm run check:icons
```

## Deploy e documentação

- `docs/deploy.md` — deploy em produção com Docker, TLS, e-mail e backup.
- `docs/pendencias-producao.md` — pendências de infraestrutura.
- `AGENTS.md` — convenções do projeto e comandos no container.

## Autor

Vinícius A. M. — <viniciusam1992@proton.me> — [github.com/viniciusam1992](https://github.com/viniciusam1992)

Projeto: [github.com/viniciusam1992/kartos](https://github.com/viniciusam1992/kartos)

## Licença

kartos é software livre, licenciado sob a [GNU General Public License v3.0 only](LICENSE).
