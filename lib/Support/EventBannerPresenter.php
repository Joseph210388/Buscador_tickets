<?php

declare(strict_types=1);

namespace TicketApp\Support;

final class EventBannerPresenter
{
    private const MONTHS_ES = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun',
        7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];

    /**
     * @return array{title: string, subtitle: string}
     */
    public static function fromNote(string $note, string $platform): array
    {
        if (preg_match('/Evento:\s*(.+?)\s@\s*(.+?)\s\(([^)]+)\)/u', $note, $m)) {
            return self::build(trim($m[1]), trim($m[2]), self::parseIsoDatetime(trim($m[3])));
        }

        if (preg_match('/Produccion identificada —\s*(.+?)\s\(ID/u', $note, $m)) {
            return self::fromVividLabel(trim($m[1]));
        }

        return self::build(
            $platform === 'vividseats' ? 'Evento VividSeats' : 'Evento SeatGeek',
            'Ubicación no disponible',
            'Fecha y hora no disponibles'
        );
    }

    /**
     * @return array{title: string, subtitle: string}
     */
    private static function fromVividLabel(string $label): array
    {
        $venue = 'Ubicación no disponible';
        $when = 'Fecha y hora no disponibles';
        $title = $label;

        if (preg_match('/^(.+?)\s+(\d{1,2})\s+(\d{1,2})\s+(\d{4})$/u', $label, $dateMatch)) {
            $title = trim($dateMatch[1]);
            $when = self::formatDateTime(
                (int) $dateMatch[2],
                (int) $dateMatch[3],
                (int) $dateMatch[4],
                null
            );
        }

        if (preg_match('/^(.+?)\s+Tickets\s+(.+)$/iu', $title, $parts)) {
            $title = trim($parts[1]);
            $venue = trim($parts[2]);
        }

        return self::build($title !== '' ? $title : 'Evento', $venue, $when);
    }

    /**
     * @return array{title: string, subtitle: string}
     */
    private static function build(string $title, string $venue, string $when): array
    {
        return [
            'title' => $title,
            'subtitle' => $venue . ' - ' . $when,
        ];
    }

    private static function parseIsoDatetime(string $raw): string
    {
        if ($raw === '') {
            return 'Fecha y hora no disponibles';
        }

        try {
            $dt = new \DateTimeImmutable($raw);

            return self::formatDateTime(
                (int) $dt->format('n'),
                (int) $dt->format('j'),
                (int) $dt->format('Y'),
                $dt->format('H:i')
            );
        } catch (\Exception) {
            return $raw;
        }
    }

    private static function formatDateTime(int $month, int $day, int $year, ?string $time): string
    {
        $monthLabel = self::MONTHS_ES[$month] ?? (string) $month;
        $datePart = sprintf('%d %s %d', $day, $monthLabel, $year);

        if ($time !== null && $time !== '' && $time !== '00:00') {
            return $datePart . ', ' . $time;
        }

        return $datePart;
    }
}
