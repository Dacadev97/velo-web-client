<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Valoraciones Físicas - {{ $user->nombre }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            line-height: 1.6;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 20px;
        }
        .logo {
            max-height: 60px;
            width: auto;
        }
        .header-info h1 {
            margin: 0;
            color: #1f2937;
            font-size: 24px;
            font-weight: bold;
        }
        .header-info p {
            margin: 5px 0;
            color: #6b7280;
        }
        .stats-container {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .stat-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            flex: 1;
            margin: 0 5px;
        }
        .stat-label {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #3b82f6;
        }
        .charts-section {
            margin-bottom: 30px;
        }
        .chart-container {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .chart-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #1f2937;
        }
        .chart-data {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .data-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
        }
        .data-label {
            font-weight: bold;
            color: #374151;
        }
        .data-value {
            color: #6b7280;
        }
        .chart-summary {
            background: #f1f5f9;
            border-left: 4px solid #3b82f6;
            padding: 10px 15px;
            font-size: 12px;
            color: #64748b;
        }
        .table-container {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        .table-header {
            background: #f8fafc;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f1f5f9;
            padding: 12px 15px;
            text-align: left;
            font-size: 12px;
            font-weight: bold;
            color: #374151;
            border-bottom: 1px solid #e2e8f0;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 12px;
        }
        tr:nth-child(even) {
            background: #f9fafb;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #6b7280;
        }
        .footer-logo {
            max-height: 40px;
            width: auto;
        }
        .page-break {
            page-break-before: always;
        }
        .trend-indicator {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .trend-up {
            background: #dcfce7;
            color: #166534;
        }
        .trend-down {
            background: #fef2f2;
            color: #dc2626;
        }
        .trend-stable {
            background: #fef3c7;
            color: #92400e;
        }
    </style>
</head>
<body>
    <!-- Encabezado -->
    <div class="header">
        <div style="display: flex; align-items: center;">
            <img src="{{ public_path('images/logo.png') }}" alt="Logo Velocce" class="logo">
            <div class="header-info" style="margin-left: 20px;">
                <h1>Reporte de Valoraciones Físicas</h1>
                <p><strong>{{ $user->nombre }}</strong> - CC: {{ $user->documento }}</p>
                <p>Generado el {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </div>
        <div style="text-align: right;">
            <div class="stat-label">Total de Valoraciones</div>
            <div class="stat-value">{{ $estadisticas['total_valoraciones'] }}</div>
        </div>
    </div>

    <!-- Estadísticas Generales -->
    <div class="stats-container">
        <div class="stat-box">
            <div class="stat-label">Peso Promedio</div>
            <div class="stat-value">{{ number_format($estadisticas['peso_promedio'], 1) }} kg</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">IMC Promedio</div>
            <div class="stat-value">{{ number_format($estadisticas['imc_promedio'], 1) }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">% Grasa Promedio</div>
            <div class="stat-value">{{ number_format($estadisticas['porcentaje_grasa_promedio'], 1) }}%</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">% Músculo Promedio</div>
            <div class="stat-value">{{ number_format($estadisticas['porcentaje_musculo_promedio'], 1) }}%</div>
        </div>
    </div>

    <!-- Sección de Análisis de Datos -->
    <div class="charts-section">
        <!-- Análisis de Peso -->
        <div class="chart-container">
            <div class="chart-title">📊 Análisis de Evolución del Peso</div>
            <div class="chart-data">
                @if(count($data['pesos']) > 1)
                    @php
                        $pesoInicial = $data['pesos'][0];
                        $pesoFinal = end($data['pesos']);
                        $diferencia = $pesoFinal - $pesoInicial;
                        $tendencia = $diferencia > 0 ? 'up' : ($diferencia < 0 ? 'down' : 'stable');
                        $tendenciaText = $diferencia > 0 ? 'AUMENTO' : ($diferencia < 0 ? 'DISMINUCIÓN' : 'ESTABLE');
                    @endphp
                    <div class="data-row">
                        <span class="data-label">Peso Inicial:</span>
                        <span class="data-value">{{ number_format($pesoInicial, 1) }} kg</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Peso Final:</span>
                        <span class="data-value">{{ number_format($pesoFinal, 1) }} kg</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Diferencia:</span>
                        <span class="data-value">
                            {{ $diferencia > 0 ? '+' : '' }}{{ number_format($diferencia, 1) }} kg
                            <span class="trend-indicator trend-{{ $tendencia }}">{{ $tendenciaText }}</span>
                        </span>
                    </div>
                @else
                    <div class="data-row">
                        <span class="data-label">Datos insuficientes para análisis de tendencia</span>
                    </div>
                @endif
            </div>
            <div class="chart-summary">
                <strong>Resumen:</strong> {{ count($data['pesos']) }} valoraciones registradas entre {{ $data['fechas'][0] ?? 'N/A' }} y {{ end($data['fechas']) ?? 'N/A' }}
            </div>
        </div>

        <!-- Análisis de IMC -->
        <div class="chart-container">
            <div class="chart-title">📈 Análisis de Evolución del IMC</div>
            <div class="chart-data">
                @if(count($data['imcs']) > 1)
                    @php
                        $imcInicial = $data['imcs'][0];
                        $imcFinal = end($data['imcs']);
                        $diferenciaIMC = $imcFinal - $imcInicial;
                        $tendenciaIMC = $diferenciaIMC > 0 ? 'up' : ($diferenciaIMC < 0 ? 'down' : 'stable');
                        $tendenciaIMCText = $diferenciaIMC > 0 ? 'AUMENTO' : ($diferenciaIMC < 0 ? 'DISMINUCIÓN' : 'ESTABLE');
                    @endphp
                    <div class="data-row">
                        <span class="data-label">IMC Inicial:</span>
                        <span class="data-value">{{ number_format($imcInicial, 1) }}</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">IMC Final:</span>
                        <span class="data-value">{{ number_format($imcFinal, 1) }}</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Diferencia:</span>
                        <span class="data-value">
                            {{ $diferenciaIMC > 0 ? '+' : '' }}{{ number_format($diferenciaIMC, 1) }}
                            <span class="trend-indicator trend-{{ $tendenciaIMC }}">{{ $tendenciaIMCText }}</span>
                        </span>
                    </div>
                @else
                    <div class="data-row">
                        <span class="data-label">Datos insuficientes para análisis de tendencia</span>
                    </div>
                @endif
            </div>
            <div class="chart-summary">
                <strong>Resumen:</strong> {{ count($data['imcs']) }} valoraciones registradas. IMC promedio: {{ number_format($estadisticas['imc_promedio'], 1) }}
            </div>
        </div>

        <!-- Análisis de Porcentajes -->
        <div class="chart-container">
            <div class="chart-title">⚖️ Análisis de Composición Corporal</div>
            <div class="chart-data">
                @if(count($data['porcentajes_grasa']) > 1)
                    @php
                        $grasaInicial = $data['porcentajes_grasa'][0];
                        $grasaFinal = end($data['porcentajes_grasa']);
                        $musculoInicial = $data['porcentajes_musculo'][0];
                        $musculoFinal = end($data['porcentajes_musculo']);
                        $diferenciaGrasa = $grasaFinal - $grasaInicial;
                        $diferenciaMusculo = $musculoFinal - $musculoInicial;
                    @endphp
                    <div class="data-row">
                        <span class="data-label">% Grasa Inicial:</span>
                        <span class="data-value">{{ number_format($grasaInicial, 1) }}%</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">% Grasa Final:</span>
                        <span class="data-value">{{ number_format($grasaFinal, 1) }}%</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">% Músculo Inicial:</span>
                        <span class="data-value">{{ number_format($musculoInicial, 1) }}%</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">% Músculo Final:</span>
                        <span class="data-value">{{ number_format($musculoFinal, 1) }}%</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cambio % Grasa:</span>
                        <span class="data-value">
                            {{ $diferenciaGrasa > 0 ? '+' : '' }}{{ number_format($diferenciaGrasa, 1) }}%
                            <span class="trend-indicator trend-{{ $diferenciaGrasa > 0 ? 'up' : 'down' }}">{{ $diferenciaGrasa > 0 ? 'AUMENTO' : 'DISMINUCIÓN' }}</span>
                        </span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cambio % Músculo:</span>
                        <span class="data-value">
                            {{ $diferenciaMusculo > 0 ? '+' : '' }}{{ number_format($diferenciaMusculo, 1) }}%
                            <span class="trend-indicator trend-{{ $diferenciaMusculo > 0 ? 'up' : 'down' }}">{{ $diferenciaMusculo > 0 ? 'AUMENTO' : 'DISMINUCIÓN' }}</span>
                        </span>
                    </div>
                @else
                    <div class="data-row">
                        <span class="data-label">Datos insuficientes para análisis de tendencia</span>
                    </div>
                @endif
            </div>
            <div class="chart-summary">
                <strong>Resumen:</strong> Promedio % Grasa: {{ number_format($estadisticas['porcentaje_grasa_promedio'], 1) }}% | Promedio % Músculo: {{ number_format($estadisticas['porcentaje_musculo_promedio'], 1) }}%
            </div>
        </div>

        <!-- Análisis de Perímetros -->
        <div class="chart-container">
            <div class="chart-title">📏 Análisis de Perímetros Corporales</div>
            <div class="chart-data">
                @if(count($data['abdomen']) > 1)
                    @php
                        $abdomenInicial = $data['abdomen'][0];
                        $abdomenFinal = end($data['abdomen']);
                        $cinturaInicial = $data['cintura'][0];
                        $cinturaFinal = end($data['cintura']);
                        $caderaInicial = $data['cadera'][0];
                        $caderaFinal = end($data['cadera']);
                    @endphp
                    <div class="data-row">
                        <span class="data-label">Abdomen Inicial:</span>
                        <span class="data-value">{{ number_format($abdomenInicial, 1) }} cm</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Abdomen Final:</span>
                        <span class="data-value">{{ number_format($abdomenFinal, 1) }} cm</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cintura Inicial:</span>
                        <span class="data-value">{{ number_format($cinturaInicial, 1) }} cm</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cintura Final:</span>
                        <span class="data-value">{{ number_format($cinturaFinal, 1) }} cm</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cadera Inicial:</span>
                        <span class="data-value">{{ number_format($caderaInicial, 1) }} cm</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Cadera Final:</span>
                        <span class="data-value">{{ number_format($caderaFinal, 1) }} cm</span>
                    </div>
                @else
                    <div class="data-row">
                        <span class="data-label">Datos insuficientes para análisis de tendencia</span>
                    </div>
                @endif
            </div>
            <div class="chart-summary">
                <strong>Resumen:</strong> {{ count($data['abdomen']) }} valoraciones registradas. ICC promedio: {{ number_format($estadisticas['icc_promedio'], 2) }}
            </div>
        </div>
    </div>

    <!-- Tabla de Datos -->
    <div class="table-container">
        <div class="table-header">
            <h3>📋 Historial Completo de Valoraciones</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Peso (kg)</th>
                    <th>Talla (cm)</th>
                    <th>IMC</th>
                    <th>% Grasa</th>
                    <th>% Músculo</th>
                    <th>ICC</th>
                </tr>
            </thead>
            <tbody>
                @foreach($user->valoracionesFisicas()->orderBy('fecha', 'desc')->get() as $valoracion)
                <tr>
                    <td>{{ $valoracion->fecha->format('d/m/Y') }}</td>
                    <td>{{ number_format($valoracion->peso, 1) }}</td>
                    <td>{{ number_format($valoracion->talla, 1) }}</td>
                    <td>{{ number_format($valoracion->imc, 1) }}</td>
                    <td>{{ number_format($valoracion->porcentaje_grasa, 1) }}%</td>
                    <td>{{ number_format($valoracion->porcentaje_musculo, 1) }}%</td>
                    <td>{{ number_format($valoracion->icc, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Pie de Página -->
    <div class="footer">
        <div style="display: flex; align-items: center;">
            <img src="{{ public_path('images/logo.png') }}" alt="Logo Velocce" class="footer-logo">
            <div style="margin-left: 15px;">
                <div><strong>Velocce - Sistema de Gestión</strong></div>
                <div>Reporte generado automáticamente</div>
            </div>
        </div>
        <div style="text-align: right;">
            <div>Página 1 de 1</div>
            <div>{{ now()->format('d/m/Y H:i:s') }}</div>
        </div>
    </div>
</body>
</html>
