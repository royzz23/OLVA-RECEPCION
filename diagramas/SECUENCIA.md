# Secuencia de confirmación

```mermaid
sequenceDiagram
actor Sup as Supervisor
participant UI as React
participant C as ApiController
participant SV as RecepcionService
participant R as Repositorio PDO
participant DB as MySQL InnoDB
Sup->>UI: Confirmar versión n
UI->>C: POST id, versión, escaneos, clave, CSRF
C->>C: Validar sesión y token
C->>SV: confirmar(Actor, datos)
SV->>R: transaction()
R->>DB: BEGIN
SV->>R: solicitud(id,true)
R->>DB: SELECT FOR UPDATE
SV->>SV: Validar sede, rol y autor
SV->>R: comprobante(cuenta,clave)
R->>DB: SELECT ... FOR UPDATE
alt Clave ya guardada y datos idénticos
  R->>DB: COMMIT
  SV-->>C: Comprobante anterior
else Clave distinta o nueva
  SV->>SV: Validar versión y estado
  SV->>R: Bloquear saca, envíos ordenados y paquetes
  R->>DB: SELECT FOR UPDATE
  SV->>SV: Validar manifiesto y recalcular envíos
  alt Conflicto o fallo
    R->>DB: ROLLBACK
    SV-->>C: 409/403/500
  else Datos válidos
    SV->>R: Cerrar saca / crear versión y detalle
    SV->>R: Recepciones, incidencias, estados, comprobante
    R->>DB: INSERT / UPDATE
    R->>DB: COMMIT
    SV-->>C: Resultado v(n+1)
  end
end
C-->>UI: HTTP JSON
UI-->>Sup: Estado y resultado actualizado
```

En P05 una falla se provoca justo después de cerrar la saca y antes de los demás cambios. El rollback restituye ese primer UPDATE. En P07 dos transacciones llegan con la misma versión: la primera confirma; la otra lee el estado actualizado tras adquirir el bloqueo y recibe 409.
