# PLANO.md — Plano de execução do MVP

Este plano transforma o `PRODUCT.md` em passos pequenos e verificáveis para um iniciante.

**Regra de ouro:** validar **F1 (importação)** antes de construir o painel. Sem dados reais ou mock vindos do conector, não faz sentido implementar F2–F5.

**Como usar:** marque `- [ ]` como `- [x]` somente quando o critério de verificação tiver passado. Registre a data e uma evidência curta em `tests/checklist.md` quando esse arquivo existir.

---

## 1. Estrutura simples de arquivos proposta

```text
controle/
├── index.php                    # F2/F4: painel + filtro por disciplina
├── atualizar.php                # F1/F5: dispara a importação e redireciona
├── concluir.php                 # F3: recebe o POST de "concluir"
├── config/
│   ├── config.example.php       # modelo de credenciais (versionado)
│   └── config.php               # credenciais reais (NÃO versionar)
├── db/
│   ├── schema.sql               # criação das tabelas + chave de deduplicação
│   └── conexao.php              # PDO + MySQL
├── includes/
│   ├── conector.php             # contrato: buscar_tarefas($matricula)
│   ├── conector_mock.php        # implementação de teste com JSON
│   ├── conector_moodle.php      # implementação real (ou conector_suap.php)
│   ├── tarefas.php              # consultas e gravação no MySQL
│   └── prazos.php               # classificação: hoje / 3 dias / demais / atrasadas
├── tests/
│   ├── fixtures/
│   │   ├── tarefas_exemplo.json # dados falsos para desenvolvimento
│   │   └── tarefas_invalidas.json
│   ├── conexao_teste.php        # só imprime "Conexão OK"
│   ├── prazos_teste.php         # testa as 4 categorias com datas fixas
│   └── checklist.md             # registro manual dos testes
├── css/
│   └── style.css
├── js/
│   └── script.js
├── PRODUCT.md
├── PLANO.md
├── AGENTS.md
├── README.md                    # como rodar localmente
├── NAVEGACAO.md                 # telas e fluxo principal do usuário
├── DESIGN.md                    # desenho responsivo (celular e computador)
├── WIREFRAMES.md                # representação visual de cada tela
└── .gitignore
```

> Pastas vazias não são versionadas pelo Git. Quando criar uma pasta nova, coloque um `.gitkeep` dentro dela até o primeiro arquivo real aparecer.

---

## 2. Etapa 0 — Organizar o chão

- [ ] **P0.1 — Versionar os documentos.** Adicionar `PRODUCT.md`, `PLANO.md` e `AGENTS.md` ao Git.
  - **Verificação:** `git status --short` não mostra `?? PRODUCT.md`, `?? PLANO.md` nem `?? AGENTS.md`.

- [ ] **P0.2 — Decidir o destino de `css/style.css` e `js/script.js`.** Elas estão deletadas no working tree, mas rastreadas no HEAD. Restaurar (`git restore css/style.css js/script.js`) ou remover de vez (`git rm css/style.css js/script.js`).
  - **Verificação:** `git status --short` não mostra `D  css/style.css` nem `D  js/script.js`.

- [ ] **P0.3 — Criar a estrutura de pastas com `.gitkeep`.** Criar `config/`, `db/`, `includes/`, `tests/` e `tests/fixtures/` sem código ainda.
  - **Verificação:** `Get-ChildItem -Recurse -Directory` lista todas as pastas; nada quebrado em `index.php`.

- [ ] **P0.4 — Criar `.gitignore`.** Ignorar `config/config.php`, `.env`, `*.log`, `vendor/` e `tests/fixtures/reais/`.
  - **Verificação:** `git check-ignore -v config/config.php` retorna a regra aplicada.

- [x] **P0.5 — Documentar navegação e desenho das telas.** Criar `NAVEGACAO.md` e `DESIGN.md` a partir do MVP (`PRODUCT.md`, F1–F5), antes da implementação de F2–F5. **Motivo:** os dois arquivos não estavam na estrutura deste plano e o fluxo do usuário precisa estar descrito para orientar `index.php`, `atualizar.php` e `concluir.php`.
  - **Verificação:** os dois arquivos existem; cobrem apenas F1–F5; cada tela traz campos, botões, mensagens e os estados de carregamento, lista vazia, sucesso e erro; nenhuma credencial real aparece.

