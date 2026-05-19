const resgitroMensajes = (mensaje, tipo) => {
  const mensajes = document.getElementById("registroMensaje");

  if (!mensajes) {
    return;
  }

  mensajes.textContent = mensaje;
  mensajes.style.color = tipo === "bien" ? "green" : "red";
};

const showLoginMessageAfterRegister = (mensaje) => {
  const loginMensaje = document.getElementById("loginMensaje");

  if (!loginMensaje) {
    return;
  }

  loginMensaje.textContent = mensaje;
  loginMensaje.style.color = "green";
};

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("registroForm");

  if (!form) {
    return;
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const nombre = form.nombre.value.trim();
    const apellido = form.apellido.value.trim();
    const email = form.email.value.trim();
    const telefono = form.telefono.value.trim();
    const password = form.password.value;

    if (!nombre || !apellido || !email || !telefono || !password) {
      resgitroMensajes("Todos los campos son obligatorios.", "error");
      return;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      resgitroMensajes("Ingresa un email valido.", "error");
      return;
    }

    if (password.length < 6) {
      resgitroMensajes("La contrasena debe tener al menos 6 caracteres.", "error");
      return;
    }

    try {
      const response = await fetch("php/registro.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          nombre,
          apellido,
          email,
          telefono,
          password,
        }),
      });

      const result = await response.json();

      if (!response.ok) {
        resgitroMensajes(result.mensaje || "No se pudo registrar el usuario.", "error");
        return;
      }

      form.reset();
      resgitroMensajes("", "bien");
      showLoginMessageAfterRegister(`${result.mensaje} Ya puedes iniciar sesion.`);

      if (typeof window.openAuthModal === "function") {
        window.openAuthModal("loginModal");
      }
    } catch (error) {
      resgitroMensajes("Error al conectar con el servidor.", "error");
    }
  });
});
