# Roadmap de novas funcionalidades do Amigo Secreto ABS

Evoluir o projeto em quatro fases. Cada fase termina com critérios de aceite e um roteiro de teste manual. O [roadmap anterior](ROADMAP-AMIGO-SECRETO.md) registra o fluxo em uso.

## Fase 1 — Identidade do participante e sigilo do resultado

**Objetivo**  
O convite abre o ingresso no grupo. O resultado individual exige a sessão da conta verificada que está vinculada ao participante.

- [x] Permitir ingresso individual pelo e-mail autorizado e solicitação de ingresso por link geral, com aprovação do organizador.
- [x] Vincular a conta verificada à participação. Registrar a vinculação e a troca de e-mail confirmada pelo titular. Exibir o estado da participação para o organizador.
- [x] Autorizar o portal pela conta e pelo vínculo com o grupo. Preservar a navegação de leitura e a liberação coletiva.
- [x] Separar validade do convite, sessão e recuperação. O convite vale por pelo menos 30 dias e até sete dias após a revelação, se esse prazo for maior. O link de e-mail vale 15 minutos, com uso único.
- [x] Implementar a transição por grupo, com conferência prévia do contato e preservação dos pares.
- [ ] Validar entrega real por e-mail em homologação antes de iniciar a vinculação de grupos de produção.
- [x] Permitir que o organizador abra uma conversa no WhatsApp com o link e o código de ingresso preenchidos, para envio manual.

### Preparação e transição

Novos grupos criados no painel usam identidade verificada por padrão. Antes de confirmar o sorteio, resolva todas as participações pendentes. Grupos com identidade verificada precisam de pelo menos dois participantes confirmados, com conta vinculada ou com presença registrada pelo organizador e um e-mail ou celular individual cadastrado. Quem confirma o e-mail pelo convite individual pode solicitar um novo link depois de sair. Para participantes sem e-mail, o convite individual permite solicitar um código pelo WhatsApp. Com a integração oficial desativada, o organizador envia o código manualmente e a sessão dá acesso ao grupo daquele pedido. O código avulso de revelação continua disponível após o sorteio, registra a primeira consulta e não cria uma conta. Configure a entrega por e-mail. Com fila assíncrona, o e-mail usa `emails`. O transporte de e-mail em log serve para desenvolvimento.

Em **Gerenciar convite**, use **Abrir conversa no WhatsApp** para compartilhar um convite individual quando houver um celular válido cadastrado. Confira o destinatário e toque em **Enviar** no WhatsApp. O participante confirma o ingresso pelo e-mail autorizado. Mantenha `WHATSAPP_AUTH_ENABLED=false` nesta versão.

Para quem só tem WhatsApp, compartilhe o convite individual. Depois que a pessoa pedir o código, abra **Gerenciar convite**, confira a referência do pedido e use **Abrir WhatsApp para enviar código**. O participante confirma no mesmo navegador em até cinco minutos. Após sair, usa o celular cadastrado para pedir outro código. Quem participa de vários grupos pode usar o link de retorno de cada grupo. A sessão assistida fica restrita à participação daquele pedido e o acesso é registrado. O envio manual depende da confiança no organizador, que vê o código.

Em homologação, faça a transição com um grupo de teste. Para uma participação existente, um operador com acesso ao terminal deve conferir o contato diretamente com o titular e registrá-lo antes de o organizador emitir o novo convite.

```bash
php artisan amigo-secreto:identidade-grupo ID_DO_GRUPO ID_DO_PARTICIPANTE CONTATO_CONFERIDO
```

Use o e-mail conferido. Esse passo encerra o acesso antigo daquela participação. Emita um novo convite individual no painel, confirme o vínculo usando o e-mail conferido e repita com os demais. Depois que todos estiverem vinculados, finalize a transição do grupo.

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
5. Cadastre um participante com e-mail e celular. Gere o convite e clique em **Abrir conversa no WhatsApp**. Confira o destinatário, o código e o link no rascunho. Envie para um número de teste, abra o link em uma janela anônima e confirme o ingresso pelo e-mail cadastrado.

