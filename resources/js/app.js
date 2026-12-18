import './bootstrap';
import { createIcons, icons } from 'lucide';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

window.Chart = Chart;
window.Swal = Swal;

const renderIcons = () => {
    createIcons({ icons });
};

window.renderLucideIcons = renderIcons;

const buildValidationContent = (messages) => {
    const unique = [...new Set(messages.map((m) => String(m ?? '').trim()).filter(Boolean))];
    if (unique.length === 0) {
        return null;
    }

    if (unique.length === 1) {
        const p = document.createElement('p');
        p.className = 'text-sm text-slate-600 leading-relaxed';
        p.textContent = unique[0];

        return p;
    }

    const ul = document.createElement('ul');
    ul.className = 'text-left text-sm text-slate-600 space-y-1.5 list-disc pl-5';
    unique.forEach((message) => {
        const li = document.createElement('li');
        li.textContent = message;
        ul.appendChild(li);
    });

    return ul;
};

const showValidationAlert = (messages, { title = 'Validasi Gagal', icon = 'warning', focusTarget = null } = {}) => {
    const content = buildValidationContent(messages);
    if (!content) {
        return;
    }

    const resolveFocusTarget = () => {
        if (focusTarget && document.contains(focusTarget)) {
            return focusTarget;
        }

        return document.querySelector('[aria-invalid="true"]');
    };

    Swal.fire({
        icon,
        title,
        html: content,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#4f46e5',
        returnFocus: false,
        customClass: {
            popup: 'rounded-2xl',
            title: 'text-lg font-bold text-slate-900',
            confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold',
        },
        didClose: () => {
            const target = resolveFocusTarget();
            if (target && typeof target.focus === 'function') {
                target.focus();
            }
        },
    });
};

window.showValidationAlert = showValidationAlert;

const showConfirmAlert = async ({
    title = 'Konfirmasi Hapus',
    text = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    confirmButtonText = 'Ya, Hapus',
    cancelButtonText = 'Batal',
    icon = 'warning',
    trigger = null,
} = {}) => {
    const result = await Swal.fire({
        icon,
        title,
        text,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        focusCancel: true,
        returnFocus: false,
        customClass: {
            popup: 'rounded-2xl',
            title: 'text-lg font-bold text-slate-900',
            confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold',
            cancelButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold',
        },
    });

    if (!result.isConfirmed && trigger && document.contains(trigger) && typeof trigger.focus === 'function') {
        trigger.focus();
    }

    return result.isConfirmed;
};

window.confirmSwal = async ({ onConfirm, ...options } = {}) => {
    const confirmed = await showConfirmAlert(options);
    if (confirmed && typeof onConfirm === 'function') {
        onConfirm();
    }
};

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.swalConfirm) {
        return;
    }

    if (form.dataset.swalConfirmed === 'true') {
        delete form.dataset.swalConfirmed;
        return;
    }

    event.preventDefault();

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    const confirmed = await showConfirmAlert({
        title: form.dataset.swalTitle || 'Konfirmasi Hapus',
        text: form.dataset.swalConfirm,
        confirmButtonText: form.dataset.swalConfirmText || 'Ya, Hapus',
        trigger: submitter,
    });

    if (confirmed) {
        form.dataset.swalConfirmed = 'true';
        form.requestSubmit(submitter);
    }
});

const getFieldLabel = (field) => {
    if (field.id) {
        const explicit = document.querySelector(`label[for="${CSS.escape(field.id)}"]`);
        if (explicit) {
            return explicit.textContent.replace(/\*/g, '').trim();
        }
    }

    const container = field.closest('div, fieldset');
    const nearbyLabel = container?.querySelector('label');
    if (nearbyLabel) {
        return nearbyLabel.textContent.replace(/\*/g, '').trim();
    }

    return '';
};

let pendingInvalidFrame = null;
let pendingInvalidForm = null;

document.addEventListener(
    'invalid',
    (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || field.offsetParent === null) {
            return;
        }

        event.preventDefault();
        field.setAttribute('aria-invalid', 'true');

        const form = field.closest('form');
        if (!form || pendingInvalidFrame !== null) {
            return;
        }

        pendingInvalidForm = form;
        pendingInvalidFrame = requestAnimationFrame(() => {
            const activeForm = pendingInvalidForm;
            pendingInvalidFrame = null;
            pendingInvalidForm = null;

            if (!activeForm || Swal.isVisible()) {
                return;
            }

            const invalidFields = Array.from(activeForm.elements).filter(
                (el) =>
                    el instanceof HTMLElement &&
                    el.offsetParent !== null &&
                    'willValidate' in el &&
                    el.willValidate &&
                    !el.validity.valid
            );

            if (invalidFields.length === 0) {
                return;
            }

            invalidFields.forEach((el) => el.setAttribute('aria-invalid', 'true'));

            const messages = invalidFields.map((el) => {
                const label = getFieldLabel(el);

                return label ? `${label}: ${el.validationMessage}` : el.validationMessage;
            });

            showValidationAlert(messages, {
                title: 'Periksa Kembali Input Anda',
                icon: 'warning',
                focusTarget: invalidFields[0],
            });
        });
    },
    true
);

const clearAriaInvalidIfValid = (event) => {
    const field = event.target;
    if (
        field instanceof HTMLElement &&
        field.hasAttribute('aria-invalid') &&
        'validity' in field &&
        field.validity.valid
    ) {
        field.removeAttribute('aria-invalid');
    }
};

document.addEventListener('input', clearAriaInvalidIfValid);
document.addEventListener('change', clearAriaInvalidIfValid);

window.addEventListener('validation-alert', (event) => {
    const detail = event.detail ?? {};
    const messages = Array.isArray(detail.messages)
        ? detail.messages
        : Array.isArray(detail[0]?.messages)
          ? detail[0].messages
          : [];

    showValidationAlert(messages, {
        title: 'Periksa Kembali Input Anda',
        icon: 'warning',
    });
});

const readInitialValidationPayload = () => {
    const payloadEl = document.getElementById('swal-validation-payload');
    if (!payloadEl) {
        return;
    }

    try {
        const payload = JSON.parse(payloadEl.textContent || '{}');
        if (Array.isArray(payload.errors) && payload.errors.length > 0) {
            showValidationAlert(payload.errors, {
                title: 'Validasi Gagal',
                icon: 'warning',
            });
        } else if (payload.error) {
            showValidationAlert([payload.error], {
                title: 'Terjadi Kesalahan',
                icon: 'error',
            });
        }
    } catch {
        // Ignore malformed payload
    }
};

document.addEventListener('DOMContentLoaded', () => {
    renderIcons();
    readInitialValidationPayload();
});
document.addEventListener('livewire:navigated', renderIcons);
document.addEventListener('livewire:initialized', () => {
    renderIcons();
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morph.updated', () => {
            requestAnimationFrame(renderIcons);
        });
    }
});
