# WIREFRAMES.md — Representação visual das telas

Esboços das quatro telas/áreas descritas em `NAVEGACAO.md` (seções 4.1 a 4.4).
São representações em texto, para orientar o HTML/CSS do MVP — não são código
nem telas adicionais. Os textos exibidos nos esboços repetem as mensagens do
documento de navegação.

## Legenda

| Símbolo | Significado |
|---|---|
| `[ texto ]` | campo ou botão |
| `┌──┐` | cartão, faixa ou grupo |
| `┆ ┆` / `...` | conteúdo repetido ou omitido |
| `✓` | mensagem de sucesso |
| `!` | mensagem de erro |
| `(desabilitado)` | botão sem clique durante o envio |

Dados fictícios usados nos exemplos: matrícula `202412345`, tarefas
"Título da tarefa" e "Outra tarefa". Nenhum dado real ou credencial aparece.

---

## 1. Identificação do estudante (`NAVEGACAO.md` §4.1)

### 1.1 Celular — estado inicial

```text
┌───────────────────────────────┐
│ Meus prazos                   │
│                               │
│ Informe sua matrícula para    │
│ ver os prazos.                │
│                               │
│ Matrícula                     │
│ [                           ] │
│ [       Ver tarefas         ] │
└───────────────────────────────┘
```

### 1.2 Computador — estado inicial

```text
┌───────────────────────────────────────────────────────────┐
│ Meus prazos                                               │
│                                                           │
│ Informe sua matrícula para ver os prazos.                 │
│ Matrícula [____________]  [Ver tarefas]                   │
└───────────────────────────────────────────────────────────┘
```

### 1.3 Estados

Carregamento — o botão muda de texto e não aceita novo clique:

```text
┌───────────────────────────────┐
│ Matrícula                     │
│ [ 202412345                 ] │
│ [     Carregando...         ] │  (desabilitado)
└───────────────────────────────┘
```

Erro — mensagem acima do campo; o valor digitado é mantido:

```text
┌───────────────────────────────┐
│ ! Matrícula inválida. Use     │
│   somente números.            │
│                               │
│ Matrícula                     │
│ [ 123abc                    ] │
│ [       Ver tarefas         ] │
└───────────────────────────────┘
```

Lista vazia: não se aplica — sem matrícula válida, nada é consultado.
Sucesso: o esboço da seção 2 aparece abaixo desta faixa.

---

## 2. Painel de prazos (`NAVEGACAO.md` §4.2)

### 2.1 Celular — com tarefas

```text
┌───────────────────────────────┐
│ Meus prazos                   │
│ Matrícula [ 202412345 ]       │
│ [ Atualizar tarefas ]         │
│ (mensagem: ver seção 3)       │
│ Disciplina [ Todas         ▾] │
│ [Filtrar] [Limpar filtro]     │
├───────────────────────────────┤
│ VENCE HOJE                    │
│ ┌───────────────────────────┐ │
│ │ Título da tarefa          │ │
│ │ Disciplina · 27/11        │ │
│ │ [Concluir]                │ │
│ └───────────────────────────┘ │
├───────────────────────────────┤
│ VENCE EM ATÉ 3 DIAS           │
│ ┌───────────────────────────┐ │
│ │ Outra tarefa              │ │
│ │ Disciplina · 29/11        │ │
│ │ [Concluir]                │ │
│ └───────────────────────────┘ │
├───────────────────────────────┤
│ DEMAIS PENDENTES              │
│ ...                           │
├───────────────────────────────┤
│ ATRASADAS                     │
│ ...                           │
├───────────────────────────────┤
│ CONCLUÍDAS (ver seção 4)      │
│ ...                           │
└───────────────────────────────┘
```

### 2.2 Computador — com tarefas

```text
┌──────────────────────────────────────────────────────────────────────┐
│ Meus prazos                                                          │
│ Matrícula [202412345]  [Ver tarefas]  [Atualizar tarefas]            │
│ (mensagem: ver seção 3)                                              │
│ Disciplina [ Todas ▾ ]  [Filtrar]  [Limpar filtro]                   │
├───────────────────────────────────┬──────────────────────────────────┤
│ VENCE HOJE                        │ VENCE EM ATÉ 3 DIAS              │
│ ┌───────────────────────────────┐ │ ┌──────────────────────────────┐ │
│ │ Título da tarefa              │ │ │ Outra tarefa                 │ │
│ │ Disciplina · 27/11            │ │ │ Disciplina · 29/11           │ │
│ │ [Concluir]                    │ │ │ [Concluir]                   │ │
│ └───────────────────────────────┘ │ └──────────────────────────────┘ │
├───────────────────────────────────┼──────────────────────────────────┤
│ DEMAIS PENDENTES                  │ ATRASADAS                        │
│ ...                               │ ...                              │
├───────────────────────────────────┴──────────────────────────────────┤
│ CONCLUÍDAS (ver seção 4)                                             │
│ ...                                                                  │
└──────────────────────────────────────────────────────────────────────┘
```

