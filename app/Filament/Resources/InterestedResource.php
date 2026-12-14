<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InterestedResource\Pages;
use App\Filament\Resources\InterestedResource\RelationManagers;
use App\Models\Interested;
use App\Models\InterestedStatus;
use App\Models\Lote;
use App\Models\Property;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class InterestedResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Interested::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Interesados';

    protected static ?string $label = 'interesado';

    protected static ?string $navigationGroup = 'Interesados';

    public static function getPluralModelLabel(): string
    {
        return 'interesados';
    }

    public static function getPermissionPrefixes(): array
    {
        return [
            'view',
            'view_any',
            'create',
            'update',
            'restore',
            'restore_any',
            'replicate',
            'reorder',
            'delete',
            'delete_any',
            'force_delete',
            'force_delete_any',
            'export',
            'import',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('dni')
                    ->label(__('general.DNI'))
                    ->numeric(),
                Forms\Components\TextInput::make('first_name')
                    ->label(__('general.FirstName'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('last_name')
                    ->label(__('general.LastName'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label(__('general.Email'))
                    ->email()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('phone')
                    ->label(__('general.Phone'))
                    ->tel()
                    ->maxLength(30),
                Forms\Components\TextInput::make('address')
                    ->label(__('general.Address'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('city')
                    ->label(__('general.City'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('state')
                    ->label(__('general.State'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('zip_code')
                    ->label(__('general.ZipCode'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('country')
                    ->label(__('general.Country'))
                    ->maxLength(255),
                Forms\Components\Select::make('interested_origins_id')
                    ->label(__('general.interested_origins_id'))
                    ->relationship(name: 'interestedOrigins', titleAttribute: 'name')
                    ->required(),
                Forms\Components\Select::make('interested_type_id')
                    ->label('Tipo de interés')
                    ->relationship(name: 'interestedType', titleAttribute: 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('is_rental')
                    ->label('Operación')
                    ->options(Interested::OPERATIONS)
                    ->formatStateUsing(fn (?bool $state): ?string => $state === null ? null : (string) (int) $state)
                    ->in(array_keys(Interested::OPERATIONS))
                    ->required(),
                Forms\Components\Select::make('interested_level_id')
                    ->label('Nivel de interés')
                    ->relationship(name: 'interestedLevel', titleAttribute: 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('interested_status_id')
                    ->label('Estado comercial')
                    ->relationship(name: 'interestedStatus', titleAttribute: 'name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order'))
                    ->default(fn () => InterestedStatus::query()->where('name', 'Nuevo')->value('id'))
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('assigned_user_id')
                    ->label('Responsable')
                    ->relationship(
                        name: 'assignedUser',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->withoutOwnerRole()->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->visible(fn () => auth()->user()?->can('assign_interested')),
                Forms\Components\DateTimePicker::make('last_contacted_at')
                    ->label('Último contacto')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\DateTimePicker::make('next_contact_at')
                    ->label('Próximo contacto')
                    ->disabled()
                    ->dehydrated(false),

                Forms\Components\Select::make('lote_id')
                    ->relationship(
                        name: 'lote',
                        titleAttribute: 'lote_id',
                        modifyQueryUsing: fn (Builder $query) => $query->with('sector'),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Lote $record): string => $record->getNombre())
                    ->searchable()
                    ->label(__('general.Lote')),

                Forms\Components\Select::make('propertie_id')
                    ->label(__('general.Propertie'))
                    ->searchable()
                    ->relationship(name: 'propertie', titleAttribute: 'identificador'),

                Forms\Components\Textarea::make('observations')
                    ->columnSpanFull()
                    ->label(__('general.Observations')),
                // ->getOptionLabelFromRecordUsing(fn (Property $record) => "{$record->propertyType->name} - {$record->owner->first_name} {$record->owner->last_name}"),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('dni')
                    ->label(__('general.DNI'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_name')
                    ->label(__('general.FirstName'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label(__('general.LastName'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('general.Email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('general.Phone'))
                    // ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('interestedType.name')
                    ->label('Tipo de interés')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('operation_label')
                    ->label('Operación')
                    ->badge()
                    ->placeholder('Sin definir'),
                Tables\Columns\TextColumn::make('interestedLevel.name')
                    ->label('Nivel de interés')
                    ->badge()
                    ->color(fn (?string $state): string => match (mb_strtolower($state ?? '')) {
                        'bajo' => 'gray',
                        'medio' => 'warning',
                        'alto' => 'success',
                        default => 'primary',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('interestedStatus.name')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (Interested $record) => $record->interestedStatus?->color ?? 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('assignedUser.name')
                    ->label('Responsable')
                    ->placeholder('Sin asignar')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_contacted_at')
                    ->label('Último contacto')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin contacto')
                    ->sortable(),
                Tables\Columns\TextColumn::make('next_contact_at')
                    ->label('Próximo contacto')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin seguimiento')
                    ->color(fn (Interested $record) => $record->next_contact_at?->isPast() ? 'danger' : null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('lote')
                    ->label(__('general.Lote'))
                    ->formatStateUsing(fn (?Lote $state): string => $state
                        ? "{$state->sector->name} {$state->lote_id}"
                        : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('propertie.identificador')
                    ->label(__('general.Propertie'))
                    // ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('general.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('interested_level_id')
                    ->label('Nivel de interés')
                    ->relationship('interestedLevel', 'name'),
                Tables\Filters\SelectFilter::make('interested_status_id')->label('Estado comercial')->relationship('interestedStatus', 'name'),
                Tables\Filters\SelectFilter::make('interested_origins_id')->label('Origen')->relationship('interestedOrigins', 'name'),
                Tables\Filters\SelectFilter::make('interested_type_id')->label('Tipo')->relationship('interestedType', 'name'),
                Tables\Filters\SelectFilter::make('assigned_user_id')
                    ->label('Responsable')
                    ->relationship(
                        'assignedUser',
                        'name',
                        fn (Builder $query): Builder => $query->withoutOwnerRole()->orderBy('name'),
                    ),
                Tables\Filters\SelectFilter::make('is_rental')->label('Operación')->options(Interested::OPERATIONS),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageInteresteds::route('/'),
            'create' => Pages\CreateInterested::route('/create'),
            'edit' => Pages\EditInterested::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ContactsRelationManager::class,
            RelationManagers\FollowUpsRelationManager::class,
            RelationManagers\BookingRelationManager::class,
        ];
    }
}
