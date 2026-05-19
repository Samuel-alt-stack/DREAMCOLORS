const showLoginMessage = (message, type) => {
  const mensajes = document.getElementById("loginMensaje");

  if (!mensajes) {
    return;
  }

  mensajes.textContent = message;
  mensajes.style.color = type === "bien" ? "green" : "red";
};

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("loginForm");

  if (!form) {
    return;
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const email = form.email.value.trim();
    const password = form.password.value;

    if (!email || !password) {
      showLoginMessage("Todos los campos son obligatorios.", "error");
      return;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      showLoginMessage("Ingresa un email valido.", "error");
      return;
    }

    try {
      const response = await fetch("php/login.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          email,
          password,
        }),
      });

      const result = await response.json();

      if (!response.ok) {
        showLoginMessage(result.mensaje || "No se pudo iniciar sesion.", "error");
        return;
      }

      showLoginMessage(result.mensaje, "bien");
      form.reset();

      if (result.usuario && typeof window.setAuthenticatedUser === "function") {
        window.setAuthenticatedUser(result.usuario);
      }

      if (typeof window.closeAuthModals === "function") {
        window.closeAuthModals(false);
      }
    } catch (error) {
      showLoginMessage("Error al conectar con el servidor.", "error");
    }
  });
});
