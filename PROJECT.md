# Proyecto: Kubernetes Weekly (Laravel + MySQL + phpMyAdmin)

## Objetivo
Desplegar en un cluster Kubernetes:
- Un aplicativo **Laravel** en el namespace `laravel` usando `bitnami/laravel`.
- Una base de datos **MySQL oficial** en el mismo namespace.
- Un aplicativo **phpMyAdmin oficial** en el namespace `phpmyadmin` conectado a la BD.
- Exposicion via **NodePort** para acceso desde el navegador.
- Limites de CPU para no superar el 60% de un nodo con 12 CPU.
- Sin persistencia de datos.

## Componentes
- **Namespace `laravel`**
  - `mysql` (Deployment + Service)
  - `laravel` (Deployment + Service)
  - Secret con credenciales de BD
- **Namespace `phpmyadmin`**
  - `phpmyadmin` (Deployment + Service)
  - Secret con credenciales para acceso sin login
- **ResourceQuota**
  - Limites de CPU por namespace (muy por debajo del 60% total).

## Manifiestos
El despliegue completo esta en:
- `k8s/all.yaml`

Incluye:
- Namespaces
- Secrets
- Deployments
- Services (NodePort)
- ResourceQuota

## Imagenes
- Laravel: `bitnami/laravel:latest`
- MySQL: `mysql:8.0`
- phpMyAdmin: `phpmyadmin:latest`

Nota: la imagen `bitnami/laravel` puede requerir acceso a registro seguro segun disponibilidad. Si falla el pull, valida con tu docente si puedes usar una alternativa.

## Puertos (NodePort)
- Laravel: `30080`
- phpMyAdmin: `30081`

## Recursos (CPU)
Nodo con 12 CPU -> 60% = 7.2 CPU = 7200m.
Los limites configurados suman mucho menos que ese valor.
Si tu nodo tiene otro total de CPU, ajusta:
- `ResourceQuota` en cada namespace
- `requests/limits` de cada Deployment

## Sin persistencia
No se crean PVC/PV. Los datos de MySQL son efimeros.
