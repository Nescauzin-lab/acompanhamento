// Interações progressivas do painel (protótipo).
// Eventos: validação da matrícula, filtro, conclusão, colapso de grupos e calendário de atividades.

document.addEventListener('DOMContentLoaded', () => {
    const formIdentificacao = document.querySelector('.formulario-identificacao');
    const campoMatricula = document.getElementById('matricula');
    const ajudaMatricula = document.getElementById('ajuda-matricula');
    const formFiltro = document.querySelector('.formulario-filtro');
    const selectDisciplina = document.getElementById('disciplina');

    function definirMensagemMatricula(mensagem, tipo) {
        if (!ajudaMatricula) {
            return;
        }
        ajudaMatricula.textContent = mensagem;
        ajudaMatricula.classList.toggle('erro-campo', tipo === 'erro');
        ajudaMatricula.classList.toggle('ok-campo', tipo === 'ok');
    }

    function validarMatricula() {
        if (!campoMatricula) {
            return true;
        }

        const valor = campoMatricula.value.trim();
        campoMatricula.value = valor;

        if (valor === '') {
            campoMatricula.setCustomValidity('Informe sua matrícula para ver os prazos.');
            definirMensagemMatricula('Informe sua matrícula para ver os prazos.', 'erro');
            return false;
        }

        if (!/^\d+$/.test(valor)) {
            campoMatricula.setCustomValidity('Matrícula inválida. Use somente números.');
            definirMensagemMatricula('Matrícula inválida. Use somente números.', 'erro');
            return false;
        }

        if (valor.length < 3) {
            campoMatricula.setCustomValidity('A matrícula deve ter pelo menos 3 dígitos.');
            definirMensagemMatricula('A matrícula deve ter pelo menos 3 dígitos.', 'erro');
            return false;
        }

        campoMatricula.setCustomValidity('');
        definirMensagemMatricula('Matrícula válida. Você pode ver ou atualizar suas tarefas.', 'ok');
        return true;
    }

    if (campoMatricula) {
        // input: feedback imediato enquanto digita (remove caracteres não numéricos).
        campoMatricula.addEventListener('input', () => {
            const apenasNumeros = campoMatricula.value.replace(/\D+/g, '');
            if (campoMatricula.value !== apenasNumeros) {
                campoMatricula.value = apenasNumeros;
            }
            validarMatricula();
        });

        // blur: valida ao sair do campo.
        campoMatricula.addEventListener('blur', () => {
            if (campoMatricula.value.trim() !== '') {
                validarMatricula();
            } else {
                campoMatricula.setCustomValidity('');
                definirMensagemMatricula('Somente números.', '');
            }
        });

        // invalid: personaliza a mensagem nativa quando o navegador bloqueia o submit.
        campoMatricula.addEventListener('invalid', () => {
            validarMatricula();
        });
    }

    function desabilitarBotaoEnvio(botao) {
        if (botao instanceof HTMLButtonElement && botao.dataset.loadingText) {
            botao.disabled = true;
            botao.textContent = botao.dataset.loadingText;
        }
    }

    if (formIdentificacao) {
        // submit: bloqueia envio inválido e mostra o foco no campo com problema.
        formIdentificacao.addEventListener('submit', (evento) => {
            const botaoAcao = evento.submitter;
            if (botaoAcao instanceof HTMLButtonElement && botaoAcao.name === 'acao' && botaoAcao.value === 'atualizar') {
                if (!validarMatricula()) {
                    evento.preventDefault();
                    campoMatricula?.focus();
                    campoMatricula?.reportValidity();
                    return;
                }
            } else if (!validarMatricula()) {
                evento.preventDefault();
                campoMatricula?.focus();
                campoMatricula?.reportValidity();
                return;
            }

            desabilitarBotaoEnvio(evento.submitter);
        });
    }

    if (formFiltro && selectDisciplina) {
        // change: aplica o filtro ao escolher uma disciplina, reduzindo cliques.
        selectDisciplina.addEventListener('change', () => {
            formFiltro.requestSubmit();
        });

        // submit: estado de carregamento no botão acionado.
        formFiltro.addEventListener('submit', (evento) => {
            desabilitarBotaoEnvio(evento.submitter);
        });
    }

    // keydown: Escape limpa o filtro de disciplina (quando houver filtro ativo).
    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape' || !selectDisciplina || !formFiltro) {
            return;
        }
        const alvo = evento.target;
        const digitando = alvo instanceof HTMLElement && (alvo.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(alvo.tagName));
        if (digitando && alvo !== selectDisciplina) {
            return;
        }
        if (selectDisciplina.value !== '') {
            selectDisciplina.value = '';
            formFiltro.requestSubmit();
        }
    });

    // submit dos formulários "Concluir": desabilita só o botão acionado.
    document.querySelectorAll('.form-concluir').forEach((form) => {
        form.addEventListener('submit', (evento) => {
            desabilitarBotaoEnvio(evento.submitter);
        });
    });

    // Colapsar/expandir grupos de prazo (útil em celular).
    document.querySelectorAll('.grupo-toggle').forEach((botao) => {
        botao.addEventListener('click', () => {
            const id = botao.getAttribute('data-target');
            const conteudo = id ? document.getElementById(id) : null;
            if (!conteudo) {
                return;
            }
            const expandido = botao.getAttribute('aria-expanded') === 'true';
            botao.setAttribute('aria-expanded', String(!expandido));
            botao.textContent = expandido ? 'Expandir' : 'Recolher';
            conteudo.hidden = expandido;
        });
    });

    // Marca visualmente o grupo com prazo mais urgente que tenha itens.
    const grupoHoje = document.querySelector('.grupo-hoje');
    if (grupoHoje && grupoHoje.querySelector('.item-tarefa')) {
        grupoHoje.classList.add('grupo-urgente');
    }

    configurarCalendario();
});

