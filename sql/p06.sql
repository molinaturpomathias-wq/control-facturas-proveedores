-- Se instala solo en la base de pruebas. El servicio escribe primero la harina.
CREATE TRIGGER fallo_azucar BEFORE UPDATE ON compras FOR EACH ROW
BEGIN
 IF OLD.id=2 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo controlado en la segunda linea';
 END IF;
END
