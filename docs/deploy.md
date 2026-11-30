# Deploy em producao (servidor Ubuntu + Apache)

Ambiente de referencia: Ubuntu 22.04, Apache 2.4.52, PHP 8.4, MariaDB 10.11.
O `docker-compose.yml` da raiz continua sendo apenas o ambiente de desenvolvimento.

Arquivos versionados usados: `.env.production.example` e este guia. O vhost do
Apache, o servico do Reverb e o cron de backup ficam no servidor (modelos no
manual de lancamento, que fica fora do repositorio). Nenhum dado real entra no
git: use `SEU_DOMINIO`, `USUARIO_DEPLOY`, `usuario@servidor` e `/var/www/kartos`
como placeholders.

## Como ler os comandos

- Os blocos abrem com `sh` apenas para colorir a sintaxe: copie so as linhas de
  dentro, sem digitar `sh` nem as crases.
- Linhas que comecam com `#` sao comentarios e o shell as ignora.
- `sudo` aparece so onde e necessario. Todo `php artisan` roda como
  `USUARIO_DEPLOY` (nunca com `sudo`), para nao criar arquivos de `root` em
  `storage/` e `bootstrap/cache/`.

## 1. Preparar o servidor

Pacotes PHP necessarios (cli, Apache e extensoes usadas pelo Laravel/Reverb/Dompdf):

```sh
sudo apt install -y apache2 libapache2-mod-php8.4 \
  php8.4-cli php8.4-common php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-pcntl
sudo a2enmod rewrite proxy proxy_http proxy_wstunnel headers
sudo systemctl reload apache2
composer --version   # Composer 2
```

Modulos obrigatorios do Apache: `rewrite` (front controller), `proxy`,
`proxy_http` e `proxy_wstunnel` (WebSocket do Reverb em `/app`) e `headers`.
`a2query -m proxy_wstunnel` so lista modulos **habilitados**; se responder
`No module matches`, rode `sudo a2enmod proxy_wstunnel`.

Banco e usuario (substitua a senha pela gerada no servidor):

```sql
CREATE DATABASE kanban CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kanban'@'127.0.0.1' IDENTIFIED BY '<senha-longa>';
GRANT ALL PRIVILEGES ON kanban.* TO 'kanban'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## 2. Primeiro deploy

```sh
APP_DIR=/var/www/kartos                     # exemplo: ajuste ao seu servidor
git clone https://github.com/viniciusam1992/kartos.git "$APP_DIR"
cd "$APP_DIR"

cp .env.production.example .env.production
# preencha DB_PASSWORD, REVERB_*, APP_URL; APP_KEY fica vazio por enquanto
ln -s .env.production .env      # o Laravel le .env; o conteudo fica em .env.production
```

O link precisa existir **antes** do `key:generate`. Se ja houver um `.env` de
verdade (copia do exemplo), apague antes de criar o link:

```sh
rm -f .env && ln -s .env.production .env
```

Dependencias e chave:

```sh
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate
```

Valores gerados no servidor:

```sh
openssl rand -hex 24        # DB_PASSWORD
openssl rand -hex 16        # REVERB_APP_KEY
openssl rand -hex 16        # REVERB_APP_SECRET (diferente da anterior)
shuf -i 100000-999999 -n 1  # REVERB_APP_ID (identificador, nao e segredo)
```

Diretorios e permissoes. Dono = usuario de deploy (git/Composer); grupo =
`www-data` (Apache escreve). Nada de `777`:

```sh
mkdir -p storage/logs \
  storage/framework/cache/data storage/framework/sessions \
  storage/framework/views storage/framework/testing \
  storage/app/public storage/app/private bootstrap/cache

sudo chown -R USUARIO_DEPLOY:www-data storage bootstrap/cache
sudo chmod -R ug=rwX,o= storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod g+s {} +

