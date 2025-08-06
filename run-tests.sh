#!/bin/bash

echo "🧪 Ejecutando pruebas completas del sistema de gestión de gimnasio..."
echo "=================================================================="

# Colores para output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Función para imprimir con colores
print_status() {
    if [ $2 -eq 0 ]; then
        echo -e "${GREEN}✅ $1${NC}"
    else
        echo -e "${RED}❌ $1${NC}"
    fi
}

# Limpiar caché antes de las pruebas
echo -e "${YELLOW}🧹 Limpiando caché...${NC}"
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Preparar base de datos de pruebas
echo -e "${YELLOW}🗄️  Preparando base de datos de pruebas...${NC}"
php artisan migrate:fresh --seed --env=testing

echo ""
echo "🔍 Ejecutando pruebas por categorías..."
echo "======================================"

# 1. Pruebas de flujo de membresías
echo -e "${YELLOW}1. Pruebas de flujo de membresías...${NC}"
php artisan test tests/Feature/MembresiaFlowTest.php --stop-on-failure
MEMBRESIA_EXIT=$?
print_status "Flujo de membresías" $MEMBRESIA_EXIT

# 2. Pruebas de interfaz FilamentPHP
echo -e "${YELLOW}2. Pruebas de interfaz FilamentPHP...${NC}"
php artisan test tests/Feature/FilamentMembresiaTest.php --stop-on-failure
FILAMENT_EXIT=$?
print_status "Interfaz FilamentPHP" $FILAMENT_EXIT

# 3. Pruebas del kiosco de ingreso
echo -e "${YELLOW}3. Pruebas del kiosco de ingreso...${NC}"
php artisan test tests/Feature/KioscoIngresoTest.php --stop-on-failure
KIOSCO_EXIT=$?
print_status "Kiosco de ingreso" $KIOSCO_EXIT

# 4. Pruebas de traducciones
echo -e "${YELLOW}4. Pruebas de traducciones...${NC}"
php artisan test tests/Feature/TranslationTest.php --stop-on-failure
TRANSLATION_EXIT=$?
print_status "Sistema de traducciones" $TRANSLATION_EXIT

echo ""
echo "📊 RESUMEN FINAL"
echo "================"

TOTAL_FAILURES=0

if [ $MEMBRESIA_EXIT -ne 0 ]; then
    echo -e "${RED}❌ Flujo de membresías: FALLÓ${NC}"
    TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
else
    echo -e "${GREEN}✅ Flujo de membresías: PASÓ${NC}"
fi

if [ $FILAMENT_EXIT -ne 0 ]; then
    echo -e "${RED}❌ Interfaz FilamentPHP: FALLÓ${NC}"
    TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
else
    echo -e "${GREEN}✅ Interfaz FilamentPHP: PASÓ${NC}"
fi

if [ $KIOSCO_EXIT -ne 0 ]; then
    echo -e "${RED}❌ Kiosco de ingreso: FALLÓ${NC}"
    TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
else
    echo -e "${GREEN}✅ Kiosco de ingreso: PASÓ${NC}"
fi

if [ $TRANSLATION_EXIT -ne 0 ]; then
    echo -e "${RED}❌ Sistema de traducciones: FALLÓ${NC}"
    TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
else
    echo -e "${GREEN}✅ Sistema de traducciones: PASÓ${NC}"
fi

echo ""

if [ $TOTAL_FAILURES -eq 0 ]; then
    echo -e "${GREEN}🎉 ¡TODAS LAS PRUEBAS PASARON EXITOSAMENTE!${NC}"
    echo -e "${GREEN}El sistema de gestión de gimnasio está funcionando correctamente.${NC}"
    exit 0
else
    echo -e "${RED}💥 $TOTAL_FAILURES categoría(s) de pruebas fallaron.${NC}"
    echo -e "${RED}Por favor, revisa los errores anteriores.${NC}"
    exit 1
fi
