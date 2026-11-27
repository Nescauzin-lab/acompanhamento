# AGENTS.md — Regras para editar este repositório

Vale para pessoas e para agentes de IA. Leia `PRODUCT.md`, `PLANO.md` e este arquivo **antes** de escrever código.

---

## 1. Antes de começar

- Escolha **uma** tarefa pendente em `PLANO.md` e trabalhe nela até o critério de verificação passar.
- Não pule etapas. Em especial: **não implemente F2, F3, F4 ou F5 antes de F1 estar validada**.
- Se precisar de um arquivo que não está na estrutura do `PLANO.md`, atualize o plano primeiro e explique o motivo.
- Se precisar de uma biblioteca nova, pare e pergunte. Não instale nada por conta própria.
- Não implemente funcionalidades fora do MVP descrito em `PRODUCT.md`.

---

## 2. Tecnologias permitidas

| Permitido | Para que usar |
|---|---|
| PHP 8+ no XAMPP | Toda a lógica do servidor; arquivos `.php` na raiz e em `includes/`, `db/`, `config/`. |
| MySQL/MariaDB via XAMPP | Persistência das tarefas e do status local. |
| PDO com *prepared statements* | **Única** forma de acessar o banco. Nunca concatenar valores do usuário na SQL. |
| HTML5 | Estrutura do painel e dos formulários. |
| CSS3 e JavaScript vanilla | Apresentação e interação mínima. Sem framework front-end. |
| cURL do PHP | Chamadas HTTP para SUAP/Moodle apenas dentro de `includes/conector_*.php`. |
| JSON | Arquivos de fixture em `tests/fixtures/` e respostas da API. |
| Git + GitHub | Controle de versão. |

### Evitar neste projeto

Composer, frameworks (Laravel, Symfony etc.), ORMs, React/Vue/Bootstrap/CDN, OAuth2, e-mail, push, login próprio, sincronização de volta para SUAP/Moodle e gravar status em `localStorage`.

**Exceção planejada:** OAuth2/SSO está fora do MVP por causa da restrição S3 do `PRODUCT.md`.

---

## 3. Convenções

### Nomes e idioma

- Textos visíveis ao usuário, documentação e comentários: **português do Brasil**.
- Identificadores de código e colunas SQL: **português simples em `snake_case`**.
  - Exemplos: `buscar_tarefas()`, `id_fonte`, `disciplina`, `prazo`, `importado_em`.
- Funções: `snake_case`. Classes, se surgirem: `PascalCase`. Constantes: `UPPER_SNAKE_CASE`.
- Arquivos PHP: `minúsculas_com_underscore.php`. CSS/JS mantêm `style.css` e `script.js`.
- Valores de status: exatamente `pendente` e `concluida`.

### Banco e datas

- Chave de deduplicação: par `(student_id, id_fonte)`, com restrição `UNIQUE`.
- Datas no MySQL: `YYYY-MM-DD HH:MM:SS`.
- Datas na tela: `dd/mm/yyyy`.
- Fuso horário de referência: `America/Sao_Paulo`. Registre qualquer mudança em `PRODUCT.md`.

### Estilo PHP

- Use `<?php declare(strict_types=1);` nos arquivos PHP novos.
- Indentação: 4 espaços. UTF-8 sem BOM.
- Arquivos puramente PHP não precisam de `?>` no fim.
- Nada de `die()` com detalhe técnico na tela. Mensagem amigável para o usuário; detalhe apenas no log local do XAMPP.
- Todo valor que vem de `$_GET`, `$_POST`, banco ou API é suspeito: valide antes de usar e escape com `htmlspecialchars()` ao imprimir em HTML.
- Após um `POST` bem-sucedido, redirecione (`header('Location: ...'); exit;`) para evitar reenvio ao recarregar.

### Commits

- Um passo do `PLANO.md` por commit, quando fizer sentido.
- Mensagem no formato `P2.5: adiciona conector mock`.
- Nunca faça commit de arquivo de credencial, log ou dump com dados reais.