- [x] **P0.6 — Gerar a representação visual das telas.** Criar `WIREFRAMES.md` com um esboço para cada uma das quatro telas/áreas de `NAVEGACAO.md` (seções 4.1 a 4.4) e seus estados principais. **Motivo:** o arquivo não estava na estrutura do plano e o pedido pede a visualização explícita do que foi descrito no documento de navegação.
  - **Verificação:** há um esboço para cada uma das quatro áreas; os textos dos esboços coincidem com as mensagens de `NAVEGACAO.md`; há versão de celular e de computador para o painel; nenhuma credencial ou dado real aparece.

---

## 3. Etapa 1 — Ambiente e banco

- [ ] **P1.1 — Criar `config/config.example.php`.** Somente placeholders: host, nome do banco, usuário, senha vazia.
  - **Verificação:** abrir o arquivo e confirmar que não há senha nem token reais.

- [ ] **P1.2 — Copiar para `config/config.php` e preencher localmente.**
  - **Verificação:** a página abre no XAMPP e `git status --short` **não** lista `config/config.php`.

- [ ] **P1.3 — Criar `db/schema.sql`.** Tabelas `students` e `tasks`, com `UNIQUE (student_id, id_fonte)` e `status` com valores `pendente`/`concluida`.
  - **Verificação:** arquivo termina com `;`; não contém `INSERT` de dados reais.

- [ ] **P1.4 — Executar o schema no MySQL.**
  - **Verificação:** no phpMyAdmin, `SHOW TABLES` mostra `students` e `tasks`; `SHOW INDEX FROM tasks` mostra o índice único.

- [ ] **P1.5 — Criar `db/conexao.php` com PDO.**
  - **Verificação:** `php -l db/conexao.php` retorna `No syntax errors detected`.

- [ ] **P1.6 — Criar `tests/conexao_teste.php`.** Arquivo mínimo que apenas imprime `Conexão OK`.
  - **Verificação:** abrir `http://localhost/controle/tests/conexao_teste.php` mostra exatamente `Conexão OK`; nenhuma tabela é alterada.

---

## 4. Etapa 2 — F1: conector e importação

- [ ] **P2.1 — Confirmar a fonte de dados.** Decidir SUAP ou Moodle e anotar em `tests/checklist.md`: nome da fonte, tipo de endpoint e que tipo de credencial de teste existe. **Não anotar a credencial em si.**
  - **Verificação:** outro colega consegue entender qual fonte foi escolhida sem olhar o código.

- [ ] **P2.2 — Criar `tests/fixtures/tarefas_exemplo.json`.** Três tarefas válidas com `id_fonte`, `titulo`, `disciplina` e `prazo`.
  - **Verificação:** o JSON abre em um editor sem erro e tem exatamente 3 itens.

- [ ] **P2.3 — Criar `tests/fixtures/tarefas_invalidas.json`.** Um item com prazo vazio e outro sem título.
  - **Verificação:** o JSON é válido, mas os itens violam as regras de campo obrigatório.

- [ ] **P2.4 — Definir o contrato em `includes/conector.php`.** Função `buscar_tarefas(string $matricula): array`.
  - **Verificação:** `php -l includes/conector.php` passa; a assinatura está documentada no topo do arquivo.

- [ ] **P2.5 — Implementar `includes/conector_mock.php`.** Lê `tarefas_exemplo.json` e devolve o array.
  - **Verificação:** um teste rápido imprime `3` como contagem de tarefas retornadas.

- [ ] **P2.6 — Validar campos antes de aceitar uma tarefa.** Título, disciplina, `id_fonte` e prazo no formato `YYYY-MM-DD HH:MM:SS`.
  - **Verificação:** com `tarefas_invalidas.json`, nenhum registro inválido chega ao array final e aparece aviso claro.

- [ ] **P2.7 — Criar `includes/tarefas.php` com `salvar_tarefas()`.** Usar `INSERT ... ON DUPLICATE KEY UPDATE` sem sobrescrever `status`.
  - **Verificação:** rodar a mesma importação duas vezes; `SELECT COUNT(*) FROM tasks` continua o mesmo.

- [ ] **P2.8 — Criar `atualizar.php`.** Chama o conector, salva no MySQL e redireciona para `index.php` com mensagem de sucesso ou erro.
  - **Verificação:** com mock, aparece `3 tarefas importadas`; com fixture inválida, aparece mensagem de erro e o banco fica intacto.

