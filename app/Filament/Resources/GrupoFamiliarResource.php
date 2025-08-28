<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GrupoFamiliarResource\Pages;
use App\Filament\Resources\GrupoFamiliarResource\RelationManagers;
use App\Models\GrupoFamiliar;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GrupoFamiliarResource extends Resource
{
    protected static ?string $model = GrupoFamiliar::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Grupos Familiares';

    protected static ?string $modelLabel = 'Grupo Familiar';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Grupo Familiar')
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('descuento')
                            ->label('Descuento (%)')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->default(0),
                    ])->columns(2),

                Forms\Components\Section::make('Descripción')
                    ->schema([
                        Forms\Components\Textarea::make('descripcion')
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
                            $query->whereRaw('LOWER(nombre) LIKE ?', ['%' . strtolower($search) . '%']);

                            // Búsqueda por palabras individuales
                            $palabras = explode(' ', strtolower($search));
                            foreach ($palabras as $palabra) {
                                if (strlen(trim($palabra)) > 0) {
                                    $query->orWhereRaw('LOWER(nombre) LIKE ?', ['%' . trim($palabra) . '%']);
                                }
                            }
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('descuento')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('usuarios_count')
                    ->label('Miembros')
                    ->counts('usuarios')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => Pages\ListGrupoFamiliars::route('/'),
            'create' => Pages\CreateGrupoFamiliar::route('/create'),
            'edit' => Pages\EditGrupoFamiliar::route('/{record}/edit'),
        ];
    }
}
