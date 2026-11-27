# PRODUCT.md — Acompanhamento de Prazos para Estudantes do Ensino Técnico Federal

## 1. Visão do produto

Ferramenta web que ajuda o estudante do ensino técnico federal a não esquecer
prazos de tarefas de disciplinas publicadas pelos professores. O estudante faz
login (ou informa identificador, no MVP), o sistema importa as tarefas da fonte
institucional (SUAP ou Moodle) e exibe um painel com "vence hoje", "vence em até
3 dias" e "atrasadas".

**Problema central:** esquecimento de prazos.

**Não é:** um sistema completo de gestão de aprendizagem, nem um substituto do
SUAP/Moodle.

---

## 2. Escopo confirmado

| Item | Decisão |
|---|---|
| Usuário | Apenas o estudante acompanha as próprias atividades |
| Conteúdo | Tarefas de disciplinas |
| Origem dos dados | Publicadas pelo professor; requer integração real |
| Notificação | Apenas painel web ("vence hoje / vence em 3 dias") |
| Avaliação | Integração deve funcionar de verdade, em ambiente de teste |
| Plataforma | Aplicação web no navegador |
| Stack | PHP + MySQL |

## 3. Restrições e decisões de arquitetura

- **S3 (restrição dura):** não há permissão para criar aplicação OAuth2 no SUAP.
  Logo, SSO via SUAP **não** é viável no MVP.
- **S4:** "integração funcionando de verdade" é aceitável em ambiente de teste,
  sem implantação em produção.
- **S1:** SUAP pode ser autenticado com conta de estudante.
- **S2:** se o SUAP não expõe tarefas diretamente, o Moodle Web Services (REST,
  token via login) é a fonte alternativa.
- **Autenticação no MVP:** identificador de estudante (matrícula), sem login
  próprio nem SSO. Evolução futura: login próprio ou SSO via Moodle.
- **Camada de integração isolada:** apenas o conector fala com a API externa;
  o restante do sistema consome o MySQL. Trocar de fonte = trocar o conector.

---

## 4. MVP — funcionalidades essenciais

### F1. Conectar à fonte de dados e importar tarefas
**História:** Como estudante, quero que o sistema busque minhas tarefas
publicadas pelos professores na fonte institucional, para não precisar
digitá-las manualmente.

**Critérios de aceitação observáveis:**
- Dado um identificador de estudante válido, o sistema chama a API (SUAP ou
  Moodle Web Services) e grava as tarefas retornadas no MySQL.
- Cada tarefa gravada contém: título, disciplina, prazo e status inicial
  "pendente".
- Se a API retornar erro ou vazio, o sistema exibe mensagem clara e não grava
  registro inválido.
- Uma execução bem-sucedida é demonstrável em ambiente de teste com dados reais
  da fonte.

**Dependência:** confirmar qual fonte expõe tarefas para conta de estudante e
obter token/credencial de teste. Maior risco do projeto.

---

### F2. Painel de prazos ("vence hoje / vence em 3 dias")
**História:** Como estudante, quero ver num painel único o que vence hoje e o
que vence nos próximos três dias, para não esquecer prazos.

**Critérios de aceitação observáveis:**
- O painel exibe três grupos: "Vence hoje", "Vence em até 3 dias", "Demais
  pendentes".
- Cada item mostra título, disciplina e data de prazo.
- Tarefas com prazo já passado e status "pendente" aparecem num grupo
  "Atrasadas".
- O painel reflete o que está no MySQL após uma importação (F1).

**Dependência:** F1.

---

### F3. Marcar tarefa como concluída
**História:** Como estudante, quero marcar uma tarefa como concluída, para que
ela saia da lista de pendências.

**Critérios de aceitação observáveis:**
- Ao clicar em "concluir", o status da tarefa muda para "concluída" no MySQL.
- A tarefa sai dos grupos de pendência do painel e passa a aparecer numa lista
  de concluídas.
- A ação é persistente: recarregar a página mantém o status.
- A conclusão é local (não sincroniza de volta com SUAP/Moodle) — comportamento
  explicitamente documentado.

**Dependência:** F1 e F2.

---

### F4. Filtro por disciplina
**História:** Como estudante, quero filtrar as tarefas por disciplina, para
focar no que é de uma matéria específica.

**Critérios de aceitação observáveis:**
- O painel oferece uma lista de disciplinas presentes nas tarefas importadas.
- Ao selecionar uma disciplina, apenas tarefas dela são exibidas.
- Ao limpar o filtro, todas as tarefas voltam a aparecer.
- O filtro combina com os grupos de prazo de F2 (ex.: "vence hoje" dentro da
  disciplina X).

**Dependência:** F1 e F2.

---

### F5. Reimportar tarefas (atualização manual)
**História:** Como estudante, quero acionar uma nova importação, para que
tarefas recém-publicadas pelo professor apareçam no sistema.

**Critérios de aceitação observáveis:**
- Existe um botão "Atualizar tarefas" que dispara o conector de F1.
- Tarefas já existentes não são duplicadas (chave de deduplicação por
  identificador da fonte).
- Tarefas novas são inseridas; tarefas removidas na fonte não apagam o status
  local de concluída.
- Após a reimportação, o painel reflete o estado atualizado.

**Dependência:** F1.

---

## 5. Funcionalidades futuras (fora do MVP)

- Login próprio ou SSO via Moodle (substituindo o identificador simples).
- Notificação por e-mail ou push (H3 confirmou que painel basta no MVP).
- Sincronização bidirecional (marcar concluída refletir no Moodle/SUAP) — exige
  permissão de escrita inexistente hoje.
- Histórico e estatísticas (taxa de conclusão, atrasos por disciplina).
- Multiusuário com perfis (professor/coordenador).
- Aplicativo mobile nativo — web já atende.

---

## 6. Dependências críticas (em ordem)

1. **Decisão de autenticação** (login próprio / SSO Moodle / identificador
   simples) — MVP roda com identificador simples.
2. **Confirmação da fonte de tarefas** (SUAP ou Moodle) e obtenção de
   credencial de teste — bloqueia F1, que bloqueia todo o resto.
3. **Ambiente PHP + MySQL** configurado — pré-requisito técnico.
4. **Chave de deduplicação** definida junto com F1 — necessária para F5.

> Risco principal: se a fonte de tarefas não for confirmada na primeira semana,
> o MVP inteiro fica em risco. F1 deve ser validada antes de construir o painel.

---

## 7. Etapas de desenvolvimento sugeridas (semestre)

| Semana | Tarefa | Entregável |
|---|---|---|
| 1–2 | Verificar documentação da API (SUAP/Moodle), confirmar acesso a tarefas | Documento de verificação + dados mock |
| 3–4 | Configurar PHP + MySQL + identificação do estudante | Estrutura base rodando |
| 5–6 | Conector de importação (F1) | Dados reais no MySQL |
| 7–8 | Painel (F2) + concluir (F3) + filtro (F4) | Funcionalidade principal completa |
| 9–10 | Reimportação (F5), tratamento de erros, demonstração | Versão entregável |