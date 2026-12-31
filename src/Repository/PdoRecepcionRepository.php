<?php
declare(strict_types=1);
namespace App\Repository;

use App\Domain\VersionSolicitud;
use App\Http\ApiException;
use PDO;
use Throwable;

final class PdoRecepcionRepository implements RecepcionRepository {
    public function __construct(private PDO $pdo) {}
    private function query(string $sql,array $params=[]): \PDOStatement {
        $st=$this->pdo->prepare($sql); $st->execute($params); return $st;
    }
    private function one(string $sql,array $params=[]): ?array {
        $row=$this->query($sql,$params)->fetch(); return $row===false?null:$row;
    }
    public function transaction(callable $callback): mixed {
        $this->pdo->beginTransaction();
        try { $result=$callback(); $this->pdo->commit(); return $result; }
        catch(Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($e instanceof \PDOException && in_array((int)($e->errorInfo[1]??0),[1062,1205,1213],true))
                throw new ApiException(409,'Conflicto de escritura. Consulta el estado y vuelve a intentar.');
            throw $e;
        }
    }
    public function solicitud(int $id,bool $lock=false): array {
        return $this->one('SELECT * FROM solicitudes WHERE id=?'.($lock?' FOR UPDATE':''),[$id])
            ??throw new ApiException(404,'Solicitud no encontrada.');
    }
    public function saca(string $id,bool $lock=false): array {
        return $this->one('SELECT * FROM sacas WHERE id=?'.($lock?' FOR UPDATE':''),[$id])
            ??throw new ApiException(404,'Saca no encontrada.');
    }
    public function manifiesto(string $saca): array {
        return $this->query('SELECT id,envio_id,saca_id,estado FROM paquetes WHERE saca_id=? ORDER BY id',[$saca])->fetchAll();
    }
    public function bloquearEnviosYPaquetes(array $manifiesto): array {
        $ids=array_values(array_unique(array_column($manifiesto,'envio_id'))); sort($ids,SORT_STRING);
        $all=[];
        // Se bloquea cada envío de forma determinista, luego todos sus paquetes, incluso los de otras sacas.
        foreach($ids as $id) $this->one('SELECT id FROM envios WHERE id=? FOR UPDATE',[$id]);
        foreach($ids as $id) $all[$id]=$this->query('SELECT id,envio_id,saca_id,estado FROM paquetes WHERE envio_id=? ORDER BY id FOR UPDATE',[$id])->fetchAll();
        return $all;
    }
    public function escaneosVersion(int $id,int $numero): array {
        return $this->query('SELECT d.paquete_id FROM version_detalles d JOIN versiones v ON v.id=d.version_id WHERE v.solicitud_id=? AND v.numero=? AND d.presente=1 ORDER BY d.paquete_id',[$id,$numero])->fetchAll(PDO::FETCH_COLUMN);
    }
    public function comprobante(int $cuenta,string $clave): ?array {
        return $this->one('SELECT * FROM idempotencias WHERE cuenta_id=? AND clave=? FOR UPDATE',[$cuenta,$clave]);
    }
    public function guardarComprobante(int $cuenta,string $clave,int $id,int $version,string $accion,string $hash,array $resultado): void {
        $this->query('INSERT INTO idempotencias(cuenta_id,clave,solicitud_id,version_entrada,accion,hash_contenido,comprobante) VALUES(?,?,?,?,?,?,?)',
            [$cuenta,$clave,$id,$version,$accion,$hash,json_encode($resultado,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
    }
    public function crearSolicitud(string $saca,int $sede,int $autor): int {
        $this->query("INSERT INTO solicitudes(saca_id,sede_id,autor_id,version_actual,estado) VALUES(?,?,?,1,'EN_REVISION')",[$saca,$sede,$autor]);
        return (int)$this->pdo->lastInsertId();
    }
    public function guardarVersion(VersionSolicitud $version,int $actor,?string $motivo,?array $resultado): int {
        $this->query('INSERT INTO versiones(solicitud_id,numero,accion,actor_id,motivo,resultado) VALUES(?,?,?,?,?,?)',
            [$version->solicitudId,$version->numero,$version->accion,$actor,$motivo,$resultado===null?null:json_encode($resultado,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        $id=(int)$this->pdo->lastInsertId();
        foreach($version->detalles() as $d) $this->query('INSERT INTO version_detalles(version_id,paquete_id,envio_id,estado_original,presente,resultado) VALUES(?,?,?,?,?,?)',
            [$id,$d->paquete,$d->envio,$d->original,(int)$d->presente,$d->resultado]);
        return $id;
    }
    public function cambiarSolicitud(int $id,int $version,string $estado): void {
        $this->query('UPDATE solicitudes SET version_actual=?,estado=? WHERE id=?',[$version,$estado,$id]);
    }
    public function recibirPaquete(string $id,int $versionId): void {
        $this->query("UPDATE paquetes SET estado='RECIBIDO_AGENCIA',recibido_en=NOW() WHERE id=?",[$id]);
        $this->query('INSERT INTO recepciones(paquete_id,version_id) VALUES(?,?)',[$id,$versionId]);
    }
    public function abrirIncidencia(string $id,int $versionId): void {
        $this->query('INSERT INTO incidencias(paquete_id,version_id) VALUES(?,?)',[$id,$versionId]);
    }
    public function actualizarEnvio(string $id,string $estado): void {
        $this->query('UPDATE envios SET estado=? WHERE id=?',[$estado,$id]);
    }
    public function cerrarSaca(string $id,string $estado): void {
        $this->query('UPDATE sacas SET estado=?,cerrada_en=NOW() WHERE id=?',[$estado,$id]);
    }
    public function historial(int $id): array {
        $rows=$this->query('SELECT v.id,v.numero,v.accion,v.fecha,v.motivo,v.resultado,u.nombre AS actor,u.cuenta FROM versiones v JOIN usuarios u ON u.id=v.actor_id WHERE v.solicitud_id=? ORDER BY v.numero',[$id])->fetchAll();
        foreach($rows as &$v) {
            $v['resultado']=$v['resultado']===null?null:json_decode($v['resultado'],true,512,JSON_THROW_ON_ERROR);
            $v['detalles']=$this->query('SELECT paquete_id,envio_id,estado_original,presente,resultado FROM version_detalles WHERE version_id=? ORDER BY paquete_id',[$v['id']])->fetchAll();
            foreach($v['detalles'] as &$d) $d['presente']=(bool)$d['presente'];
            unset($d);
        } unset($v);
        return $rows;
    }
    public function listarSolicitudes(int $sede): array {
        return $this->query('SELECT s.*,u.nombre AS autor,sa.estado AS estado_saca FROM solicitudes s JOIN usuarios u ON u.id=s.autor_id JOIN sacas sa ON sa.id=s.saca_id WHERE s.sede_id=? ORDER BY s.id DESC',[$sede])->fetchAll();
    }
    public function listarSacas(int $sede): array {
        return $this->query('SELECT sa.*,s.id AS solicitud_id,(SELECT COUNT(*) FROM paquetes p WHERE p.saca_id=sa.id) AS paquetes FROM sacas sa LEFT JOIN solicitudes s ON s.saca_id=sa.id WHERE sa.sede_destino_id=? ORDER BY sa.id',[$sede])->fetchAll();
    }
    public function envios(int $sede): array {
        return $this->query("SELECT e.id,e.estado,COUNT(p.id) AS paquetes,COALESCE(SUM(p.estado='RECIBIDO_AGENCIA'),0) AS recibidos FROM envios e LEFT JOIN paquetes p ON p.envio_id=e.id WHERE e.sede_destino_id=? GROUP BY e.id,e.estado ORDER BY e.id",[$sede])->fetchAll();
    }
    public function incidencias(int $sede): array {
        return $this->query('SELECT i.*,p.envio_id,s.id AS solicitud_id,s.saca_id FROM incidencias i JOIN paquetes p ON p.id=i.paquete_id JOIN versiones v ON v.id=i.version_id JOIN solicitudes s ON s.id=v.solicitud_id WHERE s.sede_id=? ORDER BY i.id DESC',[$sede])->fetchAll();
    }
    public function usuario(string $cuenta): ?array {
        return $this->one('SELECT u.*,s.nombre AS sede FROM usuarios u JOIN sedes s ON s.id=u.sede_id WHERE u.cuenta=? AND u.activo=1',[$cuenta]);
    }
    public function usuarioId(int $id): ?array {
        return $this->one('SELECT u.*,s.nombre AS sede FROM usuarios u JOIN sedes s ON s.id=u.sede_id WHERE u.id=? AND u.activo=1',[$id]);
    }
    public function reporte(int $sede,string $desde,string $hasta): array {
        // REPEATABLE READ mantiene filas y totales en la misma instantánea.
        $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        return $this->transaction(function() use($sede,$desde,$hasta) {
            $st=$this->query('CALL sp_resumen_auditoria(?,?,?)',[$sede,$desde,$hasta]);
            $filas=$st->fetchAll(); $st->nextRowset(); $totales=$st->fetch();
            $st->closeCursor();
            return ['filas'=>$filas,'totales'=>array_map('intval',$totales)];
        });
    }
}
