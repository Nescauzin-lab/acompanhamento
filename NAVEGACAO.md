# NAVEGACAO.md — Telas e fluxo principal do usuário

Este documento descreve a navegação do MVP definido em `PRODUCT.md` (F1 a F5).
Serve de referência para implementar `index.php`, `atualizar.php` e `concluir.php`.

## 1. Limites da navegação

- O usuário é apenas o estudante acompanhando as próprias tarefas.
- **Não há** tela de login, cadastro, recuperação de senha, confirmação de
  conclusão, notificação, estatística ou sincronização de volta com SUAP/Moodle.
- A matrícula é um **identificador de teste**, não uma credencial de acesso.
  Ainda assim, toda consulta e toda atualização no banco filtra pelo
  `student_id` correspondente à matrícula informada.
- `atualizar.php` e `concluir.php` são destinos de `POST` que redirecionam de
  volta ao painel; não são telas isoladas.
- `tests/conexao_teste.php` e `tests/prazos_teste.php` são páginas de
  verificação técnica, fora do fluxo do estudante.

## 2. Mapa das telas

| # | Tela / área da tela | Arquivo | Papel no fluxo |
|---|---|---|---|
| 1 | Identificação do estudante (faixa no topo) | `index.php` | informar a matrícula e carregar o painel |
| 2 | Painel de prazos | `index.php` | mostrar os grupos, filtrar e disparar ações |
| 3 | Faixa de mensagens | `index.php` (retorno de `atualizar.php` e `concluir.php`) | informar sucesso ou erro da importação/conclusão |
| 4 | Lista de concluídas (seção do painel) | `index.php` | mostrar as tarefas marcadas localmente |

O MVP tem, portanto, **uma página de usuário** (`index.php`). As demais
"telas" são áreas dessa mesma página, com estados próprios.

## 3. Fluxo principal

```text
[abre index.php]
   |
   +-- sem matrícula --> "Informe sua matrícula para ver os prazos."
   |                     campo "Matrícula" + botão "Ver tarefas" ---+
   |                                                                |
   +-- com matrícula <----------------------------------------------+
   |
   v
[Painel lê o MySQL filtrando por student_id]
   |
   +-- banco vazio --> "Nenhuma tarefa importada ainda." --> [Atualizar tarefas]
   |
   +-- com dados -->
        [ grupos de prazo + filtro por disciplina ]
             |
             +-- "Atualizar tarefas" --> POST atualizar.php
             |                          -> conector (F1/F5) -> MySQL
             |                          -> volta ao painel com mensagem
             |
             +-- "Concluir" ----------> POST concluir.php (id + matrícula)
                                        -> status "concluida" no MySQL
                                        -> volta ao painel com mensagem
```

Passos detalhados:

1. O estudante abre `index.php`. Se ainda não informou a matrícula, vê apenas
   a faixa de identificação.
2. Informa a matrícula (somente números) e clica em **Ver tarefas**. O painel
   carrega as tarefas já gravadas no MySQL, filtradas pelo estudante.
3. Se o banco estiver vazio, o painel mostra **Nenhuma tarefa importada ainda**
   e oferece **Atualizar tarefas**.
4. **Atualizar tarefas** dispara o conector (F1) e grava no MySQL sem duplicar
   tarefas (F5). Ao voltar, a faixa de mensagens diz quantas tarefas foram
   importadas, ou explica o erro sem gravar registro inválido.
5. O painel exibe, nesta ordem: **Vence hoje**, **Vence em até 3 dias**,
   **Demais pendentes**, **Atrasadas** e **Concluídas**.
6. O filtro por disciplina (F4) reduz todos os grupos, inclusive Concluídas.
   **Limpar filtro** restaura todas as disciplinas.
7. **Concluir** (F3) muda o status no MySQL. Depois do redirecionamento, o item
   sai dos grupos de pendência e aparece em **Concluídas**. Recarregar a página
   mantém o status.
8. Uma tarefa removida na fonte continua no MySQL com o status local intacto
   (o conector nunca apaga registros locais).

## 4. Detalhamento por tela

### 4.1 Identificação do estudante

| Item | Definição |
|---|---|
| **Campos** | `matricula`: texto obrigatório, somente dígitos; começa vazio e pode ser alterado a cada visita. |
| **Botões** | **Ver tarefas** (envia `GET` para `index.php` com a matrícula). Não há botão "Entrar" ou "Sair". |
| **Mensagens** | Inicial: "Informe sua matrícula para ver os prazos." Inválida: "Matrícula inválida. Use somente números." |
| **Carregamento** | Enquanto o envio é processado: botão desabilitado com o texto "Carregando...". |
| **Lista vazia** | Não se aplica: sem matrícula válida, nenhuma consulta ao banco é feita. |
| **Sucesso** | O painel abaixo da faixa passa a exibir os grupos daquela matrícula. |
| **Erro** | Mensagem acima do campo, sem detalhe técnico; o valor digitado permanece no campo para correção. |

A matrícula informada acompanha o filtro e o formulário de conclusão (como
campo oculto nos `POST`), para que todas as ações continuem no mesmo estudante.

### 4.2 Painel de prazos

