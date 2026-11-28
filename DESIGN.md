# DESIGN.md — Desenho simples, adequado a celular e computador

Proposta visual para as telas descritas em `NAVEGACAO.md`, limitada ao MVP de
`PRODUCT.md`. Usa apenas HTML5, CSS3 e JavaScript vanilla: sem framework, CDN,
ícones externos ou biblioteca de carregamento.

## 1. Princípios

- **Uma página, muitos estados:** toda a navegação acontece em `index.php`;
  `atualizar.php` e `concluir.php` só recebem `POST` e redirecionam de volta.
- **Mobile-first:** o layout nasce em uma coluna e ganha duas colunas apenas
  em telas maiores. O mesmo HTML serve para celular e computador.
- **Legibilidade primeiro:** texto com contraste suficiente, tamanho base de
  16 px, alvos de toque com pelo menos 44 px de altura e foco visível.
- **Cor nunca é o único sinal:** cada grupo de prazo tem título em texto,
  além da cor. Mensagens de sucesso e erro trazem texto e um símbolo (`✓`/`!`).
- **Sem dados sensíveis na tela:** nenhuma credencial, token ou detalhe
  técnico de erro é exibido; texto vindo da fonte é escapado.

## 2. Esqueleto da página

Elementos semânticos: `<header>` (identificação e ações), `<main>` (grupos),
`<section>` por grupo, `<ul>`/`<li>` para as tarefas e `<div role="status">`
para mensagens.

### Celular (largura aproximada de 360 px)

```text
┌────────────────────────────┐
│ Meus prazos                │
│ Matrícula [____________]   │
│ [Ver tarefas]              │
│ [Atualizar tarefas]        │
│ ┌─ mensagem ─────────────┐ │
│ │ ✓ 3 tarefas importadas.│ │
│ └────────────────────────┘ │
│ Disciplina [ Todas      ▾] │
│ [Filtrar] [Limpar filtro]  │
├────────────────────────────┤
│ VENCE HOJE                 │
│ ┌────────────────────────┐ │
│ │ Título da tarefa       │ │
│ │ Disciplina · 27/11     │ │
│ │ [Concluir]             │ │
│ └────────────────────────┘ │
│ VENCE EM ATÉ 3 DIAS        │
│ (itens)                    │
│ DEMAIS PENDENTES           │
│ (itens)                    │
│ ATRASADAS                  │
│ (itens)                    │
│ CONCLUÍDAS                 │
│ (itens)                    │
└────────────────────────────┘
```

### Computador (1366 × 768, conteúdo centralizado)

```text
┌──────────────────────────────────────────────────────────────────┐
│ Meus prazos                                                      │
│ Matrícula [________] [Ver tarefas] [Atualizar tarefas]           │
│ ┌─ mensagem: ✓ 3 tarefas importadas. ─────────────────────────┐  │
│ └─────────────────────────────────────────────────────────────┘  │
│ Disciplina [ Todas ▾ ] [Filtrar] [Limpar filtro]                 │
├──────────────────────────────┬───────────────────────────────────┤
│ VENCE HOJE                   │ VENCE EM ATÉ 3 DIAS               │
│ [ cartão da tarefa ]         │ [ cartão da tarefa ]              │
├──────────────────────────────┼───────────────────────────────────┤
│ DEMAIS PENDENTES             │ ATRASADAS                         │
│ [ cartão da tarefa ]         │ [ cartão da tarefa ]              │
├──────────────────────────────┴───────────────────────────────────┤
│ CONCLUÍDAS                                                       │
│ [ cartão da tarefa ]                                             │
└──────────────────────────────────────────────────────────────────┘
```

## 3. Tokens visuais

| Token CSS | Valor sugerido | Uso |
|---|---|---|
| `--fundo` | `#f7f7f5` | fundo da página |
| `--superficie` | `#ffffff` | cartões, faixa de mensagem, campos |
| `--texto` | `#1f2328` | títulos e textos principais |
| `--secundario` | `#57606a` | disciplina e prazo |
| `--borda` | `#d8d8d4` | contorno de cartões e campos |
| `--foco` | `#0b5fff` | contorno de foco (`outline`) |
| `--sucesso` | `#1b6b3a` | mensagem de sucesso e selo de concluída |
| `--erro` | `#b3261e` | mensagem de erro e grupo "Atrasadas" |
| `--aviso` | `#8a5600` | "Vence hoje" |
| `--info` | `#0b5fff` | "Vence em até 3 dias" |

Cada cor de grupo aparece como uma faixa fina à esquerda do título do grupo e
como texto do título — nunca apenas como fundo do cartão.

## 4. Componentes e estados

