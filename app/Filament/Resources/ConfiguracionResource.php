<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConfiguracionResource\Pages;
use App\Filament\Resources\ConfiguracionResource\RelationManagers;
use App\Models\Configuracion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ConfiguracionResource extends Resource
{
    protected static ?string $model = Configuracion::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Configuraciones';

    protected static ?string $modelLabel = 'Configuración';

    protected static ?string $pluralModelLabel = 'Configuraciones';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configuración')
                    ->schema([
                        Forms\Components\TextInput::make('clave')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('descripcion')
                            ->maxLength(500),
                        Forms\Components\Select::make('tipo')
                            ->options([
                                'text' => 'Texto',
                                'textarea' => 'Texto Largo',
                                'number' => 'Número',
                                'boolean' => 'Verdadero/Falso',
                                'json' => 'JSON',
                            ])
                            ->default('text')
                            ->required()
                            ->live(),

                        // Campo para texto simple
                        Forms\Components\TextInput::make('valor')
                            ->label('Valor')
                            ->required()
                            ->visible(fn(Forms\Get $get) => $get('tipo') === 'text'),

                        // Campo para texto largo
                        Forms\Components\Textarea::make('valor')
                            ->label('Valor')
                            ->rows(4)
                            ->required()
                            ->visible(fn(Forms\Get $get) => $get('tipo') === 'textarea'),

                        // Campo para números
                        Forms\Components\TextInput::make('valor')
                            ->label('Valor')
                            ->numeric()
                            ->required()
                            ->visible(fn(Forms\Get $get) => $get('tipo') === 'number'),

                        // Campo para boolean
                        Forms\Components\Select::make('valor')
                            ->label('Valor')
                            ->options([
                                'true' => 'Verdadero',
                                'false' => 'Falso',
                            ])
                            ->required()
                            ->visible(fn(Forms\Get $get) => $get('tipo') === 'boolean'),

                        // Campo para JSON
                        Forms\Components\Textarea::make('valor')
                            ->label('Valor (JSON)')
                            ->rows(4)
                            ->required()
                            ->visible(fn(Forms\Get $get) => $get('tipo') === 'json'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('clave')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search) {
                            // Búsqueda exacta
                            $query->whereRaw('LOWER(clave) LIKE ?', ['%' . strtolower($search) . '%'])
                                ->orWhereRaw('LOWER(descripcion) LIKE ?', ['%' . strtolower($search) . '%']);

                            // Búsqueda por palabras individuales
                            $palabras = explode(' ', strtolower($search));
                            foreach ($palabras as $palabra) {
                                if (strlen(trim($palabra)) > 0) {
                                    $query->orWhereRaw('LOWER(clave) LIKE ?', ['%' . trim($palabra) . '%'])
                                        ->orWhereRaw('LOWER(descripcion) LIKE ?', ['%' . trim($palabra) . '%']);
                                }
                            }
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('descripcion')
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),
                Tables\Columns\BadgeColumn::make('tipo')
                    ->colors([
                        'primary' => 'text',
                        'secondary' => 'textarea',
                        'success' => 'number',
                        'warning' => 'boolean',
                        'info' => 'json',
                    ]),
                Tables\Columns\TextColumn::make('valor')
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 30 ? $state : null;
                    }),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Última actualización')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('tipo')
                    ->options([
                        'text' => 'Texto',
                        'number' => 'Número',
                        'boolean' => 'Verdadero/Falso',
                        'json' => 'JSON',
                    ]),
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
            'index' => Pages\ListConfiguracions::route('/'),
            'create' => Pages\CreateConfiguracion::route('/create'),
            'edit' => Pages\EditConfiguracion::route('/{record}/edit'),
            'whatsapp' => Pages\ConfiguracionWhatsApp::route('/whatsapp'),
        ];
    }
}
