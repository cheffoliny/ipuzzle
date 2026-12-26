(function () {
    'use strict';

    const calendar = document.getElementById('holidays-calendar');
    const yearField = document.getElementById('nYear');
    const typeField = document.getElementById('sType');
    const months = ['Януари', 'Февруари', 'Март', 'Април', 'Май', 'Юни',
        'Юли', 'Август', 'Септември', 'Октомври', 'Ноември', 'Декември'];
    const weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Нд'];
    const types = { holiday: 'Празничен', restday: 'Неработен', workday: 'Работен' };
    const today = new Date();
    let displayedYear;

    rpc_method = 'post';

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function readDays(year) {
        const days = new Map();
        for (const record of document.getElementById('sInfo').value.split('|')) {
            const [day, month, recordYear, type, ...details] = record.split(',');
            if (type !== 'holiday' && Number(recordYear) !== year) continue;
            if (!Object.hasOwn(types, type)) continue;
            days.set(Number(month) + '-' + Number(day), { type, details: details.join(',') });
        }
        return days;
    }

    function render(year) {
        const days = readDays(year);
        const totals = document.getElementById('sWorkdays').value.split('|');
        const fragment = document.createDocumentFragment();
        const sameYear = displayedYear === year;
        const scrollTop = sameYear ? calendar.scrollTop : 0;
        const focusedId = sameYear && calendar.contains(document.activeElement) && document.activeElement.id;

        months.forEach((name, index) => {
            const month = index + 1;
            const panel = element('section', 'ui-calendar-month');
            const heading = element('h2', 'ui-calendar-month-title', name + ' ' + year);
            if (totals[index]) {
                heading.append(element('span', 'ui-calendar-total', totals[index] + ' раб. дни'));
            }
            const grid = element('div', 'ui-calendar-grid');
            weekdays.forEach(label => grid.append(element('span', 'ui-calendar-weekday', label)));

            // The save API numbers weekdays from Monday (0) through Sunday (6).
            const offset = (new Date(year, index, 1).getDay() + 6) % 7;
            const length = new Date(year, month, 0).getDate();
            for (let i = 0; i < offset; i++) grid.append(document.createElement('span'));
            for (let day = 1; day <= length; day++) {
                const weekday = (offset + day - 1) % 7;
                const key = month + '-' + day;
                const entry = days.get(key);
                const type = entry ? entry.type : (weekday >= 5 ? 'restday' : 'workday');
                const button = element('button', 'ui-calendar-day', day);
                button.type = 'button';
                button.id = 'calendar-day-' + key;
                button.dataset.dayType = type;
                button.title = day + ' ' + name + ' ' + year + ', ' + types[type];
                button.setAttribute('aria-label', button.title);
                if (entry && entry.details) button.title += '\n' + entry.details;
                if (year === today.getFullYear() && index === today.getMonth() && day === today.getDate()) {
                    button.setAttribute('aria-current', 'date');
                }
                button.addEventListener('click', () => {
                    request('save&day=' + day + '&month=' + month + '&year=' + year + '&weekday=' + weekday,
                        () => loadYear(year));
                });
                grid.append(button);
            }
            panel.append(heading, grid);
            fragment.append(panel);
        });
        calendar.replaceChildren(fragment);
        displayedYear = year;
        calendar.scrollTop = scrollTop;
        if (focusedId) document.getElementById(focusedId).focus({ preventScroll: true });
    }

    function request(action, onSuccess) {
        if (calendar.getAttribute('aria-busy') === 'true') return;
        calendar.setAttribute('aria-busy', 'true');
        rpc_on_exit = function (error) {
            rpc_on_exit = function () {};
            calendar.setAttribute('aria-busy', 'false');
            if (!error) onSuccess();
            else if (displayedYear) yearField.value = displayedYear;
        };
        loadXMLDoc2(action);
    }

    function loadYear(year) {
        if (calendar.getAttribute('aria-busy') === 'true') return;
        yearField.value = year;
        request('result', () => render(year));
    }

    function updateLegend() {
        document.getElementById('legend').dataset.dayType = typeField.value;
    }

    document.querySelectorAll('.ui-holidays-shift').forEach(button => {
        button.addEventListener('click', () => loadYear(Number(yearField.value) + Number(button.dataset.step)));
    });
    document.getElementById('holidays-pdf').addEventListener('click', () => {
        window.open('api/api_general.php?action_script=api/api_setup_holidays.php' +
            '&api_action=export_to_pdf&nYear=' + yearField.value + '&rpc_version=2', 'holidays_pdf');
    });
    typeField.addEventListener('change', updateLegend);
    updateLegend();
    loadYear(Number(yearField.value));
})();
