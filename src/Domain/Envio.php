<?php
declare(strict_types=1);
namespace App\Domain;
final class Envio {
    /** Asociación: un envío agrupa uno o más paquetes con identidad propia. */
    public function __construct(public readonly string $id, private array $paquetes) {}
    public function estado(): string {
        $recibidos=0;
        foreach ($this->paquetes as $paquete) if ($paquete['estado']==='RECIBIDO_AGENCIA') $recibidos++;
        if ($recibidos===count($this->paquetes) && $recibidos>0) return 'DISPONIBLE';
        return $recibidos>0 ? 'INCOMPLETO' : 'EN_TRANSITO';
    }
}
