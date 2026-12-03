document.addEventListener('DOMContentLoaded', () => {
    const botonesCategoria = document.querySelectorAll('.menu-category-button');
    const tarjetasPlatillo = document.querySelectorAll('.menu-card');

    botonesCategoria.forEach((boton) => {
        boton.addEventListener('click', () => {
            const categoriaSeleccionada =
                boton.dataset.categoria.toLowerCase();

            botonesCategoria.forEach((otroBoton) => {
                otroBoton.classList.remove('active');
            });

            boton.classList.add('active');

            tarjetasPlatillo.forEach((tarjeta) => {
                const categoriaPlatillo =
                    tarjeta.dataset.categoria.toLowerCase();

                const mostrar =
                    categoriaSeleccionada === 'todos' ||
                    categoriaPlatillo === categoriaSeleccionada;

                tarjeta.style.display = mostrar ? '' : 'none';
            });
        });
    });
});