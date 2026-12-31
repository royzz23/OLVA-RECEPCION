<?php
declare(strict_types=1);
namespace App\Domain;
use App\Http\ApiException;
final class ReglasRecepcion {
    public static function escaneos(mixed $input): array {
        if (!is_array($input)||count($input)<1||count($input)>1000) throw new ApiException(409,'Escanea al menos un paquete del manifiesto.');
        $ids=[];
        foreach($input as $id) {
            if (!is_string($id)||!preg_match('/^[A-Z0-9-]{1,20}$/D',$id)) throw new ApiException(409,'Código de paquete inválido.');
            if (isset($ids[$id])) throw new ApiException(409,"Paquete repetido: $id.");
            $ids[$id]=true;
        }
        $out=array_map('strval',array_keys($ids)); sort($out,SORT_STRING); return $out;
    }
    public static function validarManifiesto(array $escaneos,array $manifiesto): void {
        $permitidos=array_column($manifiesto,'id');
        foreach($escaneos as $id) if (!in_array($id,$permitidos,true)) throw new ApiException(409,"El paquete $id no pertenece al manifiesto.");
    }
}
