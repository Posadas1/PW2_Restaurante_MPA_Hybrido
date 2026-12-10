document.addEventListener('DOMContentLoaded', () => {
    const botonesCategoria = document.querySelectorAll('.menu-category-button');
    const tarjetasPlatillo = document.querySelectorAll('.menu-card');
    const inputBusqueda = document.getElementById('buscar-platillo');

    const modalPlatillo = document.getElementById('modal-platillo');
    const formPlatillo = document.getElementById('form-platillo');
    const tituloModalPlatillo = document.getElementById('modal-platillo-titulo');

    const modalCategorias = document.getElementById('modal-categorias');
    const formCategoria = document.getElementById('form-categoria');

    let categoriaActiva = 'todos';

    const aplicarFiltros = () => {
        const termino = (inputBusqueda?.value || '').trim().toLowerCase();

        tarjetasPlatillo.forEach((tarjeta) => {
            const categoriaPlatillo = (tarjeta.dataset.categoria || '').toLowerCase();
            const nombrePlatillo = (tarjeta.dataset.nombre || '').toLowerCase();
            const descPlatillo = (tarjeta.dataset.descripcion || '').toLowerCase();

            const coincideCategoria =
                categoriaActiva === 'todos' || categoriaPlatillo === categoriaActiva;
            const coincideTexto =
                termino === '' ||
                nombrePlatillo.includes(termino) ||
                descPlatillo.includes(termino) ||
                categoriaPlatillo.includes(termino);

            tarjeta.style.display = coincideCategoria && coincideTexto ? '' : 'none';
        });
    };

    botonesCategoria.forEach((boton) => {
        boton.addEventListener('click', () => {
            categoriaActiva = (boton.dataset.categoria || 'todos').toLowerCase();

            botonesCategoria.forEach((otroBoton) => {
                otroBoton.classList.remove('active');
            });

            boton.classList.add('active');
            aplicarFiltros();
        });
    });

    inputBusqueda?.addEventListener('input', aplicarFiltros);

    document.querySelector('[data-abrir="modal-platillo"]')?.addEventListener('click', () => {
        if (!modalPlatillo || !formPlatillo) return;

        formPlatillo.reset();
        if (tituloModalPlatillo) {
            tituloModalPlatillo.textContent = 'Nuevo platillo';
        }
        formPlatillo.querySelector('input[name="accion"]').value = 'crear_platillo';
        formPlatillo.querySelector('input[name="id"]').value = '';

        const checkDisponible = formPlatillo.querySelector('input[name="disponible"]');
        if (checkDisponible) {
            checkDisponible.checked = true;
        }

        modalPlatillo.showModal();
    });

    document.querySelector('[data-abrir="modal-categorias"]')?.addEventListener('click', () => {
        if (!modalCategorias) return;

        if (formCategoria) {
            formCategoria.reset();
            formCategoria.querySelector('input[name="accion"]').value = 'crear_categoria';
            formCategoria.querySelector('input[name="id"]').value = '';
            const checkActiva = formCategoria.querySelector('input[name="activa"]');
            if (checkActiva) {
                checkActiva.checked = true;
            }
        }

        modalCategorias.showModal();
    });

    document.querySelectorAll('dialog [data-cerrar]').forEach((botonCerrar) => {
        botonCerrar.addEventListener('click', () => {
            botonCerrar.closest('dialog')?.close();
        });
    });

    document.querySelectorAll('dialog').forEach((dialogo) => {
        dialogo.addEventListener('click', (evento) => {
            if (evento.target === dialogo) {
                dialogo.close();
            }
        });
    });

    document.querySelectorAll('.menu-edit-button').forEach((botonEditar) => {
        botonEditar.addEventListener('click', () => {
            const tarjeta = botonEditar.closest('.menu-card');
            if (!tarjeta || !modalPlatillo || !formPlatillo) return;

            if (tituloModalPlatillo) {
                tituloModalPlatillo.textContent = 'Editar platillo';
            }

            formPlatillo.querySelector('input[name="accion"]').value = 'editar_platillo';
            formPlatillo.querySelector('input[name="id"]').value = tarjeta.dataset.id || '';

            const selectCategoria = formPlatillo.querySelector('select[name="id_categoria"]');
            if (selectCategoria && tarjeta.dataset.idCategoria) {
                selectCategoria.value = tarjeta.dataset.idCategoria;
            }

            formPlatillo.querySelector('input[name="nombre"]').value = tarjeta.dataset.nombre || '';
            formPlatillo.querySelector('textarea[name="descripcion"]').value =
                tarjeta.dataset.descripcion || '';
            formPlatillo.querySelector('input[name="precio"]').value = tarjeta.dataset.precio || '';
            formPlatillo.querySelector('input[name="imagen_url"]').value =
                tarjeta.dataset.imagen || '';

            const checkDisponible = formPlatillo.querySelector('input[name="disponible"]');
            if (checkDisponible) {
                checkDisponible.checked = tarjeta.dataset.disponible === '1';
            }

            modalPlatillo.showModal();
        });
    });
});

console.log({
  btnPlatillo: document.querySelector('[data-abrir="modal-platillo"]'),
  modalPlatillo: document.getElementById('modal-platillo'),
  btnCategorias: document.querySelector('[data-abrir="modal-categorias"]'),
  modalCategorias: document.getElementById('modal-categorias')
});