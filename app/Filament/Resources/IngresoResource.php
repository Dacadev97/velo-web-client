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
                    ->state(function ($record): string {
                        if (!$record instanceof Ingreso) {
                            return 'N/A';
                        }

                        if ($record->es_ocasional && $record->nombre_ocasional) {
                            return $record->nombre_ocasional . ' (Ingreso ocasional)';
                        }

                        return $record->usuario?->nombre ?? 'N/A';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($subQuery) use ($search) {
                            // Buscar en nombres de usuarios registrados
                            $subQuery->whereHas('usuario', function (Builder $q) use ($search) {
                                $q->where(function (Builder $q) use ($search) {
                                    // Búsqueda exacta
                                    $q->whereRaw('LOWER(nombre) LIKE ?', ['%' . strtolower($search) . '%'])
                                        ->orWhereRaw('LOWER(documento) LIKE ?', ['%' . strtolower($search) . '%'])
                                        ->orWhereRaw('LOWER(telefono) LIKE ?', ['%' . strtolower($search) . '%']);
                                });
                            });
                        })
                            // También buscar en los nombres de visitantes ocasionales (consulta separada para mayor claridad)
                            ->orWhere(function ($subQuery) use ($search) {
                                $subQuery->whereNotNull('nombre_ocasional')
                                    ->whereRaw('LOWER(nombre_ocasional) LIKE ?', ['%' . strtolower($search) . '%']);
                            });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('usuario.documento')
                    ->label('Documento')
                    ->state(function ($record): string {
                        if (!$record instanceof Ingreso) {
                            return 'N/A';
                        }

                        if ($record->es_ocasional) {
                            return $record->documento_ocasional ?? 'Sin documento';
                        }

                        return $record->usuario?->documento ?? 'N/A';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($subQuery) use ($search) {
                            // Buscar en documentos de usuarios registrados
                            $subQuery->whereHas('usuario', function ($q) use ($search) {
                                $q->whereRaw('LOWER(documento) LIKE ?', ['%' . strtolower($search) . '%']);
                            });
                        })
                            // Buscar en documentos de visitantes ocasionales
                            ->orWhere(function ($subQuery) use ($search) {
                                $subQuery->whereNotNull('documento_ocasional')
                                    ->whereRaw('LOWER(documento_ocasional) LIKE ?', ['%' . strtolower($search) . '%']);
                            });
                    }),
                Tables\Columns\TextColumn::make('es_ocasional')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn($state): string => $state ? 'Ocasional' : 'Regular')
                    ->color(fn($state): string => $state ? 'warning' : 'success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('hora')
                    ->label('Hora')
                    ->time('H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('valor_pagado')
                    ->label('Valor Pagado')
                    ->money('COP')
                    ->visible(fn($record): bool => $record instanceof Ingreso && $record->es_ocasional)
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
                Tables\Filters\SelectFilter::make('tipo_ingreso')
                    ->label('Tipo de Ingreso')
                    ->options([
                        'regular' => 'Membresía Regular',
                        'ocasional' => 'Ingreso Ocasional',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'] === 'regular',
                            fn(Builder $query): Builder => $query->where('es_ocasional', false),
                            fn(Builder $query): Builder => $query->when(
                                $data['value'] === 'ocasional',
                                fn(Builder $query): Builder => $query->where('es_ocasional', true),
                            )
                        );
                    }),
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

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
