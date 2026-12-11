<?php

namespace App\Filament\Resources\Auditoria\Pages;

use App\Filament\Resources\Auditoria\RegistroAuditoriaResource;
use Filament\Resources\Pages\ListRecords;

class ListRegistrosAuditoria extends ListRecords
{
    protected static string $resource = RegistroAuditoriaResource::class;
}
