USE olva_recepcion;
-- Ejecutar antes y después de cada caso y conservar las dos salidas.
SELECT id,saca_id,autor_id,version_actual,estado FROM solicitudes WHERE id=101;
SELECT id,estado,cerrada_en FROM sacas WHERE id='S3';
SELECT id,envio_id,estado,recibido_en FROM paquetes WHERE saca_id='S3' ORDER BY id;
SELECT id,estado FROM envios WHERE id IN ('E1','E2') ORDER BY id;
SELECT v.numero,v.accion,v.actor_id,v.fecha,v.motivo,v.resultado FROM versiones v WHERE v.solicitud_id=101 ORDER BY v.numero;
SELECT v.numero,d.paquete_id,d.envio_id,d.estado_original,d.presente,d.resultado FROM version_detalles d JOIN versiones v ON v.id=d.version_id WHERE v.solicitud_id=101 ORDER BY v.numero,d.paquete_id;
SELECT * FROM recepciones ORDER BY id;
SELECT * FROM incidencias ORDER BY id;
SELECT cuenta_id,solicitud_id,version_entrada,accion,creada_en FROM idempotencias;
CALL sp_resumen_auditoria(1,'2000-01-01','2099-12-31');
