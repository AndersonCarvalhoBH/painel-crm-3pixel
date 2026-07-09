<?php

class FilterValidator {
    private const DATE_FORMAT = 'Y-m-d';
    private const MAX_RANGE_DAYS = 370; // evita consultas muito largas

    /**
     * Normaliza datas e período rápido.
     */
    public function normalizeDates(array $filters): array {
        $preset = $filters['preset'] ?? 'custom';
        $today = new DateTime('today');

        switch ($preset) {
            case 'today':
                $start = $end = clone $today;
                break;
            case 'last_7_days':
                $start = (clone $today)->modify('-6 days');
                $end = clone $today;
                break;
            case 'last_30_days':
                $start = (clone $today)->modify('-29 days');
                $end = clone $today;
                break;
            case 'current_month':
                $start = new DateTime('first day of this month');
                $end = new DateTime('last day of this month');
                break;
            case 'last_month':
                $start = new DateTime('first day of last month');
                $end = new DateTime('last day of last month');
                break;
            case 'current_year':
                $start = new DateTime('first day of january ' . $today->format('Y'));
                $end = new DateTime('last day of december ' . $today->format('Y'));
                break;
            default:
                $start = isset($filters['data_inicial']) ? new DateTime($filters['data_inicial']) : new DateTime('first day of this month');
                $end = isset($filters['data_final']) ? new DateTime($filters['data_final']) : new DateTime('last day of this month');
        }

        // Segurança: garante ordem e limite de intervalo
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        if ($this->diffDays($start, $end) > self::MAX_RANGE_DAYS) {
            $end = (clone $start)->modify('+' . self::MAX_RANGE_DAYS . ' days');
        }

        $filters['data_inicial'] = $start->format(self::DATE_FORMAT);
        $filters['data_final'] = $end->format(self::DATE_FORMAT);

        return $filters;
    }

    public function validateEnum(array $filters, string $key, array $allowed): array {
        if (isset($filters[$key]) && !in_array($filters[$key], $allowed, true)) {
            unset($filters[$key]);
        }
        return $filters;
    }

    public function validateBool(array $filters, string $key): array {
        if (isset($filters[$key])) {
            $filters[$key] = filter_var($filters[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        return $filters;
    }

    public function validateInt(array $filters, string $key): array {
        if (isset($filters[$key])) {
            $value = filter_var($filters[$key], FILTER_VALIDATE_INT);
            if ($value === false) {
                unset($filters[$key]);
            } else {
                $filters[$key] = $value;
            }
        }
        return $filters;
    }

    private function diffDays(DateTime $start, DateTime $end): int {
        return (int) $start->diff($end)->format('%a');
    }
}
