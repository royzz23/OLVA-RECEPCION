# Diagrama de clases

```mermaid
classDiagram
direction LR
class Sede {
  +id int
  +nombre string
}
class Actor {
  +id int
  +sedeId int
  +rol string
  +assertSupervisor(autor,sede)
}
class Saca {
  +id string
  +estado string
}
class Paquete {
  +id string
  +envio_id string
  +saca_id string
  +estado string
}
class Envio {
  +id string
  -paquetes array
  +estado() string
}
class Solicitud {
  +id int
  +version_actual int
  +estado string
}
class VersionSolicitud {
  +solicitudId int
  +numero int
  +accion string
  -detalles array
  +agregar(paquete,presente,confirmacion)
  +detalles() array
}
class DetalleVersion {
  +paquete string
  +envio string
  +original string
  +presente bool
  +resultado string
}
class Recepcion {
  +paquete_id string
  +version_id int
}
class Incidencia {
  +paquete_id string
  +estado string
}
class RecepcionRepository {
  <<interface>>
  +transaction(callback)
  +solicitud(id,lock)
  +bloquearEnviosYPaquetes(manifiesto)
  +guardarVersion(version,actor,motivo,resultado)
}
class PdoRecepcionRepository {
  -pdo PDO
  +transaction(callback)
  +solicitud(id,lock)
}
class RecepcionService {
  -repo RecepcionRepository
  +crear(actor,saca,input,clave)
  +confirmar(actor,id,version,input,clave)
  +devolver(actor,id,version,motivo,clave)
  +reenviar(actor,id,version,input,clave)
}
class Reporte {
  <<abstract>>
  #data array
  +render() string
}
class ReporteHtml {
  +render() string
}
class ReporteCsv {
  +render() string
}
Sede "1" -- "0..*" Actor
Sede "1" -- "0..*" Saca
Sede "1" -- "0..*" Envio
Saca "1" -- "0..*" Paquete : manifiesto
Envio "1" -- "1..*" Paquete : asociación R1
Saca "1" -- "0..1" Solicitud
Actor "1" -- "0..*" Solicitud : autor
Solicitud "1" *-- "1..*" VersionSolicitud
VersionSolicitud "1" *-- "1..*" DetalleVersion : composición R2
Paquete "1" -- "0..*" DetalleVersion
VersionSolicitud "1" -- "0..*" Recepcion
VersionSolicitud "1" -- "0..*" Incidencia
RecepcionService ..> RecepcionRepository : R3
PdoRecepcionRepository ..|> RecepcionRepository
Reporte <|-- ReporteHtml : R4
Reporte <|-- ReporteCsv : R4
```

Las clases Sede, Saca, Paquete, Solicitud, Recepcion e Incidencia representan entidades del modelo persistente consultadas como registros asociativos en PHP. Las clases de comportamiento se implementan como tipos PHP en src/Domain y src/Service. El diagrama distingue asociación, composición, dependencia, realización y generalización; no presupone clases PHP adicionales que no existen.
