// Envia o formulário de login e muda para a página inicial em caso de sucesso.
const form = document.getElementById("form-login");
const mensagemLogin = document.getElementById("mensagem-login");
const botaoLogin = form.querySelector('button[type="submit"]');

function mostrarMensagemLogin(texto, erro = false) {
    mensagemLogin.textContent = texto;
    mensagemLogin.hidden = texto === "";
    mensagemLogin.classList.toggle("erro", erro);
}

form.addEventListener("submit", async event => {
    event.preventDefault();

    if (!form.reportValidity()) {
        return;
    }

    mostrarMensagemLogin("");
    botaoLogin.disabled = true;

    try {
        const response = await fetch('../../backend/controladores/login.php', {
            method: 'POST',
            body: new FormData(form)
        });
        const data = await response.json();

        if (!response.ok || !data.sucesso) {
            mostrarMensagemLogin(data.mensagem || "Não foi possível entrar na conta.", true);
            return;
        }

        window.location.href = "../usuario/home.php";
    } catch (error) {
        console.error('Erro na requisição:', error);
        mostrarMensagemLogin("Ocorreu um problema ao tentar conectar com o servidor. Tente novamente mais tarde.", true);
    } finally {
        botaoLogin.disabled = false;
    }
});