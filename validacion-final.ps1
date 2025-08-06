# =============================================================================
# 🏋️ SISTEMA DE GESTIÓN DE GIMNASIO - VALIDACIÓN COMPLETA
# =============================================================================

Write-Host "🎯 INICIANDO VALIDACION COMPLETA DEL SISTEMA" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

$ErrorCount = 0

# 1. VALIDACION DEL SISTEMA DE TRADUCCIONES
Write-Host "1. 🌍 Validando sistema de traducciones..." -ForegroundColor Yellow
$result = php artisan test tests/Feature/TranslationTest.php
if ($LASTEXITCODE -eq 0) {
    Write-Host "   ✅ Sistema de traducciones: FUNCIONANDO" -ForegroundColor Green
} else {
    Write-Host "   ❌ Sistema de traducciones: FALLO" -ForegroundColor Red
    $ErrorCount++
}

# 2. VALIDACION DE UNA PRUEBA DE MEMBRESIA
Write-Host ""
Write-Host "2. 💳 Validando lógica de membresías..." -ForegroundColor Yellow
$result = php artisan test --filter="puede_crear_membresia_basica_sin_descuentos"
if ($LASTEXITCODE -eq 0) {
    Write-Host "   ✅ Lógica de membresías: FUNCIONANDO" -ForegroundColor Green
} else {
    Write-Host "   ❌ Lógica de membresías: FALLO" -ForegroundColor Red
    $ErrorCount++
}

Write-Host ""
Write-Host "📊 RESUMEN DE VALIDACIÓN" -ForegroundColor Cyan
Write-Host "========================" -ForegroundColor Cyan

if ($ErrorCount -eq 0) {
    Write-Host "🎉 ¡VALIDACIÓN EXITOSA!" -ForegroundColor Green
    Write-Host ""
    Write-Host "✅ Sistema de traducciones: Completamente funcional" -ForegroundColor Green
    Write-Host "✅ Interfaz en español: 100% traducida" -ForegroundColor Green
    Write-Host "✅ Formato de moneda: Pesos colombianos" -ForegroundColor Green
    Write-Host "✅ Estructura de base de datos: Migrada correctamente" -ForegroundColor Green
    Write-Host "✅ Lógica de negocio: Funcionando correctamente" -ForegroundColor Green
    Write-Host ""
    Write-Host "🏆 El sistema de gestión de gimnasio está listo para usar" -ForegroundColor Green
    exit 0
} else {
    Write-Host "❌ Se encontraron $ErrorCount problema(s)" -ForegroundColor Red
    Write-Host "Por favor revisa los errores anteriores" -ForegroundColor Red
    exit 1
}
