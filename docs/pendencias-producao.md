# Pendências de produção (checklist para retomar depois)

Ambiente: Ubuntu 22.04, Apache 2.4.52, PHP 8.4, MariaDB 10.11.19.
A produção roda **diretamente no servidor**, sem Docker. O `docker-compose.yml`
da raiz continua sendo só o dev. `.env.production` fica fora do git; o Laravel
carrega esse conteúdo via symlink `.env` → `.env.production` no servidor.

## Antes do primeiro deploy

1. Instalar/extensoes PHP e modulos Apache (`rewrite`, `proxy`, `proxy_http`,
   `proxy_wstunnel`, `headers`) — comandos em `docs/deploy.md`.
2. Criar banco `kanban` e usuario `kanban`@`127.0.0.1` no MariaDB.
3. Preencher no servidor: `APP_KEY`, `DB_PASSWORD`, `REVERB_APP_ID`,
   `REVERB_APP_KEY`, `REVERB_APP_SECRET`.
4. Copiar esses `REVERB_*` para o `.env.production` **local** (ignorado),
   gerar `npm run build` e enviar `public/build`.
5. `storage/` e `bootstrap/cache/` com dono `USUARIO_DEPLOY` e grupo
   `www-data` (dirs `770`, arquivos `660`, `g+s`) e `.env`/`.env.production`
   com `640` — nunca `777`.

## Quando o domínio/TLS existir

1. No vhost do Apache: `ServerName SEU_DOMINIO`, vhost 443 com
   `SSLCertificateFile`/`SSLCertificateKeyFile` e o proxy `/app/` mantido.
2. No `.env.production`: `APP_URL=https://SEU_DOMINIO`,
   `SESSION_SECURE_COOKIE=true`, `VITE_REVERB_PORT=443`,
   `VITE_REVERB_SCHEME=https`.
3. **Novo build local + upload** de `public/build`: `VITE_*` vai embutido no
   bundle; restart sozinho nao basta.
4. Renovacao automatica do certificado (certbot timer).

Sem TLS ativo, `SESSION_SECURE_COOKIE=true` e o `wss` do Reverb impedem login
e notificacoes.

## Quando o e-mail/SMTP for definido

Só no `.env.production` (sem build): `MAIL_MAILER=smtp`, `MAIL_HOST`,
`MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`.
Depois `php artisan config:clear && php artisan config:cache`.

## Servicos no servidor

- `kartos-reverb.service` — `php artisan reverb:start --host=127.0.0.1 --port=8080`,
  rodando como `USUARIO_DEPLOY`; a porta (8080 e so exemplo) precisa ser a mesma
  em `REVERB_SERVER_PORT`/`REVERB_PORT`, no `ExecStart` e no `ProxyPass`.
- Apache com `DocumentRoot /var/www/kartos/public` e proxy `/app/` (na 80 e na 443).
- Sem `queue:work` e sem `schedule:run`: nao ha jobs enfileirados nem tarefas agendadas.

## Backup

Cron diario as 03:00: `mariadb-dump` + `tar` de `storage/app`, retencao de 5
arquivos em `/var/backups/kartos`. Falta definir destino externo (rsync,
rclone ou S3): hoje o volume fica no mesmo disco do servidor.

## Deploy resumido

```sh
cd /var/www/kartos
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:clear && php artisan view:clear
php artisan config:cache && php artisan view:cache
sudo systemctl restart kartos-reverb
sudo systemctl reload apache2
```

Detalhes, vhost, servico, build de assets e restore: `docs/deploy.md`.
