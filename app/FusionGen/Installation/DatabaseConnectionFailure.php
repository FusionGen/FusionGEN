<?php

namespace FusionGen\Installation;

enum DatabaseConnectionFailure: string
{
    case CredentialsRejected = 'credentials_rejected';
    case DatabaseMissing = 'database_missing';
    case DatabaseAccessDenied = 'database_access_denied';
    case HostNotFound = 'host_not_found';
    case ServerUnavailable = 'server_unavailable';
    case ConnectionLimitReached = 'connection_limit_reached';
    case Unknown = 'unknown';
}
