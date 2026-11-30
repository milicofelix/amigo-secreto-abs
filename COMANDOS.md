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

## Configuração e filas — terminal da hospedagem

```sh
php artisan config:cache
php artisan queue:restart
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
```

## Teste de SMTP — terminal da hospedagem

```sh
php artisan check:mail --to=contato@ricostyemagrecimento.com
```

## Serviços e testes — terminal local

```sh
docker compose ps
docker compose logs --tail=100 app web
docker compose exec app php artisan migrate:status
docker compose exec app php artisan test
```