sudo chown USUARIO_DEPLOY:www-data .env.production .env
sudo chmod 640 .env.production .env
```

`chmod g+s` faz arquivos novos herdarem o grupo `www-data`; sem ele, um log
criado por `USUARIO_DEPLOY` fica com grupo dele e o Apache nao le. O
`bootstrap/cache/config.php` gerado por `config:cache` guarda senhas, por isso
o `o=` (ninguem fora do dono/grupo le).

Bootstrap da aplicacao:

```sh
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force     # apenas na primeira vez; cria o role `user` do cadastro

rm -f public/hot                # aponta para o Vite de dev, se existir
php artisan config:cache
php artisan view:cache
```

Conferir como o Apache enxerga:

```sh
sudo -u www-data test -r "$APP_DIR/.env" && echo env-ok
sudo -u www-data test -w "$APP_DIR/storage/logs" && echo logs-ok
sudo -u www-data sh -c "cd $APP_DIR && php artisan --version"
```

O `APP_ENV=production` dentro de `.env.production` e o link `.env` fazem o
Laravel carregar o arquivo de producao sem renomea-lo. `SESSION_DRIVER=database`
e `CACHE_STORE=database` nao exigem servicos extras.

Nao ha jobs `ShouldQueue` nem agendador `schedule()` ativos: nao precisa de
`queue:work` nem do cron do `schedule:run`. O unico processo extra e o Reverb.

## 3. Assets (Vite)

O Vite 8 exige Node `^20.19 || >=22.12`. Se o Node do servidor for mais antigo,
gere o bundle na maquina de desenvolvimento (o `docker-compose.yml` ja tem o
container `node` com Node 22) e envie `public/build`:

```sh
# na maquina local, com .env.production (ignorado) contendo os VITE_* reais
docker compose run --rm -u node node npm ci --no-audit --no-fund
docker compose run --rm -u node -e NODE_ENV=production node npm run build

rsync -av public/build/ usuario@servidor:/var/www/kartos/public/build/
```

`-u node` evita criar `node_modules/` e `public/build/` como `root`.

As variaveis `VITE_*` sao embutidas no bundle: trocar dominio, protocolo ou
`REVERB_APP_KEY` exige **novo build e novo upload**. O valor local de
`VITE_REVERB_APP_KEY` deve ser exatamente o `REVERB_APP_KEY` gerado no servidor.

## 4. Apache e Reverb

Modelo de vhost HTTP (coloque em `/etc/apache2/sites-available/kartos.conf`):

```apache
<VirtualHost *:80>
    ServerName SEU_DOMINIO
    DocumentRoot /var/www/kartos/public

    <Directory /var/www/kartos/public>
        AllowOverride All
        Options -Indexes
        Require all granted
    </Directory>

    ProxyPreserveHost On
    ProxyPass /app/ ws://127.0.0.1:8080/app/
    ProxyPassReverse /app/ ws://127.0.0.1:8080/app/

    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"

    ErrorLog ${APACHE_LOG_DIR}/kartos-error.log
    CustomLog ${APACHE_LOG_DIR}/kartos-access.log combined
</VirtualHost>
```

Depois `sudo a2ensite kartos.conf`, `sudo apache2ctl configtest` e
`sudo systemctl reload apache2`. Com HTTPS, o `ProxyPass` tem de existir tambem
no vhost da **443**: o vhost da 80 sozinho nao atende o `wss`.

Reverb como servico (`/etc/systemd/system/kartos-reverb.service`):

```ini
[Unit]
Description=Kartos Reverb WebSocket server
After=network.target

[Service]
Type=simple
User=USUARIO_DEPLOY
Group=www-data
WorkingDirectory=/var/www/kartos
ExecStart=/usr/bin/php /var/www/kartos/artisan reverb:start --host=127.0.0.1 --port=8080
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```sh
sudo systemctl daemon-reload
sudo systemctl enable --now kartos-reverb
sleep 3
sudo systemctl status kartos-reverb --no-pager
sudo ss -ltnp 'sport = :8080'
```

A porta `8080` e so exemplo; **a mesma porta** precisa estar nos tres lugares:

- `REVERB_SERVER_PORT` no `.env.production` (onde o Reverb escuta);
- `REVERB_PORT` no `.env.production` (porta que o PHP usa para publicar eventos);
- `ExecStart` do systemd e `ProxyPass` do Apache.

