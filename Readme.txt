RestauranteApp

Módulos: dashboard, menú, mesas, pedidos, cocina, caja y facturación.

REQUISITOS
- PHP 8.1 o superior con PDO MySQL.
- MySQL/MariaDB.
- Base de datos restaurante_db.

INSTALACIÓN
1. Copia la carpeta restaurante-app dentro del directorio público de tu servidor (por ejemplo htdocs).
2. Importa sql/restaurante_db.sql en phpMyAdmin o MariaDB.
3. Ejecuta una vez sql/facturacion_integracion.sql sobre restaurante_db. Este archivo actualiza el trigger que impide liberar mesas con pedidos sin cobrar.
4. Revisa config/database.php. Por defecto usa 127.0.0.1:3306, usuario root y contraseña vacía. Si tu MariaDB escucha en el puerto 3307 (el volcado original indica 3307), define DB_PORT=3307 en el entorno PHP o cambia el puerto allí.
5. Abre http://localhost/restaurante-app/. Usuario administrador de prueba: alopez / 12345678.

FLUJO DE COBRO
1. Un pedido aparece en Caja y Facturación cuando cocina lo marca como listo o el pedido queda servido.
2. Abre la caja con el fondo inicial.
3. Selecciona Cobrar, revisa subtotal, impuesto y descuento, y elige el método de pago.
4. Al confirmar se crea la factura y el pago, el pedido cambia a facturado y la mesa se libera únicamente cuando ya no tiene otros pedidos pendientes.
5. El cierre de caja calcula fondo inicial + pagos en efectivo. Tarjetas y transferencias se muestran en ventas, pero no se suman al efectivo físico.

NOTAS
- El impuesto inicia en 0% porque la tasa fiscal debe confirmarse según la configuración que requiera el proyecto; es editable al cobrar.
- Las tablas cajas, facturas y pagos ya existen en el esquema original; no se requiere crear tablas nuevas.
- El archivo SQL original incluye un usuario de prueba con PASSWORD_HASH que parece texto plano ('12345678'); password_verify no podrá autenticarlo como hash. Usa una cuenta cuyo hash sea válido o genera uno con password_hash() para ese usuario.
