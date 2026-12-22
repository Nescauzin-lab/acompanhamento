# DESIGN.md — Guia visual do sistema

Guia de estilo para as páginas do sistema **Controle**. O objetivo é manter consistência visual e de comportamento no desktop e no celular.

Use HTML5, CSS3 e JavaScript vanilla. Não usar framework CSS/JS, CDN de UI, ícones externos ou biblioteca de componentes. A base compartilhada fica em `css/style.css`.

## 1. Princípios

- **Mobile-first:** layout nasce em uma coluna e se adapta para telas maiores. O mesmo HTML serve para celular e computador.
- **Consistência:** novas páginas devem reutilizar os tokens, classes e padrões deste documento.
- **Legibilidade:** texto com contraste suficiente, base de 16 px, espaçamento confortável e conteúdo centralizado (`max-width`).
- **Acessibilidade:** rótulos visíveis, foco visível, área de toque mínima de 44 px, navegação por teclado e mensagens com `role="status"`/`role="alert"`.
- **Segurança na interface:** não exibir credenciais, tokens ou detalhes técnicos de erro. Escapar com `htmlspecialchars()` todo texto vindo do usuário/banco/API.
- **Progressivo:** o conteúdo principal funciona sem JavaScript; JS só melhora interação (validação, calendário, estados de carregamento).

## 2. Arquivos base

| Arquivo | Papel |
|---|---|
| `css/style.css` | Base compartilhada: tokens, reset leve, tipografia, container, topo, cards, formulários, botões, alertas, responsividade. |
| `index.php` | Painel protegido (pós-login). Usa `css/style.css` + estilos específicos do painel no próprio arquivo (calendário/grupos). |
| `login.php` | Página pública de autenticação. Usa apenas `css/style.css`. |
| `quem-somos.php` | Página pública institucional. Usa apenas `css/style.css`. |
| `como-chegar.php` | Página pública institucional. Usa apenas `css/style.css`. |

Regra para novas páginas: incluir `<link rel="stylesheet" href="css/style.css">` e reutilizar as classes abaixo antes de criar CSS novo.

## 3. Tokens visuais

Definidos em `:root` no `css/style.css` (e espelhados no painel).

| Token | Valor | Uso |
|---|---|---|
| `--fundo` | `#f7f7f5` | fundo da página |
| `--superficie` | `#ffffff` | cartões, campos, barras |
| `--texto` | `#1f2328` | texto principal |
| `--secundario` | `#57606a` | texto de apoio |
| `--borda` | `#d8d8d4` | bordas |
| `--foco` | `#0b5fff` | contorno de foco |
| `--sucesso` | `#1b6b3a` | sucesso |
| `--erro` | `#b3261e` | erro / atraso |
| `--aviso` | `#8a5600` | vence hoje |
| `--info` | `#0b5fff` | vence em breve / ação |
| `--raio` | `12px` | cantos de cartões |

Cor nunca é o único sinal: mensagens trazem texto + símbolo (`!`/`✓`); grupos de prazo trazem título textual.

## 4. Responsividade (desktop e mobile)

Breakpoints usados:

- **Base (mobile):** até 759 px. Uma coluna, `padding: 16px`, botões/campos com largura total quando apropriado, navegação podendo quebrar linha.
- **`@media (min-width: 760px)`:** `padding: 24px`, containers centralizados, cabeçalhos/formulários em linha quando fizer sentido.
- **`@media (max-width: 420px)`:** ajustes finos (título menor, padding reduzido no card, navegação ocupa largura total).

Regras:
- Conteúdo centralizado: `.container` (`max-width: 960px`), `.container--medio` (`860px`), `.container--estreito` (`480px`, login).
- Sem rolagem horizontal. Textos longos usam `overflow-wrap: anywhere`.
- Alvos de toque: botões/inputs com `min-height: 44px`.
- No celular, formulários empilham; no desktop, podem usar grid/linha.
- Testar cada página em **390x844** (mobile) e **1366x768** (desktop).

## 5. Estrutura por tipo de página

### 5.1 Página pública (login / quem somos / como chegar)

```html
<body>
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
  <div class="container container--medio"><!-- ou --estreito no login -->
    <header class="topo">
      <a class="marca" href="...">Controle</a>
      <nav class="nav" aria-label="Navegação principal">...</nav>
    </header>
    <main id="conteudo-principal" class="card" tabindex="-1">...</main>
  </div>
</body>
```

- Login usa `.auth-wrap` + `.container--estreito` para centralizar verticalmente.
- Páginas públicas mostram links para `Quem somos`, `Como chegar` e `Entrar`/`Painel`/`Sair` conforme sessão.
- Marcar página atual com `aria-current="page"`.

