<?php

namespace App\Domain\TruckMarket\Enums;

enum DocumentType: string
{
    case TECH_PASSPORT = 'tex_pasport';
    case VIN_DOCUMENT = 'vin_hujjat';
    case SERVICE_HISTORY_DOCS = 'servis_hujjatlari';
    case TECH_INSPECTION = 'texnik_korik';
    case CUSTOMS_DOCS = 'bojxona_hujjatlari';
    case SERVICE_INVOICES = 'servis_fakturalari';
}
