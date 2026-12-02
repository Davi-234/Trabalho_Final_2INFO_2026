// Controla a janela de denúncia e envia o motivo ao servidor.
const dialogoDenuncia = document.getElementById('dialogo-denuncia');
const formularioDenuncia = document.getElementById('formulario-denuncia');
const mensagemDenuncia = document.getElementById('mensagem-denuncia');
const mensagemEnvioDenuncia = document.getElementById('mensagem-envio-denuncia');

if (dialogoDenuncia && formularioDenuncia) {
    document.addEventListener('click', evento => {
        const alvo = evento.target instanceof Element ? evento.target : null;
        const botao = alvo?.closest('[data-denunciar]');
        if (!botao) return;

        formularioDenuncia.elements.tipo.value = botao.dataset.tipo;
        formularioDenuncia.elements.id.value = botao.dataset.id;
        formularioDenuncia.elements.motivo.value = '';
        mensagemDenuncia.textContent = '';
        mensagemEnvioDenuncia.textContent = '';
        dialogoDenuncia.showModal();
        formularioDenuncia.elements.motivo.focus();
    });

    formularioDenuncia.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!formularioDenuncia.reportValidity()) return;

        const botaoEnviar = formularioDenuncia.querySelector('[type="submit"]');
        botaoEnviar.disabled = true;
        mensagemEnvioDenuncia.textContent = 'Enviando denúncia...';

        try {
            const resposta = await fetch('../../backend/controladores/denuncias.php', {
                method: 'POST',
                body: new FormData(formularioDenuncia),
                credentials: 'same-origin'
            });
            const dados = await resposta.json();
            if (!resposta.ok || !dados.sucesso) {
                throw new Error(dados.mensagem || 'Não foi possível enviar a denúncia.');
            }

            dialogoDenuncia.close();
            mensagemDenuncia.textContent = dados.mensagem;
        } catch (erro) {
            mensagemEnvioDenuncia.textContent = erro.message;
        } finally {
            botaoEnviar.disabled = false;
        }
    });

    formularioDenuncia.querySelector('[data-fechar-denuncia]').addEventListener('click', () => {
        dialogoDenuncia.close();
    });
}
