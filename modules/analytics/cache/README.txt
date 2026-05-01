# WebControl — Analytics Cache Directory
# -----------------------------------------------
# Este directorio almacena los archivos JSON generados por
# analytics_engine.py con los datos de gráficos Plotly.
#
# IMPORTANTE:
#   - Este directorio debe tener permisos de escritura para el
#     proceso de PHP/Python del servidor web (chmod 775 en Linux).
#   - En Windows/XAMPP: asegurarse de que el usuario de Apache
#     tiene permisos de escritura sobre esta carpeta.
#   - Los archivos aquí almacenados tienen una vida útil (TTL)
#     configurable. Añadir tarea cron/scheduled task para limpiar
#     archivos expirados periódicamente.
#
# Estructura de archivos de caché esperada:
#   {view}_{entity_id}_{date_from}_{date_to}_{hash}.json
#   Ejemplo: resumen_all_20260101_20260430_a3f9c1.json
#
# NO subir archivos .json de caché al control de versiones.
# Añadir *.json a .gitignore dentro de este directorio.
