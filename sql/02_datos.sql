USE olva_recepcion;
START TRANSACTION;
INSERT INTO sedes(id,nombre) VALUES(1,'Centro'),(2,'Sur');
INSERT INTO usuarios(id,sede_id,nombre,cuenta,password_hash,rol) VALUES
 (1,1,'Elena Vargas','elena','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','OPERADOR'),
 (2,1,'Marco Salas','marco','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','SUPERVISOR'),
 (3,1,'Lucía Torres','lucia','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','SUPERVISOR'),
 (4,2,'Diego Rojas','diego','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','SUPERVISOR'),
 (5,1,'Ana Reyes','ana','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','AUDITOR'),
 (6,2,'Rosa Díaz','rosa','$2a$12$MiAXmJjs/WY/UD8/2lC3M.DFwSNB5nbBn5TDYOEe3JdT7Cc0W9BDy','AUDITOR');
INSERT INTO envios VALUES ('E1',1,'EN_TRANSITO'),('E2',1,'EN_TRANSITO'),('E3',1,'EN_TRANSITO'),('E4',2,'EN_TRANSITO');
INSERT INTO sacas(id,sede_destino_id,estado) VALUES ('S3',1,'EN_TRANSITO'),('S4',1,'EN_TRANSITO'),('S5',2,'EN_TRANSITO');
INSERT INTO paquetes(id,envio_id,saca_id,estado) VALUES
 ('P1','E1','S3','EN_TRANSITO'),('P2','E1','S3','EN_TRANSITO'),('P3','E2','S3','EN_TRANSITO'),
 ('P4','E3','S4','EN_TRANSITO'),('P5','E4','S5','EN_TRANSITO');
INSERT INTO solicitudes(id,saca_id,sede_id,autor_id,version_actual,estado) VALUES (101,'S3',1,1,1,'EN_REVISION');
INSERT INTO versiones(id,solicitud_id,numero,accion,actor_id) VALUES (101,101,1,'PROPUESTA',1);
INSERT INTO version_detalles VALUES
 (101,'P1','E1','EN_TRANSITO',1,'PROPUESTO'),
 (101,'P2','E1','EN_TRANSITO',0,'PROPUESTO'),
 (101,'P3','E2','EN_TRANSITO',1,'PROPUESTO');
COMMIT;
