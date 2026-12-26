<?php
include_once("pdf/pdf_holidays_calendar.php");

class ApiSetupHolidays
{
    public function result(DBResponse $oResponse)
    {
        $params = Params::getAll();
        $year = $params['nYear'] ?? null;
        if (($params['api_action'] ?? '') === 'export_to_pdf') {
            (new holidaysPDF('L'))->PrintReport($year);
            return;
        }

        $holidays = new DBHolidays();
        $info = $holidays->getCalendarInfo($params);
        $workdays = [];
        for ($month = 1; $month <= 12; $month++) {
            $workdays[] = $holidays->getWorkdaysForMonth($year, $month);
        }

        $oResponse->setFormElement('form1', 'sInfo', ['value' => $info]);
        $oResponse->setFormElement('form1', 'sWorkdays', ['value' => implode('|', $workdays)]);
        $oResponse->printResponse('Празнични / Работни дни', 'holidays');
    }

    public function save(DBResponse $oResponse)
    {
        $params = Params::getAll();
        $year = $params['year'] ?? null;
        if (isset($params['nYear']) && (string)$params['nYear'] !== (string)$year) {
            throw new Exception('Годината не съвпада с избрания календар!', DBAPI_ERR_INVALID_PARAM);
        }
        (new DBHolidays())->saveDay($params['day'] ?? null, $params['month'] ?? null,
            $year, $params['sType'] ?? null);
        $oResponse->printResponse();
    }
}
