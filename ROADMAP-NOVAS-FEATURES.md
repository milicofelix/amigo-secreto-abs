# Roadmap de novas funcionalidades do Amigo Secreto ABS

Evoluir o projeto em quatro fases. Cada fase termina com critérios de aceite e um roteiro de teste manual. O [roadmap anterior](ROADMAP-AMIGO-SECRETO.md) registra o fluxo em uso.

## Fase 1 — Identidade do participante e sigilo do resultado

**Objetivo**  
O convite abre o ingresso no grupo. O resultado individual exige a sessão da conta verificada que está vinculada ao participante.

- [x] Permitir ingresso individual pelo e-mail ou WhatsApp autorizado e solicitação de ingresso por link geral, com aprovação do organizador.
- [x] Vincular a conta verificada à participação. Registrar a vinculação e a troca de e-mail confirmada pelo titular. Exibir o estado da participação para o organizador.
- [x] Autorizar o portal pela conta e pelo vínculo com o grupo. Preservar a navegação de leitura e a liberação coletiva.
- [x] Separar validade do convite, sessão e recuperação. O convite vale por pelo menos 30 dias e até sete dias após a revelação, se esse prazo for maior. O link de e-mail vale 15 minutos, com uso único.
- [x] Implementar a transição por grupo, com conferência prévia do contato e preservação dos pares.
- [ ] Validar entrega real por e-mail em homologação antes de iniciar a vinculação de grupos de produção.
- [x] Implementar o WhatsApp para ingresso, acesso e recuperação de quem não tem e-mail. Validar o fluxo com a API simulada.
- [ ] Confirmar recebimento real de código pelo WhatsApp em homologação.

### Preparação e transição

Novos grupos criados no painel usam identidade verificada por padrão. Antes de confirmar o sorteio, vincule todos os participantes e agende uma revelação coletiva futura. Configure os canais que serão usados. Com fila assíncrona, o e-mail usa `emails` e o WhatsApp usa a fila padrão. O transporte de e-mail em log serve para desenvolvimento. A migração de esquema mantém os grupos antigos no modo anterior.

Para habilitar o WhatsApp, configure `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_ID` e `WHATSAPP_AUTH_TEMPLATE` no ambiente. Use um template de autenticação aprovado, com botão **Copiar código** e validade de cinco minutos. O idioma padrão é `pt_BR` e pode ser alterado com `WHATSAPP_AUTH_LANGUAGE`. A URL da API de autenticação pode ser ajustada com `WHATSAPP_AUTH_API_URL`. [Configuração do template na Meta](https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/authentication-templates/copy-code-button-authentication-templates)

O participante solicita o código pelo próprio navegador e confirma nele. O código tem seis dígitos, vale cinco minutos, funciona uma vez e aceita até cinco tentativas. O titular pode adicionar ou alterar o celular em **Minha conta**.

Em homologação, faça a transição com um grupo de teste. Para uma participação existente, um operador com acesso ao terminal deve conferir o contato diretamente com o titular e registrá-lo antes de o organizador emitir o novo convite.

```bash
php artisan amigo-secreto:identidade-grupo ID_DO_GRUPO ID_DO_PARTICIPANTE CONTATO_CONFERIDO
```

Use o e-mail conferido ou o celular com DDD ou código internacional. Esse passo encerra o acesso antigo daquela participação. Emita um novo convite individual no painel, confirme o vínculo usando o contato conferido e repita com os demais. Depois que todos estiverem vinculados, finalize a transição do grupo.

```bash
php artisan amigo-secreto:identidade-grupo ID_DO_GRUPO --activate
```

Use os mesmos comandos com o prefixo `docker compose exec app` no Docker. O comando de ativação exige que todas as participações estejam vinculadas.

**Critério de aceite**  
O participante verificado acessa seu resultado. O organizador ou outra pessoa com o convite em mãos recebe acesso apenas ao fluxo de ingresso. A recuperação devolve o acesso à conta correta e os pares dos grupos migrados permanecem iguais.

**Teste manual no navegador**

1. Abra o convite em uma janela anônima e tente ir ao resultado antes de confirmar a conta. Repita com uma conta diferente da esperada.
2. Confirme a conta correta. Navegue pelo dashboard do grupo, pelo sorteio e pelo resultado individual. Antes do horário coletivo, confira se só aparece o próprio par.
3. Abra o link geral em outra conta. Confira que a solicitação aparece no painel e que o dashboard só fica disponível após a aprovação.
4. Teste a recuperação em outro navegador. Em um grupo migrado de teste, repita a tentativa por um código ou sessão antiga e confirme o acesso com a conta verificada.
5. Cadastre um participante só com WhatsApp. Em uma janela anônima, abra o convite e escolha **Receber código pelo WhatsApp**. Tente primeiro um número diferente do autorizado. Em seguida, use o número correto e confirme no mesmo navegador com o código recebido. Saia e solicite outro código para recuperar a conta sem usar o convite.

Commit sugerido — `git c "feat: vincula o resultado à conta verificada do participante"`

## Fase 2 — Histórico e regras de publicação do resultado

**Objetivo**  
Preservar o histórico de cada sorteio e liberar a revelação coletiva no horário que o grupo espera.

