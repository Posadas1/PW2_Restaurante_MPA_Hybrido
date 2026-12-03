<?php
$tituloPagina = 'Mesas - Restaurante';
$seccionActiva = 'mesas';
require_once __DIR__ . '/../layouts/header.php';
$token = htmlspecialchars($_SESSION['token']);
?>
<link rel="stylesheet" href="/restaurante-app/public/css/mesas.css">

<main class="page-container">
  <section class="dashboard-header">
    <div class="dashboard-greeting">
      <h1>Mesas</h1>
      <p>Administra las mesas y su estado.</p>
    </div>
  </section>

  <?php if ($mensaje): ?>
    <div class="aviso <?= $mensaje['ok'] ? 'aviso-ok' : 'aviso-error' ?>">
      <?= htmlspecialchars($mensaje['texto']) ?>
    </div>
  <?php endif; ?>

  <section class="panel-card">
    <div class="panel-header">
      <h2 class="panel-title"><?= $editar ? 'Editar mesa' : 'Nueva mesa' ?></h2>
    </div>
    <form method="post" class="form-mesa">
      <input type="hidden" name="token" value="<?= $token ?>">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($editar['id'] ?? 0) ?>">
      <input type="text" name="codigo" placeholder="Número (ej. A1)" maxlength="10" required
             value="<?= htmlspecialchars($editar['codigo'] ?? '') ?>">
      <input type="number" name="capacidad" placeholder="Capacidad" min="1" max="30" required
             value="<?= htmlspecialchars((string) ($editar['capacidad'] ?? '')) ?>">
      <button type="submit" class="btn-primary">Guardar</button>
      <?php if ($editar): ?>
        <a href="/restaurante-app/index.php?modulo=mesas">Cancelar</a>
      <?php endif; ?>
    </form>
  </section>

  <section class="mesas-grid">
    <?php foreach ($mesas as $mesa): ?>
      <?php $estado = $mesa['estado']; ?>
      <article class="panel-card">
        <div class="panel-header">
          <h2 class="panel-title">Mesa <?= htmlspecialchars($mesa['codigo']) ?></h2>
          <span class="estado estado-<?= htmlspecialchars($estado) ?>">
            <?= htmlspecialchars(ucfirst($estado)) ?>
          </span>
        </div>
        <p><?= (int) $mesa['capacidad'] ?> personas</p>
        <p><?= (int) $mesa['pendientes'] ?> pedido(s) pendiente(s)</p>

        <div class="mesa-acciones">
          <form method="post">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="id" value="<?= (int) $mesa['id'] ?>">
            <?php if ($estado !== 'ocupada'): ?>
              <button name="accion" value="ocupar" class="btn-primary">Ocupar</button>
            <?php endif; ?>
            <?php if ($estado !== 'disponible'): ?>
              <button name="accion" value="liberar" class="btn-primary">Liberar</button>
            <?php else: ?>
              <button name="accion" value="eliminar" class="btn-eliminar"
                      onclick="return confirm('¿Eliminar esta mesa?')">Eliminar</button>
            <?php endif; ?>
          </form>
          <a href="/restaurante-app/index.php?modulo=mesas&editar=<?= (int) $mesa['id'] ?>">Editar</a>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
