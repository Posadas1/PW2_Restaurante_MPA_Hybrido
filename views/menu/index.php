<?php
$tituloPagina = 'Menú - Restaurante';
$seccionActiva = 'menu';
$token = htmlspecialchars((string) ($_SESSION['token'] ?? ''), ENT_QUOTES, 'UTF-8');
$categorias ??= [];
$platillos ??= [];
$mensaje ??= null;
$categoriasActivas = array_values(array_filter(
    $categorias,
    static fn(array $c): bool => (int) ($c['activa'] ?? 0) === 1
));
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../layouts/header.php';
?>

<main class="page-container" data-token="<?= $token ?>">
    <?php if (is_array($mensaje) && !empty($mensaje['texto'])): ?>
        <div
            class="alert <?= !empty($mensaje['ok']) ? 'alert-success' : 'alert-error' ?>"
            role="status"
        >
            <?= $e($mensaje['texto']) ?>
        </div>
    <?php endif; ?>

    <section class="dashboard-header">
        <div class="dashboard-greeting">
            <h1>Menú</h1>
        </div>

        <button class="btn-primary" type="button" data-abrir="modal-platillo">
            <span>＋</span>
            <span>Agregar platillo</span>
        </button>
    </section>

    <section class="menu-tools">
        <label class="menu-search" for="buscar-platillo">
            <span>⌕</span>
            <input
                id="buscar-platillo"
                name="busqueda"
                type="search"
                placeholder="Buscar platillo..."
            >
        </label>

        <button class="menu-secondary-button" type="button" data-abrir="modal-categorias">
            Administrar categorías
        </button>
    </section>

    <nav class="menu-categories" aria-label="Categorías del menú">
        <button
            class="menu-category-button active"
            data-id="todos"
            data-categoria="todos"
            type="button"
        >
            Todos
        </button>
        <?php foreach ($categoriasActivas as $categoria): ?>
            <button
                class="menu-category-button"
                data-id="<?= (int) $categoria['id'] ?>"
                data-categoria="<?= $e($categoria['nombre']) ?>"
                type="button"
            >
                <?= $e($categoria['nombre']) ?>
            </button>
        <?php endforeach; ?>
    </nav>

    <section class="menu-grid" aria-label="Platillos">
        <?php foreach ($platillos as $platillo): ?>
            <article
                class="menu-card"
                data-id="<?= (int) $platillo['id'] ?>"
                data-id-categoria="<?= (int) $platillo['id_categoria'] ?>"
                data-categoria="<?= $e($platillo['categoria']) ?>"
                data-nombre="<?= $e($platillo['nombre']) ?>"
                data-descripcion="<?= $e($platillo['descripcion'] ?? '') ?>"
                data-precio="<?= $e($platillo['precio']) ?>"
                data-imagen="<?= $e($platillo['imagen_url'] ?? '') ?>"
                data-disponible="<?= (int) $platillo['disponible'] ?>"
            >
                <div class="menu-card-image">
                    <?php if (!empty($platillo['imagen_url'])): ?>
                        <img
                            src="<?= $e($platillo['imagen_url']) ?>"
                            alt="<?= $e($platillo['nombre']) ?>"
                        >
                    <?php endif; ?>
                </div>

                <div class="menu-card-content">
                    <div class="menu-card-heading">
                        <div>
                            <span class="menu-card-category">
                                <?= $e($platillo['categoria']) ?>
                            </span>

                            <h2>
                                <?= $e($platillo['nombre']) ?>
                            </h2>
                        </div>

                        <strong class="menu-card-price">
                            L <?= number_format((float) $platillo['precio'], 2) ?>
                        </strong>
                    </div>

                    <p class="menu-card-description">
                        <?= $e($platillo['descripcion'] ?? '') ?>
                    </p>

                    <div class="menu-card-actions">
                        <button class="menu-edit-button" type="button">Editar</button>
                        <form method="post">
                            <input type="hidden" name="token" value="<?= $token ?>">
                            <input type="hidden" name="accion" value="eliminar_platillo">
                            <input type="hidden" name="id" value="<?= (int) $platillo['id'] ?>">
                            <button class="menu-delete-button" type="submit">Eliminar</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

   <dialog id="modal-platillo" class="menu-dialog">
    <div class="menu-dialog__header">
        <h2 id="modal-platillo-titulo" class="menu-dialog__title">Nuevo platillo</h2>
        <button type="button" class="menu-dialog__close" data-cerrar aria-label="Cerrar">✕</button>
    </div>

    <form method="post" id="form-platillo" class="menu-form">
        <input type="hidden" name="token" value="<?= $token ?>">
        <input type="hidden" name="accion" value="crear_platillo">
        <input type="hidden" name="id" value="">

        <div class="menu-form__row">
            <div class="menu-form__group">
                <label for="platillo-categoria">Categoría</label>
                <select id="platillo-categoria" name="id_categoria" required>
                    <?php if (empty($categoriasActivas)): ?>
                        <option value="" disabled selected>Crea una categoría activa primero</option>
                    <?php else: ?>
                        <?php foreach ($categoriasActivas as $categoria): ?>
                            <option value="<?= (int) $categoria['id'] ?>">
                                <?= $e($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="menu-form__group">
                <label for="platillo-precio">Precio (L)</label>
                <input
                    id="platillo-precio"
                    type="number"
                    name="precio"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    required
                >
            </div>
        </div>

        <div class="menu-form__group">
            <label for="platillo-nombre">Nombre</label>
            <input
                id="platillo-nombre"
                type="text"
                name="nombre"
                maxlength="120"
                placeholder="Ej. Baleadas con todo"
                required
            >
        </div>

        <div class="menu-form__group">
            <label for="platillo-descripcion">Descripción</label>
            <textarea
                id="platillo-descripcion"
                name="descripcion"
                rows="3"
                placeholder="Ingredientes o detalles del platillo..."
            ></textarea>
        </div>

        <div class="menu-form__group">
            <label for="platillo-imagen">URL de imagen</label>
            <input
                id="platillo-imagen"
                type="text"
                name="imagen_url"
                placeholder="https://..."
            >
        </div>

        <label class="menu-form__check" for="platillo-disponible">
            <input id="platillo-disponible" type="checkbox" name="disponible" value="1" checked>
            <span>Disponible</span>
        </label>

        <div class="menu-form__footer">
            <button type="button" class="menu-secondary-button" data-cerrar>Cerrar</button>
            <button
                type="submit"
                class="btn-primary"
                <?= empty($categoriasActivas) ? 'disabled' : '' ?>
            >
                Guardar
            </button>
        </div>
    </form>
</dialog>

    <dialog id="modal-categorias">
        <header>
            <h2>Categorías</h2>
            <button type="button" data-cerrar aria-label="Cerrar">✕</button>
        </header>
        <form method="post" id="form-categoria">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="accion" value="crear_categoria">
            <input type="hidden" name="id" value="">

            <label for="categoria-nombre">Nombre</label>
            <input id="categoria-nombre" type="text" name="nombre" maxlength="100" required>

            <label for="categoria-descripcion">Descripción</label>
            <textarea id="categoria-descripcion" name="descripcion"></textarea>

            <label for="categoria-activa">
                <input id="categoria-activa" type="checkbox" name="activa" value="1" checked>
                Activa
            </label>

            <button type="submit" class="btn-primary">Guardar</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $categoria): ?>
                    <tr>
                        <td><?= $e($categoria['nombre']) ?></td>
                        <td><?= $e($categoria['descripcion'] ?? '') ?></td>
                        <td><?= (int) $categoria['activa'] === 1 ? 'Activa' : 'Inactiva' ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="token" value="<?= $token ?>">
                                <input type="hidden" name="accion" value="eliminar_categoria">
                                <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
                                <button type="submit" class="menu-delete-button">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </dialog>
</main>

<script src="/restaurante-app/public/js/menu.js"></script>
</body>
</html>