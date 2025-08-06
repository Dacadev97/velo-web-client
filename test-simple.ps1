# Test runner simple para el sistema de gimnasio
# Evitando caracteres especiales para compatibilidad

Write-Host "Ejecutando pruebas del sistema de gestion de gimnasio..."
Write-Host "======================================================"

# Limpiar cache
Write-Host "Limpiando cache..."
php artisan cache:clear
php artisan config:clear
php artisan view:clear

Write-Host ""
Write-Host "Ejecutando pruebas de traducciones..."
php artisan test tests/Feature/TranslationTest.php --stop-on-failure

if ($LASTEXITCODE -eq 0) {
    Write-Host "EXITO: Sistema de traducciones funcionando correctamente" -ForegroundColor Green
} else {
    Write-Host "ERROR: Fallos en el sistema de traducciones" -ForegroundColor Red
}

Write-Host ""
Write-Host "Validacion completada."
