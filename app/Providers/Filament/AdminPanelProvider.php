<?php

namespace App\Providers\Filament;

use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Infolists\Components\Entry;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('BODA STORE')
            ->favicon(asset('favicon.svg'))
            ->colors([
                // Hand-set around the brand copper; the generated ramp drifted orange.
                'primary' => [
                    50 => '#fbf6f3', 100 => '#f6eae3', 200 => '#ecd3c5', 300 => '#ddb29b', 400 => '#cb8d6c',
                    500 => '#b8734d', 600 => '#9a5c3b', 700 => '#7e4b31', 800 => '#663f2c', 900 => '#543526', 950 => '#2e1b12',
                ],
                'gray' => Color::Stone,
            ])
            // The default panel font has no Arabic; use the self-hosted brand face.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(
                app(Vite::class)->fonts().'<style>html[dir="rtl"]{--font-family:"Alexandria"}</style>'
            ))
            ->databaseTransactions()
            ->navigationGroups(array_map(
                fn (string $key) => NavigationGroup::make()->label(fn () => __('admin.groups.'.$key)),
                ['sales', 'catalogue', 'people', 'content', 'configuration'],
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->userMenuItems([
                Action::make('language')
                    ->label(fn () => __('common.language.'.(app()->getLocale() === 'ar' ? 'en' : 'ar')))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn () => route('locale.switch', [
                        'locale' => app()->getLocale() === 'ar' ? 'en' : 'ar',
                        'redirect' => url('/admin'),
                    ])),
                Action::make('store')
                    ->label(fn () => __('admin.actions.view_store'))
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->url(fn () => route('home')),
            ])
            ->bootUsing(function (): void {
                // One place for field labels: lang/{locale}/admin.php => fields.{name}.
                $label = function (Field|Column|BaseFilter|Entry $component): void {
                    $component->label(function () use ($component): string {
                        $name = Str::afterLast((string) $component->getName(), '.');

                        // A table or detail view shows one language: "Name", not "Name (English)".
                        if ($component instanceof Column || $component instanceof Entry) {
                            $name = (string) preg_replace('/_(ar|en)$/', '', $name);
                        }

                        return Lang::has('admin.fields.'.$name) ? __('admin.fields.'.$name) : Str::headline($name);
                    });
                };

                Field::configureUsing($label);

                // Phone numbers, addresses and codes must not mirror in Arabic.
                TextInput::configureUsing(function (TextInput $input): void {
                    if (in_array($input->getName(), ['phone', 'email', 'slug', 'sku', 'code', 'link_url', 'store.email', 'store.phone', 'store.whatsapp'], true)
                        || str_starts_with($input->getName(), 'social.')) {
                        $input->extraInputAttributes(['dir' => 'ltr'], merge: true);
                    }
                });
                Column::configureUsing($label);
                BaseFilter::configureUsing($label);
                Entry::configureUsing($label);
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistent so Livewire requests inside the panel keep the language.
            ->middleware([SetLocale::class], isPersistent: true)
            ->authMiddleware([Authenticate::class]);
    }
}