---

## 4. Cuidados com segredos

### Nunca versionar

- `config/config.php` com senha real.
- Tokens do Moodle/SUAP, cookies de sessão, chaves de API.
- Dumps `.sql` com matrículas ou dados reais de estudantes.
- Arquivos de log do XAMPP ou do PHP.

### Como fazer

- Mantenha apenas `config/config.example.php` no Git, com valores fictícios.
- `config/config.php` fica só na máquina local e deve estar no `.gitignore`.
- `git check-ignore -v config/config.php` precisa sempre retornar uma regra.
- Fixtures de teste ficam em `tests/fixtures/` e contêm **apenas dados inventados**.
- Se precisar testar com dados reais da fonte, use `tests/fixtures/reais/` (ignorado) e nunca faça commit desse conteúdo.
- A matrícula do MVP é um identificador de teste, **não** é senha. Ainda assim, não a trate como autorização: toda consulta e toda atualização deve filtrar pelo `student_id` correto.
- Se uma credencial vazar: gere/renove a credencial e remova o arquivo do histórico do Git. Apagar só o último commit não resolve.

---

## 5. Procedimento de testes

### 5.1 Antes de qualquer commit

No PowerShell, na raiz do projeto:

```powershell
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Todos os arquivos precisam retornar `No syntax errors detected`.

Depois:

```powershell
git status --short
git check-ignore -v config/config.php
```

Confira que não apareceu nenhum arquivo de segredo.

### 5.2 Banco

- Importe `db/schema.sql` pelo phpMyAdmin. Se o comando `mysql` estiver no PATH, também serve:

```powershell
mysql -u root -p controle < db/schema.sql
```

- Verifique `SHOW TABLES` e `SHOW INDEX FROM tasks`.
- Nunca teste com `DELETE` solto no banco de desenvolvimento sem saber o que vai apagar.

### 5.3 Testes de lógica (sem API)

1. Abra `http://localhost/controle/tests/conexao_teste.php` → deve mostrar `Conexão OK`.
2. Abra `http://localhost/controle/tests/prazos_teste.php` → cada uma das 4 datas em um único grupo.
3. Rode a importação com `tarefas_exemplo.json` duas vezes → contagem de tarefas não muda.
4. Rode com `tarefas_invalidas.json` → mensagem clara e nenhum registro gravado.

### 5.4 Testes no navegador

Abra `http://localhost/controle/index.php` e confirme:

- [ ] Painel mostra `Vence hoje`, `Vence em até 3 dias`, `Demais pendentes`, `Atrasadas` e `Concluídas`.
- [ ] Cada item mostra título, disciplina e prazo legível.
- [ ] Filtro por disciplina funciona e combina com os grupos de prazo.
- [ ] `Atualizar tarefas` traz as novas tarefas sem duplicar as antigas.
- [ ] Concluir uma tarefa move ela para `Concluídas` e o status sobrevive ao recarregamento.
- [ ] Tarefa removida na fonte continua no MySQL com o status local intacto.
- [ ] Erro da API mostra mensagem amigável e não grava registro inválido.
- [ ] HTML com `<script>` vindo da fixture aparece como texto.

### 5.5 Quando der erro

- Marque a tarefa do `PLANO.md` como **não concluída**.
- Anote em `tests/checklist.md`: data, tarefa, comando/URL usado, erro observado.
- Consulte o log de erros do PHP no XAMPP antes de mudar código.
- Não dispare retry em loop contra a API institucional.

---

## 6. Agentes de IA

- Trabalhe no menor passo pendente do `PLANO.md` e pare ao final dele para verificação.
- Não crie "melhorias" não pedidas: sem e-mail, sem SSO, sem frameworks, sem estatísticas.
- Não edite `PRODUCT.md` para alterar escopo; se algo parecer contraditório, pergunte.
- Ao terminar, liste: arquivos criados/alterados, critério verificado e próxima tarefa do plano.