| Item | Definição |
|---|---|
| **Campos** | `disciplina`: lista com "Todas as disciplinas" mais as disciplinas distintas presentes nas tarefas importadas. `matricula` permanece como campo oculto nos formulários. |
| **Botões** | **Filtrar**, **Limpar filtro**, **Atualizar tarefas** e um **Concluir** por tarefa pendente. |
| **Mensagens** | Títulos dos grupos: "Vence hoje", "Vence em até 3 dias", "Demais pendentes", "Atrasadas", "Concluídas". Cada item mostra título, disciplina e prazo em `dd/mm/yyyy`. Rodapé: "A conclusão é registrada apenas neste painel e não altera SUAP/Moodle." |
| **Carregamento** | Ao atualizar: botão **Atualizar tarefas** vira "Atualizando..." e fica desabilitado. Ao concluir: apenas o botão daquele item vira "Concluindo..." e fica desabilitado. Sem spinner de biblioteca externa. |
| **Lista vazia** | Sem tarefas no banco: "Nenhuma tarefa importada ainda." com destaque para **Atualizar tarefas**. Com filtro sem resultado: "Nenhuma tarefa desta disciplina." com **Limpar filtro**. Grupos sem itens recebem "Nenhuma tarefa neste grupo." |
| **Sucesso** | Grupos preenchidos com título, disciplina e prazo legíveis; itens recém-concluídos aparecem em "Concluídas" após o retorno. |
| **Erro** | Faixa de mensagens no topo; o restante do painel continua íntegro (sem tabela quebrada nem erro PHP na tela). Nenhuma alteração inválida é gravada. |

Regras de classificação: "Vence hoje" = prazo para o dia atual; "Vence em até
3 dias" = prazo futuro dentro dos próximos três dias; "Demais pendentes" =
prazo futuro além disso; "Atrasadas" = prazo passado com status `pendente`.
Itens `concluida` nunca entram nos grupos de pendência. Todo texto vindo do
banco ou da API é escapado com `htmlspecialchars()` antes de ser exibido.

### 4.3 Faixa de mensagens (resultado das ações)

| Item | Definição |
|---|---|
| **Campos** | Nenhum campo de entrada. A matrícula e o filtro são preservados na volta ao painel. |
| **Botões** | No erro de importação: **Atualizar tarefas** (nova tentativa manual, sem repetição automática). Nos demais casos, nenhum botão adicional. |
| **Mensagens** | Importação: "3 tarefas importadas." / "Nenhuma tarefa encontrada na fonte." / "Não foi possível atualizar as tarefas. Nenhuma alteração foi salva." Conclusão: "Tarefa concluída." / "Não foi possível concluir a tarefa." |
| **Carregamento** | A mensagem só aparece depois do redirecionamento; durante a ação, o estado de carregamento é o do botão que a disparou. |
| **Lista vazia** | Não se aplica. Se a fonte estiver vazia, a mensagem é "Nenhuma tarefa encontrada na fonte." e o painel permanece com seus registros anteriores. |
| **Sucesso** | Mensagem curta e positiva, com texto fixo gerado no servidor; a contagem de tarefas vem do resultado da importação. |
| **Erro** | Mensagem amigável; detalhes técnicos ficam apenas no log do XAMPP. Nunca se repete texto bruto da API na tela. |

A volta ao painel usa um código curto de resultado (por exemplo
`resultado=importadas`), convertido em texto fixo pelo servidor. Não se confia
em mensagens recebidas pela URL, e não há `retry` em loop contra a API.

### 4.4 Lista de concluídas

| Item | Definição |
|---|---|
| **Campos** | Nenhum. Se houver filtro ativo, a lista de concluídas também obedece à disciplina escolhida (F4). |
| **Botões** | **Limpar filtro** quando uma disciplina estiver selecionada. Não há botão "reabrir" (fora do MVP). |
| **Mensagens** | Título "Concluídas"; vazio: "Nenhuma tarefa concluída ainda."; rodapé com o aviso de que a conclusão não é sincronizada. |
| **Carregamento** | Herda o estado do painel: enquanto uma conclusão é processada, a lista só é atualizada depois do redirecionamento. |
| **Lista vazia** | "Nenhuma tarefa concluída ainda." dentro da seção, sem afetar os outros grupos. |
| **Sucesso** | O item concluído aparece aqui com título, disciplina e prazo, e permanece após recarregar a página. |
| **Erro** | Se a conclusão falhar, a lista permanece como estava e a faixa de mensagens explica o motivo. |

## 5. Regras de navegação e persistência

- `index.php` responde a `GET` com matrícula e disciplina; `atualizar.php` e
  `concluir.php` aceitam somente `POST` e redirecionam de volta ao painel
  (`header('Location: ...'); exit;`), evitando reenvio ao recarregar.
- Acessar `concluir.php` por `GET` não altera nenhum registro.
- Toda atualização inclui o `student_id` da matrícula atual; um `id` de outra
  matrícula não altera linha alguma e gera mensagem de erro.
- O status `pendente`/`concluida` fica no MySQL; nada é gravado em
  `localStorage` e não há sessão de login.
- Importações repetidas não duplicam tarefas; a chave é
  `(student_id, id_fonte)` e o `status` local nunca é sobrescrito.
- Sem e-mail, push, filtro fora de disciplina, estatísticas ou telas novas:
  qualquer necessidade dessas deve passar por uma atualização de `PRODUCT.md`.

## 6. Conferência rápida dos estados

| Tela | Carregamento | Lista vazia | Sucesso | Erro |
|---|---|---|---|---|
| Identificação | "Carregando..." | Não se aplica | Painel aparece | "Matrícula inválida..." |
| Painel | "Atualizando..." / "Concluindo..." | "Nenhuma tarefa importada ainda." / "Nenhuma tarefa desta disciplina." | Grupos e Concluídas preenchidos | Faixa no topo, painel íntegro |
| Faixa de mensagens | Estado do botão de origem | Não se aplica | "Tarefas importadas." / "Tarefa concluída." | "Não foi possível..." |
| Concluídas | Herda o painel | "Nenhuma tarefa concluída ainda." | Item aparece e persiste | Lista inalterada |
