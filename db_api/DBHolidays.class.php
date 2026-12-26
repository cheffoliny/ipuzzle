<?php
class DBHolidays extends DBBase2
{
    // One snapshot per year for this calculation, including years with no overrides.
    private array $years = [];

    public function __construct()
    {
        global $db_sod;
        parent::__construct($db_sod, 'holidays');
    }

    private function validYear($year): int
    {
        if (!is_scalar($year) || !preg_match('/^[1-9][0-9]{3}$/D', (string)$year)) {
            throw new Exception('Невалидна година!', DBAPI_ERR_INVALID_PARAM);
        }
        return (int)$year;
    }

    private function dateKey($day, $month, $year): int
    {
        if (!ctype_digit((string)$day) || !ctype_digit((string)$month)
            || !checkdate((int)$month, (int)$day, $year)) {
            throw new Exception('Невалидна дата!', DBAPI_ERR_INVALID_PARAM);
        }
        return (int)$month * 100 + (int)$day;
    }

    private function yearDays($year, bool $withEditor = false): array
    {
        global $db_name_personnel;
        $year = $this->validYear($year);
        if (!isset($this->years[$year]) || ($withEditor && !$this->years[$year]['withEditor'])) {
            $editor = $join = '';
            if ($withEditor) {
                $editor = ", IF(h.updated_user != 0, CONCAT(CONCAT_WS(' ', p.fname, p.mname, p.lname),
                    ' [', DATE_FORMAT(h.updated_time, '%d.%m.%Y %H:%i:%s'), ']'), '') AS editor";
                $join = "LEFT JOIN {$db_name_personnel}.personnel p ON p.id = h.updated_user";
            }
            $rows = $this->select("SELECT h.id, h.day, h.month, h.year, h.type {$editor}
                FROM holidays h {$join}
                WHERE h.year = {$year} ORDER BY h.id");
            $days = [];
            foreach ($rows as $row) {
                $days[(int)$row['month'] * 100 + (int)$row['day']] = $row;
            }
            $this->years[$year] = ['days' => $days, 'withEditor' => $withEditor];
        }
        return $this->years[$year]['days'];
    }

    private function dayRecord($day, $month, $year): ?array
    {
        $year = $this->validYear($year);
        $key = $this->dateKey($day, $month, $year);
        return $this->yearDays($year)[$key] ?? null;
    }

    public function isHoliday($nDay, $nMonth, $nYear)
    {
        return ($this->dayRecord($nDay, $nMonth, $nYear)['type'] ?? null) === 'holiday';
    }

    // These two methods test for explicit records, not the default weekly schedule.
    public function isWorkday($nDay, $nMonth, $nYear)
    {
        return ($this->dayRecord($nDay, $nMonth, $nYear)['type'] ?? null) === 'workday';
    }

    public function isRestday($nDay, $nMonth, $nYear)
    {
        return ($this->dayRecord($nDay, $nMonth, $nYear)['type'] ?? null) === 'restday';
    }

    private function defaultType($day, $month, $year): string
    {
        return date('N', mktime(12, 0, 0, $month, $day, $year)) > 5 ? 'restday' : 'workday';
    }

    public function dayType($day, $month, $year): string
    {
        return $this->dayRecord($day, $month, $year)['type'] ?? $this->defaultType($day, $month, $year);
    }

    public function getCalendarInfo($aParams, $bForPDF = false)
    {
        $elements = [];
        foreach ($this->yearDays($aParams['nYear'] ?? null, !$bForPDF) as $row) {
            $values = [$row['day'], $row['month'], $row['year'], $row['type']];
            if (!$bForPDF) {
                $values[] = $row['editor'] ?? '';
            }
            $elements[] = implode(',', $values);
        }
        return implode('|', $elements);
    }

    public function getDayID($nDay, $nMonth, $nYear)
    {
        return (int)($this->dayRecord($nDay, $nMonth, $nYear)['id'] ?? 0);
    }

    public function saveDay($day, $month, $year, $type): void
    {
        $year = $this->validYear($year);
        if (!in_array($type, ['holiday', 'restday', 'workday'], true)) {
            throw new Exception('Невалиден тип ден!', DBAPI_ERR_INVALID_PARAM);
        }
        $record = $this->dayRecord($day, $month, $year);
        if ($type === $this->defaultType($day, $month, $year)) {
            if (!$record) return;
            $this->delete((int)$record['id']);
        } else {
            if (($record['type'] ?? null) === $type) return;
            $data = ['id' => (int)($record['id'] ?? 0), 'day' => (int)$day,
                'month' => (int)$month, 'year' => $year, 'type' => $type];
            $this->update($data);
        }
        unset($this->years[$year]);
    }

    private function parseDate($value): DateTimeImmutable
    {
        if ($value === '') return new DateTimeImmutable('today');
        $parts = explode('-', explode(' ', $value, 2)[0]);
        $year = $this->validYear($parts[0]);
        if (count($parts) !== 3) {
            throw new Exception('Невалидна дата!', DBAPI_ERR_INVALID_PARAM);
        }
        $this->dateKey($parts[2], $parts[1], $year);
        return (new DateTimeImmutable('today'))->setDate($year, (int)$parts[1], (int)$parts[2]);
    }

    private function isWorkingDate(DateTimeImmutable $date): bool
    {
        return $this->dayType($date->format('j'), $date->format('n'), $date->format('Y')) === 'workday';
    }

    public function getNextWorkday($sStartDate = '')
    {
        // With an explicit date, include that day. Otherwise start tomorrow.
        $date = $sStartDate === '' ? new DateTimeImmutable('tomorrow') : $this->parseDate($sStartDate);
        while (!$this->isWorkingDate($date)) {
            $date = $date->modify('+1 day');
        }
        return $date->format('Y-m-d');
    }

    public function getWorkdaysInPeriod($sStartDate = '', $sEndDate = '', $bIncludeStart = true, $bIncludeEnd = true)
    {
        $start = $this->parseDate($sStartDate);
        $end = $this->parseDate($sEndDate);
        if (!$bIncludeStart) $start = $start->modify('+1 day');
        if (!$bIncludeEnd) $end = $end->modify('-1 day');

        $count = 0;
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            if ($this->isWorkingDate($date)) $count++;
        }
        return $count;
    }

    public function getWorkdaysForMonth($nYear, $nMonth, $nDayFrom = 0, $nDayTo = 0, $bIncludingLastDay = true)
    {
        $year = $this->validYear($nYear);
        $this->dateKey(1, $nMonth, $year);
        $month = (int)$nMonth;
        $length = (int)date('t', mktime(12, 0, 0, $month, 1, $year));
        $start = max(1, (int)$nDayFrom);
        $end = $nDayTo ? min($length, (int)$nDayTo) : $length;
        if (!$bIncludingLastDay) $end--;

        $count = 0;
        for ($day = $start; $day <= $end; $day++) {
            if ($this->dayType($day, $month, $year) === 'workday') $count++;
        }
        return $count;
    }

    public function getRestAndWorkDays($nYear)
    {
        $rows = [];
        foreach ($this->yearDays($nYear) as $day) {
            $rows[$day['id']] = ['day' => $day['day'], 'month' => $day['month'],
                'year' => $day['year'], 'type' => $day['type']];
        }
        return $rows;
    }

    public function getAllHolidays($nYear)
    {
        return array_filter($this->getRestAndWorkDays($nYear), fn($day) => $day['type'] === 'holiday');
    }

    public function getAllWorkDaysByYear($nYear)
    {
        return array_filter($this->getRestAndWorkDays($nYear), fn($day) => $day['type'] === 'workday');
    }

    public function getAllRestDaysByYear($nYear)
    {
        return array_filter($this->getRestAndWorkDays($nYear), fn($day) => $day['type'] === 'restday');
    }

    public function checkHolyDay($nDate, $includeWeekEnd = true)
    {
        if (empty($nDate)) return false;
        $date = $this->parseDate($nDate);
        if ($includeWeekEnd) return !$this->isWorkingDate($date);
        return $this->isHoliday($date->format('j'), $date->format('n'), $date->format('Y'));
    }
}
