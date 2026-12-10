# Registro de pruebas de cierre académico

Fecha: 9 de diciembre de 2026 (Panamá). Versión de partida: b63ed2f2f543c3b6cf56f8e497e72542ef2a0c31.

## Integración local

Evidencia: captura de terminal aportada por María Ferrer. Resultado mostrado: **31 correctas, 0 fallidas**. Se comprobaron permisos, protección de imágenes por Apache y por ID, privacidad, moderación, CSV, recuperación y suspensión de cuentas. El script informó que utilizó registros sintéticos.

## Pruebas adicionales de componentes

Se ejecutó la lógica JavaScript del repositorio con DOM y Leaflet simulados y el GeoJSON real. Se corrigió la redirección de cierre de sesión para cualquier nombre de carpeta y la pestaña de registro al mostrar errores. Se reforzó la codificación de datos del mapa.

```
OK Sintaxis map.js
OK Sintaxis navigation.js
OK Sintaxis auth.js
OK Sintaxis admin-actions.js
OK Contorno: Panamá
OK Contorno: David
OK Contorno: Santiago
OK Contorno: Colón
OK Contorno: Costa Rica
OK Contorno: Acandí
OK Contorno: Mar abierto
OK Marcadores válidos y contador
OK Popup escapa HTML
OK Foto usa endpoint autorizado
OK Color por categoría
OK Filtro por categoría
OK Fechas inclusivas
OK Categoría y fecha combinadas
OK Rango invertido
OK Sin coincidencias
OK Limpiar filtros
OK Clic dentro conserva menú
OK Clic fuera cierra menú
OK Escape cierra y recupera foco
OK Salida de foco cierra menú
OK Pestaña Crear cuenta
OK Pestaña Iniciar sesión
OK Cancelar confirmación bloquea envío
OK Confirmación permite envío
OK Navegación institucional común
OK Opciones de cuenta
OK Salida independiente de carpeta
OK Datos de sesión codificados en script
OK Pestaña de registro conservada tras validación
OK Sin enlaces sociales vacíos
OK Preguntas frecuentes disponibles
Frontend: 36 correctas, 0 fallidas.
```

## Límites

No se observó la salida de tests/verificar.php (sintaxis PHP y pruebas unitarias). Estas pruebas adicionales no equivalen a una ejecución completa en un navegador real. Pendientes: revisar interfaz móvil, enviar una foto por el formulario real y comprobar la instalación en otra máquina. Las 41 pruebas manuales no se declaran aprobadas únicamente por el resultado de integración.
