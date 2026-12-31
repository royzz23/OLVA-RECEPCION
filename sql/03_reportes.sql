USE olva_recepcion;
CREATE OR REPLACE VIEW vw_auditoria_operaciones AS
SELECT v.id AS evento_id,s.id AS solicitud_id,s.sede_id,sd.nombre AS sede,
       s.saca_id,v.numero AS version,v.accion,u.cuenta AS actor,v.fecha,v.motivo,
       COALESCE(JSON_UNQUOTE(JSON_EXTRACT(v.resultado,'$.saca_estado')),'') AS cierre,
       COALESCE(JSON_UNQUOTE(JSON_EXTRACT(v.resultado,'$.resumen_envios')),'') AS resultado_envios,
       COALESCE(r.cantidad,0) AS recepciones,COALESCE(i.cantidad,0) AS incidencias
FROM versiones v
JOIN solicitudes s ON s.id=v.solicitud_id
JOIN sedes sd ON sd.id=s.sede_id
JOIN usuarios u ON u.id=v.actor_id
LEFT JOIN (SELECT version_id,COUNT(*) AS cantidad FROM recepciones GROUP BY version_id) r ON r.version_id=v.id
LEFT JOIN (SELECT version_id,COUNT(*) AS cantidad FROM incidencias GROUP BY version_id) i ON i.version_id=v.id;

DROP PROCEDURE IF EXISTS sp_resumen_auditoria;
DELIMITER $$
CREATE PROCEDURE sp_resumen_auditoria(IN p_sede INT UNSIGNED,IN p_desde DATE,IN p_hasta DATE)
SQL SECURITY INVOKER
BEGIN
 SELECT evento_id,solicitud_id,sede,saca_id,version,accion,actor,fecha,motivo,cierre,resultado_envios,recepciones,incidencias
 FROM vw_auditoria_operaciones
 WHERE sede_id=p_sede AND fecha>=p_desde AND fecha<DATE_ADD(p_hasta,INTERVAL 1 DAY)
 ORDER BY fecha,evento_id;
 SELECT COUNT(*) AS eventos, COUNT(DISTINCT solicitud_id) AS solicitudes,
        COALESCE(SUM(accion='CONFIRMACION'),0) AS confirmaciones,
        COALESCE(SUM(recepciones),0) AS recepciones,COALESCE(SUM(incidencias),0) AS incidencias
 FROM vw_auditoria_operaciones
 WHERE sede_id=p_sede AND fecha>=p_desde AND fecha<DATE_ADD(p_hasta,INTERVAL 1 DAY);
END$$
DELIMITER ;
