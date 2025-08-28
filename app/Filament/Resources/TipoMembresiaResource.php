<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TipoMembresiaResource\Pages;
use App\Filament\Resources\TipoMembresiaResource\RelationManagers;
use App\Models\TipoMembresia;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TipoMembresiaResource extends Resource
{
    protected static ?string $model = TipoMembresia::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Tipos de Membresía';

    protected static ?string $modelLabel = 'Tipo de Membresía';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Básica')
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('duracion_dias')
                            ->label('Duración (días)')
                            ->required()
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\TextInput::make('precio')
                            ->required()
                            ->numeric()
                            ->prefix('$'),
                    ])->columns(3),

                Forms\Components\Section::make('Configuraciones')
                    ->schema([
                        Forms\Components\Toggle::make('permite_congelacion')
                            ->label('Permite Congelación'),
                        Forms\Components\Toggle::make('es_plan_escolar')
                            ->label('Es Plan Escolar'),
                        Forms\Components\TextInput::make('vigencia_tiquetera_dias')
                            ->label('Vigencia Tiquetera (días)')
                            ->numeric()
                            ->hidden(fn(Forms\Get $get) => !str_contains(strtolower($get('nombre') ?? ''), 'tiquetera')),
                    ])->columns(3),

                Forms\Components\Section::make('Condiciones')
                    ->schema([
                        Forms\Components\Textarea::make('condiciones')
                            ->label('Condiciones y términos')
                            ->rows(4),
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
                Tables\Columns\TextColumn::make('duracion_dias')
                    ->label('Duración')
                    ->suffix(' días')
                    ->sortable(),
                Tables\Columns\TextColumn::make('precio')
                    ->money('COP')
                    ->sortable(),
                Tables\Columns\IconColumn::make('permite_congelacion')
                    ->label('Permite Congelación')
                    ->boolean(),
                Tables\Columns\IconColumn::make('es_plan_escolar')
                    ->label('Plan Escolar')
                    ->boolean(),
                Tables\Columns\TextColumn::make('vigencia_tiquetera_dias')
                    ->label('Vigencia Tiquetera')
                    ->suffix(' días')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('permite_congelacion')
                    ->label('Permite Congelación'),
                Tables\Filters\TernaryFilter::make('es_plan_escolar')
                    ->label('Plan Escolar'),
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
            'index' => Pages\ListTipoMembresias::route('/'),
            'create' => Pages\CreateTipoMembresia::route('/create'),
            'edit' => Pages\EditTipoMembresia::route('/{record}/edit'),
        ];
    }
}
