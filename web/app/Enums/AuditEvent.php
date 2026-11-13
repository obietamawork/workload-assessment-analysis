<?php

namespace App\Enums;

enum AuditEvent: string
{
    case LoginSucceeded = 'login.succeeded';
    case LoginFailed = 'login.failed';
    case LoginLocked = 'login.locked';
    case Logout = 'logout';
    case ImportSucceeded = 'import.succeeded';
    case ImportFailed = 'import.failed';
    case AnalysisStarted = 'analysis.started';
    case AnalysisFinished = 'analysis.finished';
}
