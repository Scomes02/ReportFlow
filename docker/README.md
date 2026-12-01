# dcm4chee-arc-light PACS (Docker)

Esta carpeta contiene la configuración oficial de contenedores para ejecutar el servidor PACS **dcm4chee-arc-light 5.x** junto con su base de datos PostgreSQL y directorio LDAP.

## Servicios incluidos

| Contenedor | Imagen | Función | Puertos expuestos |
| :--- | :--- | :--- | :--- |
| **`dcm4chee-arc`** | `dcm4che/dcm4chee-arc-psql:5.31.0` | Servidor PACS DICOM / DICOMweb | `8080` (HTTP/REST), `11112` (DICOM C-STORE), `2575` (HL7) |
| **`pacs-db`** | `dcm4che/postgres-dcm4chee:14.8-31` | Base de datos de metadatos DICOM | Interno (5432) |
| **`pacs-ldap`** | `dcm4che/slapd-dcm4chee:2.6.5-31.0` | Configuración de AETs y nodos DICOM | Interno (389) |

---

## Cómo iniciarlo con Docker Desktop

1. Desde la raíz del proyecto, levanta los contenedores en segundo plano:
   ```bash
   docker compose -f docker\docker-compose.yml up -d
   ```

2. Verifica que los 3 contenedores estén corriendo:
   ```bash
   docker compose -f docker\docker-compose.yml ps
   ```

---

## Acceso al Servidor PACS

- **Panel de Control Web de dcm4chee:** [http://localhost:8080/dcm4chee-arc/ui2](http://localhost:8080/dcm4chee-arc/ui2)
- **AET por defecto:** `DCM4CHEE`
- **DICOMweb Endpoint (QIDO-RS / WADO-RS):** `http://localhost:8080/dcm4chee-arc/aets/DCM4CHEE/rs`

---

## Integración con ReportFlow

La integración de ReportFlow usa estas variables en el archivo `.env`:
```env
DCM4CHEE_ENABLED=true
DCM4CHEE_URL=http://localhost:8080/dcm4chee-arc
DCM4CHEE_AET=DCM4CHEE
DCM4CHEE_DICOMWEB_URL=http://localhost:8080/dcm4chee-arc/aets/DCM4CHEE/rs
DCM4CHEE_VIEWER_URL=http://localhost:8080/dcm4chee-arc/ui2
```

Cuando los contenedores estén levantados, el indicador en la Worklist médica de ReportFlow cambiará automáticamente a:
🟢 **`PACS dcm4chee: Conectado (DCM4CHEE)`**
