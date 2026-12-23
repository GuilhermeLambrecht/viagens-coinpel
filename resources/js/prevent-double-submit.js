/**
 * Ignora o segundo envio do mesmo formulário. Sem isso, um clique duplo salva o mesmo cadastro duas vezes.
 */
export default () => {
    let sentForms = new WeakSet();

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form.method !== 'post') {
            return;
        }

        if (sentForms.has(form)) {
            event.preventDefault();
        }

        sentForms.add(form);
    });

    // O botão "voltar" do navegador traz a página como estava, e o formulário precisa poder ser enviado de novo.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sentForms = new WeakSet();
        }
    });
};