- [ ] **P2.9 — Trocar o mock pelo conector real.** Criar `includes/conector_moodle.php` (ou `conector_suap.php`) usando cURL.
  - **Verificação:** com a credencial de teste, o sistema retorna tarefas reais da fonte; sem credencial, mostra erro amigável.

---

## 5. Etapa 3 — F2: painel de prazos

- [ ] **P3.1 — Criar `includes/prazos.php`.** Função `classificar_prazos(array $tarefas): array` com chaves `vence_hoje`, `ate_3_dias`, `demais`, `atrasadas`.
  - **Verificação:** `php -l includes/prazos.php` passa.

- [ ] **P3.2 — Criar `tests/prazos_teste.php`.** Quatro datas fixas: hoje, hoje+2 dias, hoje+10 dias, ontem.
  - **Verificação:** cada data cai exatamente em um grupo; nenhuma aparece em dois grupos ao mesmo tempo.

- [ ] **P3.3 — Montar `index.php` com os quatro grupos.**
  - **Verificação:** após P2.8, cada tarefa aparece com título, disciplina e prazo formatado.

- [ ] **P3.4 — Tratar estados vazios e de erro.**
  - **Verificação:** banco vazio mostra `Nenhuma tarefa importada ainda`; falha da API não gera tabela quebrada nem erro PHP na tela.

- [ ] **P3.5 — Aplicar `css/style.css` e `js/script.js` mínimos.**
  - **Verificação:** legível em 1366×768, sem bibliotecas externas e sem depender de CDN.

---

## 6. Etapa 4 — F3 e F4: concluir e filtrar

- [ ] **P4.1 — Criar `concluir.php`.** Aceitar somente `POST` com `id` e `matricula`.
  - **Verificação:** acessar por `GET` não muda nada; `POST` válido altera `status` para `concluida`.

- [ ] **P4.2 — Validar posse da tarefa.** A consulta de atualização deve incluir `student_id` da matrícula atual.
  - **Verificação:** tentar concluir um `id` de outra matrícula não altera nenhuma linha.

- [ ] **P4.3 — Mostrar lista de concluídas em `index.php`.**
  - **Verificação:** após concluir, o item sai dos grupos de pendência, aparece em `Concluídas` e permanece assim após recarregar.

- [ ] **P4.4 — Adicionar filtro por disciplina.**
  - **Verificação:** selecionar uma disciplina mostra só as tarefas dela; limpar o filtro volta todas; o filtro combina com os grupos de prazo.

- [ ] **P4.5 — Sanitizar saída com `htmlspecialchars()`.**
  - **Verificação:** um título com `<script>` vindo da fixture aparece como texto, não executa.

---

## 7. Etapa 5 — F5: reimportação e fechamento

- [ ] **P5.1 — Colocar o botão `Atualizar tarefas` no painel.**
  - **Verificação:** um clique dispara `atualizar.php` e retorna ao painel com mensagem.

- [ ] **P5.2 — Testar remoção na fonte.** Gerar uma segunda fixture sem uma das tarefas e reimportar.
  - **Verificação:** a tarefa removida da fonte permanece no MySQL com seu `status` local; as novas aparecem; não há duplicatas.

- [ ] **P5.3 — Documentar o comportamento local da conclusão.**
  - **Verificação:** `PRODUCT.md` ou `README.md` diz explicitamente que concluir **não** sincroniza de volta com SUAP/Moodle.

- [ ] **P5.4 — Criar `README.md`.** Como subir o Apache/MySQL, importar `schema.sql`, configurar `config.php` e abrir o painel.
  - **Verificação:** uma pessoa nova consegue seguir o README do zero sem perguntar onde arquivo está.

- [ ] **P5.5 — Rodar o checklist final.**
  - **Verificação:** todos os `- [ ]` acima estão `- [x]`; `php -l` passa em todos os `.php`; `git status --short` não contém segredos nem arquivos inesperados.

---

## 8. Definição de pronto para cada tarefa

Uma tarefa só é concluída quando:

1. o critério de verificação dela passou;
2. não houve criação de arquivo fora da estrutura sem atualizar este plano;
3. nenhuma credencial real foi escrita em código, documentação ou commit;
4. o comando de lint PHP passou para os arquivos alterados.
