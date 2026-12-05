<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\HomeContent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;

class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const BOOLEANS = [
        'homepage.ramadan_section_enabled',
        'homepage.testimonials_enabled',
        'homepage.newsletter_enabled',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->checkPermissionTo('settings.view') ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.models.settings.many');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.groups.configuration');
    }

    public function getTitle(): string
    {
        return __('admin.models.settings.many');
    }

    public function mount(): void
    {
        $this->form->fill(Arr::undot(Setting::map()));
    }

    public function form(Schema $schema): Schema
    {
        $text = fn (string $name) => TextInput::make($name)->maxLength(255);
        $area = fn (string $name) => Textarea::make($name)->maxLength(320)->rows(2);
        $link = fn (string $name) => TextInput::make($name)->maxLength(255)->rule('url:http,https');

        return $schema->statePath('data')->components([
            Tabs::make('settings')->tabs([
                Tab::make(__('admin.tabs.store'))->columns(2)->schema([
                    $text('store.name_ar')->required(),
                    $text('store.name_en')->required(),
                    $text('store.tagline_ar'),
                    $text('store.tagline_en'),
                    $text('store.email')->email(),
                    $text('store.phone'),
                    $text('store.whatsapp'),
                    $text('store.address_ar'),
                    $text('store.address_en'),
                    $text('store.working_hours_ar'),
                    $text('store.working_hours_en'),
                ]),
                Tab::make(__('admin.tabs.social'))->columns(2)->schema([
                    $link('social.instagram'),
                    $link('social.facebook'),
                    $link('social.tiktok'),
                    $link('social.pinterest'),
                ]),
                Tab::make(__('admin.tabs.shipping'))->schema([
                    $text('shipping.notice_ar'),
                    $text('shipping.notice_en'),
                ]),
                Tab::make(__('admin.tabs.seo'))->columns(2)->schema([
                    $text('seo.default_title_ar'),
                    $text('seo.default_title_en'),
                    $area('seo.default_description_ar'),
                    $area('seo.default_description_en'),
                ]),
                Tab::make(__('admin.tabs.homepage'))->columns(2)->schema([
                    ...array_map(fn (string $key) => Toggle::make($key)->columnSpanFull(), self::BOOLEANS),
                    ...$this->homeCopyFields(),
                ]),
            ]),
        ]);
    }

    /**
     * Arabic and English inputs for each overridable homepage text. The
     * placeholder shows what appears while the field is left blank.
     *
     * @return array<int, Textarea>
     */
    private function homeCopyFields(): array
    {
        $fields = [];

        foreach (HomeContent::FIELDS as $field => $key) {
            foreach (['ar', 'en'] as $locale) {
                $fields[] = Textarea::make("home.{$field}_{$locale}")
                    ->label(__('admin.home.'.$field).' ('.__('common.language.'.$locale).')')
                    ->placeholder(__($key, [], $locale))
                    ->maxLength(600)
                    ->rows(str_ends_with($field, 'text') ? 3 : 1);
            }
        }

        return $fields;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContent()]);
    }

    private function getFormContent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('settings-form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label(__('admin.actions.save'))
                        ->submit('save')
                        ->visible(fn () => auth()->user()->checkPermissionTo('settings.update')),
                ]),
            ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->checkPermissionTo('settings.update'), 403);

        // Only keys declared by the form are returned, so nothing else can be written.
        foreach (Arr::dot($this->form->getState()) as $path => $value) {
            $isBoolean = in_array($path, self::BOOLEANS, true);

            Setting::set($path, $isBoolean ? ($value ? '1' : '0') : (string) $value, $isBoolean ? 'boolean' : 'string');
        }

        Setting::flushCache();

        Notification::make()->title(__('admin.messages.saved'))->success()->send();
    }
}
