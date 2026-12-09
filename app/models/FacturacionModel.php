<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';

class FacturacionModel {
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function cajaAbierta(): ?array {
        $q=$this->db->query("SELECT c.*, u.NOMBRE_COMPLETO AS CAJERO FROM cajas c JOIN usuarios u ON u.ID_USUARIO=c.ID_USUARIO_APERTURA WHERE c.ESTADO='abierta' ORDER BY c.ID_CAJA DESC LIMIT 1");
        $r=$q->fetch(); return $r ?: null;
    }
    public function resumenCaja(int $id): array {
        $q=$this->db->prepare("SELECT COALESCE(SUM(p.MONTO),0) total, COALESCE(SUM(CASE WHEN p.METODO_PAGO='efectivo' THEN p.MONTO ELSE 0 END),0) efectivo, COUNT(DISTINCT f.ID_FACTURA) facturas FROM facturas f LEFT JOIN pagos p ON p.ID_FACTURA=f.ID_FACTURA WHERE f.ID_CAJA=? AND f.ESTADO='pagada'");
        $q->execute([$id]); return $q->fetch() ?: ['total'=>0,'efectivo'=>0,'facturas'=>0];
    }
    public function abrirCaja(int $usuario, float $monto, ?string $obs): int {
        if ($monto < 0) throw new RuntimeException('El monto inicial no puede ser negativo.');
        if ($this->cajaAbierta()) throw new RuntimeException('Ya existe una caja abierta.');
        $q=$this->db->prepare("INSERT INTO cajas (ID_USUARIO_APERTURA, MONTO_INICIAL, OBSERVACIONES) VALUES (?,?,?)");
        $q->execute([$usuario, number_format($monto,2,'.',''), $obs]); return (int)$this->db->lastInsertId();
    }
    public function cerrarCaja(int $usuario, int $id, ?string $obs): void {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT * FROM cajas WHERE ID_CAJA=? AND ESTADO='abierta' FOR UPDATE"); $q->execute([$id]); $c=$q->fetch();
            if (!$c) throw new RuntimeException('La caja ya está cerrada o no existe.');
            $r=$this->resumenCaja($id); $cierre=(float)$c['MONTO_INICIAL']+(float)$r['efectivo'];
            $u=$this->db->prepare("UPDATE cajas SET ESTADO='cerrada', ID_USUARIO_CIERRE=?, MONTO_CIERRE=?, FECHA_CIERRE=NOW(), OBSERVACIONES=CONCAT(COALESCE(OBSERVACIONES,''), ?) WHERE ID_CAJA=?");
            $u->execute([$usuario, number_format($cierre,2,'.',''), $obs ? ' | Cierre: '.$obs : '', $id]);
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function pedidosPorCobrar(): array {
        $sql="SELECT p.ID_PEDIDO,p.ESTADO,p.CREADO_EN,p.NOTAS_GENERALES,m.NUMERO_MESA,u.NOMBRE_COMPLETO NOMBRE_MESERO,COALESCE(SUM(d.CANTIDAD*d.PRECIO_UNITARIO),0) TOTAL,COUNT(d.ID_DETALLE) ITEMS FROM pedidos p JOIN mesas m ON m.ID_MESA=p.ID_MESA JOIN usuarios u ON u.ID_USUARIO=p.ID_MESERO JOIN detalle_pedidos d ON d.ID_PEDIDO=p.ID_PEDIDO LEFT JOIN facturas f ON f.ID_PEDIDO=p.ID_PEDIDO WHERE p.ESTADO IN ('listo','servido') AND f.ID_FACTURA IS NULL GROUP BY p.ID_PEDIDO ORDER BY p.ID_PEDIDO ASC";
        return $this->db->query($sql)->fetchAll();
    }
    public function detallePedido(int $id): ?array {
        $q=$this->db->prepare("SELECT p.ID_PEDIDO,p.ID_MESA,p.ESTADO,p.NOTAS_GENERALES,m.NUMERO_MESA,u.NOMBRE_COMPLETO NOMBRE_MESERO,COALESCE(SUM(d.CANTIDAD*d.PRECIO_UNITARIO),0) SUBTOTAL FROM pedidos p JOIN mesas m ON m.ID_MESA=p.ID_MESA JOIN usuarios u ON u.ID_USUARIO=p.ID_MESERO JOIN detalle_pedidos d ON d.ID_PEDIDO=p.ID_PEDIDO WHERE p.ID_PEDIDO=? GROUP BY p.ID_PEDIDO");
        $q->execute([$id]); $p=$q->fetch(); if(!$p)return null;
        if(!in_array($p['ESTADO'],['listo','servido'],true)) throw new RuntimeException('El pedido todavía no está listo para cobrar.');
        $f=$this->db->prepare("SELECT ID_FACTURA FROM facturas WHERE ID_PEDIDO=?");$f->execute([$id]);if($f->fetch())throw new RuntimeException('Este pedido ya tiene factura.');
        $d=$this->db->prepare("SELECT d.CANTIDAD,d.PRECIO_UNITARIO,d.OBSERVACIONES,pl.NOMBRE FROM detalle_pedidos d JOIN platillos pl ON pl.ID_PLATILLO=d.ID_PLATILLO WHERE d.ID_PEDIDO=? ORDER BY d.ID_DETALLE");$d->execute([$id]);$p['items']=$d->fetchAll();return $p;
    }
    public function cobrar(int $pedido,int $cajero,string $metodo,float $impuestoPct,float $descuento,float $recibido,?string $referencia): array {
        if(!in_array($metodo,['efectivo','tarjeta','transferencia','otro'],true))throw new RuntimeException('Método de pago inválido.');
        if($impuestoPct<0||$impuestoPct>100||$descuento<0||$recibido<0)throw new RuntimeException('Revisa los valores de impuesto, descuento y pago.');
        $this->db->beginTransaction();
        try {
            $c=$this->cajaAbierta(); if(!$c)throw new RuntimeException('Debes abrir la caja antes de cobrar.');
            $q=$this->db->prepare("SELECT ID_PEDIDO,ID_MESA,ESTADO FROM pedidos WHERE ID_PEDIDO=? FOR UPDATE");$q->execute([$pedido]);$p=$q->fetch();
            if(!$p||!in_array($p['ESTADO'],['listo','servido'],true))throw new RuntimeException('Pedido inexistente o aún no está listo para cobrar.');
            $sum=$this->db->prepare("SELECT COALESCE(SUM(CANTIDAD*PRECIO_UNITARIO),0) FROM detalle_pedidos WHERE ID_PEDIDO=?");$sum->execute([$pedido]);$p['SUBTOTAL']=(float)$sum->fetchColumn();
            $dupe=$this->db->prepare("SELECT ID_FACTURA FROM facturas WHERE ID_PEDIDO=?");$dupe->execute([$pedido]);if($dupe->fetch())throw new RuntimeException('El pedido ya fue facturado.');
            $subtotal=round((float)$p['SUBTOTAL'],2); if($descuento>$subtotal)throw new RuntimeException('El descuento no puede superar el subtotal.');
            $base=$subtotal-$descuento; $tax=round($base*$impuestoPct/100,2); $total=round($base+$tax,2);
            if($metodo==='efectivo' && $recibido+0.0001<$total)throw new RuntimeException('El efectivo recibido no cubre el total.');
            $numero='FAC-'.date('Ymd').'-'.str_pad((string)$pedido,5,'0',STR_PAD_LEFT);
            $ins=$this->db->prepare("INSERT INTO facturas (ID_PEDIDO,ID_CAJA,ID_CAJERO,NUMERO_FACTURA,SUBTOTAL,IMPUESTO,DESCUENTO,TOTAL,ESTADO) VALUES (?,?,?,?,?,?,?,?,'pagada')");
            $ins->execute([$pedido,(int)$c['ID_CAJA'],$cajero,$numero,$subtotal,$tax,$descuento,$total]);$id=(int)$this->db->lastInsertId();
            $pay=$this->db->prepare("INSERT INTO pagos (ID_FACTURA,METODO_PAGO,MONTO,REFERENCIA) VALUES (?,?,?,?)");$pay->execute([$id,$metodo,$total,$referencia]);
            $up=$this->db->prepare("UPDATE pedidos SET ESTADO='facturado' WHERE ID_PEDIDO=?");$up->execute([$pedido]);
            // La mesa se libera solo si ya no tiene ningún otro pedido pendiente.
            $pend=$this->db->prepare("SELECT COUNT(*) FROM pedidos WHERE ID_MESA=? AND ESTADO IN ('abierto','en_cocina','listo','servido')");$pend->execute([(int)$p['ID_MESA']]);
            if((int)$pend->fetchColumn()===0){$mesa=$this->db->prepare("UPDATE mesas SET ESTADO='disponible' WHERE ID_MESA=? AND ESTADO<>'disponible'");$mesa->execute([(int)$p['ID_MESA']]);}
            $this->db->commit();return ['id'=>$id,'numero'=>$numero,'subtotal'=>$subtotal,'impuesto'=>$tax,'descuento'=>$descuento,'total'=>$total,'cambio'=>round(max(0,$recibido-$total),2)];
        } catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function historial(): array {
        return $this->db->query("SELECT f.ID_FACTURA,f.NUMERO_FACTURA,f.TOTAL,f.ESTADO,f.EMITIDA_EN,p.ID_PEDIDO,m.NUMERO_MESA,pa.METODO_PAGO FROM facturas f JOIN pedidos p ON p.ID_PEDIDO=f.ID_PEDIDO JOIN mesas m ON m.ID_MESA=p.ID_MESA LEFT JOIN pagos pa ON pa.ID_FACTURA=f.ID_FACTURA ORDER BY f.ID_FACTURA DESC LIMIT 30")->fetchAll();
    }
}
