<?php

declare(strict_types=1);

namespace Imdb\Demo;

use Monolog\Formatter\LineFormatter;
use Monolog\Level;
use Monolog\LogRecord;

/**
 * Expand default colors in Monolog for HTML demo output.
 */
final class ColorLineFormatter extends LineFormatter
{
    private const COLORS = [
        Level::Debug->value     => '#0d6efd', // blue
        Level::Info->value      => '#198754', // green
        Level::Notice->value    => '#0dcaf0', // cyan
        Level::Warning->value   => '#fd7e14', // orange/yellow
        Level::Error->value     => '#dc3545', // red
        Level::Critical->value  => '#b02a37', // dark red
        Level::Alert->value     => '#ffffff; background-color: #dc3545',
        Level::Emergency->value => '#ffffff; background-color: #dc3545',
    ];

    public function format(LogRecord $record): string
    {
        $output = parent::format($record);
        $color  = self::COLORS[$record->level->value] ?? '';

        if ($color === '') {
            return $output;
        }

        return '<span style="color: ' . $color . ';">' . rtrim($output, "\r\n") . "</span><br>\n";
    }
}