Commit sugerido — `git c "feat: vincula o resultado à conta verificada do participante"`

## Fase 2 — Histórico e regras de publicação do resultado

**Objetivo**  
Preservar o histórico de cada sorteio e liberar a revelação coletiva no horário que o grupo espera.

- [x] Preservar os pares na confirmação do sorteio, com os nomes criptografados e sem contatos, fotos ou listas de desejos.
- [x] Manter os pares preservados após cancelamento e alterações no grupo. Mostrar no histórico administrativo o estado e a quantidade de pares de cada sorteio.
- [x] Aceitar sorteios com ou sem agendamento. Fixar a revelação coletiva no horário agendado ou, quando existir apenas a data do evento, à meia-noite após esse dia. Preservar horários já fixados.
- [x] Validar orçamento e cronologia. O orçamento aceita valores não negativos, e o mínimo deve ser menor ou igual ao máximo. A data local da revelação deve coincidir com a data do evento ou ser posterior a ela.
- [x] Validar no MySQL o cancelamento, a remoção de um participante e a preservação dos dois sorteios após sortear novamente.

### Dados existentes e retenção

A migration registra os pares ainda presentes na base. Sorteios ativos com data de evento e sem horário explícito preservam a regra anterior de meia-noite no fuso da aplicação. Um sorteio ativo sem data fica aguardando configuração. A preservação começa com os registros disponíveis no momento da migração.

Os pares preservados seguem a retenção do histórico do grupo e a proteção das cópias de segurança. O acesso coletivo exibe apenas o sorteio ativo no horário congelado. O histórico administrativo de sorteios cancelados mostra estado e contagem, com os pares preservados no banco.

**Critério de aceite**  
Um cancelamento seguido de remoção ou novo sorteio preserva o histórico anterior, sob as permissões previstas. A revelação coletiva fica indisponível até o horário configurado, inclusive em acesso direto à rota.

**Teste manual no navegador**

1. Em um grupo fictício com data de evento, sorteie sem agendar. Confira o resultado individual após o sorteio e tente consultar os pares coletivos antes e depois da meia-noite após o dia do evento.
2. Em outro grupo, cancele antes da revelação, remova um participante e sorteie novamente. Confira que os dois sorteios e suas contagens de pares aparecem no histórico.
3. Tente salvar um orçamento negativo, um mínimo maior que o máximo e uma configuração com cronologia inválida. Confira a mensagem em cada caso.

Commit sugerido — `git c "feat: preserva o histórico e valida a revelação coletiva"`

## Fase 3 — Notificações e operação em produção

**Objetivo**  
Entregar avisos a participantes elegíveis e permitir retomar envios após falhas.

