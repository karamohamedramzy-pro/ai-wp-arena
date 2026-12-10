(function ($) {
    'use strict';

    function fieldValue(form, id) {
        var field = form.querySelector('[name="form_fields[' + id + ']"], [name="form_fields[' + id + '][]"]');
        if (!field) return '';
        if (field.type === 'file') return field.files && field.files.length ? field.files[0].name : '';
        if (field.type === 'checkbox' && !field.checked) return '';
        return (field.value || '').trim();
    }

    function formatMessage(form) {
        var labels = KhidmaRequest.labels;
        var rows = [labels.note, ''];
        [['name', labels.name], ['phone', labels.phone], ['email', labels.email], ['service', labels.service], ['message', labels.message], ['budget', labels.budget], ['attachment', 'الملف المرفق']].forEach(function (pair) {
            var value = fieldValue(form, pair[0]);
            if (value) rows.push(pair[1] + ': ' + value);
        });
        rows.push('', 'تم إرسال الطلب عبر الموقع.');
        return rows.join('\n');
    }

    // Elementor emits submit_success only after its AJAX request has completed successfully;
    // Collect Submissions is configured as an Elementor action on the server side.
    $(document).on('submit_success', '.elementor-form', function () {
        var form = this;
        var wrapper = form.closest('.elementor-widget-form') || form.parentElement;
        if (!wrapper || wrapper.querySelector('.khidma-whatsapp-result')) return;
        var result = document.createElement('div');
        result.className = 'khidma-whatsapp-result';
        result.setAttribute('role', 'status');
        var note = document.createElement('p');
        note.textContent = KhidmaRequest.number ? KhidmaRequest.labels.note : KhidmaRequest.labels.missing;
        result.appendChild(note);
        if (KhidmaRequest.number) {
            var link = document.createElement('a');
            link.className = 'kh-button kh-button--whatsapp';
            link.href = 'https://wa.me/' + encodeURIComponent(KhidmaRequest.number) + '?text=' + encodeURIComponent(formatMessage(form));
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = KhidmaRequest.labels.continue;
            result.appendChild(link);
            // Best effort only: browser popup policies may block this. The visible button remains.
            var opened = window.open(link.href, '_blank', 'noopener,noreferrer');
            if (opened) opened.opener = null;
        }
        var successMessage = wrapper.querySelector('.elementor-message-success');
        (successMessage || form).insertAdjacentElement('afterend', result);
    });

    // Preselect the requested service from ?service=slug (the field ID must be "service").
    function prefillService() {
        var params = new URLSearchParams(window.location.search);
        var slug = params.get('service') || '';
        var title = (KhidmaRequest.services && KhidmaRequest.services[slug]) || slug.replace(/-/g, ' ');
        document.querySelectorAll('.elementor-form [name="form_fields[service]"]').forEach(function (field) {
            if (field.tagName === 'SELECT') {
                // Fill the dropdown from the WordPress service catalog, retaining any placeholder.
                if (field.options.length <= 1) {
                    Object.keys(KhidmaRequest.services || {}).forEach(function (serviceSlug) {
                        var option = document.createElement('option');
                        option.value = KhidmaRequest.services[serviceSlug];
                        option.textContent = KhidmaRequest.services[serviceSlug];
                        option.dataset.slug = serviceSlug;
                        field.appendChild(option);
                    });
                }
                var desired = slug.toLowerCase();
                Array.prototype.forEach.call(field.options, function (option) {
                    if (option.value.toLowerCase() === desired || option.text.toLowerCase() === desired || option.text.toLowerCase() === title.toLowerCase() || option.dataset.slug === desired) option.selected = true;
                });
            } else if (!field.value) {
                field.value = title;
            }
        });
    }
    document.addEventListener('DOMContentLoaded', prefillService);
    $(document).on('elementor/frontend/init', prefillService);
})(jQuery);
