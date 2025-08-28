<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use App\Models\GrupoFamiliar;
use App\Models\Convenio;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $navigationGroup = 'Usuarios y Membresías';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Personal')
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('documento')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('fecha_nacimiento')
                            ->required(),
                        Forms\Components\TextInput::make('telefono')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('direccion')
                            ->required()
                            ->maxLength(500),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Información Médica')
                    ->schema([
                        Forms\Components\Select::make('tipo_sangre')
                            ->label('Tipo de Sangre')
                            ->options([
                                'A+' => 'A+',
                                'A-' => 'A-',
                                'B+' => 'B+',
                                'B-' => 'B-',
                                'AB+' => 'AB+',
                                'AB-' => 'AB-',
                                'O+' => 'O+',
                                'O-' => 'O-',
                            ])
                            ->placeholder('Seleccione tipo de sangre'),
                        Forms\Components\TextInput::make('contacto_emergencia')
                            ->label('Contacto de Emergencia')
                            ->maxLength(255)
                            ->placeholder('Nombre completo'),
                        Forms\Components\TextInput::make('telefono_emergencia')
                            ->label('Teléfono de Emergencia')
                            ->tel()
                            ->maxLength(255)
                            ->placeholder('Número de contacto'),
                    ])->columns(3),

                Forms\Components\Section::make('Configuración del Sistema')
                    ->schema([
                        Forms\Components\Toggle::make('is_admin')
                            ->label('Es Administrador')
                            ->reactive()
                            ->afterStateUpdated(fn(callable $set) => $set('password', null)),
                        Forms\Components\TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->dehydrateStateUsing(fn($state) => filled($state) ? bcrypt($state) : null)
                            ->dehydrated(fn($state) => filled($state))
                            ->required(
                                fn(callable $get, string $context): bool =>
                                $get('is_admin') === true && $context === 'create'
                            )
                            ->visible(fn(callable $get): bool => $get('is_admin') === true)
                            ->helperText('Solo necesaria para usuarios administradores')
                            ->nullable(),
                    ])->columns(2),

                Forms\Components\Section::make('Relaciones')
                    ->schema([
                        Forms\Components\Select::make('grupo_familiar_id')
                            ->label('Grupo Familiar')
                            ->relationship('grupoFamiliar', 'nombre')
                            ->createOptionForm([
                                Forms\Components\TextInput::make('nombre')
                                    ->label('Nombre del Grupo')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('descuento')
                                    ->label('Descuento (%)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->suffix('%')
                                    ->default(0),
                                Forms\Components\Textarea::make('descripcion')
                                    ->label('Descripción')
                                    ->rows(2),
                            ])
                            ->createOptionAction(function (Forms\Components\Actions\Action $action) {
                                return $action
                                    ->modalHeading('Crear Nuevo Grupo Familiar')
                                    ->modalSubmitActionLabel('Crear Grupo')
                                    ->modalWidth('lg');
                            }),
                        Forms\Components\Select::make('convenio_id')
                            ->label('Convenio')
                            ->relationship('convenio', 'nombre')
                            ->options(Convenio::activos()->pluck('nombre', 'id')),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['grupoFamiliar', 'convenio']))
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search) {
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
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('documento')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('telefono')
                    ->searchable(),
                Tables\Columns\TextColumn::make('fecha_nacimiento')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('grupoFamiliar.nombre')
                    ->label('Grupo Familiar')
                    ->sortable(),
                Tables\Columns\TextColumn::make('convenio.nombre')
                    ->label('Convenio')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_admin')
                    ->label('Admin')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('grupo_familiar_id')
                    ->label('Grupo Familiar')
                    ->relationship('grupoFamiliar', 'nombre'),
                Tables\Filters\SelectFilter::make('convenio_id')
                    ->label('Convenio')
                    ->relationship('convenio', 'nombre'),
                Tables\Filters\TernaryFilter::make('is_admin')
                    ->label('Es Administrador'),
            ])
            ->filtersFormColumns(1)
            ->persistFiltersInSession()



            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('valoracion_fisica')
                    ->label('Valoración Física')
                    ->icon('heroicon-o-heart')
                    ->color('primary')
                    ->form(self::getValoracionFisicaForm())
                    ->fillForm(function ($record) {
                        $valoracion = $record->valoracionesFisicas()->latest()->first();
                        $edad = $record->fecha_nacimiento ? \Carbon\Carbon::parse($record->fecha_nacimiento)->age : null;

                        if ($valoracion) {
                            return [
                                'fecha' => $valoracion->fecha,
                                'peso' => $valoracion->peso,
                                'talla' => $valoracion->talla,
                                'imc' => $valoracion->imc,
                                'abdomen' => $valoracion->abdomen,
                                'cintura' => $valoracion->cintura,
                                'cadera' => $valoracion->cadera,
                                'piernas' => $valoracion->piernas,
                                'porcentaje_grasa' => $valoracion->porcentaje_grasa,
                                'porcentaje_musculo' => $valoracion->porcentaje_musculo,
                                'icc' => $valoracion->icc,
                                'asma' => $valoracion->asma,
                                'osteoporosis' => $valoracion->osteoporosis,
                                'artritis' => $valoracion->artritis,
                                'artrosis' => $valoracion->artrosis,
                                'hipertension' => $valoracion->hipertension,
                                'ansiedad' => $valoracion->ansiedad,
                                'stress' => $valoracion->stress,
                                'diabetes' => $valoracion->diabetes,
                                'colesterol' => $valoracion->colesterol,
                                'disautonomia' => $valoracion->disautonomia,
                                'fumador' => $valoracion->fumador,
                                'hernias' => $valoracion->hernias,
                                'observaciones' => $valoracion->observaciones,
                                'edad' => $edad, // Agregar edad para los cálculos
                            ];
                        } else {
                            // Datos predeterminados para nueva valoración
                            return [
                                'fecha' => now(),
                                'edad' => $edad, // Agregar edad para los cálculos
                            ];
                        }
                    })
                    ->action(function ($record, $data) {
                        $valoracion = $record->valoracionesFisicas()->latest()->first();

                        // Agregar datos calculados automáticamente
                        $data['user_id'] = $record->id;
                        $data['cc'] = $record->documento;
                        $data['edad'] = $record->fecha_nacimiento ? \Carbon\Carbon::parse($record->fecha_nacimiento)->age : null;
                        $data['telefono'] = $record->telefono;
                        $data['direccion'] = $record->direccion;
                        $data['tipo_sangre'] = $record->tipo_sangre;
                        $data['contacto_emergencia'] = $record->contacto_emergencia;
                        $data['telefono_emergencia'] = $record->telefono_emergencia;

                        if ($valoracion) {
                            $valoracion->update($data);
                            \Filament\Notifications\Notification::make()
                                ->title('Valoración física actualizada exitosamente')
                                ->success()
                                ->send();
                        } else {
                            \App\Models\ValoracionFisica::create($data);
                            \Filament\Notifications\Notification::make()
                                ->title('Valoración física creada exitosamente')
                                ->success()
                                ->send();
                        }
                    })
                    ->modalHeading(fn($record) => 'Valoración Física - ' . $record->nombre)
                    ->modalSubmitActionLabel(function ($record) {
                        $valoracion = $record->valoracionesFisicas()->latest()->first();
                        return $valoracion ? 'Actualizar Valoración' : 'Crear Valoración';
                    })
                    ->modalWidth('7xl'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])


            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        // Relación de valoraciones físicas habilitada para mostrar lista y botón de crear
        return [
            RelationManagers\ValoracionesFisicasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function getValoracionFisicaForm(): array
    {
        // Reutiliza el formulario centralizado de ValoracionFisicaResource
        return \App\Filament\Resources\ValoracionFisicaResource::getValoracionFisicaFormSchema();
    }

    // Métodos auxiliares para cálculos (copiados del ValoracionFisicaResource)
    private static function calcularIMC($peso, $talla, Forms\Set $set)
    {
        if (is_numeric($peso) && is_numeric($talla) && $peso > 0 && $talla > 0) {
            $tallaMetros = $talla / 100;

            if ($tallaMetros > 0 && $tallaMetros >= 0.5 && $tallaMetros <= 2.5) {
                $imc = round($peso / ($tallaMetros * $tallaMetros), 2);
                $set('imc', $imc);
            } else {
                $set('imc', null);
            }
        } else {
            $set('imc', null);
        }
    }

    private static function calcularICC($cintura, $cadera, Forms\Set $set)
    {
        if (is_numeric($cintura) && is_numeric($cadera) && $cintura > 0 && $cadera > 0) {
            $icc = round($cintura / $cadera, 2);
            $set('icc', $icc);
        } else {
            $set('icc', null);
        }
    }

    private static function calcularPorcentajes(Forms\Get $get, Forms\Set $set)
    {
        $peso = $get('peso');
        $talla = $get('talla');
        $abdomen = $get('abdomen');
        $cintura = $get('cintura');
        $cadera = $get('cadera');

        if (
            is_numeric($peso) && is_numeric($talla) && is_numeric($abdomen) &&
            is_numeric($cintura) && is_numeric($cadera) &&
            $peso > 0 && $talla > 0 && $abdomen > 0 && $cintura > 0 && $cadera > 0
        ) {

            $edad = $get('edad') ?? 25;
            $imc = $get('imc') ?? 0;

            if ($imc && $imc > 0) {
                $porcentajeGrasa = round((1.20 * $imc) + (0.23 * $edad) - 16.2, 2);
                $porcentajeGrasa = max(5, min(50, $porcentajeGrasa));

                $porcentajeMusculo = round(100 - $porcentajeGrasa - 15, 2);
                $porcentajeMusculo = max(30, min(80, $porcentajeMusculo));

                $set('porcentaje_grasa', $porcentajeGrasa);
                $set('porcentaje_musculo', $porcentajeMusculo);
            } else {
                $set('porcentaje_grasa', null);
                $set('porcentaje_musculo', null);
            }
        } else {
            $set('porcentaje_grasa', null);
            $set('porcentaje_musculo', null);
        }
    }

    private static function getIMCCategory($imc)
    {
        if ($imc < 16.0) return '🔴 Delgadez extrema';
        if ($imc < 17.0) return '🟠 Delgadez moderada';
        if ($imc < 18.5) return '🟡 Delgadez leve';
        if ($imc < 25.0) return '🟢 Peso normal';
        if ($imc < 30.0) return '🟡 Sobrepeso';
        if ($imc < 35.0) return '🟠 Obesidad grado I';
        if ($imc < 40.0) return '🔴 Obesidad grado II';
        return '🔴 Obesidad grado III';
    }

    private static function getICCCategory($icc)
    {
        if ($icc < 0.8) return '🟢 Riesgo bajo';
        if ($icc < 0.85) return '🟡 Riesgo moderado';
        if ($icc < 1.0) return '🟠 Riesgo alto';
        return '🔴 Riesgo muy alto';
    }
}
