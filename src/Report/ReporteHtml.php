<?php
declare(strict_types=1);
namespace App\Report;
final class ReporteHtml extends Reporte {
    public function render(): string {
        $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $html='<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Auditoría de recepción</title><style>body{font:14px system-ui;margin:32px;color:#192533}table{border-collapse:collapse;width:100%}td,th{border:1px solid #d8dee6;padding:8px;text-align:left}th{background:#f0b71c}h1{font-size:23px}p{line-height:1.7}</style></head><body>';
        $html.='<h1>Auditoría de recepción</h1><p>Periodo: '.$e($this->desde).' a '.$e($this->hasta).'</p><table><thead><tr>';
        foreach(self::TITULOS as $t) $html.='<th>'.$e($t).'</th>';
        $html.='</tr></thead><tbody>';
        foreach($this->data['filas'] as $fila) {
            $html.='<tr>'; foreach($this->valores($fila) as $value) $html.='<td>'.$e($value).'</td>'; $html.='</tr>';
        }
        $html.='</tbody></table><h2>Totales</h2><dl>';
        foreach($this->data['totales'] as $k=>$v) $html.='<dt>'.$e(ucfirst($k)).'</dt><dd>'.$e($v).'</dd>';
        return $html.'</dl></body></html>';
    }
}
