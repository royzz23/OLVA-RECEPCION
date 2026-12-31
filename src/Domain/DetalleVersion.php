<?php
declare(strict_types=1);
namespace App\Domain;
final class DetalleVersion {
    public function __construct(public readonly string $paquete,public readonly string $envio,
        public readonly string $original,public readonly bool $presente,public readonly string $resultado) {}
}