| Componente | Regra visual | Estados |
|---|---|---|
| `.campo` e `.filtro_disciplina` | rótulo visível acima, altura mínima 44 px, borda de 1 px | normal, foco (`outline` de 2 px), desabilitado |
| `.botao` | fundo sólido, cantos arredondados, texto curto; no celular ocupa a largura disponível | normal, `:hover`, `:focus-visible`, `:disabled` com opacidade reduzida |
| `.grupo_prazos` | título em maiúsculas, faixa colorida à esquerda, cartões empilhados | com itens / sem itens ("Nenhuma tarefa neste grupo.") |
| `.item_tarefa` | cartão com título em negrito, linha "disciplina · prazo" e botão **Concluir** | pendente, concluindo, concluído (sem botão) |
| `.mensagem_sucesso` | fundo claro, texto verde, símbolo `✓`, `role="status"` | aparece após o redirecionamento |
| `.mensagem_erro` | fundo claro, texto vermelho, símbolo `!`, `role="alert"` | aparece após o redirecionamento |
| `.estado_vazio` | caixa com borda tracejada, texto amigável e ação relacionada | banco vazio / filtro vazio / sem concluídas |
| `.carregando` | botão desabilitado com texto "Atualizando..." ou "Concluindo..." e `aria-busy="true"` | durante o `POST`, sem rotação ou animação externa |

Textos dos estados seguem exatamente `NAVEGACAO.md`: "Nenhuma tarefa
importada ainda.", "Nenhuma tarefa desta disciplina.", "Nenhuma tarefa
concluída ainda.", "3 tarefas importadas.", "Não foi possível atualizar as
tarefas. Nenhuma alteração foi salva." etc.

## 5. Responsividade

- Base: uma coluna, `padding: 16px`, `gap: 12px`, largura total até 360 px.
- A partir de `760px`: conteúdo com `max-width: 960px` centralizado, cabeçalho
  em linha e grupos em grade de duas colunas (`gap: 16px`).
- A partir de `1100px`: mantém os 960 px centrais; não estica os cartões.
- Títulos longos quebram linha (`overflow-wrap: anywhere`); sem rolagem
  horizontal.
- Campos e botões ocupam 100% da largura no celular e voltam ao tamanho do
  conteúdo no computador.
- A ordem dos grupos é a mesma nas duas larguras: hoje, até 3 dias, demais,
  atrasadas, concluídas.
- Sem tabelas de dados e sem menus escondidos: o estudante vê as ações
  principais sem precisar abrir nada.

## 6. Esqueleto de CSS sugerido

```css
:root {
    --fundo: #f7f7f5;
    --superficie: #ffffff;
    --texto: #1f2328;
    --secundario: #57606a;
    --borda: #d8d8d4;
    --foco: #0b5fff;
    --sucesso: #1b6b3a;
    --erro: #b3261e;
    --aviso: #8a5600;
}
body {
    margin: 0;
    padding: 16px;
    background: var(--fundo);
    color: var(--texto);
    font: 16px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif;
}
.painel { margin: 0 auto; }
.cabecalho, .filtro { display: grid; gap: 12px; margin-bottom: 16px; }
.grupos { display: grid; gap: 16px; }
.grupo_prazos { margin-top: 24px; }
.item_tarefa {
    background: var(--superficie);
    border: 1px solid var(--borda);
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}
.item_tarefa__detalhe { color: var(--secundario); }
.botao { min-height: 44px; padding: 8px 16px; }
.botao:disabled { opacity: 0.6; cursor: not-allowed; }
:focus-visible { outline: 2px solid var(--foco); outline-offset: 2px; }
@media (min-width: 760px) {
    body { padding: 24px; }
    .painel { max-width: 960px; }
    .cabecalho { grid-template-columns: 1fr auto auto auto; align-items: end; }
    .filtro { display: flex; align-items: end; }
    .grupos { grid-template-columns: 1fr 1fr; }
}
```

O JavaScript vanilla fica limitado a desabilitar o botão clicado e trocar o
texto para "Atualizando..." / "Concluindo..." no envio. A persistência e o
texto das mensagens continuam no servidor; nada de status em `localStorage`.

## 7. Acessibilidade e segurança na apresentação

- `<html lang="pt-BR">`, `<meta charset="utf-8">` e
  `<meta name="viewport" content="width=device-width, initial-scale=1">`.
- Cada `<input>`/`<select>` tem `<label>` associado.
- Mensagens usam `role="status"` (sucesso) ou `role="alert"` (erro) e ficam no
  topo do painel, antes dos grupos.
- Navegação por teclado alcança matrícula, filtro, atualizar e concluir, com
  foco sempre visível.
- Texto de tarefa vindo da fonte é escapado com `htmlspecialchars()`; um
  `<script>` na fixture aparece como texto.
- Sem CDN, sem fontes externas, sem ícones baixados e sem credenciais no HTML.

## 8. Verificação do desenho

- Abrir `index.php` em 360 px e em 1366 × 768: sem rolagem horizontal e com
  todos os grupos visíveis.
- Percorrer os estados de `NAVEGACAO.md`: carregamento, lista vazia, sucesso e
  erro devem ser reconhecíveis sem depender só da cor.
- Confirmar que o foco aparece ao navegar com `Tab` e que os botões têm pelo
  menos 44 px de altura no celular.
- Confirmar que nenhuma biblioteca, credencial ou dado real foi adicionado aos
  arquivos do projeto.
