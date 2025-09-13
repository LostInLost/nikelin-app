<?php

namespace App\Filament\Resources\Regions\Pages;

use App\Filament\Resources\Regions\RegionsResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRegions extends CreateRecord
{
    protected static string $resource = RegionsResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
