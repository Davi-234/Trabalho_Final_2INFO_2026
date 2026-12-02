const mensagemConfirmacao = document.getElementById("mensagem-confirmacao");
const formularioReenvio = document.getElementById("form-reenvio");
const tokenConfirmacao = new URLSearchParams(window.location.search).get("token");

if (tokenConfirmacao) {
    mensagemConfirmacao.textContent = "Confirmando seu endereço de e-mail...";
    fetch(`../../backend/controladores/confirmarEmail.php?token=${encodeURIComponent(tokenConfirmacao)}`)
        .then(async resposta => {
            const dados = await resposta.json();
            if (!resposta.ok || !dados.sucesso) {
                throw new Error(dados.mensagem || "Não foi possível confirmar o e-mail.");
            }
            return dados;
        })
        .then(dados => {
            mensagemConfirmacao.textContent = dados.mensagem;
        })
        .catch(erro => {
            mensagemConfirmacao.textContent = erro.message;
        });
}

formularioReenvio.addEventListener("submit", async evento => {
    evento.preventDefault();
    if (!formularioReenvio.reportValidity()) {
        return;
    }

    mensagemConfirmacao.textContent = "Enviando...";
    try {
        const resposta = await fetch("../../backend/controladores/reenviarConfirmacaoEmail.php", {
            method: "POST",
            body: new FormData(formularioReenvio)
        });
        const dados = await resposta.json();
        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.mensagem || "Não foi possível solicitar outro link.");
        }
        mensagemConfirmacao.textContent = dados.mensagem;
    } catch (erro) {
        mensagemConfirmacao.textContent = erro.message || "Não foi possível solicitar outro link.";
    }
});
