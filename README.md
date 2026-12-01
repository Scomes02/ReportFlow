<div align="center">

<img src="public/images/logo-hu-uso-diario.png" alt="Hospital Universitario" height="90">

# ReportFlow

### Plataforma Integrada de Diagnóstico Médico, Visor Dual e Inteligencia Clínica
**Hospital Universitario — Universidad Nacional de Cuyo**

[![Laravel](https://img.shields.io/badge/Laravel-11.x%20%2F%2013.x-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?style=flat-square&logo=alpine.js&logoColor=black)](https://alpinejs.dev)
[![DICOM](https://img.shields.io/badge/DICOM-dcm4chee--arc--light-4F46E5?style=flat-square)](https://www.dcm4che.org/)
[![AI Whisper](https://img.shields.io/badge/AI-Whisper%20Local%20(On--Premise)-10B981?style=flat-square)](https://openai.com/research/whisper)
[![2FA](https://img.shields.io/badge/Seguridad-Doble%20Factor%20(2FA)-003764?style=flat-square)](https://github.com/Scomes02/ReportFlow)
[![License](https://img.shields.io/badge/Uso-Académico%2FInstitucional-lightgrey?style=flat-square)]()

</div>

---

## 📋 Descripción del proyecto

**ReportFlow** es una plataforma web hospitalaria integral diseñada para el **Hospital Universitario (UNCuyo)** que digitaliza, acelera y humaniza el circuito completo del diagnóstico por imágenes y estudios complementarios. 

El sistema conecta de punta a punta a los diferentes actores del ecosistema hospitalario:
1. **El Técnico en Radiología / Diagnóstico**, que carga placas, vincula estudios a servidores PACS DICOM y digitaliza antecedentes externos.
2. **El Médico Especialista**, que cuenta con una estación de diagnóstico equipada con **Visor Comparativo Dual 1x2**, visualizador de **PDFs interactivo**, correlación de antecedentes longitudinales y **dictado médico por voz con IA on-premise**.
3. **El Paciente**, que accede a un **Portal de Salud** con un informe explicativo comprensible acompañado de semáforos evolutivos.
4. **Productividad y Auditoría**, que monitorean el rendimiento y volumen de estudios por especialidad sin comprometer la privacidad médica.
5. **Call Center**, que gestiona la comunicación y aviso de retiro de informes manteniendo estricto aislamiento de los diagnósticos clínicos.

Todo el ecosistema está resguardado por una capa de **Doble Factor de Autenticación (2FA)** por correo electrónico, adaptada con modo de demostración ágil para evaluaciones y modo hospitalario estricto para producción.

---

## 🎯 El problema clínico que resuelve

En la práctica médica tradicional:
- **Diagnóstico fragmentado:** Cuando un paciente asiste con un estudio anterior de otro centro médico (muchas veces en papel, CD o PDF), el médico no cuenta con una herramienta ágil para compararlo sincrónicamente con el estudio del día.
- **Sobrecarga y fatiga médica:** La redacción manual reiterativa de informes ralentiza la entrega de resultados y consume tiempo valioso de atención clínica.
- **Incertidumbre del paciente:** Los pacientes suelen recibir documentos cargados de tecnicismos complejos sin una explicación clara de su estado evolutivo.
- **Silos de información:** No existía una correlación ágil entre antecedentes de distintas especialidades (por ejemplo, hallazgos cardiológicos previos al evaluar una placa pulmonar).

**ReportFlow** supera estas barreras proveyendo herramientas avanzadas de interoperabilidad médica y una arquitectura orientada a la experiencia de cada usuario.

---

## ✨ Características principales por módulo

### 🧪 Módulo Técnico
- **Carga de nuevos estudios:** Registro de datos del paciente (nombre, DNI, edad, contacto) y archivos médicos locales (PDF, JPG, PNG, DICOM `.dcm` hasta 50MB).
- **Integración con Servidores PACS (dcm4chee):** Vinculación directa mediante `StudyInstanceUID`, modalidad (`CR`, `CT`, `MR`, `DX`, `US`, `XA`) y `Accession Number`.
- **Registro de Estudios Previos Externos:** Casilla para registrar estudios históricos traídos por el paciente desde otras clínicas o sanatorios, documentando la institución de procedencia.
- **Derivación automática:** Asignación inmediata a la especialidad y tipo de estudio correspondiente.
- **Trazabilidad:** Historial de estudios subidos con seguimiento de estados y visualización de motivos de rechazo cuando un médico solicita rehacer una toma.

---

### 🩺 Módulo Médico — Centro de Diagnóstico Avanzado
- **Worklist Especializada:** Bandeja de estudios pendientes filtrada automáticamente según la especialidad del médico autenticado.
- **Visor Comparativo Dual Lado a Lado (1x2):**
  - Panel izquierdo: Estudio actual del paciente.
  - Panel derecho: Estudio previo comparativo seleccionado.
  - **Herramientas diagnósticas:** Manipulación de Ventana y Nivel W/L con presets (*Hueso*, *Pulmón*, *Tejido blando*, *Invertir*), regla milimétrica digital calibrada, rotación 90°, zoom sincronizado y restablecimiento 1:1.
- **Gestión Nativa de Estudios Externos en PDF:**
  - Si el antecedente traído por el paciente es un PDF (informe o digitalización previa), el visor comparativo incrusta un **lector PDF interactivo** lado a lado.
  - Acciones directas para **abrir en pestaña completa** (ideal para imprimir) o **descargar el archivo original**.
  - Botón directo `[➕ Aportar Estudio Anterior]` para adjuntar antecedentes históricos en cualquier momento durante la consulta.
- **Línea de Tiempo Clínica Longitudinal (Timeline):**
  - Tira interactiva deslizante con todos los estudios históricos del paciente.
  - Distintivos visuales por modalidad, etiqueta `ACTUAL`, carteles `🏥 EXTERNO: [Institución]`, badges `PDF` y semáforos de salud previos.
- **Dictado por Voz Inteligente con IA On-Premise (Whisper Local):**
  - Reconocimiento de voz médico en tiempo real sin salir de la pantalla de informe.
  - **100% On-Premise:** Utiliza un microservicio en Python con el modelo Whisper de OpenAI ejecutado en el servidor local.
  - **Máxima privacidad y confidencialidad:** Cumple con la normativa de protección de datos de salud y secreto médico (cero envío de audios a internet y sin costos de consumo de APIs).
  - Encendido automático en segundo plano desde la interfaz con botón `⚡ Conectar Dictado`.
- **Modelo de Informe Dual:**
  - **Pestaña 1 (Informe Médico Formal):** Diagnóstico técnico-legal destinado a especialistas y médicos derivantes.
  - **Pestaña 2 (Evolución del Paciente):** Explicación clara y accesible para el paciente, acompañada por un **Semáforo de Salud** de 4 estados:
    - 🟢 *Favorable / Normal* (Sin hallazgos de alarma).
    - 🔵 *Estable sin cambios* (Evolución controlada idéntica a previos).
    - 🟡 *Control Periódico* (Seguimiento recomendado a 3/6 meses).
    - 🔴 *Atención Inmediata* (Hallazgo prioritario para consulta médica urgente).
- **Cruce Multidisciplinario y Mosaico Clínico:** Detección de estudios previos en otras especialidades y evaluación del estado general del paciente.
- **Ventana de edición de 24 horas y Adendas:** Posibilidad de corregir el informe durante las primeras 24hs posteriores a la firma; luego de ese plazo, se garantiza la inmutabilidad legal mediante el registro de **adendas** anexas.
- **Flujo de Rechazo ("Rehacer"):** Devolución fundada al técnico con motivo obligatorio para subsanar errores en la captura de imágenes.

---

### 👤 Módulo Paciente — Portal de Salud Digital
- **Acceso web seguro:** Acceso directo al informe firmado (`/portal/paciente/estudio/{id}`).
- **Comprensión clínica:** El paciente visualiza su diagnóstico simplificado y el semáforo evolutivo de su salud.
- **Impresión / Exportación:** Vista optimizada para impresión y descarga en PDF con membrete del Hospital Universitario.

---

### 📊 Módulo Productividad / Auditoría
- **Tablero de control:** Indicadores de volumen total por estado (*Nuevo*, *Informado*, *Rechazado*).
- **Métricas de productividad médica:** Seguimiento de volumen de informes emitidos por especialista y especialidad diagnóstica.
- **Archivo General Histórico:** Búsqueda y navegación de informes firmados organizados por mes y año.

---

### 📞 Módulo Call Center
- **Búsqueda por DNI:** Consulta del estado de trámite en tiempo real para informar al paciente sobre la disponibilidad de su estudio.
- **Aislamiento y confidencialidad clínica:** Acceso limitado al estado de entrega y datos de contacto, **sin acceso a los informes médicos ni al semáforo de evolución de salud**, garantizando el secreto médico profesional.
- **Gestión de aviso:** Envío del informe al correo electrónico del paciente con un solo clic y registro de fecha/hora de la notificación.

---

### 🛡️ Seguridad y Doble Factor de Autenticación (2FA)
- **Verificación en dos pasos:** Al ingresar usuario y contraseña válidos, el sistema exige un código temporal de 6 dígitos (OTP) enviado al correo electrónico institucional del usuario.
- **Validez temporal:** Códigos protegidos con vencimiento automático de 10 minutos.
- **Modo Demostración Inteligente (`!app()->isProduction()`):** En entornos locales o de evaluación académica, la pantalla `/login/2fa` muestra una tarjeta provisoria con el código generado y soporte para autocompletar e ingresar en un solo clic.
- **Modo Producción Hospitalario:** En servidores de producción (`APP_ENV=production`), la tarjeta de ayuda se oculta automáticamente y el código viaja de forma estricta y exclusiva a la casilla real del profesional.

---

## 🏗️ Arquitectura y stack tecnológico

El sistema está desarrollado bajo el patrón **MVC** con arquitectura de servicios desacoplados y microservicios locales:

| Componente | Tecnología | Rol en la arquitectura |
|---|---|---|
| **Backend Principal** | **PHP 8.3+** & **Laravel 11/13** | Lógica de negocio, controladores, modelos Eloquent, migraciones y autorización |
| **Base de Datos** | **MySQL 8.0** | Persistencia relacional de estudios, archivos, especialidades y auditoría |
| **Frontend & UI** | **Blade** + **Tailwind CSS** + **Alpine.js** | Vistas dinámicas reactivas, visores clínicos, toolbars y componentes modales |
| **Microservicio de IA** | **Python 3** + **Flask** + **OpenAI Whisper** | Transcripción médica local on-premise para dictado por voz privado |
| **Servidor PACS** | **dcm4chee-arc-light** | Servidor de imágenes médicas DICOM, DICOMweb (WADO-RS) y visor OHIF |
| **Almacenamiento** | **Laravel Storage Disks** | Almacenamiento seguro y respuesta `inline` controlada de archivos y PDFs |

---

## 📁 Estructura del proyecto

```
ReportFlow/
├── app/
│   ├── Enums/                     # RolUsuario, EstadoEstudio, SemaforoSalud
│   ├── Http/
│   │   ├── Controllers/           # Auth (Login + 2FA), Tecnico, Medico, Paciente, Rrhh, CallCenter
│   │   ├── Middleware/            # EnsureUserHasRole
│   │   └── Requests/              # Validaciones tipadas (CrearEstudioRequest, etc.)
│   ├── Mail/                      # CodigoDobleFactor (2FA), AvisoInformeListo
│   ├── Models/                    # Estudio, ArchivoEstudio, Especialidad, TipoEstudio, User, Adenda
│   └── Services/                  # Lógica de Negocio Especializada
│       ├── AlmacenamientoEstudioService.php    # Transacciones y subida de archivos/PDFs
│       ├── HistorialPacienteService.php        # Línea de tiempo y comparativa de estudios
│       ├── Dcm4cheeService.php                 # Conexión y consulta a servidor PACS DICOM
│       ├── CruceMultidisciplinarioService.php  # Correlación entre especialidades
│       └── EnsambladoClinicoService.php        # Mosaico clínico y estado basal
│
├── database/
│   ├── migrations/                # Esquema de base de datos evolutivo (incluye 2FA)
│   └── seeders/                   # Datos clínicos de prueba realistas
│
├── recursos/views/
│   ├── auth/                      # Login con autocompletar y Verificación 2FA
│   ├── emails/                    # Plantillas de correo institucional (2FA y Aviso)
│   ├── layouts/                   # Master layout con branding institucional
│   ├── medico/                    # Visor dual, editor de informe, línea de tiempo, worklist
│   ├── tecnico/                   # Formulario con soporte PACS y estudios externos
│   ├── paciente/                  # Portal de salud con semáforo para el paciente
│   ├── rrhh/                      # Dashboards de productividad y archivo general
│   └── callcenter/                # Consulta de estado de entrega de estudios
│
├── rutas/
│   ├── web.php                    # Autenticación, flujo 2FA, portal paciente y dev-logins
│   ├── medico.php                 # Visor, dictado por voz, firma, adendas y externos
│   ├── tecnico.php                # Carga y worklist de técnicos
│   ├── rrhh.php                   # Auditoría y paneles de productividad
│   └── callcenter.php             # Avisos y seguimiento
│
└── servicios/
    └── whisper/                   # Microservicio de IA Local On-Premise
        ├── servidor_dictado.py    # Servidor Flask receptor de audio y transcriptor
        ├── iniciar_dictado.bat    # Script de arranque rápido
        └── servidor.log           # Logs de ejecución del microservicio
```

---

## 🧩 Flujo integral del sistema

```mermaid
flowchart TD
    subgraph INGESTA["1. Ingesta del Estudio"]
        T[Técnico en Diagnóstico]
        P_PACS[(Servidor PACS dcm4chee)]
        EXT[Estudio Externo del Paciente\nPDF / Imagen]
        T -->|Carga local o vincula UID| P_PACS
        T -->|Registra antecedente| EXT
    end

    subgraph DIAGNOSTICO["2. Diagnóstico Médico Especializado"]
        M[Médico Especialista]
        VD["Visor Dual 1x2\nEstudio Actual vs Previo"]
        PDF["Visor Interactivo PDF\nEstudios Anteriores"]
        TL["Línea de Tiempo Longitudinal\nHistorial del Paciente"]
        W["Microservicio Whisper IA\nDictado por Voz Local"]
        
        T -->|Derivación automática| M
        P_PACS & EXT --> VD & PDF
        TL --> VD
        M --> W
        W -->|Transcripción instantánea| M
    end

    subgraph DECISION["3. Resolución Clínica"]
        M -->|Rechaza con motivo obligatorio| REH[Rechazado - Rehacer]
        REH --> T
        M -->|Firma digital| DUAL["Informe Dual:\n1. Técnico-Legal (Especialistas)\n2. Pedagógico con Semáforo (Paciente)"]
    end

    subgraph DISTRIBUCION["4. Gestión, Auditoría y Entrega"]
        DUAL --> PROD[Productividad: Auditoría y Métricas]
        DUAL --> CC[Call Center: Aviso de Retiro]
        DUAL --> PORTAL[Portal del Paciente:\nConsulta, Semáforo y Descarga PDF]
    end
```

---

## 🚀 Instalación y puesta en marcha

### Requisitos previos
- **PHP 8.3 o superior** con las extensiones requeridas por Laravel, incluida `pdo_mysql`
- **Composer**
- **Node.js 18 o superior** y **npm**
- **MySQL 8.0 o superior**
- **Docker Desktop** (opcional, para iniciar el PACS dcm4chee)
- **Python 3.10 o superior** (opcional, para el microservicio de dictado)

### 1. Clonar e instalar dependencias

```powershell
git clone https://github.com/Scomes02/ReportFlow.git
cd ReportFlow
composer install
npm install
```

### 2. Crear y configurar el entorno

En PowerShell, copia la configuración de ejemplo y genera la clave de Laravel:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Edita `.env` y configura la conexión a MySQL. Primero crea la base de datos:

```sql
CREATE DATABASE reportflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Luego confirma que `.env` tenga los valores correctos para tu instalación:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reportflow
DB_USERNAME=root
DB_PASSWORD=tu_clave_mysql
APP_URL=http://127.0.0.1:8000
```

No subas el archivo `.env` ni contraseñas al repositorio.

### 3. Migrar, cargar datos demo y compilar

```bash
php artisan migrate --seed
npm run build
```

### 4. Iniciar ReportFlow

```powershell
php artisan serve
```

Abre `http://127.0.0.1:8000`. Para trabajar sobre los assets mientras desarrollas, usa `npm run dev` en otra terminal en lugar de `npm run build`.

### 5. PACS dcm4chee (opcional)

Desde la raíz del repositorio, inicia los servicios PACS con Docker Desktop:

```powershell
docker compose -f docker\docker-compose.yml up -d
docker compose -f docker\docker-compose.yml ps
```

La primera ejecución descarga las imágenes y puede tardar varios minutos. El panel PACS queda en `http://localhost:8080/dcm4chee-arc/ui2/`. Si no inicias estos contenedores, ReportFlow permite trabajar en modo archivos y mostrará el PACS como offline.

La integración se configura con `DCM4CHEE_ENABLED`, `DCM4CHEE_URL`, `DCM4CHEE_AET`, `DCM4CHEE_DICOMWEB_URL` y `DCM4CHEE_VIEWER_URL`; los valores predeterminados apuntan al PACS local de Docker.

### Correo electrónico

Por defecto, `.env.example` configura `MAIL_MAILER=log`: los mensajes se escriben en los logs y **no se envían**. Para enviar correos reales, configura en `.env` el SMTP de un proveedor autorizado:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.tu-proveedor.com
MAIL_PORT=587
MAIL_USERNAME=usuario-smtp
MAIL_PASSWORD=clave-smtp
MAIL_FROM_ADDRESS=notificaciones@tu-dominio.com
MAIL_FROM_NAME="Hospital Universitario"
```

Usa las credenciales y el puerto indicados por el proveedor; para SMTP con TLS implícito en el puerto `465`, normalmente se utiliza `MAIL_SCHEME=smtps`. En producción, `APP_URL` debe ser la URL HTTPS pública de ReportFlow para que los enlaces firmados del portal del paciente sean accesibles. Después de cambiar `.env`, ejecuta `php artisan config:clear`.

El aviso al paciente se envía desde Call Center, usando **Enviar informe al paciente**, cuando el informe ya está firmado y el paciente tiene un correo válido. Verifica primero el envío con una cuenta de prueba y usa únicamente un proveedor aprobado para información clínica.

### Despliegue de demostración en Render (plan gratis)

El repositorio incluye `render.yaml` y un `Dockerfile` para crear en Render un servicio web y una base PostgreSQL. Esta configuración es para **evaluación con datos ficticios**, no para uso clínico:

- Render Free no tiene disco persistente: los estudios y archivos guardados en el contenedor pueden perderse al reiniciar, suspender o volver a desplegar la aplicación.
- La base PostgreSQL Free caduca a los 30 días y el servicio web se suspende cuando queda inactivo.
- El PACS dcm4chee de Docker y el servicio local de Whisper no se despliegan junto con ReportFlow.
- No cargues datos reales de pacientes en esta demo.

Pasos:

1. Sube estos cambios a la rama `main` de GitHub.
2. En Render, elige **New > Blueprint**, conecta `Scomes02/ReportFlow` y selecciona `render.yaml`. Confirma la creación del servicio y la base de datos gratuitos en la misma región.
3. Antes del primer despliegue, completa `APP_KEY` con el resultado de `php artisan key:generate --show` ejecutado desde tu copia local del proyecto. No compartas ni subas esa clave a GitHub.
4. Completa `APP_URL` con la URL HTTPS que Render asigne al servicio, por ejemplo `https://reportflow-demo.onrender.com` (no uses `http://`). Si el dominio todavía no aparece, actualízalo en **Environment** después de crear el servicio y vuelve a desplegar. La aplicación también reconoce el protocolo HTTPS reenviado por el proxy de Render para generar enlaces y recursos seguros.
5. Render construye la imagen Docker y ejecuta las migraciones al iniciar. La carga de datos ficticios está desactivada inicialmente, así que todavía no existen cuentas demo. Para crearlas, configura temporalmente `RENDER_DEMO_SEED=true` en **Environment** y espera a que termine el despliegue; luego vuelve a dejarlo en `false`. Inicia sesión con `medico@reportflow.local` y el valor actual de `DEMO_USER_PASSWORD` en el Environment de Render (no es `password`). Como `MAIL_MAILER=log`, el código 2FA aparece en los logs de la aplicación y no se envía por correo.

El PACS queda desactivado inicialmente (`DCM4CHEE_ENABLED=false`). Para conectarlo después, Render debe poder alcanzar una instancia externa; `localhost` solo apuntaría al propio contenedor. Configura las URL de PACS indicadas en `config/pacs.php` y habilítalo únicamente cuando hayas validado la conectividad y protegido el acceso. No publiques un PACS clínico directamente en Internet.

Render Free bloquea el envío saliente por los puertos SMTP habituales. Para recibir correos en una demo, configura un proveedor compatible con API HTTPS (por ejemplo, Resend): `MAIL_MAILER=resend`, `RESEND_API_KEY` y un `MAIL_FROM_ADDRESS` verificado. Las direcciones ficticias terminadas en `.local` no reciben correo; para probar la entrega usa una cuenta de correo real controlada por ti. Nunca pongas claves en GitHub.

### Inicio de sesión demo y pruebas

En entorno local, `APP_2FA_DEMO=true` habilita el código de autocompletado de 2FA en pantalla. El código también se envía por correo según el transporte configurado. No habilites este modo en producción.

En local, los usuarios demo se crean con la contraseña `password` al ejecutar `php artisan migrate --seed`; utilízalos solo en desarrollo o evaluación. En Render, el seeder usa la contraseña aleatoria de `DEMO_USER_PASSWORD`; el formulario muestra los usuarios demo pero no publica una contraseña común.

Para correr las pruebas:

```powershell
php artisan test
```

---

### 🎙️ Puesta en marcha del Microservicio de Dictado por Voz (Opcional)

Si deseás utilizar el dictado por voz médico inteligente con IA local:

1. Asegurate de tener instaladas las dependencias de Python:
   ```bash
   pip install flask flask-cors openai-whisper
   ```
2. Podés iniciar el microservicio manualmente ejecutando:
   ```bash
   cd servicios/whisper
   py servidor_dictado.py
   ```
   *(O simplemente hacé clic en el botón **"⚡ Conectar Dictado"** dentro de la pantalla de informe médico en ReportFlow, y el sistema lo encenderá automáticamente en segundo plano).*

---

## 🔑 Roles y credenciales de prueba (entorno local)

El seeder del sistema genera automáticamente estos usuarios locales con la contraseña común `password`:

| Rol | Correo electrónico | Responsabilidad principal |
|---|---|---|
| **Técnico** | `tecnico.prueba@reportflow.local` | Carga de placas, vinculación PACS y estudios externos |
| **Médico** | `medico@reportflow.local` | Diagnóstico con visor dual 1x2, dictado por voz e informe dual |
| **Productividad / Auditoría** | `productividad@reportflow.local` | Panel de métricas y archivo general de informes |
| **Call Center** | `callcenter@reportflow.local` | Estado de trámite y aviso de retiro sin acceso clínico |

> **🔐 Seguridad y Doble Factor (2FA):** Al iniciar sesión con cualquier usuario, el sistema solicita un código de verificación temporal de 6 dígitos. En modo local o de evaluación, la pantalla incluye un asistente interactivo que autocompleta el código con un solo clic para agilizar las pruebas. En servidores de producción, el código viaja estrictamente a la casilla de correo del usuario.

> **Acceso al Portal del Paciente:** Cualquier estudio firmado puede ser consultado en `/portal/paciente/estudio/{id}` (por ejemplo, `/portal/paciente/estudio/1`).

---

## 🎨 Identidad visual

La interfaz adopta estrictamente el manual de marca y paleta cromática del **Hospital Universitario (UNCuyo)**:

| Color | Denominación | Código Hex | Aplicación |
|---|---|---|---|
| 🟦 **Azul Institucional** | Color Primario | `#003764` | Encabezados, barras de navegación y botones principales |
| 🟨 **Dorado Institucional** | Color de Acento | `#C7A36E` | Badges, focos y acciones secundarias |
| ⬛ **Slate Dark** | Fondo Diagnóstico | `#020617` | Fondo de alto contraste para el Visor Clínico DICOM / 1x2 |
| 🔤 **Tipografía** | Montserrat & JetBrains Mono | — | Lectura clínica limpia y códigos monoespaciados |

---

## 👥 Equipo de desarrollo

- **Daiana Osorio** | [![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/daiana-osorio-b0ba042a9/) [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/Daiana220)
- **Florencia Navarro** | [![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/florencia-mag-navarro) [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/FloreNavarro)
- **Luka Garro** | [![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/luka-garro-4400b9423/) [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/LukaGarro)
- **Santiago Comes** | [![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/santiago-comes) [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/Scomes02)
- **Sebastián Gutierrez** | [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/MSebastianGutierrez)
- **Victor Hugo Peinado** | [![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/victor-peinado1739/) [![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/vpeinado263)

---

## 📄 Licencia

Proyecto desarrollado con fines académicos e institucionales para el **Hospital Universitario — Universidad Nacional de Cuyo**. Uso restringido al equipo de desarrollo y a la institución para la que fue creado.
