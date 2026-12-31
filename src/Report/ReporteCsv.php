<?php
declare(strict_types=1);
namespace App\Report;
final class ReporteCsv extends Reporte {
    private function safe(string $value): string {
        // Protección al abrir texto de usuario en aplicaciones de hoja de cálculo.
        return preg_match('/^\s*[=+\-@\t\r]/u',$value) ? "'".$value : $value;
    }
    public function render(): string {
        $f=fopen('php://temp','r+'); fwrite($f,"\xEF\xBB\xBF");
        fputcsv($f,self::TITULOS,',','"','');
        foreach($this->data['filas'] as $fila) fputcsv($f,array_map($this->safe(...),$this->valores($fila)),',','"','');
        fputcsv($f,[],',','"',''); fputcsv($f,['TOTAL','Valor'],',','"','');
        foreach($this->data['totales'] as $k=>$v) fputcsv($f,[$k,$v],',','"','');
        rewind($f); $out=stream_get_contents($f); fclose($f); return $out;
    }
}
