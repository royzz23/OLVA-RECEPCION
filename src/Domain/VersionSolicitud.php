<?php
declare(strict_types=1);
namespace App\Domain;
final class VersionSolicitud {
    /** Composición: la versión crea y controla la colección de detalles. */
    private array $detalles=[];
    public function __construct(public readonly int $solicitudId,public readonly int $numero,public readonly string $accion) {}
    public function agregar(array $paquete,bool $presente,bool $confirmacion=false): void {
        $id=$paquete['id'];
        if (isset($this->detalles[$id])) throw new \LogicException('Detalle duplicado.');
        $this->detalles[$id]=new DetalleVersion($id,$paquete['envio_id'],$paquete['estado'],$presente,
            $confirmacion?($presente?'RECIBIDO_AGENCIA':'FALTANTE'):'PROPUESTO');
    }
    public function detalles(): array { return array_values($this->detalles); }
}
