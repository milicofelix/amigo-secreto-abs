# Roadmap do chat anônimo

O chat permite perguntar sobre preferências de presente e responder pelo portal **Meu Amigo Secreto**. A conta verificada é usada para autorizar o acesso. Na conversa, a pessoa presenteada vê **Quem me tirou** e a pessoa que presenteia vê **Quem eu tirei**. O nome de quem presenteia segue em sigilo até a revelação coletiva.

A primeira versão usa Laravel, Blade e MySQL. Aceita mensagens de texto e consulta novidades a cada seis segundos enquanto a conversa está visível. Funciona da confirmação do sorteio até a revelação coletiva ou o cancelamento. As mensagens são apagadas, por padrão, 30 dias após o encerramento.

## Fase 1 — Conversas e permissões

- [x] Criar uma conversa por par do sorteio ativo, ligada à atribuição já gravada. Cada pessoa pode ter duas conversas distintas no mesmo grupo, uma em que presenteia e outra em que é presenteada. Isso vale também quando duas pessoas tiram uma à outra.
- [x] Autorizar leitura e envio pela conta verificada e pela participação no par. Usar um identificador público opaco para cada conversa e verificar a permissão no servidor a cada requisição. Os vínculos são derivados do sorteio salvo.
- [x] Disponibilizar a conversa em **Meu Amigo Secreto**, a partir do resultado individual. Restringir o acesso pelo mesmo prazo do sorteio e encerrar imediatamente se houver cancelamento.
- [x] Limitar a resposta do servidor aos dados necessários para cada lado. Os papéis da conversa dão contexto ao participante. O painel do organizador segue com as permissões de resultado já existentes, e o acesso ao chat depende de fazer parte daquele par como participante.

**Critério de aceite**  
Somente as duas contas do par conseguem abrir a conversa. Um novo sorteio tem conversas próprias.

**Teste manual no navegador**  
Abra a mesma conversa com as duas contas do par em perfis separados. Tente acessar o endereço com uma terceira conta e com o organizador sem vínculo com o par. Cancele o sorteio e confira se a conversa antiga foi encerrada.

Commit sugerido — `git c "feat: cria conversas privadas por par do sorteio"`

## Fase 2 — Mensagens no portal

- [x] Criar a tela da conversa com os papéis visíveis, o histórico e o campo de resposta. Mostrar os estados de conversa vazia, envio em andamento, falha e encerramento.
- [x] Gravar mensagens de texto com tamanho e frequência limitados por conta. Renderizar o texto de forma segura e enviar a lista paginada, com ordem estável.
- [x] Usar um identificador gerado no envio para reconhecer a mesma mensagem caso o navegador precise tentar novamente. Manter o texto digitado quando houver erro.
- [x] Consultar mensagens novas periodicamente enquanto a conversa estiver aberta e visível. Quando a conexão cair, informar o estado e manter o texto no formulário até a pessoa tentar novamente.

**Critério de aceite**  
As duas contas trocam mensagens no celular e no desktop. Repetir o mesmo envio após uma falha grava uma única mensagem.

**Teste manual no navegador**  
Envie uma mensagem de cada lado e confira a ordem. Interrompa a conexão de um navegador antes de enviar, confira o aviso e o texto preservado, volte à rede e tente novamente.

Commit sugerido — `git c "feat: adiciona troca de mensagens no portal do participante"`

## Fase 3 — Privacidade, limites e encerramento

- [x] Permitir silenciar avisos de uma conversa. Explicar que o texto escrito pela própria pessoa pode revelar sua identidade.
- [x] Garantir que mensagens, identificadores internos de participantes e o vínculo de quem presenteia fiquem fora de logs, caches do PWA e páginas do organizador. Servir o chat com política de cache privado sem armazenamento.
- [x] Encerrar as conversas na revelação coletiva ou no cancelamento. Agendar a exclusão das mensagens conforme o prazo de retenção e documentar o prazo para os participantes.
- [x] Proteger envios concorrentes com transação, bloqueio do grupo e restrições de unicidade. Verificar a repetição de mensagens e a perda de acesso em uma conta com a conversa aberta.
- [ ] Verificar envios simultâneos de dois dispositivos no MySQL durante a homologação.

**Critério de aceite**  
O chat respeita os limites de envio, encerra na hora prevista e aplica a retenção das mensagens. O painel do organizador mantém o sigilo das conversas.

**Teste manual no navegador**  
Tente enviar em rápida sequência, mantenha a conversa aberta durante um cancelamento e confira a mensagem de encerramento. Em um grupo de homologação com retenção curta, confirme que o histórico é apagado após o prazo.

Commit sugerido — `git c "feat: protege o chat e aplica o ciclo de vida das mensagens"`

## Fase 4 — Avisos de mensagens e homologação

- [x] Mostrar mensagens pendentes de leitura em **Meu Amigo Secreto** e permitir marcar a conversa como lida ao abri-la.
- [x] Preparar avisos genéricos para os dispositivos autorizados e respeitar o silenciamento. A mensagem do aviso é **Você recebeu uma mensagem no Amigo Secreto**. A entrega real fica desabilitada até a homologação.
- [x] Agrupar avisos próximos para reduzir repetições. Ao abrir o PWA, conferir a sessão e as permissões antes de mostrar a conversa.
- [x] Verificar a interface no Chrome em tamanhos de celular e desktop, simular o evento de Web Push e confirmar que as mensagens continuam acessíveis com a fila indisponível.
- [ ] Homologar a entrega real em um PWA instalado, com a tela bloqueada, e publicar primeiro para um grupo de teste.

**Critério de aceite**  
As mensagens permanecem disponíveis no portal quando a entrega de push falha. Um aviso na tela bloqueada preserva o conteúdo e a identidade das pessoas.

**Teste manual no navegador**  
Abra o grupo de teste em dois perfis do navegador. Em homologação, com Web Push e o agendador ativos, envie uma mensagem com o PWA do destinatário em segundo plano. Confira o aviso, abra o app e confirme a leitura. Depois, silencie a conversa, envie outra mensagem e confira que ela aparece no portal.

Commit sugerido — `git c "feat: adiciona avisos de chat e prepara homologação"`
