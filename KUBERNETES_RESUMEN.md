# Kubernetes (resumen breve)

## Elementos desplegados
- **Namespaces**: `laravel`, `phpmyadmin`
- **Deployments**: `mysql`, `laravel`, `phpmyadmin`
- **Services (NodePort)**: `laravel` (30080), `phpmyadmin` (30081)
- **Secrets**: credenciales de MySQL y acceso de phpMyAdmin
- **ConfigMaps**: `phpmyadmin-config`, `laravel-pages` (index/health/logo)
- **PVC**: `laravel-pages-pvc` (persistir paginas)
- **Job**: `mysql-seed` (datos de ejemplo)
- **ResourceQuota**: limites de CPU por namespace

## Esquema logico (simple)
- **Laravel** -> conecta a **MySQL** via Service `mysql`
- **phpMyAdmin** -> conecta a **MySQL** via Service `mysql`
- **NodePort** expone Laravel y phpMyAdmin al host

## Funciones clave
- **Namespaces**: separacion clara de recursos.
- **Deployments**: gestionan el ciclo de vida de pods.
- **Services**: DNS interno y acceso estable.
- **Secrets/ConfigMaps**: config sensible y archivos de paginas.
- **PVC**: guarda `index.php` y `health.php` aunque se reinicie el pod.
- **Job**: inserta datos de ejemplo en la BD.
- **ResourceQuota**: cumple el 60% de CPU del cluster.

## Por que asi
- **NodePort**: simple en kind y sin Ingress.
- **PVC**: paginas dinamicas editables y persistentes.
- **ConfigMap + seed**: versionado en repo y bootstrap controlado.
- **Job**: datos de ejemplo sin depender de scripts externos.

## Comandos utiles
- Despliegue: `kubectl apply -k k8s`
- Estado: `kubectl get pods -n laravel` / `kubectl get svc -n laravel`
- Re-seed paginas: borrar `/app/public/.seeded` y reiniciar pod