### 2.3 Estados

Carregamento — só o botão acionado muda:

```text
┌───────────────────────────────┐
│ [     Atualizando...        ] │  (desabilitado)
│ ┌───────────────────────────┐ │
│ │ Título da tarefa          │ │
│ │ [     Concluindo...      ] │ │  (desabilitado)
│ └───────────────────────────┘ │
└───────────────────────────────┘
```

Lista vazia — banco sem tarefas:

```text
┌───────────────────────────────┐
│ Nenhuma tarefa importada      │
│ ainda.                        │
│ [ Atualizar tarefas ]         │
└───────────────────────────────┘
```

Lista vazia — filtro sem resultado:

```text
┌───────────────────────────────┐
│ Nenhuma tarefa desta          │
│ disciplina.                   │
│ [Limpar filtro]               │
└───────────────────────────────┘
```

Grupo sem itens (dentro de qualquer grupo):

```text
│ Nenhuma tarefa neste grupo.   │
```

Sucesso — grupos preenchidos, como em 2.1; o item concluído aparece em
"Concluídas" depois do retorno (seção 4).

Erro — faixa no topo e grupos intactos:

```text
┌───────────────────────────────┐
│ ! Não foi possível atualizar  │
│   as tarefas...               │
├───────────────────────────────┤
│ VENCE HOJE                    │
│ ┌───────────────────────────┐ │
│ │ Título da tarefa (intacta)│ │
│ └───────────────────────────┘ │
└───────────────────────────────┘
```

---

## 3. Faixa de mensagens (`NAVEGACAO.md` §4.3)

Fica sempre acima dos grupos, com a mesma largura do painel. Aparece depois do
redirecionamento; durante o `POST`, quem muda é o botão de origem (seção 2.3).

Sucesso na importação:

```text
┌──────────────────────────────────────────┐
│ ✓  3 tarefas importadas.                 │
└──────────────────────────────────────────┘
```

Fonte vazia:

```text
┌──────────────────────────────────────────┐
│ ✓  Nenhuma tarefa encontrada na fonte.   │
└──────────────────────────────────────────┘
```

Erro na importação (com nova tentativa manual):

```text
┌──────────────────────────────────────────┐
│ !  Não foi possível atualizar as         │
│    tarefas. Nenhuma alteração foi salva. │
│    [ Atualizar tarefas ]                 │
└──────────────────────────────────────────┘
```

Sucesso na conclusão:

```text
┌──────────────────────────────────────────┐
│ ✓  Tarefa concluída.                     │
└──────────────────────────────────────────┘
```

Erro na conclusão:

```text
┌──────────────────────────────────────────┐
│ !  Não foi possível concluir a tarefa.    │
└──────────────────────────────────────────┘
```

Não há esboço de "carregamento" nem de "lista vazia" nesta faixa: a mensagem
só existe como retorno de uma ação.

---

## 4. Lista de concluídas (`NAVEGACAO.md` §4.4)

Seção final do painel, com o mesmo aspecto em celular e computador.

Com itens:

```text
┌───────────────────────────────┐
│ CONCLUÍDAS                    │
│ ┌───────────────────────────┐ │
│ │ Título da tarefa          │ │
│ │ Disciplina · 27/11        │ │
│ └───────────────────────────┘ │
│ A conclusão é registrada      │
│ apenas neste painel e não    │
│ altera SUAP/Moodle.           │
└───────────────────────────────┘
```

Lista vazia:

```text
┌───────────────────────────────┐
│ CONCLUÍDAS                    │
│ ┌ - - - - - - - - - - - - - ┐ │
│ │ Nenhuma tarefa concluída  │ │
│ │ ainda.                    │ │
│ └ - - - - - - - - - - - - - ┘ │
└───────────────────────────────┘
```

Com filtro ativo (o filtro também vale para concluídas):

```text
┌───────────────────────────────┐
│ CONCLUÍDAS · filtro ativo     │
│ [Limpar filtro]               │
│ ┌───────────────────────────┐ │
│ │ Título da tarefa          │ │
│ └───────────────────────────┘ │
└───────────────────────────────┘
```

Carregamento: herda o painel — o item só aparece aqui após o redirecionamento.
Erro: a lista permanece como estava e a faixa da seção 3 mostra o motivo.
Não há botão "reabrir" (fora do MVP).

---

## 5. Conferência

- [x] Há esboço para cada uma das quatro áreas de `NAVEGACAO.md` (4.1 a 4.4).
- [x] Os estados de carregamento, lista vazia, sucesso e erro aparecem nos
      esboços onde `NAVEGACAO.md` os define.
- [x] As mensagens dos esboços coincidem com as mensagens de `NAVEGACAO.md`.
- [x] Há versão de celular e de computador para identificação e painel.
- [x] Nenhuma credencial, token ou dado real foi usado nos exemplos.
