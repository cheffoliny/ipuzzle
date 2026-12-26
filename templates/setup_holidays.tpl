<div class="ui-holidays">
    <form name="form1" id="form1" class="ui-nomenclature-heading ui-holidays-heading" onsubmit="return false;">
        <input type="hidden" name="sInfo" id="sInfo" value="">
        <input type="hidden" name="sWorkdays" id="sWorkdays" value="">
        <h1>Празнични и работни дни</h1>
        <div class="ui-holidays-controls">
            <label for="sType">Тип:</label>
            <select name="sType" id="sType">
                <option value="holiday">Празничен</option>
                <option value="restday">Неработен</option>
                <option value="workday">Работен</option>
            </select>
            <span id="legend" aria-hidden="true"></span>
        </div>
        <div class="ui-holidays-controls">
            <label for="nYear">Година:</label>
            <button type="button" class="ui-holidays-shift" data-step="-1" title="Предходна година" aria-label="Предходна година">
                <span class="ui-icon ui-icon-left" aria-hidden="true"></span>
            </button>
            <input type="text" name="nYear" id="nYear" value="{$nYear}" readonly>
            <button type="button" class="ui-holidays-shift" data-step="1" title="Следваща година" aria-label="Следваща година">
                <span class="ui-icon ui-icon-right" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn btn-xs btn-info" id="holidays-pdf" title="Печат на календара">
                <span class="ui-icon ui-icon-file-pdf" aria-hidden="true"></span> PDF
            </button>
        </div>
    </form>
    <div class="ui-year-calendar" id="holidays-calendar" role="region" aria-label="Годишен календар"></div>
</div>
<script src="js/holidays_calendar.js?version=2"></script>
