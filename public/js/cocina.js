
"use strict";

document.addEventListener("DOMContentLoaded", function () {

    // Actualizar automáticamente las comandas cada 60 segundos.
    const tiempoActualizacion = 60000;

    // Botón para actualizar manualmente los pedidos.
    const botonActualizar = document.getElementById("btn-actualizar");

    if (botonActualizar) {
        botonActualizar.addEventListener("click", function () {
            location.reload();
        });
    }

    // Evitar envíos repetidos al cambiar el estado de un platillo.
    const formularios = document.querySelectorAll(".form-estado");

    formularios.forEach(function (formulario) {
        formulario.addEventListener("submit", function () {

            const boton = formulario.querySelector("button[type='submit']");

            if (boton) {
                boton.disabled = true;
                boton.textContent = "Actualizando...";
            }

        });
    });

    // Mostrar la hora actual en la pantalla.
    function actualizarReloj() {
        const reloj = document.getElementById("reloj-cocina");

        if (!reloj) return;

        const ahora = new Date();

        reloj.textContent = ahora.toLocaleTimeString("es-HN", {
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        });
    }

    actualizarReloj();
    setInterval(actualizarReloj, 1000);

    // Actualización automática de las comandas.
    setTimeout(function () {
        location.reload();
    }, tiempoActualizacion);

});
