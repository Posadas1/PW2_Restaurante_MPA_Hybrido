<?php
$tituloPagina = 'Menú - Restaurante';
$seccionActiva = 'menu';

$categorias = ['Todos', 'Entradas', 'Platos fuertes', 'Postres', 'Bebidas'];

$platillos = [
    [
        'nombre' => 'Sopa de caracol',
        'categoria' => 'Entradas',
        'descripcion' => 'Sopa cremosa preparada con leche de coco, caracol, yuca y especias de la casa.',
        'precio' => 180.00,
        'disponible' => true
    ],
    [
        'nombre' => 'Pollo con tajadas',
        'categoria' => 'Platos fuertes',
        'descripcion' => 'Pollo crujiente servido con tajadas de plátano verde, ensalada fresca y aderezo de la casa.',
        'precio' => 220.00,
        'disponible' => true
    ],
    [
        'nombre' => 'Pastel de tres leches',
        'categoria' => 'Postres',
        'descripcion' => 'Pastel suave y húmedo, bañado con una mezcla de tres leches y cubierto con crema.',
        'precio' => 95.00,
        'disponible' => false
    ],
    [
        'nombre' => 'Jugo natural',
        'categoria' => 'Bebidas',
        'descripcion' => 'Jugo preparado al momento con fruta fresca y servido frío.',
        'precio' => 55.00,
        'disponible' => true
    ],
    [
        'nombre' => 'Baleadas especiales',
        'categoria' => 'Platos fuertes',
        'descripcion' => 'Tortillas de harina rellenas de frijoles, queso y mantequilla, con aguacate y huevo.',
        'precio' => 110.00,
        'disponible' => true
    ],
    [
        'nombre' => 'Enchiladas hondureñas',
        'categoria' => 'Entradas',
        'descripcion' => 'Tostada crujiente con carne molida, repollo, huevo cocido y salsa preparada en casa.',
        'precio' => 125.00,
        'disponible' => true
    ],
];

require_once __DIR__ . '/../layouts/header.php';
?>

<main class="page-container">
    <section class="dashboard-header">
        <div class="dashboard-greeting">
            <h1>Menú</h1>
            <p>Administra las categorías y los platillos del restaurante.</p>
        </div>

        <button class="btn-primary" type="button">
            <span>＋</span>
            <span>Agregar platillo</span>
        </button>
    </section>

    <section class="menu-tools">
        <label class="menu-search">
            <span>⌕</span>
            <input type="search" placeholder="Buscar platillo...">
        </label>

        <button class="menu-secondary-button" type="button">
            Administrar categorías
        </button>
    </section>

    <nav class="menu-categories" aria-label="Categorías del menú">
        <?php foreach ($categorias as $indice => $categoria): ?>
            <button
                class="menu-category-button <?= $indice === 0 ? 'active' : '' ?>"
                data-categoria="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>"
                type="button"
            >
                <?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>
            </button>
        <?php endforeach; ?>
    </nav>

    <section class="menu-grid" aria-label="Platillos">
        <?php foreach ($platillos as $platillo): ?>
            <article
                class="menu-card"
                data-categoria="<?= htmlspecialchars($platillo['categoria'], ENT_QUOTES, 'UTF-8') ?>"
            >
                <div class="menu-card-image"></div>

                <div class="menu-card-content">
                    <div class="menu-card-heading">
                        <div>
                            <span class="menu-card-category">
                                <?= htmlspecialchars($platillo['categoria'], ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <h2>
                                <?= htmlspecialchars($platillo['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>
                        </div>

                        <strong class="menu-card-price">
                            L <?= number_format($platillo['precio'], 2) ?>
                        </strong>
                    </div>

                    <p class="menu-card-description">
                        <?= htmlspecialchars($platillo['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <div class="menu-card-actions">
                        <button class="menu-edit-button" type="button">Editar</button>
                        <button class="menu-delete-button" type="button">Eliminar</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</main>

<script src="/restaurante-app/public/js/menu.js"></script>
</body>
</html>