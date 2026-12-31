# Casos de uso

```mermaid
flowchart LR
    O[Operador]
    S[Supervisor]
    A[Auditor]
    subgraph Sistema["Recepción de sacas"]
      L([Iniciar sesión])
      M([Consultar manifiesto])
      P([Registrar propuesta])
      R([Reenviar corrección])
      V([Consultar solicitud e historial])
      C([Confirmar recepción])
      D([Devolver con motivo])
      E([Consultar envíos e incidencias])
      AU([Filtrar auditoría por sede y fecha])
      CSV([Exportar HTML o CSV])
    end
    O --> L & M & P & R & V & E
    S --> L & M & P & R & V & C & D & E & AU
    A --> L & V & M & E & AU & CSV
    S --> CSV
    AU -. incluye .-> CSV
```

**Restricciones:** un supervisor no puede confirmar o devolver su propia propuesta ni las solicitudes de otra sede. El reenvío solo está disponible para el autor cuando la solicitud está devuelta. El reporte limita al actor a su sede de sesión.
