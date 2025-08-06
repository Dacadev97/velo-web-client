# Sistema de Gestion de Gimnasio - Validacion Final
Write-Host "Iniciando validacion completa del sistema" -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan

$ErrorCount = 0

Write-Host "1. Validando sistema de traducciones..." -ForegroundColor Yellow
php artisan test tests/Feature/TranslationTest.php
if ($LASTEXITCODE -eq 0) {
    Write-Host "Traducciones: OK" -ForegroundColor Green
} else {
    Write-Host "Traducciones: FALLO" -ForegroundColor Red
    $ErrorCount++
}

Write-Host "2. Validando logica de membresias..." -ForegroundColor Yellow
php artisan test --filter="puede_crear_membresia_basica_sin_descuentos"
if ($LASTEXITCODE -eq 0) {
    Write-Host "Membresias: OK" -ForegroundColor Green
} else {
    Write-Host "Membresias: FALLO" -ForegroundColor Red
    $ErrorCount++
}

Write-Host ""
if ($ErrorCount -eq 0) {
    Write-Host "VALIDACION EXITOSA!" -ForegroundColor Green
    Write-Host "El sistema esta funcionando correctamente" -ForegroundColor Green
} else {
    Write-Host "Se encontraron errores" -ForegroundColor Red
}