- [x] Vincular as inscrições de push ao dispositivo e ao acesso do participante. Revogar ou desativar inscrições afetadas por perda de acesso, preservando os demais dispositivos autorizados.
- [x] Documentar worker, cron, monitoramento e retomada manual no [README](README.md#filas-e-retomada-dos-avisos).
- [x] Persistir uma pendência por aviso, destinatário e canal junto com a confirmação do sorteio. Processar após o commit, com retentativa e deduplicação dos envios registrados como aceitos.
- [x] Distinguir no histórico os avisos pendentes, aceitos pelo transporte, descartados e com falha. Manter o texto genérico e excluir credenciais, pares e logs dos artefatos de publicação.
- [ ] Confirmar no painel da hospedagem a disponibilidade de cron ou supervisor e validar a entrega em homologação.
- [ ] Validar no MySQL o reprocessamento e as operações concorrentes relevantes. Confirmar entrega real e abertura pelo ícone em Android e iPhone.

A retomada é agendada a cada minuto. Sorteios anteriores à migração mantêm seus eventos no histórico. Inscrições push antigas aguardam nova ativação em cada dispositivo.

**Critério de aceite**  
Uma falha de fila deixa o aviso disponível para reprocessamento. Os envios já registrados como aceitos são ignorados na retomada. Dispositivos revogados deixam de receber novos avisos.

**Teste manual no navegador**

1. Em homologação, ative push em dois perfis de teste, revogue um dispositivo e confirme um sorteio. Confira o histórico e o recebimento no dispositivo elegível.
2. Simule uma falha de processamento em homologação, confira a pendência no histórico e retome a fila com `php artisan amigo-secreto:notificacoes --draw=ID --retry-failed`. Em MySQL, inicie dois workers para esse cenário de teste e confira que cada aviso aceito possui um único registro de envio.
3. No Android e no iPhone, receba um aviso com o app em segundo plano e toque nele para abrir o portal. Confira o texto genérico da mensagem.

Commit sugerido — `git c "feat: registra e reprocessa avisos do sorteio"`

## Fase 4 — Adesão, viabilidade e lista de desejos

**Objetivo**  
Reduzir o trabalho do organizador e dar autonomia ao participante na lista de presentes.

- [x] Permitir que a pessoa confirme ou recuse a participação. O organizador pode registrar uma decisão por participante no painel do próprio grupo. A verificação e o sorteio exigem que todas as participações cadastradas estejam decididas e que os confirmados atendam ao requisito de acesso do grupo. O organizador pode confirmar a presença antes de o titular verificar o contato, desde que o e-mail ou celular seja individual.
- [x] Adicionar uma verificação de viabilidade antes da confirmação. Explicar conflitos de restrições sem mostrar ou gravar uma prévia dos pares.
- [x] Permitir que cada participante sorteado atualize a própria lista de desejos. O amigo secreto vê a versão atual no portal.

Antes do sorteio, o convite individual confirma uma participação que ainda está pendente quando o titular conclui a verificação. O ingresso por link geral confirma após a aprovação do organizador. Até a realização do sorteio, o titular pode mudar a resposta em **Meu Amigo Secreto** e o organizador pode registrar **Vai participar** ou **Não vai participar** uma vez na lista do grupo. Após registrar a decisão, o formulário do organizador desaparece. Se o sorteio for cancelado, o titular pode voltar a responder pelo portal e o próximo sorteio verifica a lista atual. Os novos cadastros começam pendentes.

**Critério de aceite**  
O organizador identifica quem confirmou e recebe orientação para resolver restrições incompatíveis. O participante edita a própria lista, e a mudança aparece para seu presenteador sem alterar o resultado.

**Teste manual no navegador**

1. Em um grupo de teste, confirme três convites e mantenha um cadastro pendente. Entre com uma das contas confirmadas e clique em **Recusar participação**. Com dois elegíveis e uma pendência, confira que **Verificar viabilidade** pede para resolver a pendência. Como organizador, marque a pessoa pendente como **Não vai participar** e salve.
2. Bloqueie um dos dois elegíveis de tirar o outro. Clique em **Verificar viabilidade** e confira quais restrições precisam de ajuste. Remova o bloqueio, verifique de novo e confirme o sorteio. Confira que o resultado inclui os dois confirmados e que as decisões de participação ficam bloqueadas.
3. Edite a lista de desejos de um participante em **Meu Amigo Secreto**. Abra a sessão do presenteador e confira a sugestão atualizada e o mesmo resultado.

Commit sugerido — `git c "feat: adiciona confirmação, verificação de regras e lista de desejos"`

## Próxima funcionalidade — Solicitação de conta de organizador

O [roadmap de solicitação de conta de organizador](ROADMAP-SOLICITACAO-ORGANIZADOR.md) detalha a interface pública, a confirmação do e-mail, a aprovação exclusiva pelo Super Admin e a ativação da conta pelo navegador.

## Evoluções posteriores

Reavaliar a autenticação por WhatsApp para participantes sem e-mail. O fluxo foi implementado com a API simulada e a opção fica desativada por padrão. Antes de desativá-la em um ambiente que já a utiliza, peça a quem entra só pelo celular que adicione um e-mail verificado em **Minha conta**.

O [roadmap do chat anônimo](ROADMAP-CHAT-ANONIMO.md) descreve a próxima evolução do portal do participante. Telão e IA ficam para avaliação depois de validar as quatro fases em uso real. O motor de sorteio continua na arquitetura atual com Laravel, Blade e PWA.
