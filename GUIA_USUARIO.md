# Guia de usuario

Esta guia explica como desplegar y acceder a Laravel y phpMyAdmin en un cluster kind.

## Requisitos
- Docker instalado
- kind instalado
- kubectl instalado

## 1) Crear el cluster (si aun no existe)
Para usar NodePort en kind:
```bash
kind create cluster --name kubernetes-weekly --config kind-config.yaml
```

Si no usas NodePort, puedes crear sin config y usar port-forward:
```bash
kind create cluster --name kubernetes-weekly
```

## 2) Desplegar todo
```bash
kubectl apply -k k8s
```

## 3) Verificar estado
```bash
kubectl get pods -n laravel
kubectl get pods -n phpmyadmin
kubectl get svc -n laravel
kubectl get svc -n phpmyadmin
```

## 4) Acceder a Laravel y phpMyAdmin
### Opcion A: NodePort (directo, recomendado)
Si creaste el cluster con `kind-config.yaml`, abre:
- Laravel: `http://localhost:30080`
- phpMyAdmin: `http://localhost:30081`

### Opcion B: Port-forward (seguro)
```bash
kubectl -n laravel port-forward svc/laravel 8080:80
kubectl -n phpmyadmin port-forward svc/phpmyadmin 8081:80
```
Luego abre:
- Laravel: `http://localhost:8080`
- phpMyAdmin: `http://localhost:8081`

## 5) Credenciales de MySQL
Estan en el Secret `mysql-secret` (namespace `laravel`):
- Usuario: `laravel`
- Password: `laravelpass`
- DB: `laraveldb`

phpMyAdmin se configura para usar esas credenciales automaticamente (sin login). Si aparece un login, usa esos valores.

## 6) Paginas personalizadas (index/health)
Los archivos estan en:
- `k8s/laravel-pages/index.php`
- `k8s/laravel-pages/health.php`

Se copian al PVC la primera vez. Si quieres re-seed:
```bash
kubectl -n laravel exec deploy/laravel -- sh -c "rm -f /app/public/.seeded /app/public/index.php /app/public/health.php /app/public/assets/stemdo-logo.png"
kubectl -n laravel delete pod -l app=laravel
```

## 7) Ajustar CPU (si tu nodo no tiene 12 CPU)
Calcula el 60% del total allocatable:
```bash
kubectl get nodes -o jsonpath='{.items[0].status.allocatable.cpu}'
```
Ejemplo:
- `4` -> 60% = `2400m`
- `3900m` -> 60% = `2340m`

Ajusta en `k8s/all.yaml`:
- `ResourceQuota` de `laravel` y `phpmyadmin`
- `requests/limits` de los Deployments

## 8) Limpieza
```bash
kubectl delete -k k8s
```

## 9) Reinsertar datos de ejemplo (DB)
Si se borraron los datos, puedes re-ejecutar el Job:
```bash
kubectl -n laravel delete job mysql-seed
kubectl apply -k k8s
```

Para validar que hay datos:
```bash
kubectl -n laravel exec deploy/mysql -- mysql -uroot -prootpass -e "SELECT id,name,email FROM laraveldb.users LIMIT 5;"
```

## 10) Pausar y reanudar
### Pausar (mantener datos en PVC)
```bash
kubectl -n laravel scale deploy/laravel --replicas=0
kubectl -n laravel scale deploy/mysql --replicas=0
kubectl -n phpmyadmin scale deploy/phpmyadmin --replicas=0
```

### Reanudar
```bash
kubectl -n laravel scale deploy/mysql --replicas=1
kubectl -n laravel scale deploy/laravel --replicas=1
kubectl -n phpmyadmin scale deploy/phpmyadmin --replicas=1
```

### Parar todo el cluster (elimina recursos)
```bash
kind delete cluster --name kubernetes-weekly
```

### Reanudar desde cero (crear cluster + aplicar)
```bash
kind create cluster --name kubernetes-weekly --config kind-config.yaml
kubectl apply -k k8s
```
