<?php
namespace Panaderia;

class Repositorio
{
    public \PDO $db;

    public function __construct(array $c)
    {
        $dsn = "mysql:host={$c['host']};port={$c['puerto']};dbname={$c['base']};charset=utf8mb4";
        $this->db = new \PDO($dsn, $c['usuario'], $c['clave'], [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false
        ]);
        $this->db->exec("SET time_zone='-05:00'");
    }

    public function consulta(string $sql, array $valores = []): array
    {
        $q = $this->db->prepare($sql);
        $q->execute($valores);
        $filas = $q->columnCount() ? $q->fetchAll() : [];
        $q->closeCursor();
        return $filas;
    }

    public function compras(string $sede, bool $bloquear = false): array
    {
        $sql = 'SELECT *, LEAST(pedido,aceptado)-habilitado AS disponible
                FROM compras WHERE sede=? ORDER BY id';
        return $this->consulta($sql.($bloquear ? ' FOR UPDATE' : ''), [$sede]);
    }
}
