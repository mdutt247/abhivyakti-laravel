<?php
namespace App\Filament\Resources\Subscribers;
use App\Filament\Resources\Subscribers\Pages\EditSubscriber;
use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Models\Subscriber;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class SubscriberResource extends Resource {
    protected static ?string $model = Subscriber::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    public static function form(Schema $schema): Schema { return $schema->components([
        TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
        Toggle::make('is_active')->label('Active Subscription'),
        DateTimePicker::make('subscribed_at')->label('Subscribed At'),
        DateTimePicker::make('unsubscribed_at')->label('Unsubscribed At'),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        TextColumn::make('email')->searchable(),
        IconColumn::make('is_active')->boolean(),
        TextColumn::make('subscribed_at')->dateTime()->sortable(),
        TextColumn::make('unsubscribed_at')->dateTime()->placeholder('Active')->sortable(),
        TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
    ]); }
    public static function getPages(): array { return ['index' => ListSubscribers::route('/'), 'edit' => EditSubscriber::route('/{record}/edit')]; }
}
