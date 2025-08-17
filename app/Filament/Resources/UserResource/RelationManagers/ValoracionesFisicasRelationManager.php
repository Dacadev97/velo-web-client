<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ValoracionesFisicasRelationManager extends RelationManager
{

    protected static string $relationship = 'valoracionesFisicas';

    protected static ?string $title = 'Valoraciones Físicas';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Fecha
                Forms\Components\DatePicker::make('fecha')
                    ->label('Fecha')
                    ->required()
                    ->default(now())
                    ->native(false),

                // ANTECEDENTES PERSONALES - Con checkboxes
                Forms\Components\Section::make('Antecedentes Personales')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Checkbox::make('asma')->label('ASMA'),
                            Forms\Components\Checkbox::make('osteoporosis')->label('OSTEOPOROSIS'),
                            Forms\Components\Checkbox::make('artritis')->label('ARTRITIS'),
                            Forms\Components\Checkbox::make('artrosis')->label('ARTROSIS'),
                            Forms\Components\Checkbox::make('hipertension')->label('HIPERTENSIÓN'),
                            Forms\Components\Checkbox::make('ansiedad')->label('ANSIEDAD'),
                            Forms\Components\Checkbox::make('stress')->label('STRESS'),
                            Forms\Components\Checkbox::make('diabetes')->label('DIABETES'),
                            Forms\Components\Checkbox::make('colesterol')->label('COLESTEROL'),
                            Forms\Components\Checkbox::make('disautonomia')->label('DISAUTONOMÍA'),
                            Forms\Components\Checkbox::make('hernias')->label('HERNIAS'),
                            Forms\Components\Checkbox::make('fumador')->label('FUMADOR'),
                        ]),
                        Forms\Components\TextInput::make('otro_antecedente')->label('OTRO ANTECEDENTE')->placeholder('Especifique si tiene algún otro antecedente'),
                    ]),

                // MEDIDAS BÁSICAS
                Forms\Components\Section::make('Medidas Básicas')
                    ->schema([
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('peso')
                                ->label('Peso (kg)')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('kg')
                                ->reactive()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    if ($state && $state > 0) {
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($state, $get('talla'), $set);
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                    }
                                }),
                            Forms\Components\TextInput::make('talla')
                                ->label('Talla (cm)')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('cm')
                                ->reactive()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    if ($state && $state > 0) {
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($get('peso'), $state, $set);
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                    }
                                }),
                        ]),
                        Forms\Components\TextInput::make('imc')
                            ->label('IMC (Índice de Masa Corporal)')
                            ->numeric()
                            ->step(0.01)
                            ->readOnly()
                            ->helperText(fn($state) => $state ? \App\Filament\Resources\ValoracionFisicaResource::getIMCCategory($state) : 'Se calcula automáticamente'),
                    ]),

                // PERÍMETROS
                Forms\Components\Section::make('Perímetros')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\TextInput::make('abdomen')
                                ->label('Abdomen (cm)')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('cm')
                                ->reactive()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    if ($state && $state > 0) {
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                    }
                                }),
                            Forms\Components\TextInput::make('cintura')
                                ->label('Cintura (cm)')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('cm')
                                ->reactive()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    if ($state && $state > 0) {
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $get('cadera'), $set);
                                    }
                                }),
                            Forms\Components\TextInput::make('cadera')
                                ->label('Cadera (cm)')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('cm')
                                ->reactive()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    if ($state && $state > 0) {
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                        \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $state, $set);
                                    }
                                }),
                        ]),
                    ]),

                // PORCENTAJES Y ÍNDICES
                Forms\Components\Section::make('Porcentajes e Índices')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\TextInput::make('porcentaje_grasa')
                                ->label('% Grasa Corporal')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('%')
                                ->readOnly()
                                ->helperText('Se calcula automáticamente'),
                            Forms\Components\TextInput::make('porcentaje_musculo')
                                ->label('% Músculo')
                                ->numeric()
                                ->step(0.1)
                                ->suffix('%')
                                ->readOnly()
                                ->helperText('Se calcula automáticamente'),
                            Forms\Components\TextInput::make('icc')
                                ->label('ICC (Índice Cintura-Cadera)')
                                ->numeric()
                                ->step(0.01)
                                ->readOnly()
                                ->helperText('Se calcula automáticamente'),
                        ]),
                    ]),

                Forms\Components\Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(3)
                    ->placeholder('Observaciones adicionales sobre la valoración física'),
            ])
            ->statePath('data')
            ->model(\App\Models\ValoracionFisica::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('fecha')
            ->columns([
                Tables\Columns\TextColumn::make('fecha')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso')
                    ->label('Peso')
                    ->suffix(' kg'),
                Tables\Columns\TextColumn::make('talla')
                    ->label('Talla')
                    ->suffix(' cm'),
                Tables\Columns\TextColumn::make('imc')
                    ->label('IMC')
                    ->getStateUsing(fn($record) => $record->calcularIMC())
                    ->badge()
                    ->color(fn($state) => match (true) {
                        $state < 18.5 => 'warning',
                        $state < 25 => 'success',
                        $state < 30 => 'warning',
                        default => 'danger'
                    }),
                Tables\Columns\TextColumn::make('porcentaje_grasa')
                    ->label('% Grasa')
                    ->suffix('%'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Nueva Valoración')
                    ->using(function (array $data): \App\Models\ValoracionFisica {
                        $user = $this->getOwnerRecord();

                        // Crear la valoración física con todos los datos del usuario
                        return \App\Models\ValoracionFisica::create([
                            'user_id' => $user->getKey(),
                            'fecha' => $data['fecha'] ?? now(),
                            'nombre' => $user->nombre,
                            'cc' => $user->documento,
                            'edad' => $user->fecha_nacimiento ? \Carbon\Carbon::parse($user->fecha_nacimiento)->age : null,
                            'tipo_sangre' => $user->tipo_sangre,
                            'telefono' => $user->telefono,
                            'direccion' => $user->direccion,
                            'contacto_emergencia' => $user->contacto_emergencia,
                            'telefono_emergencia' => $user->telefono_emergencia,
                            'asma' => $data['asma'] ?? false,
                            'osteoporosis' => $data['osteoporosis'] ?? false,
                            'artritis' => $data['artritis'] ?? false,
                            'artrosis' => $data['artrosis'] ?? false,
                            'hipertension' => $data['hipertension'] ?? false,
                            'ansiedad' => $data['ansiedad'] ?? false,
                            'stress' => $data['stress'] ?? false,
                            'diabetes' => $data['diabetes'] ?? false,
                            'colesterol' => $data['colesterol'] ?? false,
                            'disautonomia' => $data['disautonomia'] ?? false,
                            'hernias' => $data['hernias'] ?? false,
                            'fumador' => $data['fumador'] ?? false,
                            'otro_antecedente' => $data['otro_antecedente'] ?? null,
                            'peso' => $data['peso'] ?? 0,
                            'talla' => $data['talla'] ?? 0,
                            'imc' => $data['imc'] ?? 0,
                            'abdomen' => $data['abdomen'] ?? 0,
                            'cintura' => $data['cintura'] ?? 0,
                            'cadera' => $data['cadera'] ?? 0,
                            'piernas' => $data['piernas'] ?? 0,
                            'porcentaje_grasa' => $data['porcentaje_grasa'] ?? 0,
                            'porcentaje_musculo' => $data['porcentaje_musculo'] ?? 0,
                            'icc' => $data['icc'] ?? 0,
                            'observaciones' => $data['observaciones'] ?? null,
                        ]);
                    })
                    ->form([
                        // Formulario simplificado solo para los campos que el usuario puede editar
                        Forms\Components\DatePicker::make('fecha')
                            ->label('Fecha')
                            ->required()
                            ->default(now())
                            ->native(false),

                        // ANTECEDENTES PERSONALES - Ahora con checkboxes
                        Forms\Components\Section::make('Antecedentes Personales')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Checkbox::make('asma')->label('ASMA'),
                                    Forms\Components\Checkbox::make('osteoporosis')->label('OSTEOPOROSIS'),
                                    Forms\Components\Checkbox::make('artritis')->label('ARTRITIS'),
                                    Forms\Components\Checkbox::make('artrosis')->label('ARTROSIS'),
                                    Forms\Components\Checkbox::make('hipertension')->label('HIPERTENSIÓN'),
                                    Forms\Components\Checkbox::make('ansiedad')->label('ANSIEDAD'),
                                    Forms\Components\Checkbox::make('stress')->label('STRESS'),
                                    Forms\Components\Checkbox::make('diabetes')->label('DIABETES'),
                                    Forms\Components\Checkbox::make('colesterol')->label('COLESTEROL'),
                                    Forms\Components\Checkbox::make('disautonomia')->label('DISAUTONOMÍA'),
                                    Forms\Components\Checkbox::make('hernias')->label('HERNIAS'),
                                    Forms\Components\Checkbox::make('fumador')->label('FUMADOR'),
                                ]),
                                Forms\Components\TextInput::make('otro_antecedente')->label('OTRO ANTECEDENTE')->placeholder('Especifique si tiene algún otro antecedente'),
                            ]),

                        // MEDIDAS BÁSICAS
                        Forms\Components\Section::make('Medidas Básicas')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('peso')
                                        ->label('Peso (kg)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('kg')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($state, $get('talla'), $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('talla')
                                        ->label('Talla (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($get('peso'), $state, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                ]),
                                Forms\Components\TextInput::make('imc')
                                    ->label('IMC (Índice de Masa Corporal)')
                                    ->numeric()
                                    ->step(0.01)
                                    ->readOnly()
                                    ->helperText(fn($state) => $state ? \App\Filament\Resources\ValoracionFisicaResource::getIMCCategory($state) : 'Se calcula automáticamente'),
                            ]),

                        // PERÍMETROS
                        Forms\Components\Section::make('Perímetros')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('abdomen')
                                        ->label('Abdomen (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cintura')
                                        ->label('Cintura (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $get('cadera'), $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cadera')
                                        ->label('Cadera (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $state, $set);
                                            }
                                        }),
                                ]),
                            ]),

                        // PORCENTAJES Y ÍNDICES
                        Forms\Components\Section::make('Porcentajes e Índices')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('porcentaje_grasa')
                                        ->label('% Grasa Corporal')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('porcentaje_musculo')
                                        ->label('% Músculo')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('icc')
                                        ->label('ICC (Índice Cintura-Cadera)')
                                        ->numeric()
                                        ->step(0.01)
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                ]),
                            ]),

                        Forms\Components\Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(3)
                            ->placeholder('Observaciones adicionales sobre la valoración física'),
                    ])
                    ->modalHeading(fn() => 'Nueva Valoración Física - ' . $this->getOwnerRecord()->nombre)
                    ->modalDescription('Los datos del usuario se cargarán automáticamente al guardar.')
                    ->successNotification(
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Valoración física creada exitosamente')
                            ->body('Los datos del usuario se han cargado automáticamente.')
                    ),
                Tables\Actions\Action::make('reporte')
                    ->label('📊 Reporte Completo')
                    ->icon('heroicon-o-chart-bar')
                    ->color('success')
                    ->url(fn() => route('filament.admin.resources.users.reporte-valoraciones', ['user' => $this->getOwnerRecord()->id]))
                    ->openUrlInNewTab()
                    ->visible(fn() => $this->getOwnerRecord()->valoracionesFisicas()->count() > 0),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->form([
                        // Fecha
                        Forms\Components\DatePicker::make('fecha')
                            ->label('Fecha')
                            ->disabled(),

                        // ANTECEDENTES PERSONALES - Con checkboxes
                        Forms\Components\Section::make('Antecedentes Personales')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Checkbox::make('asma')->label('ASMA')->disabled(),
                                    Forms\Components\Checkbox::make('osteoporosis')->label('OSTEOPOROSIS')->disabled(),
                                    Forms\Components\Checkbox::make('artritis')->label('ARTRITIS')->disabled(),
                                    Forms\Components\Checkbox::make('artrosis')->label('ARTROSIS')->disabled(),
                                    Forms\Components\Checkbox::make('hipertension')->label('HIPERTENSIÓN')->disabled(),
                                    Forms\Components\Checkbox::make('ansiedad')->label('ANSIEDAD')->disabled(),
                                    Forms\Components\Checkbox::make('stress')->label('STRESS')->disabled(),
                                    Forms\Components\Checkbox::make('diabetes')->label('DIABETES')->disabled(),
                                    Forms\Components\Checkbox::make('colesterol')->label('COLESTEROL')->disabled(),
                                    Forms\Components\Checkbox::make('disautonomia')->label('DISAUTONOMÍA')->disabled(),
                                    Forms\Components\Checkbox::make('hernias')->label('HERNIAS')->disabled(),
                                    Forms\Components\Checkbox::make('fumador')->label('FUMADOR')->disabled(),
                                ]),
                                Forms\Components\TextInput::make('otro_antecedente')->label('OTRO ANTECEDENTE')->disabled(),
                            ]),

                        // MEDIDAS BÁSICAS
                        Forms\Components\Section::make('Medidas Básicas')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('peso')
                                        ->label('Peso (kg)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('kg')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('talla')
                                        ->label('Talla (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->disabled(),
                                ]),
                                Forms\Components\TextInput::make('imc')
                                    ->label('IMC (Índice de Masa Corporal)')
                                    ->numeric()
                                    ->step(0.01)
                                    ->disabled()
                                    ->helperText(fn($state) => $state ? \App\Filament\Resources\ValoracionFisicaResource::getIMCCategory($state) : ''),
                            ]),

                        // PERÍMETROS
                        Forms\Components\Section::make('Perímetros')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('abdomen')
                                        ->label('Abdomen (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('cintura')
                                        ->label('Cintura (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('cadera')
                                        ->label('Cadera (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->disabled(),
                                ]),
                            ]),

                        // PORCENTAJES Y ÍNDICES
                        Forms\Components\Section::make('Porcentajes e Índices')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('porcentaje_grasa')
                                        ->label('% Grasa Corporal')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('porcentaje_musculo')
                                        ->label('% Músculo')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('icc')
                                        ->label('ICC (Índice Cintura-Cadera)')
                                        ->numeric()
                                        ->step(0.01)
                                        ->disabled(),
                                ]),
                            ]),

                        Forms\Components\Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(3)
                            ->disabled(),
                    ])
                    ->modalHeading(fn($record) => 'Ver Valoración Física - ' . ($record->nombre ?: $record->usuario->nombre ?? 'Usuario'))
                    ->modalDescription('Visualiza todos los datos de la valoración física.'),
                Tables\Actions\EditAction::make()
                    ->form([
                        // Fecha
                        Forms\Components\DatePicker::make('fecha')
                            ->label('Fecha')
                            ->required()
                            ->native(false),

                        // ANTECEDENTES PERSONALES - Con checkboxes
                        Forms\Components\Section::make('Antecedentes Personales')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Checkbox::make('asma')->label('ASMA'),
                                    Forms\Components\Checkbox::make('osteoporosis')->label('OSTEOPOROSIS'),
                                    Forms\Components\Checkbox::make('artritis')->label('ARTRITIS'),
                                    Forms\Components\Checkbox::make('artrosis')->label('ARTROSIS'),
                                    Forms\Components\Checkbox::make('hipertension')->label('HIPERTENSIÓN'),
                                    Forms\Components\Checkbox::make('ansiedad')->label('ANSIEDAD'),
                                    Forms\Components\Checkbox::make('stress')->label('STRESS'),
                                    Forms\Components\Checkbox::make('diabetes')->label('DIABETES'),
                                    Forms\Components\Checkbox::make('colesterol')->label('COLESTEROL'),
                                    Forms\Components\Checkbox::make('disautonomia')->label('DISAUTONOMÍA'),
                                    Forms\Components\Checkbox::make('hernias')->label('HERNIAS'),
                                    Forms\Components\Checkbox::make('fumador')->label('FUMADOR'),
                                ]),
                                Forms\Components\TextInput::make('otro_antecedente')->label('OTRO ANTECEDENTE')->placeholder('Especifique si tiene algún otro antecedente'),
                            ]),

                        // MEDIDAS BÁSICAS
                        Forms\Components\Section::make('Medidas Básicas')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('peso')
                                        ->label('Peso (kg)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('kg')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($state, $get('talla'), $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('talla')
                                        ->label('Talla (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($get('peso'), $state, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                ]),
                                Forms\Components\TextInput::make('imc')
                                    ->label('IMC (Índice de Masa Corporal)')
                                    ->numeric()
                                    ->step(0.01)
                                    ->readOnly()
                                    ->helperText(fn($state) => $state ? \App\Filament\Resources\ValoracionFisicaResource::getIMCCategory($state) : 'Se calcula automáticamente'),
                            ]),

                        // PERÍMETROS
                        Forms\Components\Section::make('Perímetros')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('abdomen')
                                        ->label('Abdomen (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cintura')
                                        ->label('Cintura (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $get('cadera'), $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cadera')
                                        ->label('Cadera (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $state, $set);
                                            }
                                        }),
                                ]),
                            ]),

                        // PORCENTAJES Y ÍNDICES
                        Forms\Components\Section::make('Porcentajes e Índices')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('porcentaje_grasa')
                                        ->label('% Grasa Corporal')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('porcentaje_musculo')
                                        ->label('% Músculo')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('icc')
                                        ->label('ICC (Índice Cintura-Cadera)')
                                        ->numeric()
                                        ->step(0.01)
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                ]),
                            ]),

                        Forms\Components\Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(3)
                            ->placeholder('Observaciones adicionales sobre la valoración física'),
                    ])
                    ->modalHeading(fn($record) => 'Editar Valoración Física - ' . ($record->nombre ?: $record->usuario->nombre ?? 'Usuario'))
                    ->modalDescription('Edita los datos de la valoración física.'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Crear Primera Valoración')
                    ->using(function (array $data): \App\Models\ValoracionFisica {
                        $user = $this->getOwnerRecord();

                        // Crear la valoración física con todos los datos del usuario
                        return \App\Models\ValoracionFisica::create([
                            'user_id' => $user->getKey(),
                            'fecha' => $data['fecha'] ?? now(),
                            'nombre' => $user->nombre,
                            'cc' => $user->documento,
                            'edad' => $user->fecha_nacimiento ? \Carbon\Carbon::parse($user->fecha_nacimiento)->age : null,
                            'tipo_sangre' => $user->tipo_sangre,
                            'telefono' => $user->telefono,
                            'direccion' => $user->direccion,
                            'contacto_emergencia' => $user->contacto_emergencia,
                            'telefono_emergencia' => $user->telefono_emergencia,
                            'parentesco' => $data['parentesco'] ?? null,
                            'asma' => $data['asma'] ?? 'NO',
                            'osteoporosis' => $data['osteoporosis'] ?? 'NO',
                            'artritis' => $data['artritis'] ?? 'NO',
                            'artrosis' => $data['artrosis'] ?? 'NO',
                            'hipertension' => $data['hipertension'] ?? 'NO',
                            'ansiedad' => $data['ansiedad'] ?? 'NO',
                            'stress' => $data['stress'] ?? 'NO',
                            'diabetes' => $data['diabetes'] ?? 'NO',
                            'colesterol' => $data['colesterol'] ?? 'NO',
                            'disautonomia' => $data['disautonomia'] ?? 'NO',
                            'hernias' => $data['hernias'] ?? 'NO',
                            'fumador' => $data['fumador'] ?? 'NO',
                            'otro_antecedente' => $data['otro_antecedente'] ?? null,
                            'peso' => $data['peso'] ?? 0,
                            'talla' => $data['talla'] ?? 0,
                            'imc' => $data['imc'] ?? 0,
                            'abdomen' => $data['abdomen'] ?? 0,
                            'cintura' => $data['cintura'] ?? 0,
                            'cadera' => $data['cadera'] ?? 0,
                            'piernas' => $data['piernas'] ?? 0,
                            'porcentaje_grasa' => $data['porcentaje_grasa'] ?? 0,
                            'porcentaje_musculo' => $data['porcentaje_musculo'] ?? 0,
                            'icc' => $data['icc'] ?? 0,
                            'observaciones' => $data['observaciones'] ?? null,
                        ]);
                    })
                    ->form([
                        // Formulario simplificado solo para los campos que el usuario puede editar
                        Forms\Components\DatePicker::make('fecha')
                            ->label('Fecha')
                            ->required()
                            ->default(now())
                            ->native(false),

                        // ANTECEDENTES PERSONALES - Ahora con checkboxes
                        Forms\Components\Section::make('Antecedentes Personales')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Checkbox::make('asma')->label('ASMA'),
                                    Forms\Components\Checkbox::make('osteoporosis')->label('OSTEOPOROSIS'),
                                    Forms\Components\Checkbox::make('artritis')->label('ARTRITIS'),
                                    Forms\Components\Checkbox::make('artrosis')->label('ARTROSIS'),
                                    Forms\Components\Checkbox::make('hipertension')->label('HIPERTENSIÓN'),
                                    Forms\Components\Checkbox::make('ansiedad')->label('ANSIEDAD'),
                                    Forms\Components\Checkbox::make('stress')->label('STRESS'),
                                    Forms\Components\Checkbox::make('diabetes')->label('DIABETES'),
                                    Forms\Components\Checkbox::make('colesterol')->label('COLESTEROL'),
                                    Forms\Components\Checkbox::make('disautonomia')->label('DISAUTONOMÍA'),
                                    Forms\Components\Checkbox::make('hernias')->label('HERNIAS'),
                                    Forms\Components\Checkbox::make('fumador')->label('FUMADOR'),
                                ]),
                                Forms\Components\TextInput::make('otro_antecedente')->label('OTRO ANTECEDENTE')->placeholder('Especifique si tiene algún otro antecedente'),
                            ]),

                        // MEDIDAS BÁSICAS
                        Forms\Components\Section::make('Medidas Básicas')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('peso')
                                        ->label('Peso (kg)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('kg')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($state, $get('talla'), $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('talla')
                                        ->label('Talla (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularIMC($get('peso'), $state, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                ]),
                                Forms\Components\TextInput::make('imc')
                                    ->label('IMC (Índice de Masa Corporal)')
                                    ->numeric()
                                    ->step(0.01)
                                    ->readOnly()
                                    ->helperText(fn($state) => $state ? \App\Filament\Resources\ValoracionFisicaResource::getIMCCategory($state) : 'Se calcula automáticamente'),
                            ]),

                        // PERÍMETROS
                        Forms\Components\Section::make('Perímetros')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('abdomen')
                                        ->label('Abdomen (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cintura')
                                        ->label('Cintura (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $get('cadera'), $set);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('cadera')
                                        ->label('Cadera (cm)')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('cm')
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                            if ($state && $state > 0) {
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularPorcentajes($get, $set);
                                                \App\Filament\Resources\ValoracionFisicaResource::calcularICC($get('cintura'), $state, $set);
                                            }
                                        }),
                                ]),
                            ]),

                        // PORCENTAJES Y ÍNDICES
                        Forms\Components\Section::make('Porcentajes e Índices')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('porcentaje_grasa')
                                        ->label('% Grasa Corporal')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('porcentaje_musculo')
                                        ->label('% Músculo')
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                    Forms\Components\TextInput::make('icc')
                                        ->label('ICC (Índice Cintura-Cadera)')
                                        ->numeric()
                                        ->step(0.01)
                                        ->readOnly()
                                        ->helperText('Se calcula automáticamente'),
                                ]),
                            ]),

                        Forms\Components\Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(3)
                            ->placeholder('Observaciones adicionales sobre la valoración física'),
                    ])
                    ->modalHeading(fn() => 'Nueva Valoración Física - ' . $this->getOwnerRecord()->nombre)
                    ->modalDescription('Los datos del usuario se cargarán automáticamente al guardar.')
                    ->successNotification(
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Valoración física creada exitosamente')
                            ->body('Los datos del usuario se han cargado automáticamente.')
                    ),
            ])
            ->defaultSort('fecha', 'desc');
    }
}
