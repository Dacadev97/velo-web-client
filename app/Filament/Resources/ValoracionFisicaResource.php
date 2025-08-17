<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ValoracionFisicaResource\Pages;
use App\Models\ValoracionFisica;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ValoracionFisicaResource extends Resource
{
    // Métodos auxiliares para cálculos automáticos en el formulario
    public static function calcularIMC($peso, $talla, \Filament\Forms\Set $set)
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

    public static function calcularICC($cintura, $cadera, \Filament\Forms\Set $set)
    {
        if (is_numeric($cintura) && is_numeric($cadera) && $cintura > 0 && $cadera > 0) {
            $icc = round($cintura / $cadera, 2);
            $set('icc', $icc);
        } else {
            $set('icc', null);
        }
    }

    public static function calcularPorcentajes(\Filament\Forms\Get $get, \Filament\Forms\Set $set)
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

    public static function getIMCCategory($imc)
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

    /**
     * Función auxiliar para obtener el ID del usuario desde el contexto
     */
    private static function getUserIdFromContext($get, $context)
    {
        $userId = $get('user_id');
        if (!$userId && isset($context['ownerRecord']) && method_exists($context['ownerRecord'], 'getKey')) {
            $userId = $context['ownerRecord']->getKey();
        }
        return $userId;
    }

    /**
     * Función auxiliar para obtener datos del usuario
     */
    private static function getUserData($get, $context, $field)
    {
        $userId = self::getUserIdFromContext($get, $context);
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                switch ($field) {
                    case 'nombre':
                        return $user->nombre;
                    case 'documento':
                        return $user->documento;
                    case 'telefono':
                        return $user->telefono;
                    case 'direccion':
                        return $user->direccion;
                    case 'tipo_sangre':
                        return $user->tipo_sangre;
                    case 'contacto_emergencia':
                        return $user->contacto_emergencia;
                    case 'telefono_emergencia':
                        return $user->telefono_emergencia;
                    case 'edad':
                        if ($user->fecha_nacimiento) {
                            return \Carbon\Carbon::parse($user->fecha_nacimiento)->age;
                        }
                        return null;
                    default:
                        return null;
                }
            }
        }
        return null;
    }

    /**
     * Función para cargar datos del usuario en el formulario
     */
    private static function loadUserData($userId, Forms\Set $set)
    {
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                $set('nombre', $user->nombre);
                $set('cc', $user->documento);
                $set('telefono', $user->telefono);
                $set('direccion', $user->direccion);
                $set('tipo_sangre', $user->tipo_sangre);
                $set('contacto_emergencia', $user->contacto_emergencia);
                $set('telefono_emergencia', $user->telefono_emergencia);

                // Calcular edad automáticamente
                if ($user->fecha_nacimiento) {
                    $edad = \Carbon\Carbon::parse($user->fecha_nacimiento)->age;
                    $set('edad', $edad);
                }
            }
        }
    }
    protected static ?string $model = ValoracionFisica::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationLabel = 'Valoraciones Físicas';

    protected static ?string $modelLabel = 'Valoración Física';

    protected static ?string $navigationGroup = 'Usuarios y Membresías';

    protected static ?int $navigationSort = 5;

    // Ocultar el módulo del menú de navegación
    protected static bool $shouldRegisterNavigation = false;

    /**
     * Devuelve el esquema del formulario de valoración física para reutilizar en otros recursos/modales
     */
    public static function getValoracionFisicaFormSchema(): array
    {
        return [
            // DATOS PERSONALES
            Forms\Components\Section::make('VALORACIÓN VELOCCE')
                ->schema([
                    // Campo oculto para user_id
                    Forms\Components\Hidden::make('user_id')
                        ->default(function ($get, $context) {
                            // Si viene del RelationManager, obtener el ID del usuario padre
                            if (isset($context['ownerRecord']) && method_exists($context['ownerRecord'], 'getKey')) {
                                return $context['ownerRecord']->getKey();
                            }
                            return $get('user_id');
                        })
                        ->afterStateHydrated(function ($state, Forms\Set $set, Forms\Get $get, $context) {
                            $userId = $state;

                            // Si no hay user_id pero hay ownerRecord, usarlo
                            if (!$userId && isset($context['ownerRecord']) && method_exists($context['ownerRecord'], 'getKey')) {
                                $userId = $context['ownerRecord']->getKey();
                                $set('user_id', $userId);
                            }

                            // Cargar datos del usuario automáticamente
                            self::loadUserData($userId, $set);
                        })
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            // Cargar datos del usuario cuando cambie el user_id
                            self::loadUserData($state, $set);
                        })
                        ->live(),

                    // Fecha automática
                    Forms\Components\DatePicker::make('fecha')
                        ->label('Fecha')
                        ->required()
                        ->default(now())
                        ->native(false),

                    // Nombre del usuario (solo lectura)
                    Forms\Components\TextInput::make('nombre')
                        ->label('Nombre')
                        ->disabled(),

                    // CC del usuario (solo lectura)
                    Forms\Components\TextInput::make('cc')
                        ->label('CC')
                        ->disabled(),

                    // Edad calculada automáticamente (solo lectura)
                    Forms\Components\TextInput::make('edad')
                        ->label('Edad')
                        ->numeric()
                        ->disabled(),

                    // Tipo de sangre (solo lectura)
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
                        ->disabled(),

                    // Teléfono (solo lectura)
                    Forms\Components\TextInput::make('telefono')
                        ->label('Teléfono')
                        ->disabled(),

                    // Dirección (solo lectura)
                    Forms\Components\Textarea::make('direccion')
                        ->label('Dirección')
                        ->rows(2)
                        ->disabled(),
                ])->columns(3),

            // CONTACTO DE EMERGENCIA
            Forms\Components\Section::make('En caso de emergencia')
                ->schema([
                    Forms\Components\TextInput::make('contacto_emergencia')
                        ->label('Nombre'),
                    Forms\Components\TextInput::make('parentesco')
                        ->label('Parentesco'),
                    Forms\Components\TextInput::make('telefono_emergencia')
                        ->label('Teléfono'),
                ])->columns(3),

            // ANTECEDENTES PERSONALES
            Forms\Components\Section::make('Antecedentes Personales')
                ->schema([
                    Forms\Components\Grid::make(4)->schema([
                        Forms\Components\Select::make('asma')->label('ASMA')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('osteoporosis')->label('OSTEOPOROSIS')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('artritis')->label('ARTRITIS')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('artrosis')->label('ARTROSIS')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('hipertension')->label('HIPERTENSIÓN')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('ansiedad')->label('ANSIEDAD')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('stress')->label('STRESS')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('diabetes')->label('DIABETES')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('colesterol')->label('COLESTEROL')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('disautonomia')->label('DISAUTONOMÍA')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('hernias')->label('HERNIAS')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\Select::make('fumador')->label('FUMADOR')->options(['SI' => 'SI', 'NO' => 'NO'])->required(),
                        Forms\Components\TextInput::make('otro_antecedente')->label('OTRO'),
                    ]),
                ]),

            // PERÍMETROS
            Forms\Components\Section::make('Perímetros')
                ->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('abdomen')->label('Abdomen (cm)')->numeric()->step(0.1)->suffix('cm')->reactive()->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            if ($state && $state > 0) {
                                self::calcularPorcentajes($get, $set);
                            }
                        }),
                        Forms\Components\TextInput::make('cintura')->label('Cintura (cm)')->numeric()->step(0.1)->suffix('cm')->reactive()->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            if ($state && $state > 0) {
                                self::calcularPorcentajes($get, $set);
                                self::calcularICC($get('cintura'), $get('cadera'), $set);
                            }
                        }),
                        Forms\Components\TextInput::make('cadera')->label('Cadera (cm)')->numeric()->step(0.1)->suffix('cm')->reactive()->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            if ($state && $state > 0) {
                                self::calcularPorcentajes($get, $set);
                                self::calcularICC($get('cintura'), $state, $set);
                            }
                        }),
                    ]),
                ]),

            // PORCENTAJES
            Forms\Components\Section::make('Porcentajes')
                ->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('porcentaje_grasa')->label('% Grasa')->numeric()->step(0.1)->readOnly()->helperText('Se calcula automáticamente'),
                        Forms\Components\TextInput::make('porcentaje_musculo')->label('% Músculo')->numeric()->step(0.1)->readOnly()->helperText('Se calcula automáticamente'),
                        Forms\Components\TextInput::make('icc')->label('ICC')->numeric()->step(0.01)->readOnly()->helperText('Se calcula automáticamente'),
                    ]),
                ]),

            // IMC
            Forms\Components\Section::make('Índice de Masa Corporal (IMC)')
                ->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('peso')->label('Peso (kg)')->numeric()->step(0.1)->minValue(1)->maxValue(300)->suffix('kg')->dehydrated()->reactive()->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            if ($state && $state > 0) {
                                self::calcularIMC($state, $get('talla'), $set);
                                self::calcularPorcentajes($get, $set);
                            }
                        }),
                        Forms\Components\TextInput::make('talla')->label('Talla (cm)')->numeric()->step(0.1)->minValue(50)->maxValue(250)->suffix('cm')->dehydrated()->reactive()->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            if ($state && $state > 0) {
                                self::calcularIMC($get('peso'), $state, $set);
                                self::calcularPorcentajes($get, $set);
                            }
                        }),
                        Forms\Components\TextInput::make('imc')->label('IMC')->numeric()->step(0.01)->readOnly()->helperText(fn($state) => $state ? self::getIMCCategory($state) : 'Se calcula automáticamente'),
                    ]),
                ]),

            // OBSERVACIONES
            Forms\Components\Section::make('Observaciones')
                ->schema([
                    Forms\Components\Textarea::make('observaciones')->label('Observaciones')->rows(2),
                ]),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema(static::getValoracionFisicaFormSchema());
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
            'index' => Pages\ListValoracionFisicas::route('/'),
            'edit' => Pages\EditValoracionFisica::route('/{record}/edit'),
        ];
    }
}
