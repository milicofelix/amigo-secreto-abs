# Amigo Secreto ABS

Aplicação Laravel com as rotas organizadas por funcionalidade:

- `routes/amigo-secreto.php`: fluxo principal do Amigo Secreto;
- `routes/rifas.php`: módulo legado de Rifas e PIX, desativado por padrão;
- `routes/web.php`: apenas compõe os módulos.

## Ambiente Docker

O projeto sobe PHP-FPM com Node.js e npm no serviço `app`, além do Nginx. O MySQL continua no container externo
`infra-mysql-1`, acessível pela rede Docker externa `shared_net`.

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
```

A aplicação fica disponível em <http://localhost:8085>.
O document root do Nginx e a saída do Vite usam `public_html/`. O disco Laravel
`public` continua gravando em `storage/app/public`, servido pela URL `/storage`.

Depois de recriar o serviço `app`, instale as dependências JavaScript na primeira
execução ou quando o `package-lock.json` mudar. O Docker mantém `node_modules` em
um volume próprio e grava o build em `public_html/build/` na pasta do projeto.

```bash
docker compose exec -T app npm ci
docker compose exec -T app npm run build
```

Se o ambiente ainda não tiver a rede compartilhada, crie-a antes de subir os
serviços com `docker network create shared_net`. As credenciais de exemplo em
`.env.example` são apenas para desenvolvimento local.

O [roadmap do Amigo Secreto](ROADMAP-AMIGO-SECRETO.md) descreve como habilitar a
primeira conta de organizador, vincular grupos antigos e testar o isolamento.

## Preparação da publicação

1. Faça backup do MySQL e de `storage/app`. Mantenha a `APP_KEY` da instalação e as chaves VAPID já usadas pelos dispositivos inscritos.
2. No ambiente de publicação, defina `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com a URL pública HTTPS, `SESSION_SECURE_COOKIE=true` e `AMIGO_SECRETO_RIFAS_ENABLED=false`. Termine o TLS no proxy, encaminhe o host público e configure `TRUSTED_PROXIES` somente com os IPs ou CIDRs dos proxies controlados que sobrescrevem os cabeçalhos encaminhados. Sirva `public_html/` na raiz do domínio.
3. Configure o transporte de e-mail para recuperação de senha e avisos. Para push, siga a preparação do [planejamento do PWA](PLANEJAMENTO-PWA.md). Com fila assíncrona, supervisione um worker para `emails` e `default`.
4. Após publicar o código, aplique as migrações com `docker compose exec app php artisan migrate --force` e atualize o cache de configuração com `docker compose exec app php artisan config:cache`. Reinicie os workers após o deploy com `docker compose exec app php artisan queue:restart`.
5. Em homologação, confirme `/up` e `/manifest.webmanifest` com HTTP 200, `/rifas` com HTTP 404 e o roteiro da [Fase 5](ROADMAP-AMIGO-SECRETO.md#fase-5-validação-e-preparação-da-publicação), incluindo a entrega de push nos aparelhos.

Para uma instalação que ainda utiliza Rifas e PIX, defina `AMIGO_SECRETO_RIFAS_ENABLED=true` e reconstrua o cache de configuração. O ajuste atua nas rotas e preserva as tabelas e os registros.

### Filas e retomada dos avisos

Em produção, use `QUEUE_CONNECTION=database`, um transporte de e-mail real e a URL pública em HTTPS. O histórico de cada grupo mostra os avisos pendentes, aceitos pelo transporte, descartados e com falha. A aceitação pelo transporte indica que ele recebeu a mensagem para entrega. No ambiente local, `MAIL_MAILER=log` grava a mensagem no log do Laravel.

Com supervisor de processos, mantenha um worker que consuma `emails` e `default` e execute `php artisan schedule:run` a cada minuto. Em hospedagem compartilhada com cron e `flock`, use as duas entradas abaixo. Substitua a pasta e o binário PHP pelos da hospedagem. Mantenha os logs e o arquivo de lock fora de `public_html/`.

```cron
* * * * * cd /caminho/do/projeto && /caminho/do/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
* * * * * cd /caminho/do/projeto && flock -n storage/framework/notification-worker.lock /caminho/do/php artisan queue:work database --queue=emails,default --stop-when-empty --max-time=45 --timeout=60 >> storage/logs/queue-worker.log 2>&1
```

Antes de ativar em produção, confirme no painel quais processos e comandos o plano permite, se o PHP CLI tem `pcntl` e como consultar o status do cron. Use `DB_QUEUE_RETRY_AFTER` maior que `--timeout` (o padrão é 90 segundos). Quando houver falhas, confira o histórico do grupo e `php artisan queue:failed`. Depois de corrigir a causa, use o número do sorteio mostrado no histórico para reabrir os avisos com falha.

```bash
php artisan amigo-secreto:notificacoes --draw=ID_DO_SORTEIO --retry-failed
```

O comando sem `--retry-failed` retoma pendências e retentativas já vencidas. Registros aceitos e descartados ficam fora do reenvio. Uma interrupção entre a aceitação no provedor e a gravação do status pode exigir conferência no provedor antes da retomada. Inscrições push anteriores à migração precisam ser reativadas pelo titular em cada dispositivo.

### Chat anônimo

O chat aparece em **Meu Amigo Secreto** enquanto o sorteio estiver ativo, até a revelação coletiva. As duas pessoas do par precisam de contas verificadas. A conversa usa os papéis **Quem eu tirei** e **Quem me tirou**. O organizador só consegue conversar se também fizer parte do par pelo acesso de participante.

Para homologar antes de liberar, defina `AMIGO_SECRETO_CHAT_GROUP_ID` com o ID de um grupo de teste e mantenha `AMIGO_SECRETO_CHAT_PUSH_ENABLED=false`. Com as migrações aplicadas e a fila `default`, o agendador e o Web Push já validados nesse ambiente, habilite os avisos para o piloto. Atualize o cache de configuração e reinicie os workers a cada alteração dessas opções. Deixe o ID em branco para liberar o chat a todos os grupos elegíveis ou use `AMIGO_SECRETO_CHAT_ENABLED=false` para desativar o acesso ao chat.

Os avisos aguardam pelo menos um minuto para agrupar mensagens próximas. O conteúdo fica no portal quando a fila está indisponível ou o provedor recusa um aviso. O agendador também aplica diariamente a retenção de `AMIGO_SECRETO_CHAT_RETENTION_DAYS` dias após o cancelamento ou a revelação coletiva. O padrão é 30 dias. Confira o [roteiro manual de homologação](ROADMAP-CHAT-ANONIMO.md).

### Solicitação de organizador

Na tela de login, **Quero organizar um Amigo Secreto** inicia o pedido. A confirmação de e-mail vale por 24 horas. Depois dela, o pedido aparece em **Painel Super Admin → Solicitações de organizador**. O Super Admin registra a aprovação ou a recusa nesse painel.

O e-mail de aprovação inclui um link de ativação válido por 48 horas. **Reenviar ativação** gera um link novo e invalida o anterior. O painel permite reenviar um aviso de recusa após o término das retentativas. Os avisos usam a fila `emails` e o agendador retoma as pendências. Para acompanhar a operação, consulte o status do aviso no painel e os logs do agendador e do worker.

O agendador exclui pedidos e seu histórico após 180 dias sem atualização. As permissões de conta já ativadas seguem o cadastro do usuário. Use o [roteiro de homologação](ROADMAP-SOLICITACAO-ORGANIZADOR.md#fase-4--homologação-e-publicação) antes de divulgar o formulário.

Para os artefatos de publicação, copie os arquivos da aplicação e os assets de `public_html/build`. Mantenha `.env`, backups e dumps do banco, registros do sorteio, chaves, logs e os arquivos gerados de sessão e cache exclusivamente no servidor ou no armazenamento privado previsto para eles.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
