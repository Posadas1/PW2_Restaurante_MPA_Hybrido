<?php
$tituloPagina = 'Mesas - Restaurante';
$seccionActiva = 'mesas';
require_once __DIR__ . '/../layouts/header.php';
$token = htmlspecialchars($_SESSION['token']);
$e = fn($v) => htmlspecialchars((string) $v);
$estadosOrden = ['abierto' => 'Abierta', 'en_cocina' => 'En cocina', 'servido' => 'Servida'];
?>
<link rel="stylesheet" href="/restaurante-app/public/css/mesas.css">

<main class="page-container">
  <div class="barra-mesas">
    <h1>Mesas</h1>
    <div class="leyenda">
      <span><i class="punto disponible"></i>Disponible</span>
      <span><i class="punto ocupada"></i>Ocupada</span>
      <span><i class="punto reservada"></i>Reservada</span>
    </div>
    <div class="barra-botones">
      <button type="button" class="btn-claro" data-abrir="form-mesa">Agregar mesa</button>
      <a class="btn-primary" href="/restaurante-app/index.php?modulo=pedidos&accion=crear">+ Nueva Orden</a>
    </div>
  </div>

  <?php if ($mensaje): ?>
    <div class="aviso <?= $mensaje['ok'] ? 'aviso-ok' : 'aviso-error' ?>"><?= $e($mensaje['texto']) ?></div>
  <?php endif; ?>

  <section class="plano">
    <?php if (!$mesas): ?>
      <p>Todavía no hay mesas registradas.</p>
    <?php endif; ?>

    <?php foreach ($mesas as $m): ?>
      <?php
        $id = (int) $m['id'];
        $cap = (int) $m['capacidad'];
        $grande = $cap > 4;
        $lados = $cap >= 4 ? 2 : 0;                  // sillas a los costados
        $arriba = (int) ceil(($cap - $lados) / 2);   // el resto arriba y abajo
        $abajo = $cap - $lados - $arriba;
        $pedido = array_key_first($ordenes[$id] ?? []);
        $reserva = $reservas[$id][0] ?? null;
      ?>
      <button type="button" class="mesa <?= $e($m['estado']) ?> <?= $grande ? 'grande' : '' ?>"
              data-id="<?= $id ?>" data-codigo="<?= $e($m['codigo']) ?>" aria-pressed="false">
        <span class="sillas horizontal"><?= str_repeat('<i></i>', $arriba) ?></span>
        <span class="mesa-centro">
          <span class="sillas vertical"><?= $lados ? '<i></i>' : '' ?></span>
          <span class="tablero">
            <?php if ($pedido): ?><small>Orden #<?= (int) $pedido ?></small><?php endif; ?>
            <strong><?= $e($m['codigo']) ?></strong>
            <?php if ($m['estado'] === 'ocupada' && $pedido): ?>
              <small class="chip"><?= $e($estadosOrden[$ordenes[$id][$pedido]['estado']]) ?></small>
            <?php elseif ($m['estado'] === 'reservada' && $reserva): ?>
              <small class="chip"><?= $e(date('d/m H:i', strtotime($reserva['fecha']))) ?></small>
            <?php else: ?>
              <small><?= $cap ?> pers.</small>
            <?php endif; ?>
          </span>
          <span class="sillas vertical"><?= $lados ? '<i></i>' : '' ?></span>
        </span>
        <span class="sillas horizontal"><?= str_repeat('<i></i>', $abajo) ?></span>
      </button>
    <?php endforeach; ?>
  </section>

  <div class="seleccion" id="seleccion" hidden>
    <span>Mesa seleccionada:</span>
    <button type="button" class="btn-claro" id="quitar"><span id="sel-codigo"></span> ✕</button>
    <button type="button" class="btn-claro" id="ver-reservas">Info reservación</button>
    <button type="button" class="btn-primary" id="ver-detalle">Detalle mesa</button>
  </div>

  <?php foreach ($mesas as $m): ?>
    <?php $id = (int) $m['id']; ?>
    <dialog id="reservas-<?= $id ?>">
      <header><h2>Reservaciones · <?= $e($m['codigo']) ?></h2><button type="button" data-cerrar>✕</button></header>
      <?php if (empty($reservas[$id])): ?>
        <p>No hay reservaciones próximas.</p>
      <?php else: ?>
        <table>
          <tr><th>Cliente</th><th>Fecha</th><th>Hora</th><th>Personas</th></tr>
          <?php foreach ($reservas[$id] as $r): ?>
            <tr>
              <td><?= $e($r['cliente']) ?></td>
              <td><?= $e(date('d/m/Y', strtotime($r['fecha']))) ?></td>
              <td><?= $e(date('H:i', strtotime($r['fecha']))) ?></td>
              <td><?= (int) $r['personas'] ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </dialog>

    <dialog id="detalle-<?= $id ?>">
      <header><h2>Detalle de mesa <?= $e($m['codigo']) ?></h2><button type="button" data-cerrar>✕</button></header>
      <p><?= (int) $m['capacidad'] ?> personas · <?= $e(ucfirst($m['estado'])) ?></p>

      <?php if (empty($ordenes[$id])): ?>
        <p>Sin órdenes pendientes.</p>
      <?php else: ?>
        <?php foreach ($ordenes[$id] as $num => $o): ?>
          <h3>Orden #<?= (int) $num ?> · <?= $e($estadosOrden[$o['estado']]) ?></h3>
          <table>
            <tr><th>Platillo</th><th>Cant.</th><th>Importe</th></tr>
            <?php $total = 0; ?>
            <?php foreach ($o['items'] as $i): ?>
              <?php $importe = $i['CANTIDAD'] * $i['PRECIO_UNITARIO']; $total += $importe; ?>
              <tr><td><?= $e($i['NOMBRE']) ?></td><td><?= (int) $i['CANTIDAD'] ?></td><td>L <?= number_format($importe, 2) ?></td></tr>
            <?php endforeach; ?>
            <tr><th colspan="2">Subtotal</th><th>L <?= number_format($total, 2) ?></th></tr>
          </table>
        <?php endforeach; ?>
      <?php endif; ?>

      <form method="post" class="mesa-acciones">
        <input type="hidden" name="token" value="<?= $token ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php if ($m['estado'] !== 'ocupada'): ?>
          <button name="accion" value="ocupar" class="btn-primary">Ocupar</button>
        <?php endif; ?>
        <?php if ($m['estado'] !== 'disponible'): ?>
          <button name="accion" value="liberar" class="btn-primary">Liberar</button>
        <?php else: ?>
          <button name="accion" value="eliminar" class="btn-eliminar"
                  onclick="return confirm('¿Eliminar esta mesa?')">Eliminar</button>
        <?php endif; ?>
        <a href="/restaurante-app/index.php?modulo=mesas&editar=<?= $id ?>">Editar</a>
      </form>
    </dialog>
  <?php endforeach; ?>

  <dialog id="form-mesa" <?= $editar ? 'data-auto' : '' ?>>
    <header><h2><?= $editar ? 'Editar mesa' : 'Nueva mesa' ?></h2><button type="button" data-cerrar>✕</button></header>
    <form method="post" class="form-mesa">
      <input type="hidden" name="token" value="<?= $token ?>">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($editar['id'] ?? 0) ?>">
      <input type="text" name="codigo" placeholder="Número (ej. A1)" maxlength="10" required value="<?= $e($editar['codigo'] ?? '') ?>">
      <input type="number" name="capacidad" placeholder="Capacidad" min="1" max="30" required value="<?= $e($editar['capacidad'] ?? '') ?>">
      <button type="submit" class="btn-primary">Guardar</button>
    </form>
  </dialog>
</main>

<script>
  (function () {
    const barra = document.getElementById('seleccion');
    let actual = null;
    const abrir = (id) => document.getElementById(id).showModal();

    function seleccionar(mesa) {
      if (actual) actual.setAttribute('aria-pressed', 'false');
      actual = mesa;
      barra.hidden = !mesa;
      if (mesa) {
        mesa.setAttribute('aria-pressed', 'true');
        document.getElementById('sel-codigo').textContent = mesa.dataset.codigo;
      }
    }

    document.querySelectorAll('.mesa').forEach(m => m.onclick = () => seleccionar(m));
    document.getElementById('quitar').onclick = () => seleccionar(null);
    document.getElementById('ver-reservas').onclick = () => abrir('reservas-' + actual.dataset.id);
    document.getElementById('ver-detalle').onclick = () => abrir('detalle-' + actual.dataset.id);
    document.querySelectorAll('[data-abrir]').forEach(b => b.onclick = () => abrir(b.dataset.abrir));
    document.querySelectorAll('[data-cerrar]').forEach(b => b.onclick = () => b.closest('dialog').close());
    if (document.querySelector('dialog[data-auto]')) abrir('form-mesa');
  })();
</script>
</body>
</html>
