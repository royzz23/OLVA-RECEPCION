<?php
declare(strict_types=1);
namespace App\Domain;
use App\Http\ApiException;
final class Actor {
    public function __construct(public readonly int $id, public readonly int $sedeId, public readonly string $rol, public readonly string $cuenta) {}
    public function assertSede(int $sede): void {
        if ($this->sedeId !== $sede) throw new ApiException(403,'No tienes acceso a esta sede.');
    }
    public function assertRole(string ...$roles): void {
        if (!in_array($this->rol,$roles,true)) throw new ApiException(403,'Tu rol no permite esta operación.');
    }
    public function assertSupervisor(int $autor,int $sede): void {
        $this->assertRole('SUPERVISOR'); $this->assertSede($sede);
        if ($autor===$this->id) throw new ApiException(403,'El autor no puede supervisar su propia solicitud.');
    }
}
