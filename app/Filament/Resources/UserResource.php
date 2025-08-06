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
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable()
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
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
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
        return [
            //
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
}
