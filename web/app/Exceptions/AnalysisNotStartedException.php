<?php

namespace App\Exceptions;

use RuntimeException;

/** Analisis tidak bisa dimulai (masih ada run aktif, atau belum ada data). Pesannya aman ditampilkan. */
final class AnalysisNotStartedException extends RuntimeException {}
