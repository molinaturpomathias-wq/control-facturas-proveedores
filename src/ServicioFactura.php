<?php
namespace Panaderia;

use DomainException;

class ServicioFactura
{
    public function __construct(private Repositorio $repo) {}

    public function procesar(int $cuenta, array $p): int
    {
        $db = $this->repo->db;
        $db->beginTransaction();
        try {
            $id = $this->registrar($cuenta, $p);
            $db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) == 1062) {
                throw new DomainException('El folio o el envío ya existe.', 409);
            }
            throw $e;
        }
    }

    private function registrar(int $cuenta, array $p): int
    {
        $r = $this->repo;
        $u = $r->consulta('SELECT * FROM cuentas WHERE id=? FOR UPDATE', [$cuenta])[0];
        $id = (int)($p['id'] ?? 0);
        $accion = $p['accion'] ?? '';
        $clave = $p['clave'] ?? '';
        if (!preg_match('/^[a-f0-9]{32}$/D', $clave) || !in_array($accion,['enviar','validar','devolver'],true)) {
            throw new DomainException('Envío incompleto.',422);
        }
        $envio = $accion === 'enviar';
        $f = $id ? ($r->consulta('SELECT * FROM facturas WHERE id=? FOR UPDATE',[$id])[0] ?? null) : null;
        if ($u['rol'] !== ($envio ? 'Digitador' : 'Contador') ||
            ($id && (!$f || $f['sede'] !== $u['sede'])) ||
            (!$envio && (!$f || $f['autor'] == $cuenta)) ||
            ($envio && $f && $f['autor'] != $cuenta)) {
            throw new DomainException('No tienes permiso para esta operación.',403);
        }
        unset($p['csrf']);
        ksort($p);
        $huella = hash('sha256',serialize($p));
        $previo = $r->consulta('SELECT * FROM movimientos WHERE clave=?',[$clave])[0] ?? null;
        if ($previo) {
            if ($previo['cuenta'] == $cuenta && $previo['huella'] === $huella) return $previo['factura'];
            throw new DomainException('La clave ya se utilizó con otros datos.',409);
        }
        if ($f && ($f['version'] != ($p['version'] ?? 0) || $f['estado'] !== ($envio?'Devuelta':'En revisión'))) {
            throw new DomainException('La factura cambió. Vuelve a abrir el expediente.',409);
        }
        $version = ($f['version'] ?? 0) + 1;
        // Varias facturas pueden utilizar el saldo de la misma compra.
        $compras = $r->compras($u['sede'],true);
        $total = 0;
        if ($envio) {
            $estado = 'En revisión';
            $nota = $id ? 'Corrección enviada.' : 'Solicitud enviada.';
            if (!$id) {
                $folio = strtoupper(trim($p['folio'] ?? ''));
                if (!preg_match('/^[A-Z0-9-]{1,24}$/D',$folio)) throw new DomainException('Revisa el folio.',422);
                $r->consulta('INSERT INTO facturas(sede,proveedor,folio,autor) VALUES(?,?,?,?)',
                    [$u['sede'],$compras[0]['proveedor'],$folio,$cuenta]);
                $id = (int)$r->db->lastInsertId();
            }
            foreach ($compras as $c) {
                $n = $c['id'];
                $cantidad = $p['cantidad'][$n] ?? '';
                $precio = $p['precio'][$n] ?? '';
                if (!preg_match('/^[1-9][0-9]{0,5}$/D',$cantidad) ||
                    !preg_match('/^[0-9]{1,6}([.][0-9]{1,2})?$/D',$precio) || (float)$precio<=0) {
                    throw new DomainException('Coloca cantidades enteras y precios positivos con hasta dos decimales.',422);
                }
                $r->consulta('INSERT INTO detalle VALUES(?,?,?,?,?)',[$id,$version,$n,$cantidad,(int)round($precio*100)]);
            }
        } elseif ($accion === 'devolver') {
            $estado = 'Devuelta';
            $nota = trim($p['motivo'] ?? '');
            if ($nota === '') throw new DomainException('Indica qué debe corregir el digitador.',422);
        } else {
            $lineas = $r->consulta('SELECT * FROM detalle WHERE factura=? AND version=? FOR UPDATE',[$id,$version-1]);
            if (!$lineas) throw new DomainException('Falta el detalle.',409);
            $origen = array_column($compras,null,'id');
            $errores = [];
            foreach ($lineas as $l) {
                $c = $origen[$l['compra']] ?? null;
                if (!$c || $c['proveedor'] !== $f['proveedor']) throw new DomainException('Compra incompatible.',409);
                if ($l['cantidad'] > $c['disponible']) $errores[] = "{$c['producto']}: solo quedan {$c['disponible']} sacos.";
                if ($l['precio'] != $c['precio']) $errores[] = "{$c['producto']}: el precio difiere del pactado.";
                $total += $l['precio']*$l['cantidad'];
            }
            $estado = $errores ? 'Observada' : 'Habilitada';
            $nota = $errores ? implode(' ',$errores) : 'Las cantidades y los precios coinciden.';
            if (!$errores) {
                foreach ($lineas as $l) {
                    $r->consulta('UPDATE compras SET habilitado=habilitado+? WHERE id=?',[$l['cantidad'],$l['compra']]);
                }
            }
        }
        $r->consulta('UPDATE facturas SET estado=?,version=? WHERE id=?',[$estado,$version,$id]);
        $r->consulta('INSERT INTO movimientos(factura,version,cuenta,accion,nota,importe,clave,huella)
                      VALUES(?,?,?,?,?,?,?,?)',[$id,$version,$cuenta,$estado,$nota,$total,$clave,$huella]);
        return $id;
    }
}
