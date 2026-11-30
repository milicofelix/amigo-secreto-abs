# Comandos do Amigo Secreto ABS

## Build e envio para produção — terminal local

```sh
cd /Users/adrianofreitas/www/general-projects/amigosecretoABS &&
docker compose exec -T app npm ci &&
docker compose exec -T app npm run build &&
test -s public_html/build/manifest.json &&
rsync -avz --progress -e "ssh -p 1157" ./public_html/build/ rico4167@186.194.52.218:/home/rico4167/domains/amigo-secreto.ricostyemagrecimento.com/public_html/build/
```

## SSH da hospedagem

```sh
ssh -p 1157 rico4167@186.194.52.218
```

## Conferência do build — terminal da hospedagem

```sh
cd /home/rico4167/domains/amigo-secreto.ricostyemagrecimento.com
test -s public_html/build/manifest.json && ls -lh public_html/build/manifest.json public_html/build/assets/
```

## Conferência do composer.lock — terminal da hospedagem

```sh
git status --short
git diff -- composer.lock
```

## Guardar alteração local e restaurar o composer.lock versionado — terminal da hospedagem

```sh
git stash push -m "Backup do composer.lock de produção" -- composer.lock
git status --short
```

## Instalação das dependências versionadas — terminal da hospedagem

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
```

## Configuração e filas — terminal da hospedagem

```sh
php artisan config:cache
php artisan queue:restart
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
```

## Identificar as contas dos grupos #1 e #4 — terminal da hospedagem

```sh
/usr/local/php83/bin/php artisan tinker --execute='dump(\App\Models\AmigoSecreto\Group::whereIn("id", [1, 4])->get(["id", "name", "user_id", "event_date"])->toArray()); dump(\App\Models\User::whereIn("id", [1, 2])->get(["id", "email", "is_organizer"])->toArray());'
```

## Caminhos para o cron — terminal da hospedagem

```sh
command -v php
command -v flock
crontab -l
```

## Fila e agendador automáticos — cron da hospedagem

```cron
* * * * * cd /home/rico4167/domains/amigo-secreto.ricostyemagrecimento.com && /usr/local/php83/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
* * * * * cd /home/rico4167/domains/amigo-secreto.ricostyemagrecimento.com && /usr/bin/flock -n storage/framework/notification-worker.lock /usr/local/php83/bin/php artisan queue:work database --queue=emails,default --stop-when-empty --max-time=45 --timeout=60 >> storage/logs/queue-worker.log 2>&1
```

## Verificar a cron das solicitações de organizador — terminal da hospedagem

```sh
cd /home/rico4167/domains/amigo-secreto.ricostyemagrecimento.com
/usr/local/php83/bin/php artisan migrate:status
/usr/local/php83/bin/php artisan schedule:list
tail -n 50 storage/logs/scheduler.log storage/logs/queue-worker.log
/usr/local/php83/bin/php artisan queue:failed
```

## Teste de SMTP — terminal da hospedagem

```sh
php artisan tinker --execute='dump(["mailer" => config("mail.default"), "host" => config("mail.mailers.smtp.host"), "porta" => config("mail.mailers.smtp.port"), "esquema" => config("mail.mailers.smtp.scheme"), "senha_configurada" => filled(config("mail.mailers.smtp.password")), "fila" => config("queue.default")]);'
php artisan check:mail --to=contato@ricostyemagrecimento.com
```

## Diagnóstico da fila de e-mails — terminal da hospedagem

```sh
php artisan tinker --execute='dump(\Illuminate\Support\Facades\DB::connection(config("queue.connections.database.connection"))->table(config("queue.connections.database.table"))->where("queue", "emails")->count());'
php artisan queue:work database --queue=emails --stop-when-empty --max-time=30 --timeout=30
php artisan queue:failed
```

## Serviços e testes — terminal local

```sh
docker compose ps
docker compose logs --tail=100 app web
docker compose exec app php artisan migrate:status
docker compose exec app php artisan test
```

## Worker no Docker local — QUEUE_CONNECTION=database

```sh
docker compose exec -T app php artisan queue:work database --queue=emails --stop-when-empty --max-time=30 --timeout=30
```

## Logs do Laravel — na pasta do projeto

```sh
tail -n 100 storage/logs/laravel.log
tail -n 100 -f storage/logs/laravel.log
```
