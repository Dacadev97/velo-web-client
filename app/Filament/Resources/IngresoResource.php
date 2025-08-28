<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IngresoResource\Pages;
use App\Models\Ingreso;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IngresoResource extends Resource
{
    protected static ?string $model = Ingreso::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $navigationLabel = 'Kiosko de Ingreso';

    protected static ?string $modelLabel = 'Ingreso';

    protected static ?string $navigationGroup = 'Usuarios y Membresías';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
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
                Tables\Columns\TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('hora')
                    ->label('Hora')
                    ->time('H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\Filter::make('fecha')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('desde')
                            ->label('Desde'),
                        \Filament\Forms\Components\DatePicker::make('hasta')
                            ->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['desde'],
                                fn(Builder $query, $date): Builder => $query->whereDate('fecha', '>=', $date),
                            )
                            ->when(
                                $data['hasta'],
                                fn(Builder $query, $date): Builder => $query->whereDate('fecha', '<=', $date),
                            );
                    }),
                Tables\Filters\Filter::make('hoy')
                    ->label('Solo hoy')
                    ->query(fn(Builder $query): Builder => $query->whereDate('fecha', today()))
                    ->default(true),
            ])
            ->actions([])
            ->bulkActions([])
            ->headerActions([
                Tables\Actions\Action::make('kiosko')
                    ->label('Abrir Kiosko de Registro')
                    ->icon('heroicon-o-computer-desktop')
                    ->color('primary')
                    ->size('lg')
                    ->url('/kiosko')
                    ->openUrlInNewTab()
                    ->extraAttributes([
                        'class' => 'text-lg font-semibold'
                    ])
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->emptyStateHeading('No hay ingresos registrados')
            ->emptyStateDescription('Los usuarios pueden registrar sus ingresos utilizando el kiosko.')
            ->emptyStateActions([
                Tables\Actions\Action::make('abrir_kiosko')
                    ->label('Abrir Kiosko')
                    ->icon('heroicon-o-computer-desktop')
                    ->color('primary')
                    ->url('/kiosko')
                    ->openUrlInNewTab()
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIngresos::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
