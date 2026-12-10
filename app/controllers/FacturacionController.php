<?php
declare(strict_types=1);
require_once __DIR__.'/../models/FacturacionModel.php';
if(session_status()===PHP_SESSION_NONE)session_start();
header('Content-Type: application/json; charset=utf-8');
function factJson(array $data,int $status=200): never {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
try {
 $m=new FacturacionModel();$action=$_GET['action']??'estado';$u=$_SESSION['usuario']??[];$uid=(int)($u['id']??0);$rol=strtolower(trim((string)($u['rol']??'')));
 if(!in_array($rol,['administrador','admin','gerente','cajero'],true))factJson(['ok'=>false,'mensaje'=>'No tienes permiso para operar la caja.'],403);
 if($uid<=0)factJson(['ok'=>false,'mensaje'=>'Sesión no válida.'],401);
 if($_SERVER['REQUEST_METHOD']==='GET'){
  if($action==='detalle'){$d=$m->detallePedido((int)($_GET['id']??0));if(!$d)factJson(['ok'=>false,'mensaje'=>'Pedido no encontrado.'],404);factJson(['ok'=>true,'pedido'=>$d]);}
  if($action==='historial')factJson(['ok'=>true,'facturas'=>$m->historial()]);
  $c=$m->cajaAbierta();factJson(['ok'=>true,'caja'=>$c,'resumen'=>$c?$m->resumenCaja((int)$c['ID_CAJA']):null,'pedidos'=>$m->pedidosPorCobrar()]);
 }
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $in=json_decode(file_get_contents('php://input')?:'',true);if(!is_array($in))factJson(['ok'=>false,'mensaje'=>'Solicitud inválida.'],400);
  if($action==='abrir'){$id=$m->abrirCaja($uid,(float)($in['monto_inicial']??0),trim((string)($in['observaciones']??''))?:null);factJson(['ok'=>true,'id'=>$id,'mensaje'=>'Caja abierta correctamente.'],201);}
  if($action==='cerrar'){$m->cerrarCaja($uid,(int)($in['id_caja']??0),trim((string)($in['observaciones']??''))?:null);factJson(['ok'=>true,'mensaje'=>'Caja cerrada correctamente.']);}
  if($action==='cobrar'){$r=$m->cobrar((int)($in['pedido_id']??0),$uid,(string)($in['metodo_pago']??''),(float)($in['impuesto_pct']??0),(float)($in['descuento']??0),(float)($in['recibido']??0),trim((string)($in['referencia']??''))?:null);factJson(['ok'=>true,'factura'=>$r,'mensaje'=>'Cobro registrado. La mesa se liberó si no tiene otros pedidos pendientes.'],201);}
 }
 factJson(['ok'=>false,'mensaje'=>'Acción no permitida.'],405);
} catch(Throwable $e){factJson(['ok'=>false,'mensaje'=>$e->getMessage()],400);}
