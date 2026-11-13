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
    case ExportDownloaded = 'export.downloaded';
    case TokenCreated = 'token.created';
    case TokenRevoked = 'token.revoked';

    /** Label untuk halaman Log keamanan. */
    public function label(): string
    {
        return match ($this) {
            self::LoginSucceeded => 'Login berhasil',
            self::LoginFailed => 'Login gagal',
            self::LoginLocked => 'Login dikunci sementara',
            self::Logout => 'Logout',
            self::ImportSucceeded => 'Impor berhasil',
            self::ImportFailed => 'Impor gagal',
            self::AnalysisStarted => 'Analisis AI dimulai',
            self::AnalysisFinished => 'Analisis AI selesai',
            self::ExportDownloaded => 'Export diunduh',
            self::TokenCreated => 'Token aplikasi dibuat',
            self::TokenRevoked => 'Token aplikasi dicabut',
        };
    }
}