- [x] Preservar os pares na confirmação do sorteio, com os nomes criptografados e sem contatos, fotos ou listas de desejos.
- [x] Manter os pares preservados após cancelamento e alterações no grupo. Mostrar no histórico administrativo o estado e a quantidade de pares de cada sorteio.
- [x] Exigir data, hora e fuso explícitos para novos sorteios e congelar esse horário na confirmação. Preservar a regra anterior nos sorteios ativos já existentes.
- [x] Validar orçamento e cronologia. O orçamento aceita valores não negativos, e o mínimo deve ser menor ou igual ao máximo. A data local da revelação deve coincidir com a data do evento ou ser posterior a ela.
- [x] Validar no MySQL o cancelamento, a remoção de um participante e a preservação dos dois sorteios após sortear novamente.

### Dados existentes e retenção

A migration registra os pares ainda presentes na base. Sorteios ativos com data de evento e sem horário explícito preservam a regra anterior de meia-noite no fuso da aplicação. Um sorteio ativo sem data fica aguardando configuração. A preservação começa com os registros disponíveis no momento da migração.

Os pares preservados seguem a retenção do histórico do grupo e a proteção das cópias de segurança. O acesso coletivo exibe apenas o sorteio ativo no horário congelado. O histórico administrativo de sorteios cancelados mostra estado e contagem, com os pares preservados no banco.

**Critério de aceite**  
Um cancelamento seguido de remoção ou novo sorteio preserva o histórico anterior, sob as permissões previstas. A revelação coletiva fica indisponível até o horário configurado, inclusive em acesso direto à rota.

**Teste manual no navegador**

1. Em um grupo fictício, tente sortear sem agendar. Em seguida, escolha data, hora e fuso para alguns minutos à frente. Tente consultar os pares coletivos antes e depois do horário.
2. Em outro grupo, cancele antes da revelação, remova um participante e sorteie novamente. Confira que os dois sorteios e suas contagens de pares aparecem no histórico.
3. Tente salvar um orçamento negativo, um mínimo maior que o máximo e uma configuração com cronologia inválida. Confira a mensagem em cada caso.

Commit sugerido — `git c "feat: preserva o histórico e valida a revelação coletiva"`

## Fase 3 — Notificações e operação em produção

**Objetivo**  
Entregar avisos a participantes elegíveis e permitir retomar envios após falhas.

- [ ] Vincular as inscrições de push ao dispositivo e ao acesso do participante. Revogar ou desativar inscrições afetadas por perda de acesso, sem invalidar dispositivos que continuam autorizados.
- [ ] Confirmar como a hospedagem compartilhada executa e monitora filas. Validar os canais de envio em homologação.
- [ ] Persistir uma pendência por aviso, destinatário e canal junto com a confirmação do sorteio. Processar após o commit, com retentativa e deduplicação dos envios já confirmados.
- [ ] Distinguir no histórico o aviso pendente, aceito pelo provedor, descartado e com falha. Manter o texto genérico e excluir tokens, pares e logs dos artefatos de publicação.
- [ ] Validar no MySQL o reprocessamento e as operações concorrentes relevantes. Confirmar entrega real e abertura pelo ícone em Android e iPhone.

**Critério de aceite**  
Uma falha de fila deixa o aviso disponível para reprocessamento. Os envios já registrados como aceitos são ignorados na retomada. Dispositivos revogados deixam de receber novos avisos.

**Teste manual no navegador**

1. Em homologação, ative push em dois perfis de teste, revogue um dispositivo e confirme um sorteio. Confira o histórico e o recebimento no dispositivo elegível.
2. Simule uma falha de processamento em homologação, confira a pendência e retome a fila. Verifique que o provedor não recebe um segundo envio para um aviso já registrado como aceito.
3. No Android e no iPhone, receba um aviso com o app em segundo plano e toque nele para abrir o portal. Confira o texto genérico da mensagem.

Commit sugerido — `git c "feat: registra e reprocessa avisos do sorteio"`

## Fase 4 — Adesão, viabilidade e lista de desejos

**Objetivo**  
Reduzir o trabalho do organizador e dar autonomia ao participante na lista de presentes.

- [ ] Permitir que a pessoa confirme ou recuse a participação. O organizador acompanha as respostas e apenas as participações elegíveis e confirmadas entram nos novos sorteios.
- [ ] Adicionar uma verificação de viabilidade antes da confirmação. Explicar conflitos de restrições sem gerar ou mostrar uma prévia dos pares.
- [ ] Permitir que cada participante atualize sua lista de desejos após o sorteio. O vínculo da conta e os pares permanecem congelados.

**Critério de aceite**  
O organizador identifica quem confirmou e recebe orientação para resolver restrições incompatíveis. O participante edita a própria lista, e a mudança aparece para seu presenteador sem alterar o resultado.

**Teste manual no navegador**

1. Aceite um convite em uma conta, recuse em outra e confira os estados na gestão do grupo.
2. Monte restrições que impeçam a formação dos pares. Use a verificação, corrija o conflito e confirme o sorteio.
3. Edite a lista de desejos após o sorteio e confira a mudança pela sessão do presenteador.

Commit sugerido — `git c "feat: adiciona confirmação, verificação de regras e lista de desejos"`

## Evoluções posteriores

Avaliar chat anônimo, telão e IA depois de validar as quatro fases em uso real. O motor de sorteio continua na arquitetura atual com Laravel, Blade e PWA.
