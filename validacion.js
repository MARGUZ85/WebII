document.getElementById("login").addEventListener("submit", function(event) {
    let usuario = document.getElementById("usuario").value.trim();
    let password = document.getElementById("password").value.trim();
    let mensaje = document.getElementById("mensajeError");
    mensaje.textContent = "";
    if (usuario === "" || password === "") {
        mensaje.textContent = "Todos los campos son obligatorios.";
        event.preventDefault();
        return;
    }
    if (usuario.length < 3) {
        mensaje.textContent = "Usuario demasiado corto.";
        event.preventDefault();
        return;
    }
    if (password.length < 3) {
        mensaje.textContent = "Contraseña demasiado corta.";
        event.preventDefault();
        return;
    }
    mensaje.style.color = "green";
    mensaje.textContent = "Enviando...";
});
