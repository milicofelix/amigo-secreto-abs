# Roadmap de solicitação de conta de organizador

Quem deseja criar grupos de Amigo Secreto poderá solicitar acesso pela página de login. O titular confirma o e-mail, o Super Admin analisa o pedido e, quando aprovado, o titular ativa a conta. A permissão concedida é de Organizador, com gestão dos grupos criados pela própria conta.

## Fase 1 — Solicitação pública e confirmação do e-mail

- [x] Adicionar **Quero organizar um Amigo Secreto** à tela de login, com formulário para nome e e-mail.
- [x] Registrar o pedido como pendente de confirmação. Enviar um link de uso único com prazo de validade pelo e-mail informado.
- [x] Após a confirmação do e-mail, mover o pedido para **Aguardando análise**. Exibir instruções no navegador para acompanhar o retorno por e-mail.
- [x] Limitar solicitações e reenvios por IP e e-mail. Manter um único pedido aberto por endereço e usar respostas públicas genéricas para preservar a privacidade das contas.

**Critério de aceite**  
O titular consegue confirmar o endereço e deixar um único pedido pronto para análise. A conta só ganha acesso de Organizador depois da aprovação e da ativação.

**Teste manual no navegador**  
Abra o login em uma janela anônima, solicite acesso com um e-mail de teste e abra o link recebido. Tente repetir o pedido e usar o mesmo link outra vez. Confira o retorno em cada etapa e tente acessar **Meus Grupos** antes da aprovação.

Commit sugerido — `git c "feat: recebe solicitações de conta de organizador"`

## Fase 2 — Análise exclusiva do Super Admin

- [x] Adicionar **Solicitações de organizador** ao painel Super Admin, com data do pedido, confirmação de e-mail e filtros por situação.
- [x] Proteger a consulta e as ações de aprovação e recusa com a permissão `access-super-admin` no servidor.
- [x] Disponibilizar **Aprovar** e **Recusar** para pedidos com e-mail confirmado. Registrar a decisão, a data e a conta que decidiu no histórico.
- [x] Aceitar uma única decisão por pedido, inclusive quando dois administradores tentarem agir ao mesmo tempo. Após a aprovação, colocar o pedido em **Aguardando ativação**.

**Critério de aceite**  
Somente o Super Admin consegue consultar os pedidos e decidir. A decisão permanece no histórico, e requisições repetidas preservam o registro original.

**Teste manual no navegador**  
Entre como Organizador em um perfil e como Super Admin em outro. Confira que o primeiro recebe acesso negado ao abrir o endereço da análise. No painel do Super Admin, aprove um pedido confirmado e recuse outro. Recarregue para conferir decisões e responsáveis.

Commit sugerido — `git c "feat: adiciona aprovação de organizadores no painel super admin"`

## Fase 3 — Ativação da conta e avisos por e-mail

- [x] Enviar o resultado da análise para o titular. O e-mail de aprovação inclui um link de ativação de uso único e com validade definida.
- [x] Para um novo e-mail, permitir ao titular definir a senha na ativação. Para uma conta já cadastrada, habilitar a permissão na conta existente e preservar a senha e os vínculos.
- [x] Autorizar a ativação somente de pedidos aprovados. Processar o vínculo e o consumo do link na mesma transação, garantindo uma conta por e-mail.
- [x] Usar a fila `emails` da hospedagem e permitir reenviar a ativação aprovada quando o link expirar ou o envio falhar. Ao gerar um novo link, invalidar o anterior.

**Critério de aceite**  
O titular de um pedido aprovado consegue ativar a conta e entrar como Organizador. O acesso a grupos segue a política de propriedade existente.

**Teste manual no navegador**  
Ative uma conta nova e uma conta existente em perfis separados. Confira a entrada, a criação de um grupo próprio e o bloqueio ao abrir um grupo de outro criador. Teste um link expirado, o reenvio e a tentativa de reutilizar o link consumido.

Commit sugerido — `git c "feat: ativa contas de organizador aprovadas"`

## Fase 4 — Homologação e publicação

- [x] Validar o fluxo em MySQL isolado, da solicitação à criação do primeiro grupo, incluindo aprovações simultâneas e recuperação após falha da fila.
- [ ] Confirmar em HTTPS a entrega real de confirmação, decisão e ativação com o cron e o worker da hospedagem. Conferir expiração e reenvio dos links.
- [x] Documentar como o Super Admin acompanha pedidos e reenvia uma ativação. Aplicar a retenção de 180 dias sem atualização para pedidos e histórico de decisão.
- [ ] Publicar e acompanhar as primeiras solicitações. O comando de terminal fica disponível para o suporte administrativo.

A homologação local passou com 74 testes na suíte completa e quatro testes da funcionalidade em um MySQL descartável. Duas decisões simultâneas gravaram apenas uma decisão. O Chrome confirmou a solicitação, a aprovação, a ativação e o login. A entrega real via cron e SMTP e a publicação aguardam acesso à hospedagem.

**Critério de aceite**  
Uma pessoa consegue solicitar, ativar e começar a organizar pelo navegador com aprovação exclusiva do Super Admin. O suporte consegue identificar e retomar falhas de entrega.

**Teste manual no navegador**  
Em homologação, faça um pedido com uma caixa de e-mail de teste. Aprove pelo Super Admin, aguarde a fila, ative a conta e crie um grupo. Faça outro pedido e confira a mensagem de recusa por e-mail.

Commit sugerido — `git c "docs: registra a homologação do cadastro de organizadores"`
