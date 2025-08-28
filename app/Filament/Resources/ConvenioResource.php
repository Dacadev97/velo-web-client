<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConvenioResource\Pages;
use App\Filament\Resources\ConvenioResource\RelationManagers;
use App\Models\Convenio;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ConvenioResource extends Resource
{
    protected static ?string $model = Convenio::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Convenios';

    protected static ?string $modelLabel = 'Convenio';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Convenio')
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('empresa')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('descuento')
                            ->label('Descuento (%)')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),
                        Forms\Components\Toggle::make('activo')
                            ->default(true),
                    ])->columns(2),

                Forms\Components\Section::make('Vigencia')
                    ->schema([
                        Forms\Components\DatePicker::make('vigencia_inicio')
                            ->label('Fecha de inicio')
                            ->required()
                            ->default(now())
                            ->native(false),
                        Forms\Components\DatePicker::make('vigencia_fin')
                            ->label('Fecha de fin')
                            ->required()
                            ->after('vigencia_inicio')
                            ->native(false),
                    ])->columns(2),

                Forms\Components\Section::make('Descripción y Condiciones')
                    ->schema([
                        Forms\Components\Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(3),
                        Forms\Components\Textarea::make('condiciones')
                            ->label('Condiciones')
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search) {
                            // Búsqueda exacta
                            $query->whereRaw('LOWER(nombre) LIKE ?', ['%' . strtolower($search) . '%'])
                                ->orWhereRaw('LOWER(empresa) LIKE ?', ['%' . strtolower($search) . '%']);

                            // Búsqueda por palabras individuales
                            $palabras = explode(' ', strtolower($search));
                            foreach ($palabras as $palabra) {
                                if (strlen(trim($palabra)) > 0) {
                                    $query->orWhereRaw('LOWER(nombre) LIKE ?', ['%' . trim($palabra) . '%'])
                                        ->orWhereRaw('LOWER(empresa) LIKE ?', ['%' . trim($palabra) . '%']);
                                }
                            }
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('empresa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('descuento')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('vigencia_inicio')
                    ->label('Inicio')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vigencia_fin')
                    ->label('Fin')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('activo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('activo'),
                Tables\Filters\Filter::make('vigente')
                    ->label('Solo vigentes')
                    ->query(fn(Builder $query): Builder => $query->activos()),
            ])
            ->actions([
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
            'index' => Pages\ListConvenios::route('/'),
            'create' => Pages\CreateConvenio::route('/create'),
            'edit' => Pages\EditConvenio::route('/{record}/edit'),
        ];
    }
}
