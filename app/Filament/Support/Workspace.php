<?php
namespace App\Filament\Support;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

final class Workspace
{
    public static function tabs(array $sections): array
    {
        $tabs=[];
        foreach($sections as $label=>$components) $tabs[]=Tab::make($label)->schema($components)->columns(1);
        return [Tabs::make('Editing workspace')->tabs($tabs)->persistTabInQueryString('workspace')->columnSpanFull()];
    }
}
