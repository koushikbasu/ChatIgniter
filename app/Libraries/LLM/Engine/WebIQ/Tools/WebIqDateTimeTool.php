<?php

namespace App\Libraries\LLM\Engine\WebIQ\Tools;

/**
 * WebIQ DateTime Tool
 *
 * Handles date/time operations for the ReAct agent.
 * Adapted from datapizza-ai-php/datapizza/tools/datetime_tool.php.
 *
 * Actions:
 *  - now       : Current date and time
 *  - diff      : Days between two dates
 *  - format    : Reformat a date string
 *  - add       : Add days/months/years to a date
 *  - subtract  : Subtract days/months/years from a date
 *  - timestamp : Unix timestamp for a date
 *
 * Usage by agent:
 *   Action: datetime
 *   Input: {"action": "now"}
 *   Observation: Wednesday, 05 August 2026, 15:21:07 UTC
 *
 *   Action: datetime
 *   Input: {"action": "diff", "date1": "2026-08-05", "date2": "2026-12-25"}
 *   Observation: 142 days
 */
class WebIqDateTimeTool extends WebIqBaseTool
{
    public function __construct()
    {
        $this->name        = 'datetime';
        $this->description = 'Date/time operations: now, diff (between two dates), format, add/subtract days. Input: {"action": "now"} or {"action": "diff", "date1": "2026-01-01", "date2": "2026-12-31"}';
    }

    public function execute(array $params = []): string
    {
        $action = strtolower(trim($params['action'] ?? 'now'));

        try {
            return match ($action) {
                'now'       => $this->actionNow($params),
                'diff'      => $this->actionDiff($params),
                'format'    => $this->actionFormat($params),
                'add'       => $this->actionAddSubtract($params, '+'),
                'subtract'  => $this->actionAddSubtract($params, '-'),
                'timestamp' => $this->actionTimestamp($params),
                default     => "Unknown action '{$action}'. Available: now, diff, format, add, subtract, timestamp",
            };
        } catch (\Throwable $e) {
            return 'DateTime error: ' . $e->getMessage();
        }
    }

    public function getParametersSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'action' => [
                    'type'        => 'string',
                    'enum'        => ['now', 'diff', 'format', 'add', 'subtract', 'timestamp'],
                    'description' => 'The datetime operation to perform',
                ],
                'date'   => ['type' => 'string', 'description' => 'Date string (YYYY-MM-DD or natural language)'],
                'date1'  => ['type' => 'string', 'description' => 'Start date for diff operation'],
                'date2'  => ['type' => 'string', 'description' => 'End date for diff operation'],
                'format' => ['type' => 'string', 'description' => 'PHP date() format string, e.g. "Y-m-d H:i:s"'],
                'days'   => ['type' => 'integer', 'description' => 'Number of days to add/subtract'],
                'months' => ['type' => 'integer', 'description' => 'Number of months to add/subtract'],
                'years'  => ['type' => 'integer', 'description' => 'Number of years to add/subtract'],
            ],
            'required' => ['action'],
        ];
    }

    private function actionNow(array $params): string
    {
        $tz       = $params['timezone'] ?? 'UTC';
        $dateTime = new \DateTime('now', new \DateTimeZone($tz));
        return $dateTime->format('l, d F Y, H:i:s') . " {$tz}";
    }

    private function actionDiff(array $params): string
    {
        $date1 = new \DateTime($params['date1'] ?? 'today');
        $date2 = new \DateTime($params['date2'] ?? 'today');
        $diff  = $date1->diff($date2);

        $parts = [];
        if ($diff->y > 0) $parts[] = "{$diff->y} year" . ($diff->y !== 1 ? 's' : '');
        if ($diff->m > 0) $parts[] = "{$diff->m} month" . ($diff->m !== 1 ? 's' : '');
        if ($diff->d > 0) $parts[] = "{$diff->d} day"   . ($diff->d !== 1 ? 's' : '');

        $totalDays = (int) $diff->days;
        $sign      = $diff->invert ? '-' : '';
        $summary   = implode(', ', $parts) ?: '0 days';

        return "{$sign}{$totalDays} days ({$summary})";
    }

    private function actionFormat(array $params): string
    {
        $date   = new \DateTime($params['date'] ?? 'today');
        $format = $params['format'] ?? 'Y-m-d';
        return $date->format($format);
    }

    private function actionAddSubtract(array $params, string $sign): string
    {
        $date   = new \DateTime($params['date'] ?? 'today');
        $days   = (int) ($params['days']   ?? 0);
        $months = (int) ($params['months'] ?? 0);
        $years  = (int) ($params['years']  ?? 0);

        if ($days > 0)   $date->modify("{$sign}{$days} days");
        if ($months > 0) $date->modify("{$sign}{$months} months");
        if ($years > 0)  $date->modify("{$sign}{$years} years");

        return $date->format('Y-m-d') . ' (' . $date->format('l, d F Y') . ')';
    }

    private function actionTimestamp(array $params): string
    {
        $date = new \DateTime($params['date'] ?? 'today');
        return (string) $date->getTimestamp();
    }
}
