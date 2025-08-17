<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Valoraciones Físicas - {{ $user->nombre }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 20px; }
            .logo-print { max-height: 60px !important; }
            .footer-print { position: fixed; bottom: 20px; left: 20px; right: 20px; }
        }
        .logo-container img {
            max-height: 64px;
            width: auto;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Encabezado del Reporte -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="flex-shrink-0 logo-container">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Velocce" class="h-16 w-auto logo-print">
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Reporte de Valoraciones Físicas</h1>
                        <p class="text-gray-600 mt-2 text-lg">{{ $user->nombre }} - CC: {{ $user->documento }}</p>
                        <p class="text-sm text-gray-500">Generado el {{ now()->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-sm text-gray-500">Total de Valoraciones</div>
                    <div class="text-4xl font-bold text-blue-600">{{ $estadisticas['total_valoraciones'] }}</div>
                </div>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="flex gap-4 mb-6 no-print">
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                🖨️ Imprimir
            </button>
                         <a href="{{ route('filament.admin.resources.users.reporte-valoraciones-pdf', $user->id) }}" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded no-underline">
                 📄 Exportar PDF
             </a>
            <a href="{{ route('filament.admin.resources.users.edit', $user->id) }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded no-underline">
                ← Volver al Usuario
            </a>
        </div>

        <!-- Estadísticas Generales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <div class="text-sm text-gray-500">Peso Promedio</div>
                <div class="text-2xl font-bold text-green-600">{{ number_format($estadisticas['peso_promedio'], 1) }} kg</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <div class="text-sm text-gray-500">IMC Promedio</div>
                <div class="text-2xl font-bold text-blue-600">{{ number_format($estadisticas['imc_promedio'], 1) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <div class="text-sm text-gray-500">% Grasa Promedio</div>
                <div class="text-2xl font-bold text-orange-600">{{ number_format($estadisticas['porcentaje_grasa_promedio'], 1) }}%</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <div class="text-sm text-gray-500">% Músculo Promedio</div>
                <div class="text-2xl font-bold text-purple-600">{{ number_format($estadisticas['porcentaje_musculo_promedio'], 1) }}%</div>
            </div>
        </div>

        <!-- Gráficas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Gráfica de Peso -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Evolución del Peso</h3>
                <canvas id="pesoChart" width="400" height="200"></canvas>
            </div>

            <!-- Gráfica de IMC -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Evolución del IMC</h3>
                <canvas id="imcChart" width="400" height="200"></canvas>
            </div>

            <!-- Gráfica de Porcentajes -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Evolución de Porcentajes</h3>
                <canvas id="porcentajesChart" width="400" height="200"></canvas>
            </div>

            <!-- Gráfica de Perímetros -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Evolución de Perímetros</h3>
                <canvas id="perimetrosChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Tabla de Datos -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold">Historial de Valoraciones</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Peso (kg)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Talla (cm)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IMC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">% Grasa</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">% Músculo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ICC</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($user->valoracionesFisicas()->orderBy('fecha', 'desc')->get() as $valoracion)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $valoracion->fecha->format('d/m/Y') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->peso, 1) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->talla, 1) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->imc, 1) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->porcentaje_grasa, 1) }}%</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->porcentaje_musculo, 1) }}%</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($valoracion->icc, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pie de Página -->
        <div class="mt-8 pt-6 border-t border-gray-200 footer-print">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Velocce" class="h-12 w-auto logo-print">
                    <div>
                        <p class="text-sm text-gray-600">Velocce - Sistema de Gestión</p>
                        <p class="text-xs text-gray-500">Reporte generado automáticamente</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-600">Página 1 de 1</p>
                    <p class="text-xs text-gray-500">{{ now()->format('d/m/Y H:i:s') }}</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const data = @json($data);
            
            // Gráfica de Peso
            new Chart(document.getElementById('pesoChart'), {
                type: 'line',
                data: {
                    labels: data.fechas,
                    datasets: [{
                        label: 'Peso (kg)',
                        data: data.pesos,
                        borderColor: 'rgb(34, 197, 94)',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    }
                }
            });

            // Gráfica de IMC
            new Chart(document.getElementById('imcChart'), {
                type: 'line',
                data: {
                    labels: data.fechas,
                    datasets: [{
                        label: 'IMC',
                        data: data.imcs,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    }
                }
            });

            // Gráfica de Porcentajes
            new Chart(document.getElementById('porcentajesChart'), {
                type: 'line',
                data: {
                    labels: data.fechas,
                    datasets: [{
                        label: '% Grasa',
                        data: data.porcentajes_grasa,
                        borderColor: 'rgb(249, 115, 22)',
                        backgroundColor: 'rgba(249, 115, 22, 0.1)',
                        tension: 0.1
                    }, {
                        label: '% Músculo',
                        data: data.porcentajes_musculo,
                        borderColor: 'rgb(147, 51, 234)',
                        backgroundColor: 'rgba(147, 51, 234, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    }
                }
            });

            // Gráfica de Perímetros
            new Chart(document.getElementById('perimetrosChart'), {
                type: 'line',
                data: {
                    labels: data.fechas,
                    datasets: [{
                        label: 'Abdomen (cm)',
                        data: data.abdomen,
                        borderColor: 'rgb(239, 68, 68)',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.1
                    }, {
                        label: 'Cintura (cm)',
                        data: data.cintura,
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.1
                    }, {
                        label: 'Cadera (cm)',
                        data: data.cadera,
                        borderColor: 'rgb(245, 158, 11)',
                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    }
                }
            });
                 });
     </script>
</body>
</html>