Se a porta estiver ocupada, `reverb:start` falha com
`Failed to listen on "tcp://127.0.0.1:8080": Address already in use` e o Apache
devolve **502**. Descubra o dono antes de matar qualquer coisa:

```sh
sudo ss -ltnp 'sport = :8080'
php artisan reverb:start --host=127.0.0.1 --port=8080   # em primeiro plano, ve o erro real
```

## 5. Atualizar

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

Se houve mudanca em `resources/js`, `resources/css` ou `VITE_*`, refaca o
build local e reenvie `public/build` (secao 3). Rollback: `git checkout <tag>`
e repetir migrate/caches; dados ficam no MariaDB e em `storage/`.

## 6. HTTPS (quando o certificado existir)

1. Emitir certificado para `SEU_DOMINIO` (certbot ou certificado proprio).
2. Adicionar o vhost 443 com `SSLEngine on`, `SSLCertificateFile` e
   `SSLCertificateKeyFile`, mantendo o proxy `/app/`.
3. No `.env.production`: `APP_URL=https://SEU_DOMINIO`,
   `SESSION_SECURE_COOKIE=true`, `VITE_REVERB_HOST=SEU_DOMINIO`,
   `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`.
4. Novo build local + upload de `public/build` e reload do Apache/Reverb.
5. Renovacao automatica do certificado (certbot timer).

`SESSION_SECURE_COOKIE=true` e o `wss` do Reverb exigem HTTPS real: sem TLS,
login e notificacoes nao funcionam.

## 7. E-mail (quando o SMTP existir)

So no `.env.production` (sem build):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=<smtp>
MAIL_PORT=587
MAIL_USERNAME=<usuario>
MAIL_PASSWORD=<senha>
MAIL_FROM_ADDRESS=no-reply@SEU_DOMINIO
```

Depois: `php artisan config:clear && php artisan config:cache`.

## 8. Backup

Diario as 03:00, com `mariadb-dump` + `tar` de `storage/app`, retendo 5
arquivos de cada tipo. O modelo de script e do cron esta no manual de
lancamento (fora do repo). O destino padrao e local (`/var/backups/kartos`):
copie para fora do servidor (rsync/rclone/S3), pois ainda e o mesmo disco.

## 9. Verificacao

- `curl -I https://SEU_DOMINIO/up` — 200.
- `/login` carrega CSS/JS de `/build` (sem estilo significa build ausente ou `public/hot`).
- WebSocket passa pelo proxy do Reverb, e nao pelo Laravel:

  ```sh
  curl -i --max-time 5 \
    -H 'Connection: Upgrade' -H 'Upgrade: websocket' \
    -H 'Sec-WebSocket-Version: 13' \
    -H 'Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==' \
    https://SEU_DOMINIO/app/SEU_REVERB_APP_KEY?protocol=7\&client=js\&version=8.6.0
  ```

  `101` + `pusher:connection_established` = ok. `101` + `4001 Application does
  not exist` = chave do teste diferente da real.
- `sudo tail -f storage/logs/laravel-*.log` sem erros; `APP_DEBUG=false`.
- `sudo systemctl status kartos-reverb apache2`.

## Problemas comuns

- **Tela sem CSS/JS**: `public/build` ausente ou `public/hot` no servidor; refaca o upload.
- **HTML do Laravel em `/app/`**: falta `proxy_wstunnel` ou o `ProxyPass` esta
  so no vhost da 80; habilite o modulo e repita no vhost da 443.
- **502 em `/app/`**: proxy ativo, mas o Reverb nao escuta na porta configurada
  (`Address already in use`, servico parado ou porta divergente).
- **WebSocket conecta e cai com `4001`**: `VITE_REVERB_APP_KEY` no bundle difere
  do `REVERB_APP_KEY` do servidor; refaca o build.
- **500 ao abrir ou ao cadastrar**: permissao de `storage`/`bootstrap/cache`,
  `.env`/link ausente, `config.php` velho (`config:clear`) ou o role `user` sem
  seed (`php artisan db:seed --force`). O motivo real esta em
  `storage/logs/laravel-<data>.log`.
