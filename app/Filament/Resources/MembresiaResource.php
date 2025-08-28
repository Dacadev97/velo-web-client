<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MembresiaResource\Pages;
use App\Filament\Resources\MembresiaResource\RelationManagers;
use App\Models\Membresia;
use App\Models\User;
use App\Models\TipoMembresia;
use App\Models\GrupoFamiliar;
use App\Models\Convenio;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class MembresiaResource extends Resource
{
    protected static ?string $model = Membresia::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Membresías';

    protected static ?string $modelLabel = 'Membresía';

    protected static ?string $navigationGroup = 'Usuarios y Membresías';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la Membresía')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Usuario')
                            ->relationship('usuario', 'nombre')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                // Solo buscar si hay al menos 1 carácter
                                if (strlen($search) < 1) {
                                    return [];
                                }

                                $search = trim($search);

                                // Búsqueda inteligente: cada palabra por separado
                                $palabras = explode(' ', $search);

                                return User::query()
                                    ->where(function ($query) use ($palabras) {
                                        foreach ($palabras as $palabra) {
                                            if (strlen(trim($palabra)) > 0) {
                                                $query->where('nombre', 'ilike', '%' . trim($palabra) . '%');
                                            }
                                        }
                                    })
                                    ->orderBy('nombre')
                                    ->limit(50)
                                    ->pluck('nombre', 'id')
                                    ->toArray();
                            })
                            ->searchPrompt('Escriba para buscar usuario...')
                            ->noSearchResultsMessage('No se encontraron usuarios')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                if ($state) {
                                    $usuario = User::with(['grupoFamiliar', 'convenio'])->find($state);
                                    if ($usuario) {
                                        // Establecer grupo familiar por defecto
                                        if ($usuario->grupo_familiar_id) {
                                            $set('grupo_familiar_id', $usuario->grupo_familiar_id);
                                        }
                                        // Establecer convenio por defecto
                                        if ($usuario->convenio_id) {
                                            $set('convenio_id', $usuario->convenio_id);
                                        }
                                        // Recalcular precio si ya hay tipo seleccionado
                                        $tipoId = $get('tipo_membresia_id');
                                        if ($tipoId) {
                                            static::calcularPrecioConDescuentos($set, $get, $tipoId);
                                        }
                                    }
                                } else {
                                    // Limpiar campos relacionados si no hay usuario
                                    $set('grupo_familiar_id', null);
                                    $set('convenio_id', null);
                                    $set('precio_base', null);
                                    $set('descuento_grupo_familiar', 0);
                                    $set('descuento_convenio', 0);
                                    $set('valor_pagado', null);
                                }
                            }),
                        Forms\Components\Select::make('tipo_membresia_id')
                            ->label('Tipo de Membresía')
                            ->relationship('tipoMembresia', 'nombre')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                if ($state) {
                                    $tipo = TipoMembresia::find($state);
                                    if ($tipo) {
                                        static::calcularPrecioConDescuentos($set, $get, $state);

                                        // Establecer fecha_inicio si no está definida
                                        if (!$get('fecha_inicio')) {
                                            $fechaInicio = now();
                                            $set('fecha_inicio', $fechaInicio);
                                        }

                                        // Calcular fecha_fin basándose en la fecha_inicio y duración del tipo
                                        $fechaInicio = $get('fecha_inicio');
                                        if ($fechaInicio) {
                                            $fechaInicio = Carbon::parse($fechaInicio);
                                            $fechaFin = static::calcularFechaFin($tipo, $fechaInicio);
                                            $set('fecha_fin', $fechaFin->format('Y-m-d'));
                                        }

                                        // Para tiqueteras, inicializar usos_restantes con la duración
                                        if ($tipo->tiene_vigencia) {
                                            $set('usos_restantes', $tipo->duracion_dias);
                                        }

                                        // Calcular estado después de establecer las fechas
                                        static::calcularEstado($set, $get);
                                    }
                                }
                            }),
                        Forms\Components\Select::make('grupo_familiar_id')
                            ->label('Grupo Familiar')
                            ->relationship('grupoFamiliar', 'nombre')
                            ->placeholder('Seleccionar si aplica')
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                $tipoId = $get('tipo_membresia_id');
                                if ($tipoId) {
                                    static::calcularPrecioConDescuentos($set, $get, $tipoId);
                                }
                            }),
                        Forms\Components\Select::make('convenio_id')
                            ->label('Convenio')
                            ->relationship('convenio', 'nombre')
                            ->placeholder('Seleccionar si aplica')
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                $tipoId = $get('tipo_membresia_id');
                                if ($tipoId) {
                                    static::calcularPrecioConDescuentos($set, $get, $tipoId);
                                }
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('Fechas y Estado')
                    ->schema([
                        Forms\Components\DatePicker::make('fecha_inicio')
                            ->required()
                            ->default(now())
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                $tipoId = $get('tipo_membresia_id');

                                // Recalcular fecha_fin si hay fecha_inicio y tipo de membresía
                                if ($state && $tipoId) {
                                    $tipo = TipoMembresia::find($tipoId);
                                    if ($tipo) {
                                        $fechaInicio = Carbon::parse($state);
                                        $fechaFin = static::calcularFechaFin($tipo, $fechaInicio);
                                        $set('fecha_fin', $fechaFin->format('Y-m-d'));
                                    }
                                }

                                // Recalcular el estado automáticamente
                                static::calcularEstado($set, $get);
                            }),
                        Forms\Components\DatePicker::make('fecha_fin')
                            ->required()
                            ->live()
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->id('fecha_fin_field')
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                // Recalcular el estado automáticamente
                                static::calcularEstado($set, $get);
                            })
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('recalcular_fecha_fin')
                                    ->icon('heroicon-o-calculator')
                                    ->color('secondary')
                                    ->size('sm')
                                    ->action(function (Forms\Set $set, Forms\Get $get) {
                                        $tipoId = $get('tipo_membresia_id');
                                        $fechaInicio = $get('fecha_inicio');

                                        if ($tipoId && $fechaInicio) {
                                            $tipo = TipoMembresia::find($tipoId);
                                            if ($tipo) {
                                                $fechaInicioCarbon = Carbon::parse($fechaInicio);
                                                $fechaFin = static::calcularFechaFin($tipo, $fechaInicioCarbon);

                                                // Actualizar el campo
                                                $set('fecha_fin', $fechaFin->format('Y-m-d'));

                                                // Recalcular estado
                                                static::calcularEstado($set, $get);

                                                // Forzar actualización adicional
                                                usleep(100000); // 0.1 segundos
                                                $set('fecha_fin', $fechaFin->format('Y-m-d'));

                                                // Notificación de éxito
                                                $mensaje = "Fecha fin establecida: " . $fechaFin->format('d/m/Y');
                                                if ($tipo->tieneVigenciaEspecifica()) {
                                                    $mensaje .= " (Vigencia: " . $tipo->vigencia_tiquetera_dias . " días, Usos: " . $tipo->duracion_dias . ")";
                                                } else {
                                                    $mensaje .= " (Duración: " . $tipo->duracion_dias . " días)";
                                                }

                                                Notification::make()
                                                    ->title('Fecha fin recalculada')
                                                    ->body($mensaje)
                                                    ->success()
                                                    ->send();
                                            } else {
                                                Notification::make()
                                                    ->title('Error al recalcular')
                                                    ->body('No se pudo encontrar el tipo de membresía o la duración es inválida')
                                                    ->danger()
                                                    ->send();
                                            }
                                        } else {
                                            Notification::make()
                                                ->title('Error al recalcular')
                                                ->body('Selecciona un tipo de membresía y una fecha de inicio')
                                                ->danger()
                                                ->send();
                                        }
                                    })
                                    ->visible(fn(Forms\Get $get) => $get('tipo_membresia_id') && $get('fecha_inicio'))
                                    ->tooltip('Recalcula la fecha fin basándose en la fecha de inicio y la duración del tipo de membresía')
                            ),
                        Forms\Components\TextInput::make('estado_actual')
                            ->label('Estado')
                            ->readOnly()
                            ->dehydrated(false)  // No incluir en el guardado
                            ->helperText('Se calcula automáticamente según las fechas'),

                        Forms\Components\TextInput::make('usos_restantes')
                            ->label('Usos Restantes')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Para tiqueteras: número de sesiones disponibles')
                            ->visible(fn(Forms\Get $get) => $get('tipo_membresia_id') ? TipoMembresia::find($get('tipo_membresia_id'))?->tiene_vigencia : false),

                        // Campo oculto para guardar el estado en la BD
                        Forms\Components\Hidden::make('estado'),
                    ])->columns(3),

                Forms\Components\Section::make('Pago')
                    ->schema([
                        Forms\Components\TextInput::make('precio_base')
                            ->label('Precio Base')
                            ->numeric()
                            ->prefix('$')
                            ->readOnly()
                            ->dehydrated(false)
                            ->formatStateUsing(fn($state) => $state ? number_format($state, 0, ',', '.') : '0'),
                        Forms\Components\TextInput::make('descuento_grupo_familiar')
                            ->label('Descuento Grupo Familiar (%)')
                            ->numeric()
                            ->suffix('%')
                            ->readOnly()
                            ->dehydrated(false)
                            ->formatStateUsing(fn($state) => $state ?? '0'),
                        Forms\Components\TextInput::make('descuento_convenio')
                            ->label('Descuento Convenio (%)')
                            ->numeric()
                            ->suffix('%')
                            ->readOnly()
                            ->dehydrated(false)
                            ->formatStateUsing(fn($state) => $state ?? '0'),
                        Forms\Components\TextInput::make('valor_pagado')
                            ->label('Valor Final a Pagar')
                            ->numeric()
                            ->prefix('$')
                            ->readOnly()
                            ->formatStateUsing(fn($state) => $state ? number_format($state, 0, ',', '.') : '0')
                            ->helperText('Este valor se calcula automáticamente según los descuentos aplicables')
                            ->afterStateHydrated(function (Forms\Components\TextInput $component, $state, Forms\Get $get) {
                                // Si estamos editando y no hay valor, recalcular
                                if (!$state && $get('tipo_membresia_id') && $get('user_id')) {
                                    $tipoId = $get('tipo_membresia_id');
                                    $userId = $get('user_id');
                                    $usuario = User::with(['grupoFamiliar', 'convenio'])->find($userId);

                                    // Calcular el precio manualmente para mostrar
                                    $tipo = TipoMembresia::find($tipoId);
                                    if ($tipo && $usuario) {
                                        $precioBase = $tipo->precio;
                                        $precioFinal = $precioBase;

                                        // Aplicar descuento grupo familiar
                                        if ($get('grupo_familiar_id')) {
                                            $grupoFamiliar = GrupoFamiliar::find($get('grupo_familiar_id'));
                                            if ($grupoFamiliar && $grupoFamiliar->descuento > 0) {
                                                $precioFinal -= ($precioBase * $grupoFamiliar->descuento / 100);
                                            }
                                        }

                                        // Aplicar descuento convenio
                                        if ($usuario->convenio && $usuario->convenio->descuento > 0) {
                                            $precioFinal -= ($precioFinal * $usuario->convenio->descuento / 100);
                                        }

                                        $component->state($precioFinal);
                                    }
                                }
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('Información de Congelación')
                    ->schema([
                        Forms\Components\TextInput::make('dias_congelados')
                            ->label('Días Congelados Total')
                            ->numeric()
                            ->default(0)
                            ->readOnly(),
                        Forms\Components\DatePicker::make('fecha_congelacion')
                            ->label('Fecha de Congelación')
                            ->readOnly(),
                        Forms\Components\DatePicker::make('fecha_descongelacion')
                            ->label('Fecha de Descongelación')
                            ->readOnly(),
                        Forms\Components\Textarea::make('motivo_congelacion')

                            ->rows(3)
                            ->readOnly(),
                    ])->columns(2)
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['usuario', 'tipoMembresia', 'grupoFamiliar', 'convenio']))
            ->columns([
                Tables\Columns\TextColumn::make('usuario.nombre')
                    ->label('Usuario')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('usuario', function (Builder $query) use ($search) {
                            $query->where(function (Builder $query) use ($search) {
                                // Búsqueda exacta
                                $query->whereRaw('LOWER(nombre) LIKE ?', ['%' . strtolower($search) . '%'])
                                    ->orWhereRaw('LOWER(documento) LIKE ?', ['%' . strtolower($search) . '%'])
                                    ->orWhereRaw('LOWER(telefono) LIKE ?', ['%' . strtolower($search) . '%']);

                                // Búsqueda por palabras individuales del nombre
                                $palabras = explode(' ', strtolower($search));
                                foreach ($palabras as $palabra) {
                                    if (strlen(trim($palabra)) > 0) {
                                        $query->orWhereRaw('LOWER(nombre) LIKE ?', ['%' . trim($palabra) . '%']);
                                    }
                                }
                            });
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('usuario.documento')
                    ->label('Documento')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tipoMembresia.nombre')
                    ->label('Tipo')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_inicio')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_fin')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('dias_restantes')
                    ->label(function ($record): string {
                        if ($record && $record->esTiquetera()) {
                            return 'Usos Restantes';
                        }
                        return 'Días Restantes';
                    })
                    ->formatStateUsing(function ($record): string {
                        // Para tiqueteras, mostrar usos restantes
                        if ($record->esTiquetera()) {
                            $usosRestantes = $record->usos_restantes ?? 0;
                            $usosTotales = $record->tipoMembresia->duracion_dias ?? 0;

                            if ($usosRestantes <= 0) {
                                return 'Sin usos';
                            } else {
                                return "{$usosRestantes} usos";
                            }
                        }

                        // Para membresías normales, mostrar días restantes
                        $dias = $record->dias_restantes;
                        if ($dias < 0) {
                            return 'Vencida (' . abs($dias) . ' días)';
                        } elseif ($dias == 0) {
                            return 'Vence hoy';
                        } else {
                            return $dias . ' días';
                        }
                    })
                    ->color(function ($record): string {
                        // Para tiqueteras, colorear según usos restantes
                        if ($record->esTiquetera()) {
                            $usosRestantes = $record->usos_restantes ?? 0;
                            if ($usosRestantes <= 0) return 'danger';
                            if ($usosRestantes <= 2) return 'warning';
                            return 'success';
                        }

                        // Para membresías normales, colorear según días restantes
                        $dias = $record->dias_restantes;
                        if ($dias < 0) return 'danger';
                        if ($dias <= 7) return 'warning';
                        return 'success';
                    })
                    ->sortable(query: function ($query, string $direction): Builder {
                        return $query->orderByRaw("DATEDIFF(fecha_fin, CURDATE()) $direction");
                    }),
                Tables\Columns\TextColumn::make('estado_actual')
                    ->label('Estado')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'activa' => 'success',
                        'vencida' => 'danger',
                        'congelada' => 'warning',
                        'suspendida' => 'secondary',
                        default => 'secondary'
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'activa' => 'Activa',
                        'vencida' => 'Vencida',
                        'congelada' => 'Congelada',
                        'suspendida' => 'Suspendida',
                        default => 'Desconocido'
                    })
                    ->getStateUsing(function ($record) {
                        // Forzar recálculo del estado en lugar de usar el accessor cacheado
                        if ($record->fecha_congelacion !== null) {
                            return 'congelada';
                        }

                        $hoy = now()->startOfDay();
                        if ($record->fecha_fin->lt($hoy)) {
                            return 'vencida';
                        }

                        return 'activa';
                    }),
                Tables\Columns\TextColumn::make('usos_restantes')
                    ->label('Usos Restantes')
                    ->formatStateUsing(function ($record): string {
                        if (!$record->esTiquetera()) {
                            return 'N/A';
                        }

                        $usosRestantes = $record->usos_restantes ?? 0;
                        $usosTotales = $record->tipoMembresia->duracion_dias ?? 0;

                        return "{$usosRestantes}/{$usosTotales}";
                    })
                    ->color(function ($record): string {
                        if (!$record->esTiquetera()) {
                            return 'secondary';
                        }

                        $usosRestantes = $record->usos_restantes ?? 0;
                        if ($usosRestantes <= 0) return 'danger';
                        if ($usosRestantes <= 2) return 'warning';
                        return 'success';
                    })
                    ->visible(fn($record) => $record && $record->esTiquetera()),
                Tables\Columns\TextColumn::make('valor_pagado')
                    ->label('Valor Pagado')
                    ->formatStateUsing(fn($state) => $state ? '$' . number_format($state, 0, ',', '.') : '$0')
                    ->sortable(),
                Tables\Columns\TextColumn::make('grupoFamiliar.nombre')
                    ->label('Grupo Familiar')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('convenio.nombre')
                    ->label('Convenio')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('dias_congelados')
                    ->label('Días Congelados')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estado_actual')
                    ->label('Estado Actual')
                    ->options([
                        'activa' => 'Activa',
                        'vencida' => 'Vencida',
                        'congelada' => 'Congelada',
                        'suspendida' => 'Suspendida',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!$data['value']) {
                            return $query;
                        }

                        $estado = $data['value'];
                        $hoy = now()->startOfDay();

                        return match ($estado) {
                            'congelada' => $query->whereNotNull('fecha_congelacion'),
                            'vencida' => $query->whereNull('fecha_congelacion')->where('fecha_fin', '<', $hoy),
                            'activa' => $query->whereNull('fecha_congelacion')->where('fecha_fin', '>=', $hoy),
                            default => $query
                        };
                    }),
                Tables\Filters\SelectFilter::make('tipo_membresia_id')
                    ->label('Tipo de Membresía')
                    ->relationship('tipoMembresia', 'nombre'),
                Tables\Filters\Filter::make('proximas_a_vencer')
                    ->label('Próximas a Vencer')
                    ->query(fn(Builder $query): Builder => $query->proximasAVencer()),
            ])
            ->actions([
                Tables\Actions\Action::make('congelar')
                    ->label('Congelar')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(
                        fn(Membresia $record): bool =>
                        $record->fecha_congelacion === null &&
                            optional($record->tipoMembresia)->permite_congelacion === true
                    )
                    ->action(function (Membresia $record): void {
                        // Esta función se ejecutará cuando se confirme el modal
                        if ($record->fecha_congelacion === null && $record->estado_actual === 'activa') {
                            $record->update([
                                'fecha_congelacion' => now(),
                                'motivo_congelacion' => 'Congelación manual desde panel administrativo',
                            ]);

                            Notification::make()
                                ->title('Membresía Congelada')
                                ->body("La membresía de {$record->usuario->nombre} ha sido congelada exitosamente.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Error')
                                ->body('No se puede congelar esta membresía.')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('descongelar')
                    ->label('Descongelar')
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->visible(fn(Membresia $record): bool => $record->fecha_congelacion !== null)
                    ->action(function (Membresia $record): void {
                        $diasCongelada = $record->dias_congelados_actuales;
                        $record->descongelar();

                        Notification::make()
                            ->title('Membresía Descongelada')
                            ->body("La membresía de {$record->usuario->nombre} ha sido descongelada. Se extendió {$diasCongelada} días.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->deselectRecordsAfterCompletion()
                        ->before(function ($action, $records) {
                            $activasCount = $records->where('estado_actual', 'activa')->count();
                            if ($activasCount > 0) {
                                Notification::make()
                                    ->title('No se pueden eliminar membresías activas')
                                    ->body("Hay {$activasCount} membresía(s) activa(s) seleccionada(s). Solo se pueden eliminar membresías vencidas o inactivas.")
                                    ->danger()
                                    ->send();

                                $action->halt();
                            }
                        })
                        ->after(function () {
                            Notification::make()
                                ->title('Membresías eliminadas')
                                ->body('Las membresías seleccionadas han sido eliminadas correctamente.')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Crear Primera Membresía'),
            ])
            ->emptyStateHeading('No hay membresías registradas')
            ->emptyStateDescription('Crea la primera membresía para comenzar a gestionar a los miembros del club.')
            ->emptyStateIcon('heroicon-o-identification')
            ->defaultSort('fecha_fin', 'desc')
            ->striped(); // Añadir estilo zebra para mejor visualización
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembresias::route('/'),
            'create' => Pages\CreateMembresia::route('/create'),
            'edit' => Pages\EditMembresia::route('/{record}/edit'),
        ];
    }

    /**
     * Calcula el precio con descuentos aplicados
     */
    private static function calcularPrecioConDescuentos(Forms\Set $set, Forms\Get $get, $tipoMembresiaId): void
    {
        $tipo = TipoMembresia::find($tipoMembresiaId);
        if (!$tipo) {
            return;
        }

        $precioBase = $tipo->precio;
        $descuentoGrupoFamiliar = 0;
        $descuentoConvenio = 0;
        $precioFinal = $precioBase;

        // Aplicar descuento de grupo familiar
        $grupoFamiliarId = $get('grupo_familiar_id');
        if ($grupoFamiliarId) {
            $grupoFamiliar = GrupoFamiliar::find($grupoFamiliarId);
            if ($grupoFamiliar && $grupoFamiliar->descuento > 0) {
                $descuentoGrupoFamiliar = $grupoFamiliar->descuento;
                $descuentoMonto = ($precioBase * $descuentoGrupoFamiliar / 100);
                $precioFinal -= $descuentoMonto;
            }
        }

        // Aplicar descuento de convenio
        $convenioId = $get('convenio_id');
        if ($convenioId) {
            // Buscar el convenio directamente por ID
            $convenio = Convenio::find($convenioId);
            if ($convenio && $convenio->descuento > 0) {
                $descuentoConvenio = $convenio->descuento;
                $descuentoMonto = ($precioFinal * $descuentoConvenio / 100);
                $precioFinal -= $descuentoMonto;
            }
        }

        $valorFinal = $precioFinal; // Mantener valor exacto sin redondear

        // Actualizar los campos
        $set('precio_base', $precioBase);
        $set('descuento_grupo_familiar', $descuentoGrupoFamiliar);
        $set('descuento_convenio', $descuentoConvenio);
        $set('valor_pagado', $valorFinal);
    }

    /**
     * Calcula el estado automáticamente basado en las fechas
     */
    private static function calcularEstado(Forms\Set $set, Forms\Get $get): void
    {
        $fechaInicio = $get('fecha_inicio');
        $fechaFin = $get('fecha_fin');
        $fechaCongelacion = $get('fecha_congelacion');
        $tipoId = $get('tipo_membresia_id');
        $usosRestantes = $get('usos_restantes');

        if (!$fechaInicio || !$fechaFin) {
            $set('estado', 'activa');
            $set('estado_actual', 'activa');
            return;
        }

        $hoy = now()->startOfDay();
        $fechaInicio = Carbon::parse($fechaInicio)->startOfDay();
        $fechaFin = Carbon::parse($fechaFin)->startOfDay();

        $estadoCalculado = 'activa'; // Por defecto

        // Si tiene fecha de congelación, está congelada
        if ($fechaCongelacion) {
            $estadoCalculado = 'congelada';
        }
        // Para tiqueteras, verificar si se agotaron los usos
        elseif ($tipoId) {
            $tipo = TipoMembresia::find($tipoId);
            if ($tipo && $tipo->tiene_vigencia && $usosRestantes !== null && $usosRestantes <= 0) {
                $estadoCalculado = 'vencida';
            }
            // Si la fecha de vigencia ya pasó, está vencida
            elseif ($tipo && $tipo->tiene_vigencia && $fechaFin->lt($hoy)) {
                $estadoCalculado = 'vencida';
            }
            // Si la fecha de inicio es posterior a hoy, aún no está activa
            elseif ($fechaInicio->gt($hoy)) {
                $estadoCalculado = 'activa';
            }
            // Si está en el rango de fechas, está activa
            else {
                $estadoCalculado = 'activa';
            }
        }
        // Para membresías normales
        else {
            // Si la fecha de fin ya pasó (es anterior a hoy), está vencida
            if ($fechaFin->lt($hoy)) {
                $estadoCalculado = 'vencida';
            }
            // Si la fecha de inicio es posterior a hoy, aún no está activa
            elseif ($fechaInicio->gt($hoy)) {
                $estadoCalculado = 'activa';
            }
            // Si está en el rango de fechas (incluyendo el último día), está activa
            else {
                $estadoCalculado = 'activa';
            }
        }

        // Actualizar ambos campos
        $set('estado', $estadoCalculado);
        $set('estado_actual', $estadoCalculado);
    }

    /**
     * Calcula la fecha fin basándose en el tipo de membresía y fecha de inicio
     */
    private static function calcularFechaFin(TipoMembresia $tipo, Carbon $fechaInicio): Carbon
    {
        // Para tiqueteras con vigencia específica, usar la vigencia como fecha máxima
        if ($tipo->tiene_vigencia && $tipo->vigencia_tiquetera_dias > 0) {
            return $fechaInicio->copy()->addDays($tipo->vigencia_tiquetera_dias);
        }

        // Para membresías normales, usar la duración
        if ($tipo->duracion_dias > 0) {
            return $fechaInicio->copy()->addDays($tipo->duracion_dias);
        }

        // Si no hay duración definida, devolver la fecha de inicio
        return $fechaInicio->copy();
    }
}
