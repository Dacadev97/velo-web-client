<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TranslationTest extends TestCase
{
    // Removido RefreshDatabase para tests que no lo necesitan

    /** @test */
    public function aplicacion_esta_configurada_en_espanol()
    {
        $this->assertEquals('es', config('app.locale'));
        $this->assertEquals('es', config('app.fallback_locale'));
    }

    /** @test */
    public function traducciones_de_filament_tables_existen()
    {
        $translations = trans('filament-tables::table');

        $this->assertIsArray($translations);
        $this->assertArrayHasKey('empty', $translations);
        $this->assertArrayHasKey('filters', $translations);
        $this->assertArrayHasKey('column_toggle', $translations);
    }

    /** @test */
    public function traduccion_empty_state_es_correcta()
    {
        $emptyHeading = trans('filament-tables::table.empty.heading');
        $emptyDescription = trans('filament-tables::table.empty.description');

        $this->assertEquals('No se encontraron registros', $emptyHeading);
        $this->assertEquals('Crea el primer elemento para comenzar.', $emptyDescription);
    }

    /** @test */
    public function traduccion_column_toggle_es_correcta()
    {
        $columnToggleHeading = trans('filament-tables::table.column_toggle.heading');

        $this->assertEquals('Columnas', $columnToggleHeading);
    }

    /** @test */
    public function traduccion_filters_es_correcta()
    {
        $filtersHeading = trans('filament-tables::table.filters.heading');
        $filtersIndicator = trans('filament-tables::table.filters.indicator');

        $this->assertEquals('Filtros', $filtersHeading);
        $this->assertEquals('Filtros activos', $filtersIndicator);
    }

    /** @test */
    public function traducciones_de_acciones_existen()
    {
        $filterLabel = trans('filament-tables::table.actions.filter.label');
        $toggleColumnsLabel = trans('filament-tables::table.actions.toggle_columns.label');
        $groupLabel = trans('filament-tables::table.actions.group.label');

        $this->assertEquals('Filtrar', $filterLabel);
        $this->assertEquals('Alternar columnas', $toggleColumnsLabel);
        $this->assertEquals('Agrupar', $groupLabel);
    }

    /** @test */
    public function traducciones_de_summary_existen()
    {
        $summaryHeading = trans('filament-tables::table.summary.heading');
        $averageLabel = trans('filament-tables::table.summary.summarizers.average.label');
        $countLabel = trans('filament-tables::table.summary.summarizers.count.label');
        $sumLabel = trans('filament-tables::table.summary.summarizers.sum.label');

        $this->assertEquals('Resumen', $summaryHeading);
        $this->assertEquals('Promedio', $averageLabel);
        $this->assertEquals('Cantidad', $countLabel);
        $this->assertEquals('Suma', $sumLabel);
    }

    /** @test */
    public function traducciones_de_grouping_existen()
    {
        $groupLabel = trans('filament-tables::table.grouping.fields.group.label');
        $groupPlaceholder = trans('filament-tables::table.grouping.fields.group.placeholder');
        $directionLabel = trans('filament-tables::table.grouping.fields.direction.label');
        $ascOption = trans('filament-tables::table.grouping.fields.direction.options.asc');
        $descOption = trans('filament-tables::table.grouping.fields.direction.options.desc');

        $this->assertEquals('Agrupar por', $groupLabel);
        $this->assertEquals('Agrupar por', $groupPlaceholder);
        $this->assertEquals('Dirección de agrupación', $directionLabel);
        $this->assertEquals('Ascendente', $ascOption);
        $this->assertEquals('Descendente', $descOption);
    }

    /** @test */
    public function traducciones_de_sorting_existen()
    {
        $columnLabel = trans('filament-tables::table.sorting.fields.column.label');
        $directionLabel = trans('filament-tables::table.sorting.fields.direction.label');
        $ascOption = trans('filament-tables::table.sorting.fields.direction.options.asc');
        $descOption = trans('filament-tables::table.sorting.fields.direction.options.desc');

        $this->assertEquals('Ordenar por', $columnLabel);
        $this->assertEquals('Dirección del orden', $directionLabel);
        $this->assertEquals('Ascendente', $ascOption);
        $this->assertEquals('Descendente', $descOption);
    }

    /** @test */
    public function traducciones_de_selection_existen()
    {
        $selectedCount = trans('filament-tables::table.selection_indicator.selected_count', ['count' => 1]);
        $selectAllLabel = trans('filament-tables::table.selection_indicator.actions.select_all.label', ['count' => 10]);
        $deselectAllLabel = trans('filament-tables::table.selection_indicator.actions.deselect_all.label');

        // Verificar que contiene la traducción singular
        $this->assertStringContainsString('1 registro seleccionado', $selectedCount);
        $this->assertEquals('Selecciona todos 10', $selectAllLabel);
        $this->assertEquals('Deselecciona todos', $deselectAllLabel);

        // Probar también el plural
        $selectedCountPlural = trans('filament-tables::table.selection_indicator.selected_count', ['count' => 5]);
        $this->assertStringContainsString('5 registros seleccionados', $selectedCountPlural);
    }

    /** @test */
    public function archivo_de_traducciones_tiene_sintaxis_correcta()
    {
        $filePath = lang_path('vendor/filament-tables/es/table.php');

        $this->assertFileExists($filePath);

        // Verificar que el archivo se puede requerir sin errores
        $translations = require $filePath;

        $this->assertIsArray($translations);
        $this->assertNotEmpty($translations);
    }

    /** @test */
    public function timezone_esta_configurado_correctamente()
    {
        $this->assertEquals('America/Bogota', config('app.timezone'));
    }

    /** @test */
    public function formato_de_fecha_colombiano_funciona()
    {
        $fecha = now();
        $fechaFormateada = $fecha->format('d/m/Y');

        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', $fechaFormateada);
    }

    /** @test */
    public function formato_de_moneda_colombiana_funciona()
    {
        $valor = 38250;
        $valorFormateado = '$' . number_format($valor, 0, ',', '.');

        $this->assertEquals('$38.250', $valorFormateado);

        $valorGrande = 1250000;
        $valorGrandeFormateado = '$' . number_format($valorGrande, 0, ',', '.');

        $this->assertEquals('$1.250.000', $valorGrandeFormateado);
    }

    /** @test */
    public function no_hay_claves_de_traduccion_sin_traducir()
    {
        // Lista de claves críticas que deben estar traducidas
        $clavesImportantes = [
            'filament-tables::table.empty.heading',
            'filament-tables::table.empty.description',
            'filament-tables::table.filters.heading',
            'filament-tables::table.column_toggle.heading',
            'filament-tables::table.actions.filter.label',
            'filament-tables::table.actions.toggle_columns.label',
        ];

        foreach ($clavesImportantes as $clave) {
            $traduccion = trans($clave);

            // Verificar que la traducción no es igual a la clave (lo que indicaría que no está traducida)
            $this->assertNotEquals($clave, $traduccion, "La clave '$clave' no está traducida");

            // Verificar que no está vacía
            $this->assertNotEmpty($traduccion, "La traducción para '$clave' está vacía");
        }
    }
}
