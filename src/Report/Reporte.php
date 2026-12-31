<?php
declare(strict_types=1);
namespace App\Report;

abstract class Reporte {
    protected const CAMPOS=['evento_id','solicitud_id','sede','saca_id','version','accion','actor','fecha','motivo','cierre','resultado_envios','recepciones','incidencias'];
    protected const TITULOS=['Evento','Solicitud','Sede','Saca','Versión','Acción','Cuenta','Fecha','Motivo','Cierre','Resultado de envíos','Recepciones','Incidencias'];
    public function __construct(protected readonly array $data,protected readonly string $desde,protected readonly string $hasta) {}
    abstract public function render(): string;
    protected function valores(array $fila): array { return array_map(fn($campo)=>(string)($fila[$campo]??''),self::CAMPOS); }
}
