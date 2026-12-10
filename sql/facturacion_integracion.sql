-- Ejecutar una sola vez sobre restaurante_db después de importar restaurante_db.sql.
-- Corrige la regla de liberación: un pedido en estado 'listo' también sigue pendiente de pago.
DROP TRIGGER IF EXISTS TRG_MESAS_EVITAR_LIBERAR_CON_PENDIENTES;
DELIMITER $$
CREATE TRIGGER TRG_MESAS_EVITAR_LIBERAR_CON_PENDIENTES
BEFORE UPDATE ON mesas FOR EACH ROW
BEGIN
    DECLARE PEDIDOS_PENDIENTES INT DEFAULT 0;
    IF OLD.ESTADO <> 'disponible' AND NEW.ESTADO = 'disponible' THEN
        SELECT COUNT(*) INTO PEDIDOS_PENDIENTES
        FROM pedidos P
        WHERE P.ID_MESA = NEW.ID_MESA
          AND P.ESTADO IN ('abierto', 'en_cocina', 'listo', 'servido');
        IF PEDIDOS_PENDIENTES > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se puede liberar la mesa: tiene pedidos pendientes de liquidación.';
        END IF;
    END IF;
END$$
DELIMITER ;

-- Corrige el usuario administrador de prueba del volcado original, solo si conserva
-- la contraseña en texto plano que venía en PASSWORD_HASH.
UPDATE usuarios
SET PASSWORD_HASH = '$2y$12$JhnMCjdKsEAtfwI43smKKOYZBNkcHGiaMlLxEtevEK53M9T2WBrGm'
WHERE USUARIO = 'alopez' AND PASSWORD_HASH = '12345678';
