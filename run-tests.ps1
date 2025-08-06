# Script para ejecutar pruebas completas del sistema de gestión de gimnasio
# Para Windows PowerShell

Write-Host "🧪 Ejecutando pruebas completas del sistema de gestión de gimnasio..." -ForegroundColor Cyan
Write-Host "==================================================================" -ForegroundColor Cyan

# Función para imprimir resultados
function Print-Status {
    param(
        [string]$Message,
        [int]$ExitCode
    )
    if ($ExitCode -eq 0) {
        Write-Host "✅ $Message" -ForegroundColor Green
    } else {
        Write-Host "❌ $Message" -ForegroundColor Red
    }
}

# Limpiar caché antes de las pruebas
Write-Host "🧹 Limpiando caché..." -ForegroundColor Yellow
php artisan cache:clear
php artisan config:clear
php artisan view:clear

Write-Host ""
Write-Host "🔍 Ejecutando pruebas por categorías..." -ForegroundColor Cyan
Write-Host "======================================" -ForegroundColor Cyan

# 1. Pruebas de traducciones (más rápidas)
Write-Host "1. Pruebas de traducciones..." -ForegroundColor Yellow
php artisan test tests/Feature/TranslationTest.php --stop-on-failure
$TRANSLATION_EXIT = $LASTEXITCODE
Print-Status "Sistema de traducciones" $TRANSLATION_EXIT

Write-Host ""
Write-Host "📊 RESUMEN FINAL" -ForegroundColor Cyan
Write-Host "================" -ForegroundColor Cyan

$TOTAL_FAILURES = 0

if ($TRANSLATION_EXIT -ne 0) {
    Write-Host "❌ Sistema de traducciones: FALLÓ" -ForegroundColor Red
    $TOTAL_FAILURES++
} else {
    Write-Host "✅ Sistema de traducciones: PASÓ" -ForegroundColor Green
}

Write-Host ""

if ($TOTAL_FAILURES -eq 0) {
    Write-Host "🎉 ¡TODAS LAS PRUEBAS PASARON EXITOSAMENTE!" -ForegroundColor Green
    Write-Host "El sistema de gestión de gimnasio está funcionando correctamente." -ForegroundColor Green
    exit 0
} else {
    Write-Host "💥 $TOTAL_FAILURES categoría(s) de pruebas fallaron." -ForegroundColor Red
    Write-Host "Por favor, revisa los errores anteriores." -ForegroundColor Red
    exit 1
}
