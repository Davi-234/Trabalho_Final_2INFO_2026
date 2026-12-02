// Alterna a visibilidade dos campos marcados para mostrar ou ocultar senha.
document.querySelectorAll("[data-alternar-senha]").forEach(botao => {
    const campo = document.getElementById(botao.getAttribute("aria-controls"));
    if (!(campo instanceof HTMLInputElement)) {
        return;
    }

    botao.addEventListener("click", () => {
        const mostrar = campo.type === "password";
        campo.type = mostrar ? "text" : "password";
        botao.setAttribute("aria-label", `${mostrar ? "Ocultar" : "Mostrar"} senha`);
        botao.setAttribute("aria-pressed", String(mostrar));
    });
});
