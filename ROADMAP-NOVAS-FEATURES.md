# Roadmap de novas funcionalidades do Amigo Secreto ABS

Evoluir o projeto em quatro fases. Cada fase termina com critérios de aceite e um roteiro de teste manual. O [roadmap anterior](ROADMAP-AMIGO-SECRETO.md) registra o fluxo em uso.

## Fase 1 — Identidade do participante e sigilo do resultado

**Objetivo**  
O convite abre o ingresso no grupo. O resultado individual exige a sessão da conta verificada que está vinculada ao participante.

- [ ] Definir como participantes sem e-mail verificam a identidade e recuperam o acesso. Para o fluxo com e-mail, validar a entrega real em homologação antes de migrar grupos.
- [ ] Permitir que a pessoa confirme o ingresso com uma conta e verifique um contato que controla. Um convite individual só pode ser aceito pela identidade esperada. Um link genérico abre uma solicitação de ingresso.
- [ ] Vincular a conta verificada à participação no grupo. Alterações de contato ou de vínculo exigem autorização do titular e geram registro. O organizador acompanha o estado do convite e da participação.
- [ ] Revisar as rotas do portal para autorizar a leitura pela conta e pelo vínculo com o grupo. Preservar a navegação de leitura e o horário da revelação coletiva.
- [ ] Separar expiração do convite, sessão e recuperação. Definir a validade do convite de acordo com o evento. Usar recuperação de uso único por um canal verificado.
- [ ] Migrar grupos existentes sem alterar os pares já sorteados. Confirmar o vínculo com os participantes em homologação e invalidar o acesso ao resultado por códigos e sessões antigos no momento da transição.

**Critério de aceite**  
O participante verificado acessa seu resultado. O organizador ou outra pessoa com o convite em mãos recebe acesso apenas ao fluxo de ingresso. A recuperação devolve o acesso à conta correta e os pares dos grupos migrados permanecem iguais.

**Teste manual no navegador**

1. Abra o convite em uma janela anônima e tente ir ao resultado antes de confirmar a conta. Repita com uma conta diferente da esperada.
2. Confirme a conta correta. Navegue pelo dashboard do grupo, pelo sorteio e pelo resultado individual. Antes do horário coletivo, confira se só aparece o próprio par.
3. Teste a recuperação em outro navegador. Em um grupo migrado de teste, repita a tentativa por um código ou sessão antiga e confirme o acesso com a conta verificada.

Commit sugerido — `git c "feat: vincula o resultado à conta verificada do participante"`

## Fase 2 — Histórico e regras de publicação do resultado

**Objetivo**  
Preservar o histórico de cada sorteio e liberar a revelação coletiva no horário que o grupo espera.

- [ ] Registrar um snapshot dos pares e dos dados mínimos necessários para consultar o histórico. Planejar a retenção e a proteção dos dados pessoais históricos.
- [ ] Preservar os snapshots após cancelamento e alterações no grupo. Testar no MySQL a remoção de um participante depois de cancelar e o sorteio posterior.
- [ ] Exigir data, hora e fuso explícitos para novos sorteios. Tratar os grupos antigos sem horário explícito durante a migração.
- [ ] Validar orçamento e cronologia juntos. O orçamento aceita valores não negativos e o mínimo deve ser menor ou igual ao máximo quando ambos estiverem preenchidos.

**Critério de aceite**  
Um cancelamento seguido de remoção ou novo sorteio preserva o histórico anterior, sob as permissões previstas. A revelação coletiva fica indisponível até o horário configurado, inclusive em acesso direto à rota.

**Teste manual no navegador**

1. Agende a revelação de um grupo fictício para alguns minutos à frente e tente consultar os pares coletivos antes e depois do horário.
2. Em outro grupo, cancele antes da revelação, remova um participante e sorteie novamente. Confira que os registros dos dois sorteios continuam no histórico.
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
