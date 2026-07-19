<?php

namespace App\Providers;

use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\MenuBar;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     */
    public function boot(): void
    {
        MenuBar::create()
            ->icon(public_path('IconTemplate.png'))
            ->route('home')
            ->width(380)
            ->height(560)
            ->resizable(false)
            ->transparent()
            ->withContextMenu(
                Menu::make(
                    Menu::label('Cloudbar — Laravel Cloud'),
                    Menu::separator(),
                    Menu::link('https://cloud.laravel.com', 'Open Laravel Cloud…'),
                    Menu::link('https://cloud.laravel.com/docs', 'Documentation'),
                    Menu::separator(),
                    Menu::quit('Quit Cloudbar'),
                )
            );
    }

    /**
     * php.ini directives for the bundled PHP runtime.
     *
     * @return array<string, string>
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
            'max_execution_time' => '0',
        ];
    }
}
