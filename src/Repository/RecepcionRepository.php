<?php
declare(strict_types=1);
namespace App\Repository;
use App\Domain\VersionSolicitud;
interface RecepcionRepository {
    public function transaction(callable $callback): mixed;
    public function solicitud(int $id,bool $lock=false): array;
    public function saca(string $id,bool $lock=false): array;
    public function manifiesto(string $saca): array;
    public function bloquearEnviosYPaquetes(array $manifiesto): array;
    public function escaneosVersion(int $id,int $numero): array;
    public function comprobante(int $cuenta,string $clave): ?array;
    public function guardarComprobante(int $cuenta,string $clave,int $id,int $version,string $accion,string $hash,array $resultado): void;
    public function crearSolicitud(string $saca,int $sede,int $autor): int;
    public function guardarVersion(VersionSolicitud $version,int $actor,?string $motivo,?array $resultado): int;
    public function cambiarSolicitud(int $id,int $version,string $estado): void;
    public function recibirPaquete(string $id,int $versionId): void;
    public function abrirIncidencia(string $id,int $versionId): void;
    public function actualizarEnvio(string $id,string $estado): void;
    public function cerrarSaca(string $id,string $estado): void;
    public function historial(int $id): array;
}
