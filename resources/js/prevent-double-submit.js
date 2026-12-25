/**
 * Ignora o segundo envio do mesmo formulário e mostra no botão que o primeiro está em andamento.
 * Sem isso, um clique duplo salva o mesmo cadastro duas vezes.
 */
export default () => {
    let sentForms = new WeakSet();
    let releaseButton = () => {};

    // O botão diz em data-busy o que mostrar durante o envio, como "Salvando…".
    const holdButton = (button) => {
        const label = button.textContent;

        // Espera o navegador montar o envio, porque o valor de um botão desativado não vai junto.
        const timer = setTimeout(() => {
            button.disabled = true;
            button.textContent = button.dataset.busy;
        });

        releaseButton = () => {
            clearTimeout(timer);
            button.disabled = false;
            button.textContent = label;
        };
    };

    const release = () => {
        sentForms = new WeakSet();
        releaseButton();
    };

    document.addEventListener('submit', (event) => {
        const { target: form, submitter } = event;

        if (form.method !== 'post') {
            return;
        }

        if (sentForms.has(form)) {
            event.preventDefault();

            return;
        }

        sentForms.add(form);

        if (submitter?.dataset.busy) {
            holdButton(submitter);
        }
    });

    // O envio foi interrompido antes da resposta, e a página continua aberta.
    window.navigation?.addEventListener('navigateerror', release);

    // A pessoa escolheu ficar na página quando o navegador perguntou se queria sair. A resposta dela só chega depois deste evento.
    window.addEventListener('beforeunload', (event) => setTimeout(() => event.defaultPrevented && release()));

    // O botão "voltar" do navegador traz a página como estava, e o formulário precisa poder ser enviado de novo.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            release();
        }
    });
};
