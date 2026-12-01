<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Componente software con proprio tag SWID (SwidComponent della spec, MF1). */
enum SwidComponent: string
{
    case PemThinclientApi = 'pem-thinclient-api';
    case PemThinclientDaemon = 'pem-thinclient-daemon';
    case PemStandaloneApi = 'pem-standalone-api';
    case PemStandaloneDaemon = 'pem-standalone-daemon';
    case PelApi = 'pel-api';
    case PelDaemon = 'pel-daemon';
}