function configurarCalendario() {
    const container = document.querySelector('.calendario-atividades');
    const gradeDias = document.getElementById('calendario-dias');
    const rotuloMes = document.getElementById('calendario-mes');
    const botaoAnterior = document.getElementById('calendario-anterior');
    const botaoProximo = document.getElementById('calendario-proximo');
    const selecao = document.getElementById('calendario-selecao');
    const resumo = document.getElementById('calendario-resumo');
    const lista = document.getElementById('calendario-lista');
    const botaoLimpar = document.getElementById('calendario-limpar');
    const selectPeriodo = document.getElementById('calendario-periodo');
    const campoBusca = document.getElementById('calendario-busca');

    if (!container || !gradeDias || !rotuloMes || !botaoAnterior || !botaoProximo || !selecao || !resumo || !lista || !botaoLimpar || !selectPeriodo || !campoBusca) {
        return;
    }

    const tarefas = Array.from(document.querySelectorAll('.item-tarefa[data-prazo]')).map((item) => {
        const prazo = item.getAttribute('data-prazo') || '';
        const titulo = item.querySelector('.item-tarefa__titulo')?.textContent?.trim() || 'Tarefa';
        const detalhe = item.querySelector('.item-tarefa__detalhe')?.textContent?.replace(/\s+/g, ' ').trim() || '';
        const grupo = item.closest('.grupo-prazos')?.querySelector('h2')?.textContent?.trim() || 'Prazos';
        return { item, prazo, titulo, detalhe, grupo };
    });

    const tarefasPorData = new Map();
    tarefas.forEach((tarefa) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(tarefa.prazo)) {
            return;
        }
        const atual = tarefasPorData.get(tarefa.prazo) || [];
        atual.push(tarefa);
        tarefasPorData.set(tarefa.prazo, atual);
    });

    const hoje = new Date();
    const hojeIso = isoLocal(hoje);
    let mesVisivel = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
    let dataSelecionada = tarefasPorData.has(hojeIso) ? hojeIso : (tarefas[0]?.prazo || '');
    if (dataSelecionada && /^\d{4}-\d{2}-\d{2}$/.test(dataSelecionada)) {
        const partes = dataSelecionada.split('-').map(Number);
        mesVisivel = new Date(partes[0], partes[1] - 1, 1);
    }

    function isoLocal(data) {
        const ano = data.getFullYear();
        const mes = String(data.getMonth() + 1).padStart(2, '0');
        const dia = String(data.getDate()).padStart(2, '0');
        return `${ano}-${mes}-${dia}`;
    }

    function formatarIsoBr(iso) {
        const partes = iso.split('-');
        if (partes.length !== 3) {
            return iso;
        }
        return `${partes[2]}/${partes[1]}/${partes[0]}`;
    }

    function inicioDia(data) {
        return new Date(data.getFullYear(), data.getMonth(), data.getDate());
    }

    function estaNoPeriodo(prazoIso, periodo) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(prazoIso)) {
            return periodo === 'todos';
        }
        const partes = prazoIso.split('-').map(Number);
        const prazo = new Date(partes[0], partes[1] - 1, partes[2]);
        const base = inicioDia(hoje);

        if (periodo === 'hoje') {
            return prazoIso === hojeIso;
        }
        if (periodo === 'semana') {
            const limite = new Date(base);
            limite.setDate(limite.getDate() + 7);
            return prazo >= base && prazo <= limite;
        }
        if (periodo === 'mes') {
            return prazo.getFullYear() === base.getFullYear() && prazo.getMonth() === base.getMonth();
        }
        return true;
    }

    function aplicarFiltros() {
        const periodo = selectPeriodo.value;
        const busca = campoBusca.value.trim().toLowerCase();

        tarefas.forEach((tarefa) => {
            const combinaPeriodo = estaNoPeriodo(tarefa.prazo, periodo);
            const texto = `${tarefa.titulo} ${tarefa.detalhe}`.toLowerCase();
            const combinaBusca = busca === '' || texto.includes(busca);
            const combinaDia = dataSelecionada === '' || tarefa.prazo === dataSelecionada;
            const visivel = combinaPeriodo && combinaBusca && combinaDia;
            tarefa.item.classList.toggle('item-tarefa--oculto', !visivel);
        });

        atualizarEstadosVazios();
        atualizarResumo();
        renderizarAgenda();
    }

    function atualizarEstadosVazios() {
        document.querySelectorAll('.grupo-prazos[data-grupo]').forEach((grupo) => {
            const itens = Array.from(grupo.querySelectorAll('.item-tarefa'));
            if (itens.length === 0) {
                return;
            }
            const visiveis = itens.filter((item) => !item.classList.contains('item-tarefa--oculto')).length;
            let aviso = grupo.querySelector('[data-aviso-filtro="true"]');
            if (visiveis === 0) {
                if (!aviso) {
                    aviso = document.createElement('div');
                    aviso.className = 'estado-vazio';
                    aviso.dataset.avisoFiltro = 'true';
                    aviso.setAttribute('role', 'status');
                    aviso.innerHTML = '<p>Nenhuma tarefa corresponde aos filtros do calendário.</p>';
                    const conteudo = grupo.querySelector('.grupo-prazos__conteudo') || grupo;
                    conteudo.appendChild(aviso);
                }
            } else if (aviso) {
                aviso.remove();
            }
        });
    }

    function atualizarResumo() {
        const periodoTexto = {
            todos: 'todos os prazos',
            hoje: 'hoje',
            semana: 'os próximos 7 dias',
            mes: 'este mês'
        }[selectPeriodo.value] || 'todos os prazos';
        const busca = campoBusca.value.trim();
        const partes = [`Mostrando ${periodoTexto}`];
        if (dataSelecionada) {
            partes.push(`dia ${formatarIsoBr(dataSelecionada)}`);
        }
        if (busca) {
            partes.push(`busca "${busca}"`);
        }
        selecao.textContent = dataSelecionada ? `Dia selecionado: ${formatarIsoBr(dataSelecionada)}` : 'Dia selecionado: nenhum';
        resumo.textContent = `${partes.join(' · ')}. Clique em um dia marcado para filtrar; clique novamente para limpar.`;
    }

    function renderizarAgenda() {
        lista.innerHTML = '';
        const origem = dataSelecionada ? (tarefasPorData.get(dataSelecionada) || []) : tarefas.filter((t) => !t.item.classList.contains('item-tarefa--oculto'));
        const limite = dataSelecionada ? origem : origem.slice(0, 6);

        if (limite.length === 0) {
            const li = document.createElement('li');
            li.className = 'small-text secundario';
            li.textContent = dataSelecionada ? 'Nenhuma tarefa neste dia.' : 'Nenhuma tarefa para os filtros atuais.';
            lista.appendChild(li);
            return;
        }

        limite.forEach((tarefa) => {
            const li = document.createElement('li');
            li.className = 'calendario-agenda__item';
            const strong = document.createElement('strong');
            strong.textContent = tarefa.titulo;
            const span = document.createElement('span');
            span.className = 'small-text secundario';
            span.textContent = `${formatarIsoBr(tarefa.prazo)} · ${tarefa.grupo}`;
            li.appendChild(strong);
            li.appendChild(span);
            li.tabIndex = 0;
            li.addEventListener('click', () => focarTarefa(tarefa));
            li.addEventListener('keydown', (evento) => {
                if (evento.key === 'Enter' || evento.key === ' ') {
                    evento.preventDefault();
                    focarTarefa(tarefa);
                }
            });
            lista.appendChild(li);
        });
    }

    function focarTarefa(tarefa) {
        const grupo = tarefa.item.closest('.grupo-prazos');
        const toggle = grupo?.querySelector('.grupo-toggle');
        const conteudoId = toggle?.getAttribute('data-target');
        const conteudo = conteudoId ? document.getElementById(conteudoId) : null;
        if (toggle && conteudo && toggle.getAttribute('aria-expanded') === 'false') {
            toggle.setAttribute('aria-expanded', 'true');
            toggle.textContent = 'Recolher';
            conteudo.hidden = false;
        }
        tarefa.item.scrollIntoView({ behavior: 'smooth', block: 'center' });
        tarefa.item.classList.add('grupo-destacado');
        window.setTimeout(() => tarefa.item.classList.remove('grupo-destacado'), 1200);
    }

    function renderizarCalendario() {
        gradeDias.innerHTML = '';
        const ano = mesVisivel.getFullYear();
        const mes = mesVisivel.getMonth();
        const primeiro = new Date(ano, mes, 1);
        const ultimo = new Date(ano, mes + 1, 0);
        const deslocamento = primeiro.getDay();
        const totalCelulas = Math.ceil((deslocamento + ultimo.getDate()) / 7) * 7;
        const inicioGrade = new Date(ano, mes, 1 - deslocamento);

        rotuloMes.textContent = mesVisivel.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });

        for (let i = 0; i < totalCelulas; i += 1) {
            const data = new Date(inicioGrade);
            data.setDate(inicioGrade.getDate() + i);
            const iso = isoLocal(data);
            const tarefasDoDia = tarefasPorData.get(iso) || [];
            const botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'calendario-dia';
            botao.dataset.date = iso;
            botao.setAttribute('role', 'gridcell');
            botao.setAttribute('aria-label', `${formatarIsoBr(iso)}${tarefasDoDia.length ? `, ${tarefasDoDia.length} tarefa(s)` : ', sem tarefas'}`);
            botao.setAttribute('aria-pressed', dataSelecionada === iso ? 'true' : 'false');
            botao.tabIndex = dataSelecionada === iso || (!dataSelecionada && iso === hojeIso) ? 0 : -1;

            if (data.getMonth() !== mes) {
                botao.classList.add('calendario-dia--fora');
            }
            if (iso === hojeIso) {
                botao.classList.add('calendario-dia--hoje');
            }
            if (iso === dataSelecionada) {
                botao.classList.add('calendario-dia--selecionado');
            }
            if (tarefasDoDia.length > 0) {
                botao.classList.add('calendario-dia--tem-tarefa');
            }

            const numero = document.createElement('span');
            numero.className = 'calendario-dia__numero';
            numero.textContent = String(data.getDate());
            botao.appendChild(numero);

            const marcador = document.createElement('span');
            marcador.className = 'calendario-dia__marcador';
            if (tarefasDoDia.length > 0) {
                const contagem = document.createElement('span');
                contagem.className = 'calendario-dia__contagem';
                contagem.textContent = String(tarefasDoDia.length);
                botao.appendChild(contagem);
            }
            botao.appendChild(marcador);

            botao.addEventListener('click', () => {
                dataSelecionada = dataSelecionada === iso ? '' : iso;
                renderizarCalendario();
                aplicarFiltros();
                if (dataSelecionada) {
                    const dia = gradeDias.querySelector(`[data-date="${CSS.escape(dataSelecionada)}"]`);
                    if (dia instanceof HTMLElement) {
                        dia.focus();
                    }
                }
            });

            botao.addEventListener('keydown', (evento) => {
                const deslocamentos = { ArrowRight: 1, ArrowLeft: -1, ArrowUp: -7, ArrowDown: 7 };
                if (evento.key in deslocamentos) {
                    evento.preventDefault();
                    moverFocoDia(iso, deslocamentos[evento.key]);
                    return;
                }
                if (evento.key === 'Enter' || evento.key === ' ') {
                    evento.preventDefault();
                    botao.click();
                }
            });

            gradeDias.appendChild(botao);
        }
    }

    function moverFocoDia(isoAtual, deltaDias) {
        const partes = isoAtual.split('-').map(Number);
        const atual = new Date(partes[0], partes[1] - 1, partes[2]);
        atual.setDate(atual.getDate() + deltaDias);
        const novoIso = isoLocal(atual);
        mesVisivel = new Date(atual.getFullYear(), atual.getMonth(), 1);
        dataSelecionada = novoIso;
        renderizarCalendario();
        aplicarFiltros();
        const alvo = gradeDias.querySelector(`[data-date="${CSS.escape(novoIso)}"]`);
        if (alvo instanceof HTMLElement) {
            alvo.focus();
        }
    }

    botaoAnterior.addEventListener('click', () => {
        mesVisivel = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth() - 1, 1);
        renderizarCalendario();
    });

    botaoProximo.addEventListener('click', () => {
        mesVisivel = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth() + 1, 1);
        renderizarCalendario();
    });

    botaoLimpar.addEventListener('click', () => {
        dataSelecionada = '';
        selectPeriodo.value = 'todos';
        campoBusca.value = '';
        renderizarCalendario();
        aplicarFiltros();
    });

    selectPeriodo.addEventListener('change', () => {
        aplicarFiltros();
    });

    campoBusca.addEventListener('input', () => {
        aplicarFiltros();
    });

    // dblclick no resumo do calendário: atalho para limpar seleção do dia.
    selecao.addEventListener('dblclick', () => {
        dataSelecionada = '';
        renderizarCalendario();
        aplicarFiltros();
    });

    renderizarCalendario();
    aplicarFiltros();
}