### 5.2 Página protegida (painel)

- Exige `exigir_login()` no topo do PHP.
- Mostra barra do usuário autenticado (nome/e-mail) e ação `Sair`.
- Mantém o padrão visual do sistema (tokens, botões, campos, alertas, bordas, foco).
- Pode ter CSS específico do módulo, mas sem quebrar o base.

## 6. Componentes

| Componente | Classe/estrutura | Uso |
|---|---|---|
| Link de pulo | `.skip-link` | Primeiro elemento focável; leva ao `#conteudo-principal`. |
| Topo | `.topo`, `.marca`, `.nav` | Cabeçalho com nome do sistema e navegação. |
| Card | `.card` | Bloco principal de conteúdo. |
| Títulos | `.pagina-titulo`, `.pagina-subtitulo`, `.secao-titulo` | Hierarquia visual. |
| Campo | `.campo` + `label` + `input/select` | Label acima, altura mínima 44 px, borda visível. |
| Ajuda | `.ajuda-campo` | Texto auxiliar abaixo do campo. |
| Botão primário | `.botao` / `.botao--bloco` | Ação principal. |
| Botão secundário | `.botao .botao--secundario` | Ação alternativa. |
| Alerta | `.alerta.alerta--erro` / `.alerta--sucesso` | Mensagem com ícone textual e `role`. |
| Bloco informativo | `.bloco-info` | Conteúdo institucional em páginas públicas. |
| Rodapé textual | `.rodape-pagina` | Observação discreta. |

### Estados

- Foco: `:focus-visible` com contorno azul de 3 px.
- Botão desabilitado: opacidade reduzida, cursor `not-allowed`, texto de carregamento quando aplicável.
- Erro de formulário: alerta vermelho + mensagem clara; manter valor digitado quando seguro.
- Vazio: mensagem amigável e próxima ação.

## 7. Padrões de acesso

- Páginas públicas: `login.php`, `quem-somos.php`, `como-chegar.php`.
- Páginas protegidas: `index.php` e qualquer nova página interna (devem chamar `exigir_login()`).
- Ao proteger uma página nova: incluir `require_once __DIR__ . '/includes/auth.php'; exigir_login();` antes de saída HTML.
- Logout: `logout.php` encerra sessão e redireciona para `login.php`.

## 8. Revisão visual realizada (desktop/mobile)

Revisão feita página por página (DOM/estrutura no navegador em 1000px + screenshots headless em 1366x900 e 390x844).

| Página | Desktop | Mobile | Ajustes aplicados |
|---|---|---|---|
| `login.php` | OK: card central (480px), sem overflow, campos/botão 44px+, título legível. | OK: card ocupa largura útil, campos empilhados, links quebram linha. | Migrada para `css/style.css`; corrigido `declare(strict_types=1)` na primeira linha; adicionados skip-link, labels/placeholder e estrutura auth responsiva. |
| `quem-somos.php` | OK: topo com nav, card médio (860px), sem overflow. | OK: nav quebra linha, conteúdo legível, sem rolagem horizontal. | Migrada para base compartilhada; adicionados skip-link, `aria-current`, blocos informativos e CTA de login/painel. |
| `como-chegar.php` | OK: mesmo padrão da página institucional, sem overflow. | OK: links e blocos empilham corretamente. | Migrada para base compartilhada; adicionados skip-link, `aria-current`, blocos de endereço/horário/contato. |
| `index.php` (protegida) | OK: painel carrega após login, barra de usuário, filtros, calendário e cards renderizados sem overflow. | OK: layout em coluna (base mobile-first já existente). | Incluído `css/style.css` na página; mantidos estilos específicos do painel; proteção por login confirmada. |

## 9. Checklist para próximas páginas

- [ ] Definir se a página é pública ou protegida.
- [ ] Se protegida, adicionar `exigir_login()`.
- [ ] Incluir `css/style.css` e `meta viewport`.
- [ ] Usar `skip-link`, `main#conteudo-principal`, `topo`/`nav` quando houver navegação.
- [ ] Garantir labels, foco visível e botões/inputs com altura >= 44 px.
- [ ] Mensagens com texto claro (`role="alert"`/`role="status"`).
- [ ] Escapar toda saída dinâmica com `htmlspecialchars()`.
- [ ] Testar em 390x844 e 1366x768: sem overflow horizontal, texto legível, ações clicáveis.
- [ ] Rodar `php -l` nos arquivos PHP alterados.