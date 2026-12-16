import {
    AlertCircle,
    AlertOctagon,
    AlertTriangle,
    ArrowDownLeft,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRight,
    ArrowUpRight,
    Banknote,
    BarChart3,
    Calendar,
    CalendarCheck2,
    Check,
    CheckCheck,
    CheckCircle2,
    Clock,
    ClockAlert,
    Compass,
    Copy,
    Download,
    Eye,
    ExternalLink,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    FileUp,
    Globe,
    HelpCircle,
    Inbox,
    Landmark,
    Lock,
    LogIn,
    LogOut,
    MessageSquareText,
    MinusCircle,
    Moon,
    PartyPopper,
    Pencil,
    Play,
    PlusCircle,
    Printer,
    Receipt,
    ReceiptText,
    RefreshCw,
    Search,
    Send,
    Settings2,
    ShieldCheck,
    Sparkles,
    Sun,
    Table2,
    Tag,
    Trash2,
    Upload,
    UserPlus,
    Users,
    Wallet,
    X,
    Zap,
    createIcons,
} from 'lucide';

const appIcons = {
    AlertCircle,
    AlertOctagon,
    AlertTriangle,
    ArrowDownLeft,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRight,
    ArrowUpRight,
    Banknote,
    BarChart3,
    Calendar,
    CalendarCheck2,
    Check,
    CheckCheck,
    CheckCircle2,
    Clock,
    ClockAlert,
    Compass,
    Copy,
    Download,
    Eye,
    ExternalLink,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    FileUp,
    Globe,
    HelpCircle,
    Inbox,
    Landmark,
    Lock,
    LogIn,
    LogOut,
    MessageSquareText,
    MinusCircle,
    Moon,
    PartyPopper,
    Pencil,
    Play,
    PlusCircle,
    Printer,
    Receipt,
    ReceiptText,
    RefreshCw,
    Search,
    Send,
    Settings2,
    ShieldCheck,
    Sparkles,
    Sun,
    Table2,
    Tag,
    Trash2,
    Upload,
    UserPlus,
    Users,
    Wallet,
    X,
    Zap,
};

const MONTH_SHORT_ID = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

function formatDigitsWithDots(value) {
    const digits = String(value ?? '').replace(/[^\d]/g, '');
    if (!digits) {
        return '';
    }
    return Number(digits).toLocaleString('id-ID');
}

function initRupiahInputs() {
    document.querySelectorAll('input[data-rupiah-input]').forEach((input) => {
        if (input.value) {
            input.value = formatDigitsWithDots(input.value);
        }

        input.addEventListener('input', () => {
            const digitsBeforeCursor = input.value.slice(0, input.selectionStart || 0).replace(/[^\d]/g, '').length;
            const formatted = formatDigitsWithDots(input.value);
            input.value = formatted;

            if (document.activeElement === input) {
                let pos = 0;
                let seenDigits = 0;
                while (pos < formatted.length && seenDigits < digitsBeforeCursor) {
                    if (/\d/.test(formatted[pos])) {
                        seenDigits++;
                    }
                    pos++;
                }
                input.setSelectionRange(pos, pos);
            }
        });
    });
}

function formatRupiah(value) {
    const num = Number(value) || 0;
    const prefix = num < 0 ? '-Rp ' : 'Rp ';
    return prefix + Math.abs(Math.round(num)).toLocaleString('id-ID');
}

function formatCompactRupiah(value) {
    const num = Number(value) || 0;
    if (num === 0) {
        return 'Rp 0';
    }
    const sign = num < 0 ? '-' : '';
    const abs = Math.abs(num);

    if (abs >= 1_000_000_000) {
        return `${sign}Rp ${(abs / 1_000_000_000).toFixed(1).replace('.', ',')} M`;
    }
    if (abs >= 1_000_000) {
        const jt = abs / 1_000_000;
        const formatted = jt >= 10 ? jt.toFixed(1) : jt.toFixed(2);
        return `${sign}Rp ${formatted.replace(/\.?0+$/, '').replace('.', ',')} jt`;
    }
    if (abs >= 1_000) {
        return `${sign}Rp ${Math.round(abs / 1_000).toLocaleString('id-ID')} rb`;
    }
    return `${sign}Rp ${abs.toLocaleString('id-ID')}`;
}

function formatYmLabel(ym) {
    if (!ym || !/^\d{4}-\d{2}$/.test(ym)) {
        return ym || '-';
    }
    const [year, month] = ym.split('-').map(Number);
    return `${MONTH_SHORT_ID[month - 1]} ${year}`;
}

function addMonthsToYm(ym, offset) {
    const [year, month] = ym.split('-').map(Number);
    const d = new Date(year, month - 1 + offset, 1);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    return `${y}-${m}`;
}

function announceStatus(message) {
    if (typeof document.ariaNotify === 'function') {
        try {
            document.ariaNotify(message);
            return;
        } catch {
            // Fall back to live region
        }
    }
    const announcer = document.getElementById('sr-announcer');
    if (announcer) {
        announcer.textContent = '';
        window.requestAnimationFrame(() => {
            announcer.textContent = message;
        });
    }
}

function showToast(message, tone = 'success') {
    if (!message || document.querySelector('dialog[open]')) {
        return;
    }

    const region = document.getElementById('toast-region') || document.body;
    const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
    const prevToast = document.getElementById('app-toast');
    if (prevToast) {
        window.clearTimeout(prevToast._timer);
        if (supportsPopover && prevToast.matches(':popover-open')) {
            try {
                prevToast.hidePopover();
            } catch {
                // Ignore
            }
        }
        prevToast.remove();
    }

    const toast = document.createElement('div');
    toast.id = 'app-toast';
    toast.className = `app-toast${tone === 'error' ? ' app-toast--error' : ''}`;
    if (supportsPopover) {
        toast.setAttribute('popover', 'manual');
    }

    const text = document.createElement('span');
    text.className = 'flex-1';
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'app-toast-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.textContent = '×';
    if (supportsPopover) {
        closeBtn.setAttribute('popovertarget', 'app-toast');
        closeBtn.setAttribute('popovertargetaction', 'hide');
    }

    const dismissToast = () => {
        window.clearTimeout(toast._timer);
        if (supportsPopover) {
            try {
                if (toast.matches(':popover-open')) {
                    toast.hidePopover();
                }
            } catch {
                // Ignore
            }
        }
        toast.classList.remove('is-open');
        window.setTimeout(() => toast.remove(), 220);
    };

    closeBtn.addEventListener('click', dismissToast);
    toast.appendChild(text);
    toast.appendChild(closeBtn);
    region.appendChild(toast);

    if (supportsPopover) {
        try {
            toast.showPopover();
        } catch {
            toast.classList.add('is-open');
        }
    } else {
        window.requestAnimationFrame(() => toast.classList.add('is-open'));
    }

    announceStatus(message);

    const scheduleDismiss = (ms = 4200) => {
        window.clearTimeout(toast._timer);
        toast._timer = window.setTimeout(() => {
            if (toast.contains(document.activeElement) || toast.matches(':hover')) {
                scheduleDismiss(2000);
                return;
            }
            dismissToast();
        }, ms);
    };

    toast.addEventListener('mouseenter', () => window.clearTimeout(toast._timer));
    toast.addEventListener('mouseleave', () => scheduleDismiss(2200));
    toast.addEventListener('focusin', () => window.clearTimeout(toast._timer));
    toast.addEventListener('focusout', () => scheduleDismiss(2200));

    scheduleDismiss(4200);
}

const SCROLL_MEMORY_KEY = 'lokaipl:scroll-restore';
let lastInteractedRowId = null;

function saveScrollState(rowId = null) {
    try {
        sessionStorage.setItem(
            SCROLL_MEMORY_KEY,
            JSON.stringify({
                path: window.location.pathname,
                scrollY: Math.round(window.scrollY || 0),
                rowId: rowId || lastInteractedRowId || null,
                ts: Date.now(),
            }),
        );
    } catch {
        // Ignore storage errors
    }
}

function initScrollAndRowMemory() {
    document.addEventListener(
        'click',
        (e) => {
            const row = e.target.closest('[data-row-id]');
            if (row) {
                lastInteractedRowId = row.getAttribute('data-row-id');
            }
        },
        true,
    );

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || form.id === 'form-confirm-delete') {
            return;
        }
        const row = form.closest('[data-row-id]');
        saveScrollState(row ? row.getAttribute('data-row-id') : lastInteractedRowId);
    });

    try {
        const raw = sessionStorage.getItem(SCROLL_MEMORY_KEY);
        if (!raw) {
            return;
        }
        sessionStorage.removeItem(SCROLL_MEMORY_KEY);
        const saved = JSON.parse(raw);
        if (!saved || saved.path !== window.location.pathname || Date.now() - Number(saved.ts || 0) > 20000) {
            return;
        }

        const restore = () => {
            if (Number.isFinite(saved.scrollY) && saved.scrollY > 0) {
                window.scrollTo({ top: saved.scrollY, behavior: 'instant' });
            }
            if (saved.rowId) {
                const targetRow = document.querySelector(`[data-row-id="${CSS.escape(saved.rowId)}"]`);
                if (targetRow) {
                    const rect = targetRow.getBoundingClientRect();
                    if (rect.top < 72 || rect.bottom > window.innerHeight - 60) {
                        targetRow.scrollIntoView({ behavior: 'instant', block: 'center' });
                    }
                    targetRow.classList.add('row-highlight-pulse');
                    window.setTimeout(() => targetRow.classList.remove('row-highlight-pulse'), 1800);
                }
            }
        };

        window.requestAnimationFrame(() => window.requestAnimationFrame(restore));
    } catch {
        // Ignore parse/storage errors
    }
}

const activeDeleteContext = {
    rows: [],
    returnToDialog: null,
    bulkContainer: null,
    extraIds: [],
};

function initDialogs() {
    const supportsClosedBy = 'closedBy' in HTMLDialogElement.prototype;

    document.querySelectorAll('dialog').forEach((dialog) => {
        if (!supportsClosedBy && dialog.getAttribute('closedby') === 'any') {
            let pressedOutside = false;
            const isOutside = (e) => {
                const r = dialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = isOutside(e);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e)) {
                    dialog.close();
                }
            });
        }

        dialog.querySelectorAll('[data-close-dialog]').forEach((btn) => {
            btn.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
            dialog.querySelectorAll('select[id]').forEach((sel) => {
                sel.dispatchEvent(new CustomEvent('combobox:close'));
            });
        });
    });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-open-dialog]');
        if (!trigger) {
            return;
        }
        const targetId = trigger.getAttribute('data-open-dialog');
        const dialog = document.getElementById(targetId);
        if (!dialog || dialog.open) {
            return;
        }

        // Prevent awkward stacked modal backdrops (e.g. delete confirmation triggered inside category manager)
        document.querySelectorAll('dialog[open]').forEach((openDialog) => {
            if (openDialog !== dialog) {
                openDialog.close();
            }
        });

        if (targetId === 'modal-payment') {
            populatePaymentModalFromTrigger(trigger);
        } else if (targetId === 'modal-edit-payment') {
            populateEditPaymentModal(trigger);
        } else if (targetId === 'modal-edit-expense') {
            populateEditExpenseModal(trigger);
        } else if (targetId === 'modal-edit-resident') {
            populateEditResidentModal(trigger);
        } else if (targetId === 'modal-confirm-delete') {
            populateConfirmDeleteModal(trigger);
        }

        dialog.showModal();

        const scrollBody = dialog.querySelector(':scope > form:not(.hidden), :scope > .modal-scroll-body');
        if (scrollBody) {
            scrollBody.scrollTop = 0;
        }
    });
}

function populateConfirmDeleteModal(trigger) {
    const form = document.getElementById('form-confirm-delete');
    const desc = document.getElementById('confirm-delete-desc');
    const errBox = document.getElementById('confirm-delete-error');
    const extraInputs = document.getElementById('confirm-delete-extra-inputs');
    if (!form) {
        return;
    }

    if (errBox) {
        errBox.hidden = true;
        errBox.textContent = '';
    }
    if (extraInputs) {
        extraInputs.innerHTML = '';
    }

    const rowEl = trigger.closest('[data-deletable-item], tr');
    activeDeleteContext.rows = rowEl ? [rowEl] : [];
    activeDeleteContext.returnToDialog = trigger.closest('dialog');
    activeDeleteContext.bulkContainer = null;
    activeDeleteContext.extraIds = [];

    form.action = trigger.getAttribute('data-delete-action') || '';
    const itemName = trigger.getAttribute('data-delete-label') || 'data ini';
    if (desc) {
        desc.textContent = `Apakah Anda yakin ingin menghapus ${itemName}? Tindakan ini tidak dapat dibatalkan.`;
    }
}

function openBulkConfirmDelete({ action, label, rows, ids, container }) {
    const dialog = document.getElementById('modal-confirm-delete');
    const form = document.getElementById('form-confirm-delete');
    const desc = document.getElementById('confirm-delete-desc');
    const errBox = document.getElementById('confirm-delete-error');
    const extraInputs = document.getElementById('confirm-delete-extra-inputs');
    if (!dialog || !form) {
        return;
    }

    if (errBox) {
        errBox.hidden = true;
        errBox.textContent = '';
    }
    if (extraInputs) {
        extraInputs.innerHTML = '';
        ids.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = String(id);
            extraInputs.appendChild(input);
        });
    }

    activeDeleteContext.rows = rows;
    activeDeleteContext.returnToDialog = null;
    activeDeleteContext.bulkContainer = container;
    activeDeleteContext.extraIds = ids;

    form.action = action;
    if (desc) {
        desc.textContent = `Apakah Anda yakin ingin menghapus ${label}? Tindakan ini tidak dapat dibatalkan.`;
    }
    dialog.showModal();
}

function updateLiveStatCounters(data) {
    const deletedCount = Number(data.deleted_count || 0);
    const deletedAmount = Number(data.deleted_amount || 0);
    const deletedMonths = Number(data.deleted_months_count || 0);

    if (deletedAmount > 0) {
        document.querySelectorAll('[data-live-total-amount]').forEach((el) => {
            const cur = Number(el.getAttribute('data-live-total-amount') || 0);
            const next = Math.max(0, cur - deletedAmount);
            el.setAttribute('data-live-total-amount', String(next));
            el.textContent = formatRupiah(next);
        });
    }

    if (deletedCount > 0) {
        document.querySelectorAll('[data-live-transfer-count], [data-live-total-count]').forEach((el) => {
            const attr = el.hasAttribute('data-live-transfer-count')
                ? 'data-live-transfer-count'
                : 'data-live-total-count';
            const cur = Number(el.getAttribute(attr) || 0);
            const next = Math.max(0, cur - deletedCount);
            el.setAttribute(attr, String(next));
            el.textContent = new Intl.NumberFormat('id-ID').format(next);
        });

        document.querySelectorAll('[data-live-range-shown]').forEach((el) => {
            const curShown = Number(el.getAttribute('data-live-range-shown') || 0);
            const curTotal = Number(el.getAttribute('data-live-range-total') || 0);
            const nextShown = Math.max(0, curShown - deletedCount);
            const nextTotal = Math.max(0, curTotal - deletedCount);
            const label = el.getAttribute('data-live-range-label') || 'data';
            el.setAttribute('data-live-range-shown', String(nextShown));
            el.setAttribute('data-live-range-total', String(nextTotal));
            el.textContent = `Menampilkan ${nextShown} dari ${nextTotal} ${label}`;
        });
    }

    if (deletedMonths > 0) {
        document.querySelectorAll('[data-live-months-count]').forEach((el) => {
            const cur = Number(el.getAttribute('data-live-months-count') || 0);
            const next = Math.max(0, cur - deletedMonths);
            el.setAttribute('data-live-months-count', String(next));
            el.textContent = new Intl.NumberFormat('id-ID').format(next);
        });
    }
}

function initAjaxConfirmDelete() {
    const dialog = document.getElementById('modal-confirm-delete');
    const form = document.getElementById('form-confirm-delete');
    const submitBtn = document.getElementById('confirm-delete-submit');
    const submitLabel = document.getElementById('confirm-delete-submit-label');
    const errBox = document.getElementById('confirm-delete-error');
    if (!dialog || !form) {
        return;
    }

    let isDeleting = false;

    form.addEventListener('submit', async (e) => {
        if (activeDeleteContext.rows.length === 0) {
            return;
        }
        e.preventDefault();
        if (isDeleting) {
            return;
        }

        isDeleting = true;
        if (submitBtn) {
            submitBtn.disabled = true;
        }
        if (submitLabel) {
            submitLabel.textContent = 'Menghapus...';
        }
        if (errBox) {
            errBox.hidden = true;
            errBox.textContent = '';
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                // Server returned non-JSON redirect fallback — reload preserving scroll
                saveScrollState();
                window.location.reload();
                return;
            }

            const data = await response.json();
            if (!response.ok || data.ok === false) {
                const msg = data.message || 'Gagal menghapus data. Silakan coba lagi.';
                if (errBox) {
                    errBox.textContent = msg;
                    errBox.hidden = false;
                }
                return;
            }

            const rowsToRemove = activeDeleteContext.rows.filter((el) => el && el.isConnected);
            const returnDialog = activeDeleteContext.returnToDialog;
            const bulkContainer = activeDeleteContext.bulkContainer;
            const firstRow = rowsToRemove[0] || null;
            const tbody = firstRow && firstRow.tagName === 'TR' ? firstRow.closest('tbody') : null;

            // Find smart next/previous focus target BEFORE removing rows so user stays right at row #49/#48!
            let nextFocusTarget = null;
            if (firstRow && !returnDialog) {
                const rowSet = new Set(rowsToRemove);
                let cursor = firstRow.nextElementSibling;
                while (cursor && rowSet.has(cursor)) {
                    cursor = cursor.nextElementSibling;
                }
                if (!cursor) {
                    cursor = firstRow.previousElementSibling;
                    while (cursor && rowSet.has(cursor)) {
                        cursor = cursor.previousElementSibling;
                    }
                }
                if (cursor) {
                    nextFocusTarget = cursor.querySelector('button, a, input');
                }
            }

            dialog.close();

            rowsToRemove.forEach((row) => row.classList.add('is-removing'));
            updateLiveStatCounters(data);

            const finishRemoval = () => {
                rowsToRemove.forEach((row) => row.remove());

                if (bulkContainer) {
                    bulkContainer.dispatchEvent(new CustomEvent('bulk:sync'));
                } else {
                    document.querySelectorAll('[data-bulk-container]').forEach((c) => c.dispatchEvent(new CustomEvent('bulk:sync')));
                }

                // If paginated table now has 0 rows on page > 1, step back cleanly to previous page keeping filters
                if (tbody) {
                    const remainingRows = tbody.querySelectorAll('tr[data-deletable-item]').length;
                    if (remainingRows === 0) {
                        const url = new URL(window.location.href);
                        const page = Number(url.searchParams.get('page') || 1);
                        if (page > 1) {
                            url.searchParams.set('page', String(page - 1));
                            window.location.href = url.toString();
                            return;
                        }
                        const colCount = tbody.closest('table')?.querySelectorAll('thead th').length || 6;
                        const emptyRow = document.createElement('tr');
                        emptyRow.innerHTML = `<td colspan="${colCount}" class="py-12 text-center text-sm text-[#52606D]">Semua data pada tampilan ini telah dihapus.</td>`;
                        tbody.appendChild(emptyRow);
                    }
                }

                if (returnDialog && !returnDialog.open) {
                    returnDialog.showModal();
                } else if (nextFocusTarget && nextFocusTarget.isConnected) {
                    nextFocusTarget.focus({ preventScroll: true });
                }

                showToast(data.message || 'Data berhasil dihapus.', 'success');
            };

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.setTimeout(finishRemoval, prefersReduced ? 0 : 170);
        } catch {
            if (errBox) {
                errBox.textContent = 'Koneksi terputus saat menghapus data. Periksa jaringan lalu coba lagi.';
                errBox.hidden = false;
            }
        } finally {
            isDeleting = false;
            if (submitBtn) {
                submitBtn.disabled = false;
            }
            if (submitLabel) {
                submitLabel.textContent = 'Ya, Hapus';
            }
        }
    });
}

function initBulkSelection() {
    document.querySelectorAll('[data-bulk-container]').forEach((container) => {
        const selectAll = container.querySelector('[data-bulk-select-all]');
        const bar = document.querySelector('[data-bulk-bar]');
        const countEl = bar ? bar.querySelector('[data-bulk-count]') : null;
        const clearBtn = bar ? bar.querySelector('[data-bulk-clear]') : null;
        const deleteTrigger = bar ? bar.querySelector('[data-bulk-delete-trigger]') : null;
        const action = container.getAttribute('data-bulk-delete-action') || '';
        const entityLabel = container.getAttribute('data-bulk-entity-label') || 'data';

        if (!bar || !action) {
            return;
        }

        let lastCheckedIdx = null;
        const getCheckboxes = () => Array.from(container.querySelectorAll('input[data-bulk-item]'));

        const syncBar = () => {
            const boxes = getCheckboxes();
            const checked = boxes.filter((b) => b.checked);
            if (countEl) {
                countEl.textContent = String(checked.length);
            }
            bar.hidden = checked.length === 0;
            if (selectAll) {
                selectAll.checked = boxes.length > 0 && checked.length === boxes.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < boxes.length;
            }
        };

        container.addEventListener('change', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLInputElement)) {
                return;
            }
            if (target === selectAll) {
                getCheckboxes().forEach((b) => {
                    b.checked = selectAll.checked;
                });
                syncBar();
            } else if (target.hasAttribute('data-bulk-item')) {
                syncBar();
            }
        });

        // Support Shift+Click range selection for power-user bulk cleanup!
        container.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLInputElement) || !target.hasAttribute('data-bulk-item')) {
                return;
            }
            const boxes = getCheckboxes();
            const idx = boxes.indexOf(target);
            if (e.shiftKey && lastCheckedIdx !== null && lastCheckedIdx !== idx && idx !== -1) {
                const [start, end] = idx > lastCheckedIdx ? [lastCheckedIdx, idx] : [idx, lastCheckedIdx];
                for (let i = start; i <= end; i++) {
                    boxes[i].checked = target.checked;
                }
                syncBar();
            }
            lastCheckedIdx = idx;
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                getCheckboxes().forEach((b) => {
                    b.checked = false;
                });
                lastCheckedIdx = null;
                syncBar();
            });
        }

        if (deleteTrigger) {
            deleteTrigger.addEventListener('click', () => {
                const checked = getCheckboxes().filter((b) => b.checked);
                if (checked.length === 0) {
                    return;
                }
                const ids = checked.map((b) => b.value);
                const rows = checked.map((b) => b.closest('tr[data-deletable-item]')).filter(Boolean);
                openBulkConfirmDelete({
                    action,
                    label: `${ids.length} ${entityLabel} terpilih`,
                    rows,
                    ids,
                    container,
                });
            });
        }

        container.addEventListener('bulk:sync', syncBar);
        syncBar();
    });
}

function initQuickBatchForms() {
    const configs = [
        {
            dialogId: 'modal-expense',
            formId: 'form-expense-create',
            saveBtnId: 'exp-save-continue-btn',
            saveLabelId: 'exp-save-continue-label',
            submitBtnId: 'exp-submit-btn',
            closeBtnId: 'exp-close-btn',
            feedbackId: 'exp-batch-feedback',
            clearFields: ['exp-title', 'exp-amount', 'exp-vendor', 'exp-notes'],
            focusField: 'exp-title',
            itemUnitLabel: 'pengeluaran',
            getAmount: (data) => Number(data?.expense?.amount || 0),
        },
        {
            dialogId: 'modal-create-resident',
            formId: 'form-resident-create',
            saveBtnId: 'res-save-continue-btn',
            saveLabelId: 'res-save-continue-label',
            submitBtnId: 'res-submit-btn',
            closeBtnId: 'res-close-btn',
            feedbackId: 'res-batch-feedback',
            clearFields: ['new-res-unit', 'new-res-payment-code', 'new-res-name', 'new-res-phone', 'new-res-notes'],
            focusField: 'new-res-unit',
            itemUnitLabel: 'unit warga',
            getAmount: () => 0,
        },
        {
            dialogId: 'modal-internal-transfer',
            formId: 'form-internal-transfer-create',
            saveBtnId: 'trf-save-continue-btn',
            saveLabelId: 'trf-save-continue-label',
            submitBtnId: 'trf-submit-btn',
            closeBtnId: 'trf-close-btn',
            feedbackId: 'trf-batch-feedback',
            clearFields: ['trf-amount', 'trf-notes'],
            focusField: 'trf-amount',
            itemUnitLabel: 'mutasi internal',
            getAmount: (data) => Number(data?.transfer?.amount || 0),
        },
    ];

    configs.forEach((cfg) => {
        const dialog = document.getElementById(cfg.dialogId);
        const form = document.getElementById(cfg.formId);
        const saveBtn = document.getElementById(cfg.saveBtnId);
        const saveLabel = document.getElementById(cfg.saveLabelId);
        const submitBtn = document.getElementById(cfg.submitBtnId);
        const closeBtn = document.getElementById(cfg.closeBtnId);
        const feedbackBox = document.getElementById(cfg.feedbackId);

        if (!dialog || !form || !saveBtn) {
            return;
        }

        let sessionCount = 0;
        let sessionTotal = 0;
        let isSubmitting = false;

        const showFeedback = (type, title, detail = '') => {
            if (!feedbackBox) {
                return;
            }
            feedbackBox.hidden = false;
            feedbackBox.className =
                type === 'error'
                    ? 'rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs text-[#B91C1C]'
                    : 'rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#047857]';
            feedbackBox.textContent = '';
            const titleP = document.createElement('p');
            titleP.className = 'font-bold';
            titleP.textContent = title;
            feedbackBox.appendChild(titleP);
            if (detail) {
                const detailP = document.createElement('p');
                detailP.className = 'mt-0.5 opacity-90';
                detailP.textContent = detail;
                feedbackBox.appendChild(detailP);
            }
        };

        const handleBatchSave = async () => {
            if (isSubmitting) {
                return;
            }
            if (!form.reportValidity()) {
                return;
            }

            isSubmitting = true;
            saveBtn.disabled = true;
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            if (saveLabel) {
                saveLabel.textContent = 'Menyimpan...';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : data?.message;
                    showFeedback('error', 'Gagal menyimpan data.', firstErr || 'Periksa kembali isian formulir.');
                    return;
                }

                sessionCount += 1;
                sessionTotal += cfg.getAmount(data);

                const summaryDetail =
                    sessionTotal > 0
                        ? `Total sesi ini: ${sessionCount} ${cfg.itemUnitLabel} (${formatRupiah(sessionTotal)}). Lanjut input data berikutnya atau klik "Selesai (${sessionCount})".`
                        : `Total sesi ini: ${sessionCount} ${cfg.itemUnitLabel} tersimpan. Lanjut input data berikutnya atau klik "Selesai (${sessionCount})".`;

                showFeedback('success', data.message || 'Data berhasil disimpan.', summaryDetail);

                if (closeBtn) {
                    closeBtn.textContent = `Selesai (${sessionCount})`;
                }

                // Clear only per-item fields; keep date/category/block/fee sticky for fast bulk entry!
                cfg.clearFields.forEach((fieldId) => {
                    const input = document.getElementById(fieldId);
                    if (input) {
                        input.value = '';
                    }
                });

                const nextFocus = document.getElementById(cfg.focusField);
                if (nextFocus) {
                    nextFocus.focus();
                }
            } catch {
                showFeedback('error', 'Koneksi terputus saat menyimpan.', 'Pastikan koneksi internet aktif lalu coba lagi.');
            } finally {
                isSubmitting = false;
                saveBtn.disabled = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
                if (saveLabel) {
                    saveLabel.textContent = 'Simpan & Lanjut';
                }
            }
        };

        saveBtn.addEventListener('click', handleBatchSave);
        form.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                handleBatchSave();
            }
        });

        dialog.addEventListener('close', () => {
            if (sessionCount > 0) {
                saveScrollState();
                window.location.reload();
            }
        });
    });
}

function computeSuggestedPromoDiscount(monthsCount, amountPerMonth) {
    const form = document.getElementById('form-payment-create');
    if (!form || amountPerMonth <= 0) {
        return 0;
    }
    const promo6Pct = Number(form.dataset.promo6mPct || 0);
    const promo12Free = Number(form.dataset.promo12mFree || 0);

    if (monthsCount >= 24 && promo12Free > 0) {
        return Math.min(amountPerMonth * monthsCount, amountPerMonth * promo12Free * 2);
    }
    if (monthsCount >= 12 && promo12Free > 0) {
        return Math.min(amountPerMonth * monthsCount, amountPerMonth * promo12Free);
    }
    if (monthsCount >= 6 && promo6Pct > 0) {
        return Math.round((amountPerMonth * monthsCount * promo6Pct) / 100);
    }
    return 0;
}

function getSelectedMonthsCount() {
    const input = document.getElementById('pay-months-count');
    if (!input) {
        return 1;
    }
    const parsed = parseInt(String(input.value || '1'), 10);
    if (Number.isNaN(parsed) || parsed < 1) {
        return 1;
    }
    return Math.min(parsed, 60);
}

function setMonthsCountValue(count, triggerPromo = true) {
    const input = document.getElementById('pay-months-count');
    const clamped = Math.min(Math.max(parseInt(String(count || 1), 10) || 1, 1), 60);
    if (input) {
        input.value = String(clamped);
    }
    syncMonthPresetButtons(clamped);
    if (triggerPromo) {
        applyAutoPromoDiscount();
    }
    updatePaymentPreview();
}

function syncMonthPresetButtons(currentCount) {
    document.querySelectorAll('[data-months-preset]').forEach((btn) => {
        const presetVal = Number(btn.getAttribute('data-months-preset') || 0);
        btn.setAttribute('aria-pressed', String(presetVal === currentCount));
    });
}

function applyAutoPromoDiscount() {
    const amountInput = document.getElementById('pay-amount');
    const discountInput = document.getElementById('pay-discount');
    if (!amountInput || !discountInput) {
        return;
    }
    const monthsCount = getSelectedMonthsCount();
    const rawAmount = Number(String(amountInput.value).replace(/[^\d]/g, '')) || 0;
    const suggested = computeSuggestedPromoDiscount(monthsCount, rawAmount);
    discountInput.value = formatDigitsWithDots(String(suggested));
}

function populatePaymentModalFromTrigger(trigger) {
    const select = document.getElementById('pay-resident-id');
    const monthInput = document.getElementById('pay-billing-month');
    const amountInput = document.getElementById('pay-amount');
    const discountInput = document.getElementById('pay-discount');
    const extraFundInput = document.getElementById('pay-extra-fund');
    const refInput = document.getElementById('pay-ref');
    const notesInput = document.getElementById('pay-notes');
    const feedbackBox = document.getElementById('pay-batch-feedback');
    const residentHint = document.getElementById('pay-resident-hint');

    if (!select) {
        return;
    }

    const residentId = trigger.getAttribute('data-resident-id');
    const startMonth = trigger.getAttribute('data-start-month');
    const fee = trigger.getAttribute('data-fee');
    const suggestedMonths = trigger.getAttribute('data-months-count');

    if (feedbackBox) {
        feedbackBox.hidden = true;
    }
    if (refInput) {
        refInput.value = '';
    }
    if (notesInput) {
        notesInput.value = '';
    }

    if (residentId) {
        select.value = residentId;
    } else {
        select.value = '';
        if (residentHint) {
            residentHint.textContent = 'Ketik nomor rumah atau nama warga untuk mencari cepat, atau klik kolom untuk memilih dari daftar.';
        }
    }
    select.dispatchEvent(new CustomEvent('combobox:sync'));
    select.dispatchEvent(new CustomEvent('combobox:close'));

    if (monthInput) {
        monthInput.value = startMonth || monthInput.getAttribute('data-default-month') || monthInput.defaultValue || '';
    }
    if (amountInput) {
        const defaultFee = amountInput.getAttribute('data-default-fee') || amountInput.defaultValue || '200000';
        amountInput.value = formatDigitsWithDots(fee || defaultFee);
    }
    const targetMonths = suggestedMonths ? Math.min(Math.max(Number(suggestedMonths), 1), 60) : 1;
    const monthsCountInput = document.getElementById('pay-months-count');
    if (monthsCountInput) {
        monthsCountInput.value = String(targetMonths);
    }
    syncMonthPresetButtons(targetMonths);
    if (extraFundInput) {
        extraFundInput.value = '0';
    }
    if (discountInput) {
        applyAutoPromoDiscount();
    }

    updatePaymentPreview();
}

function updatePaymentPreview() {
    const select = document.getElementById('pay-resident-id');
    const monthInput = document.getElementById('pay-billing-month');
    const amountInput = document.getElementById('pay-amount');
    const discountInput = document.getElementById('pay-discount');
    const extraFundInput = document.getElementById('pay-extra-fund');
    const summaryBox = document.getElementById('pay-live-summary');
    const residentHint = document.getElementById('pay-resident-hint');
    const submitBtn = document.getElementById('pay-submit-btn');

    if (!select || !monthInput || !amountInput) {
        return;
    }

    const selectedOpt = select.options[select.selectedIndex];
    const monthsCount = getSelectedMonthsCount();
    syncMonthPresetButtons(monthsCount);
    const rawAmount = Number(String(amountInput.value).replace(/[^\d]/g, '')) || 0;
    const grossIpl = rawAmount * monthsCount;
    const rawDiscount = discountInput ? Number(String(discountInput.value).replace(/[^\d]/g, '')) || 0 : 0;
    const clampedDiscount = Math.min(Math.max(rawDiscount, 0), grossIpl);
    const rawExtra = extraFundInput ? Number(String(extraFundInput.value).replace(/[^\d]/g, '')) || 0 : 0;
    const netIpl = Math.max(0, grossIpl - clampedDiscount);
    const total = netIpl + rawExtra;

    if (selectedOpt && selectedOpt.value && residentHint) {
        const lastPaid = selectedOpt.getAttribute('data-last-paid') || 'Belum pernah';
        const unpaidCount = Number(selectedOpt.getAttribute('data-unpaid-count') || 0);
        const unpaidLabels = selectedOpt.getAttribute('data-unpaid-labels') || '';

        if (unpaidCount > 0) {
            residentHint.innerHTML = `<span class="text-[#EA580C] font-semibold">Tunggakan ${unpaidCount} bln</span> (${unpaidLabels}) · Terakhir bayar: <strong>${lastPaid}</strong>`;
        } else {
            residentHint.innerHTML = `<span class="text-[#059669] font-semibold">Lunas bulan ini</span> · Terakhir bayar: <strong>${lastPaid}</strong> (bayar di muka)`;
        }
    }

    if (summaryBox && monthInput.value) {
        const monthsList = [];
        for (let i = 0; i < monthsCount; i++) {
            monthsList.push(formatYmLabel(addMonthsToYm(monthInput.value, i)));
        }
        const detailLines = [];
        if (clampedDiscount > 0 || rawExtra > 0) {
            detailLines.push(
                `<div class="flex items-center justify-between text-[11px] text-[#52606D]"><span>Tarif IPL normal (${monthsCount} bln)</span><span class="font-numeric font-semibold">${formatRupiah(grossIpl)}</span></div>`,
            );
        }
        if (clampedDiscount > 0) {
            detailLines.push(
                `<div class="flex items-center justify-between text-[11px] text-[#059669]"><span>Diskon promo bayar di muka</span><span class="font-numeric font-bold">-${formatRupiah(clampedDiscount)}</span></div>`,
            );
        }
        if (rawExtra > 0) {
            detailLines.push(
                `<div class="flex items-center justify-between text-[11px] text-[#0369A1]"><span>Dana Pengembangan / Setoran Lebih</span><span class="font-numeric font-bold">+${formatRupiah(rawExtra)}</span></div>`,
            );
        }
        const breakdownHtml =
            detailLines.length > 0 ? `<div class="mt-2 pt-2 border-t border-[#A7F3D0]/80 space-y-1">${detailLines.join('')}</div>` : '';

        summaryBox.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#52606D]">Total Diterima (${monthsCount} Bln)</span>
                <span class="font-numeric text-lg font-bold text-[#047857]">${formatRupiah(total)}</span>
            </div>
            <p class="mt-1 text-xs text-[#52606D]">${monthsList.length > 6 ? `${monthsList[0]} s/d ${monthsList[monthsList.length - 1]} (${monthsCount} bulan)` : monthsList.join(' · ')}</p>
            ${breakdownHtml}
        `;
    }

    if (submitBtn) {
        submitBtn.textContent = 'Simpan & Tutup';
    }
    const saveContinueLabel = document.getElementById('pay-save-continue-label');
    if (saveContinueLabel) {
        saveContinueLabel.textContent = total > 0 ? `Simpan & Lanjut · ${formatRupiah(total)}` : 'Simpan & Lanjut';
    }
}

function initPaymentFormReactivity() {
    const dialog = document.getElementById('modal-payment');
    const form = document.getElementById('form-payment-create');
    const select = document.getElementById('pay-resident-id');
    const monthInput = document.getElementById('pay-billing-month');
    const amountInput = document.getElementById('pay-amount');
    const discountInput = document.getElementById('pay-discount');
    const extraFundInput = document.getElementById('pay-extra-fund');
    const refInput = document.getElementById('pay-ref');
    const notesInput = document.getElementById('pay-notes');
    const saveContinueBtn = document.getElementById('pay-save-continue-btn');
    const submitBtn = document.getElementById('pay-submit-btn');
    const closeBtn = document.getElementById('pay-close-btn');
    const feedbackBox = document.getElementById('pay-batch-feedback');
    const residentHint = document.getElementById('pay-resident-hint');

    if (!select) {
        return;
    }

    let sessionSavedCount = 0;
    let sessionSavedTotal = 0;
    let isSubmittingBatch = false;

    const showBatchFeedback = (type, headline, detail = '') => {
        if (!feedbackBox) {
            return;
        }
        const esc = (s) =>
            String(s).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

        feedbackBox.hidden = false;
        if (type === 'error') {
            feedbackBox.setAttribute('role', 'alert');
            feedbackBox.className = 'rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs text-[#B91C1C]';
        } else {
            feedbackBox.setAttribute('role', 'status');
            feedbackBox.className = 'rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#047857]';
        }
        feedbackBox.innerHTML = `<p class="font-bold">${esc(headline)}</p>${detail ? `<p class="mt-0.5 opacity-90">${esc(detail)}</p>` : ''}`;
    };

    const handleSaveAndContinue = async () => {
        if (!form || isSubmittingBatch) {
            return;
        }
        if (!select.value) {
            showBatchFeedback('error', 'Pilih warga / unit rumah terlebih dahulu.', 'Ketik nomor rumah atau nama warga di kolom pencarian di bawah.');
            const searchInput = document.getElementById('pay-resident-search');
            if (searchInput) {
                searchInput.focus();
            }
            return;
        }
        if (!form.reportValidity()) {
            return;
        }

        isSubmittingBatch = true;
        if (saveContinueBtn) {
            saveContinueBtn.disabled = true;
            saveContinueBtn.classList.add('opacity-70');
        }
        if (submitBtn) {
            submitBtn.disabled = true;
        }
        const labelEl = document.getElementById('pay-save-continue-label');
        const prevLabel = labelEl ? labelEl.textContent : '';
        if (labelEl) {
            labelEl.textContent = 'Menyimpan...';
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const payload = await res.json().catch(() => ({}));

            if (!res.ok) {
                const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                showBatchFeedback('error', firstErr || payload?.message || 'Gagal menyimpan pembayaran. Periksa kembali isian formulir.');
                return;
            }

            sessionSavedCount += 1;
            sessionSavedTotal += Number(payload.total_amount || 0);

            // Live-update resident option in searchable combobox so it immediately shows updated status
            if (payload.resident) {
                const opt = Array.from(select.options).find((o) => Number(o.value) === Number(payload.resident.id));
                if (opt) {
                    opt.setAttribute('data-next-month', payload.resident.next_payable_month || '');
                    opt.setAttribute('data-last-paid', payload.resident.effective_last_paid_label || '');
                    opt.setAttribute('data-unpaid-count', String(payload.resident.unpaid_count ?? 0));
                    opt.setAttribute('data-unpaid-labels', (payload.resident.compact_arrears_badges || []).join(', '));
                }
                select.dispatchEvent(
                    new CustomEvent('combobox:refresh-option', {
                        detail: {
                            value: String(payload.resident.id),
                            unpaidCount: Number(payload.resident.unpaid_count ?? 0),
                        },
                    }),
                );
            }

            showBatchFeedback(
                'success',
                `Tersimpan ${sessionSavedCount} warga · Total sesi ${formatRupiah(sessionSavedTotal)}`,
                payload.message || 'Pembayaran berhasil dicatat. Silakan ketik nomor rumah berikutnya.',
            );

            if (closeBtn) {
                closeBtn.textContent = `Selesai (${sessionSavedCount} tersimpan)`;
            }

            // Reset per-resident fields while keeping Tanggal Bayar & Metode Pembayaran sticky!
            select.value = '';
            select.dispatchEvent(new CustomEvent('combobox:sync'));
            const monthsCountInput = document.getElementById('pay-months-count');
            if (monthsCountInput) {
                monthsCountInput.value = '1';
            }
            syncMonthPresetButtons(1);
            if (discountInput) {
                discountInput.value = '0';
            }
            if (extraFundInput) {
                extraFundInput.value = '0';
            }
            if (refInput) {
                refInput.value = '';
            }
            if (notesInput) {
                notesInput.value = '';
            }
            if (residentHint) {
                residentHint.textContent = 'Ketik nomor rumah atau nama warga berikutnya — Tanggal & Metode Bayar tetap tersimpan.';
            }

            updatePaymentPreview();

            // Auto-focus resident search box for instant next entry
            const searchInput = document.getElementById('pay-resident-search');
            if (searchInput) {
                searchInput.focus();
            }
        } catch {
            showBatchFeedback('error', 'Koneksi terputus saat menyimpan pembayaran. Silakan coba lagi.');
        } finally {
            isSubmittingBatch = false;
            if (saveContinueBtn) {
                saveContinueBtn.disabled = false;
                saveContinueBtn.classList.remove('opacity-70');
            }
            if (submitBtn) {
                submitBtn.disabled = false;
            }
            if (labelEl && labelEl.textContent === 'Menyimpan...') {
                labelEl.textContent = prevLabel || 'Simpan & Lanjut';
            }
        }
    };

    if (saveContinueBtn) {
        saveContinueBtn.addEventListener('click', handleSaveAndContinue);
    }

    if (form) {
        form.addEventListener('submit', (e) => {
            if (!select.value) {
                e.preventDefault();
                showBatchFeedback('error', 'Pilih warga / unit rumah terlebih dahulu.', 'Ketik nomor rumah, kode bayar, atau nama warga lalu pilih dari daftar.');
                const searchInput = document.getElementById('pay-resident-search');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.click();
                }
            }
        });

        form.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                handleSaveAndContinue();
            }
        });
    }

    if (dialog) {
        dialog.addEventListener('close', () => {
            if (sessionSavedCount > 0) {
                saveScrollState();
                window.location.reload();
            }
        });
    }

    select.addEventListener('change', () => {
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            const fee = opt.getAttribute('data-fee');
            const nextMonth = opt.getAttribute('data-next-month');
            if (fee && amountInput) {
                amountInput.value = formatDigitsWithDots(fee);
            }
            if (nextMonth && monthInput) {
                monthInput.value = nextMonth;
            }
        }
        applyAutoPromoDiscount();
        updatePaymentPreview();
    });

    if (monthInput) {
        monthInput.addEventListener('change', updatePaymentPreview);
    }
    if (amountInput) {
        amountInput.addEventListener('input', () => {
            applyAutoPromoDiscount();
            updatePaymentPreview();
        });
    }
    if (discountInput) {
        discountInput.addEventListener('input', updatePaymentPreview);
    }
    if (extraFundInput) {
        extraFundInput.addEventListener('input', updatePaymentPreview);
    }

    const monthsCountInput = document.getElementById('pay-months-count');
    if (monthsCountInput) {
        monthsCountInput.addEventListener('input', () => {
            syncMonthPresetButtons(getSelectedMonthsCount());
            applyAutoPromoDiscount();
            updatePaymentPreview();
        });
        monthsCountInput.addEventListener('blur', () => {
            setMonthsCountValue(getSelectedMonthsCount(), true);
        });
    }

    document.querySelectorAll('[data-months-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const delta = Number(btn.getAttribute('data-months-step') || 0);
            setMonthsCountValue(getSelectedMonthsCount() + delta, true);
        });
    });

    document.querySelectorAll('[data-months-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const preset = Number(btn.getAttribute('data-months-preset') || 1);
            setMonthsCountValue(preset, true);
        });
    });

    updatePaymentPreview();
}

function updateEditPaymentPreview() {
    const monthInput = document.getElementById('edit-pay-billing-month');
    const monthsCountInput = document.getElementById('edit-pay-months-count');
    const amountInput = document.getElementById('edit-pay-amount');
    const previewEl = document.getElementById('edit-pay-period-preview');

    if (!monthInput || !monthsCountInput || !previewEl) {
        return;
    }

    const startMonth = monthInput.value;
    const count = Math.min(Math.max(parseInt(String(monthsCountInput.value || '1'), 10) || 1, 1), 60);
    const totalAmount = amountInput ? Number(String(amountInput.value).replace(/[^\d]/g, '')) || 0 : 0;

    if (!startMonth) {
        previewEl.textContent = 'Pilih bulan mulai untuk melihat rentang periode IPL.';
        return;
    }

    const monthsList = [];
    for (let i = 0; i < count; i++) {
        monthsList.push(formatYmLabel(addMonthsToYm(startMonth, i)));
    }

    const rangeText =
        monthsList.length > 4
            ? `${monthsList[0]} s/d ${monthsList[monthsList.length - 1]} (${count} bulan)`
            : monthsList.join(' · ');

    const perMonthText = count > 1 && totalAmount > 0 ? ` · Rata-rata ${formatRupiah(Math.round(totalAmount / count))}/bln` : '';
    previewEl.innerHTML = `<span class="font-bold">Periode hasil ubah:</span> ${rangeText}<span class="font-numeric opacity-85">${perMonthText}</span>`;
}

function initEditPaymentFormReactivity() {
    const form = document.getElementById('form-edit-payment');
    if (!form) {
        return;
    }

    const monthInput = document.getElementById('edit-pay-billing-month');
    const monthsCountInput = document.getElementById('edit-pay-months-count');
    const amountInput = document.getElementById('edit-pay-amount');

    if (monthInput) {
        monthInput.addEventListener('change', updateEditPaymentPreview);
    }
    if (monthsCountInput) {
        monthsCountInput.addEventListener('input', updateEditPaymentPreview);
        monthsCountInput.addEventListener('blur', () => {
            const clamped = Math.min(Math.max(parseInt(String(monthsCountInput.value || '1'), 10) || 1, 1), 60);
            monthsCountInput.value = String(clamped);
            updateEditPaymentPreview();
        });
    }
    if (amountInput) {
        amountInput.addEventListener('input', updateEditPaymentPreview);
    }

    form.querySelectorAll('[data-edit-months-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!monthsCountInput) {
                return;
            }
            const delta = Number(btn.getAttribute('data-edit-months-step') || 0);
            const current = parseInt(String(monthsCountInput.value || '1'), 10) || 1;
            const next = Math.min(Math.max(current + delta, 1), 60);
            monthsCountInput.value = String(next);
            updateEditPaymentPreview();
        });
    });
}

function populateEditPaymentModal(trigger) {
    const form = document.getElementById('form-edit-payment');
    const periodEl = document.getElementById('edit-pay-period-label');
    if (!form) {
        return;
    }
    form.action = trigger.getAttribute('data-action') || '';
    if (periodEl) {
        periodEl.textContent = trigger.getAttribute('data-period-label') || '';
    }
    const setVal = (id, attr, formatRp = false) => {
        const el = document.getElementById(id);
        if (el) {
            const raw = trigger.getAttribute(attr) || '';
            el.value = formatRp ? formatDigitsWithDots(raw) : raw;
        }
    };
    setVal('edit-pay-billing-month', 'data-start-month');
    const monthsCountEl = document.getElementById('edit-pay-months-count');
    if (monthsCountEl) {
        const mc = Math.min(Math.max(parseInt(trigger.getAttribute('data-months-count') || '1', 10) || 1, 1), 60);
        monthsCountEl.value = String(mc);
    }
    setVal('edit-pay-amount', 'data-amount', true);
    setVal('edit-pay-date', 'data-date');
    setVal('edit-pay-ref', 'data-ref');
    setVal('edit-pay-notes', 'data-notes');
    const applyGroupEl = document.getElementById('edit-pay-apply-group');
    if (applyGroupEl) {
        applyGroupEl.value = trigger.getAttribute('data-apply-group') || '0';
    }

    const method = trigger.getAttribute('data-method');
    let matchedMethod = false;
    const radios = Array.from(form.querySelectorAll('input[name="payment_method"]'));
    radios.forEach((radio) => {
        const isMatch = radio.value === method;
        radio.checked = isMatch;
        if (isMatch) {
            matchedMethod = true;
        }
    });
    if (!matchedMethod && radios.length > 0) {
        radios[0].checked = true;
    }

    updateEditPaymentPreview();
}

function populateEditExpenseModal(trigger) {
    const form = document.getElementById('form-edit-expense');
    if (!form) {
        return;
    }
    form.action = trigger.getAttribute('data-action') || '';
    const setVal = (id, attr) => {
        const el = document.getElementById(id);
        if (el) {
            el.value = trigger.getAttribute(attr) || '';
        }
    };
    setVal('edit-exp-category', 'data-category');
    setVal('edit-exp-title', 'data-title');
    const amountEl = document.getElementById('edit-exp-amount');
    if (amountEl) {
        amountEl.value = formatDigitsWithDots(trigger.getAttribute('data-amount') || '');
    }
    setVal('edit-exp-date', 'data-date');
    setVal('edit-exp-vendor', 'data-vendor');
    setVal('edit-exp-notes', 'data-notes');

    const method = trigger.getAttribute('data-method');
    form.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
        radio.checked = radio.value === method;
    });
}

function populateEditResidentModal(trigger) {
    const form = document.getElementById('form-edit-resident');
    if (!form) {
        return;
    }
    form.action = trigger.getAttribute('data-action') || '';
    const setVal = (id, attr, formatRp = false) => {
        const el = document.getElementById(id);
        if (el) {
            const raw = trigger.getAttribute(attr) || '';
            el.value = formatRp ? formatDigitsWithDots(raw) : raw;
        }
    };
    setVal('edit-res-unit', 'data-unit');
    setVal('edit-res-payment-code', 'data-payment-code');
    setVal('edit-res-block', 'data-block');
    setVal('edit-res-name', 'data-name');
    setVal('edit-res-phone', 'data-phone');
    setVal('edit-res-fee', 'data-fee', true);
    setVal('edit-res-start', 'data-start');
    setVal('edit-res-last-paid', 'data-last-paid');
    setVal('edit-res-notes', 'data-notes');

    const activeCheckbox = document.getElementById('edit-res-active');
    if (activeCheckbox) {
        activeCheckbox.checked = trigger.getAttribute('data-active') === '1';
    }
}

function initCopyReminders() {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-copy-wa]');
        if (!btn) {
            return;
        }
        const text = btn.getAttribute('data-copy-wa') || '';
        const toastMsg = btn.getAttribute('data-copy-toast') || 'Pesan pengingat WA berhasil disalin!';
        try {
            await navigator.clipboard.writeText(text);
            showToast(toastMsg);
        } catch {
            showToast('Gagal menyalin pesan otomatis.');
        }
    });
}

function initPinToggle() {
    const toggleBtn = document.getElementById('toggle-pin-visibility');
    const pinInput = document.getElementById('access-pin');
    if (!toggleBtn || !pinInput) {
        return;
    }

    toggleBtn.addEventListener('click', () => {
        const isShowing = pinInput.type === 'text';
        pinInput.type = isShowing ? 'password' : 'text';
        toggleBtn.setAttribute('aria-pressed', String(!isShowing));
        const label = toggleBtn.querySelector('span');
        if (label) {
            label.textContent = isShowing ? 'Tampilkan' : 'Sembunyikan';
        }
    });
}

function observeWhenVisible(elements, onEnter) {
    if (!elements || elements.length === 0) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        elements.forEach((el) => onEnter(el));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                observer.unobserve(entry.target);
                onEnter(entry.target);
            });
        },
        {
            threshold: 0.01,
            rootMargin: '0px 0px 60px 0px',
        },
    );

    elements.forEach((el) => observer.observe(el));
}

function initScrollReveals() {
    const prefersMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
    if (!prefersMotion) {
        return;
    }

    const targets = Array.from(document.querySelectorAll('[data-reveal]'));
    if (targets.length === 0) {
        return;
    }

    const revealElement = (el, idx) => {
        const customDelay = Number(el.getAttribute('data-reveal-delay'));
        const delayMs = Number.isFinite(customDelay) && el.hasAttribute('data-reveal-delay')
            ? customDelay
            : Math.min(idx * 45, 220);
        el.style.setProperty('--reveal-delay', `${delayMs}ms`);
        el.setAttribute('data-reveal-state', 'visible');
    };

    const viewportLimit = window.innerHeight + 40;
    const belowFold = [];

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top > viewportLimit) {
            el.setAttribute('data-reveal-state', 'pending');
            belowFold.push(el);
        }
    });

    if (belowFold.length === 0) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        belowFold.forEach((el, idx) => revealElement(el, idx));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const visibleNow = entries
                .filter((entry) => entry.isIntersecting)
                .map((entry) => entry.target);

            visibleNow.forEach((el, batchIdx) => {
                observer.unobserve(el);
                revealElement(el, batchIdx);
            });
        },
        {
            threshold: 0,
            rootMargin: '0px 0px 80px 0px',
        },
    );

    belowFold.forEach((el) => observer.observe(el));
}

function initRupiahCounters() {
    const prefersMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
    if (!prefersMotion) {
        return;
    }

    const counters = Array.from(document.querySelectorAll('[data-countup]'));
    if (counters.length === 0) {
        return;
    }

    const animateCounter = (el) => {
        if (el.dataset.counted === '1') {
            return;
        }
        el.dataset.counted = '1';

        const target = Number(el.getAttribute('data-countup'));
        if (!Number.isFinite(target) || target === 0) {
            return;
        }

        const duration = 680;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
            const currentVal = Math.round(target * eased);
            el.textContent = formatRupiah(currentVal);
            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = formatRupiah(target);
            }
        };

        requestAnimationFrame(tick);
    };

    observeWhenVisible(counters, animateCounter);

    // Guarantee exact final Rupiah figures if user triggers Print before count-up finishes
    window.addEventListener('beforeprint', () => {
        counters.forEach((el) => {
            const target = Number(el.getAttribute('data-countup'));
            if (Number.isFinite(target)) {
                el.dataset.counted = '1';
                el.textContent = formatRupiah(target);
            }
        });
    });
}

let chartsModule = null;
let chartsApi = null;
let chartsReadyPromise = Promise.resolve();

function applyThemeToCharts(forceLight = false) {
    if (chartsModule && typeof chartsModule.applyThemeToCharts === 'function') {
        chartsModule.applyThemeToCharts(forceLight);
    }
}

function initCharts() {
    const officialChartsToggle = document.getElementById('toggle-official-charts');
    const officialChartsSection = document.getElementById('official-print-charts');
    if (officialChartsToggle && officialChartsSection) {
        const syncOfficialCharts = () => {
            officialChartsSection.hidden = !officialChartsToggle.checked;
        };
        officialChartsToggle.addEventListener('change', syncOfficialCharts);
        syncOfficialCharts();
    }

    document.querySelectorAll('[data-print-toggle-target]').forEach((checkbox) => {
        const targetSelector = checkbox.getAttribute('data-print-toggle-target');
        const target = targetSelector ? document.querySelector(targetSelector) : null;
        if (!target) {
            return;
        }
        const syncTarget = () => {
            target.hidden = !checkbox.checked;
        };
        checkbox.addEventListener('change', syncTarget);
        syncTarget();
    });

    document.querySelectorAll('[data-print-toggle-class]').forEach((checkbox) => {
        const className = checkbox.getAttribute('data-print-toggle-class');
        const hostSelector = checkbox.getAttribute('data-print-toggle-host');
        const host = hostSelector ? document.querySelector(hostSelector) : document.body;
        if (!className || !host) {
            return;
        }
        const syncClass = () => {
            host.classList.toggle(className, !checkbox.checked);
        };
        checkbox.addEventListener('change', syncClass);
        syncClass();
    });

    if (!document.querySelector('canvas[data-chart]')) {
        return;
    }

    chartsReadyPromise = import('./charts.js')
        .then((mod) => {
            chartsModule = mod;
            chartsApi = mod.initCharts({
                formatRupiah,
                formatCompactRupiah,
                observeWhenVisible,
                isDarkModeActive,
            });
        })
        .catch(() => {
            // Ignore transient chunk load errors on dropped connections
        });
}

const DARK_MEDIA_QUERY = window.matchMedia('(prefers-color-scheme: dark)');

function getStoredColorScheme() {
    try {
        const val = localStorage.getItem('color-scheme');
        return val === 'light' || val === 'dark' ? val : null;
    } catch {
        return null;
    }
}

function getSystemColorScheme() {
    return DARK_MEDIA_QUERY.matches ? 'dark' : 'light';
}

function isDarkModeActive() {
    const meta = document.querySelector('meta[name="color-scheme"]');
    const content = meta ? meta.content.trim() : 'light dark';
    if (content === 'dark') {
        return true;
    }
    if (content === 'light') {
        return false;
    }
    return DARK_MEDIA_QUERY.matches;
}

function initThemeToggle() {
    const meta = document.querySelector('meta[name="color-scheme"]');
    const themeRadios = Array.from(document.querySelectorAll('[data-theme-choice]'));
    const systemHint = document.getElementById('theme-system-hint');

    const syncUiFromScheme = () => {
        const stored = getStoredColorScheme();
        if (meta) {
            meta.content = stored ?? 'light dark';
        }
        const activePref = stored ?? 'system';
        themeRadios.forEach((radio) => {
            radio.checked = radio.getAttribute('data-theme-choice') === activePref;
        });
        if (systemHint) {
            const sysLabel = getSystemColorScheme() === 'dark' ? 'Gelap' : 'Terang';
            systemHint.textContent =
                activePref === 'system'
                    ? `Mengikuti sistem (${sysLabel})`
                    : activePref === 'dark'
                      ? 'Mode gelap dikunci'
                      : 'Mode terang dikunci';
        }
        applyThemeToCharts();
    };

    const setPreference = (pref) => {
        try {
            if (pref === 'light' || pref === 'dark') {
                localStorage.setItem('color-scheme', pref);
            } else {
                localStorage.removeItem('color-scheme');
            }
        } catch {
            // Apply even when storage is unavailable
        }
        if (meta) {
            meta.content = pref === 'light' || pref === 'dark' ? pref : 'light dark';
        }
        syncUiFromScheme();
    };

    // Modern Web Guidance 2-state header toggle: flip to opposite of rendered scheme, clear storage if matching OS
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = isDarkModeActive() ? 'light' : 'dark';
            const system = getSystemColorScheme();
            if (target === system) {
                setPreference('system');
            } else {
                setPreference(target);
            }
        });
    });

    // Modern Web Guidance 3-state settings radio: Sistem / Terang / Gelap
    themeRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.checked) {
                setPreference(radio.getAttribute('data-theme-choice') || 'system');
            }
        });
    });

    // Keep charts and hint synced when OS preference changes (never deletes explicit user override!)
    DARK_MEDIA_QUERY.addEventListener('change', syncUiFromScheme);

    // Sync across open tabs
    window.addEventListener('storage', (e) => {
        if (e.key === 'color-scheme') {
            syncUiFromScheme();
        }
    });

    // Force crisp light ink on charts during Print / Save as PDF, then restore after print
    window.addEventListener('beforeprint', () => applyThemeToCharts(true));
    window.addEventListener('afterprint', () => applyThemeToCharts(false));

    syncUiFromScheme();
}

const TAB_ORDER = {
    '/': 0,
    '/laporan': 0,
    '/pembayaran': 1,
    '/pengeluaran': 2,
    '/tunggakan': 3,
    '/warga': 4,
};

function getTabIndexFromUrl(urlStr) {
    try {
        const pathname = new URL(urlStr, window.location.origin).pathname.replace(/\/+$/, '') || '/';
        return Object.hasOwn(TAB_ORDER, pathname) ? TAB_ORDER[pathname] : -1;
    } catch {
        return -1;
    }
}

function getTransitionDirection(fromUrl, toUrl) {
    const fromIdx = getTabIndexFromUrl(fromUrl);
    const toIdx = getTabIndexFromUrl(toUrl);
    if (fromIdx === -1 || toIdx === -1 || fromIdx === toIdx) {
        return null;
    }
    return toIdx > fromIdx ? 'forward' : 'backward';
}

function initTabViewTransitions() {
    const prefersMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
    if (!prefersMotion) {
        return;
    }

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link || link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) {
            return;
        }
        const href = link.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.includes('export-csv') || href.includes('backup-json') || href.includes('template-csv')) {
            return;
        }

        const dir = getTransitionDirection(window.location.href, link.href);
        const bar = document.getElementById('tab-progress-bar');
        if (bar && link.origin === window.location.origin && link.href !== window.location.href) {
            bar.classList.remove('is-loading');
            void bar.offsetWidth;
            bar.classList.add('is-loading');
        }

        if (link.classList.contains('mobile-dock-link') || link.classList.contains('desktop-nav-link')) {
            document.querySelectorAll('.is-navigating').forEach((el) => el.classList.remove('is-navigating'));
            link.classList.add('is-navigating');
        }

        if (dir) {
            try {
                window.sessionStorage.setItem('lokaipl_nav_dir', dir);
            } catch {
                // Ignore storage errors in private mode
            }
        }
    });

    // Reset loading states on bfcache back/forward restore
    window.addEventListener('pageshow', () => {
        const bar = document.getElementById('tab-progress-bar');
        if (bar) {
            bar.classList.remove('is-loading');
        }
        document.querySelectorAll('.is-navigating').forEach((el) => el.classList.remove('is-navigating'));
    });

    // Fallback directional slide-in when native cross-document View Transition did not run
    if (!window.__lokaiplUsedVT) {
        const main = document.getElementById('page-main') || document.querySelector('.page-content');
        if (main && !main.hasAttribute('data-enter-dir')) {
            let dir = null;
            try {
                dir = window.sessionStorage.getItem('lokaipl_nav_dir');
                window.sessionStorage.removeItem('lokaipl_nav_dir');
            } catch {
                dir = null;
            }
            if (dir === 'forward' || dir === 'backward') {
                main.setAttribute('data-enter-dir', dir);
            }
        }
    }
}

function initPdfImportPreview() {
    const form = document.getElementById('form-commit-pdf-import');
    if (!form) {
        return;
    }

    const rows = Array.from(form.querySelectorAll('tr[data-pdf-row]'));
    const toggleAll = document.getElementById('pdf-toggle-all');
    const iplOnlyBtn = document.getElementById('pdf-select-ipl-only');
    const selectionPill = document.getElementById('pdf-selection-pill');
    const selectedSummary = document.getElementById('pdf-selected-summary');
    const hiddenInput = document.getElementById('pdf-rows-json');

    const collectSelectedRows = () => {
        const result = [];
        rows.forEach((tr) => {
            const check = tr.querySelector('[data-field="selected"]');
            if (!check || !check.checked) {
                return;
            }
            const val = (name) => tr.querySelector(`[data-field="${name}"]`)?.value ?? '';
            const totalDigits = Number(String(val('total_amount')).replace(/[^\d]/g, '')) || 0;
            result.push({
                paid_at: val('paid_at'),
                unit_code: val('unit_code'),
                block: val('block'),
                resident_name: val('resident_name'),
                start_month: val('start_month'),
                months_count: Number(val('months_count')) || 1,
                payment_method: val('payment_method'),
                total_amount: totalDigits,
                row_type: tr.getAttribute('data-row-type') || 'ipl',
                notes: tr.getAttribute('data-notes') || '',
            });
        });
        return result;
    };

    const refreshCounters = () => {
        const selected = collectSelectedRows();
        const sum = selected.reduce((acc, r) => acc + r.total_amount, 0);
        if (selectionPill) {
            selectionPill.textContent = `${selected.length} dipilih · ${formatRupiah(sum)}`;
        }
        if (selectedSummary) {
            selectedSummary.textContent = `Terpilih: ${selected.length} baris (${formatRupiah(sum)})`;
        }
    };

    if (toggleAll) {
        toggleAll.addEventListener('change', () => {
            rows.forEach((tr) => {
                const check = tr.querySelector('[data-field="selected"]');
                if (check) {
                    check.checked = toggleAll.checked;
                }
            });
            refreshCounters();
        });
    }

    if (iplOnlyBtn) {
        iplOnlyBtn.addEventListener('click', () => {
            rows.forEach((tr) => {
                const check = tr.querySelector('[data-field="selected"]');
                if (check) {
                    check.checked = tr.getAttribute('data-row-type') !== 'non_ipl';
                }
            });
            if (toggleAll) {
                toggleAll.checked = false;
            }
            refreshCounters();
        });
    }

    form.addEventListener('change', (e) => {
        if (e.target.matches('[data-field="selected"], [data-field="total_amount"]')) {
            refreshCounters();
        }
    });

    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-field="total_amount"]')) {
            refreshCounters();
        }
    });

    form.addEventListener('submit', () => {
        if (hiddenInput) {
            hiddenInput.value = JSON.stringify(collectSelectedRows());
        }
    });

    refreshCounters();
}

function initSearchableSelects() {
    document.querySelectorAll('[data-searchable-select]').forEach((wrapper) => {
        const select = wrapper.querySelector('select');
        if (!select || wrapper.dataset.enhanced === '1') {
            return;
        }
        wrapper.dataset.enhanced = '1';

        const options = Array.from(select.options)
            .filter((opt) => opt.value !== '')
            .map((opt) => {
                const unit = opt.getAttribute('data-unit') || '';
                const paymentCode = opt.getAttribute('data-payment-code') || '';
                const block = opt.getAttribute('data-block') || '';
                const name = opt.getAttribute('data-name') || opt.textContent.trim();
                const fee = Number(opt.getAttribute('data-fee') || 0);
                const unpaidCount = Number(opt.getAttribute('data-unpaid-count') || 0);
                const codeTag = paymentCode ? ` [#${paymentCode}]` : '';
                const display = unit ? `${unit}${codeTag} · ${name}` : name;
                const unpaddedCode = paymentCode.replace(/^0+/, '');
                const searchKey = `${unit} ${unit.replace(/-/g, ' ')} ${paymentCode} #${paymentCode} ${unpaddedCode} ${block} ${name}`.toLowerCase();

                return {
                    value: opt.value,
                    unit,
                    paymentCode,
                    block,
                    name,
                    fee,
                    unpaidCount,
                    display,
                    searchKey,
                };
            });

        // Hide native select visually while keeping native form submission & required validation
        select.classList.add('sr-only');
        select.tabIndex = -1;

        const listboxId = `${select.id || 'combobox'}-listbox`;
        const inputId = select.id === 'pay-resident-id' ? 'pay-resident-search' : `${select.id || 'combobox'}-search`;

        const control = document.createElement('div');
        control.className = 'combobox-control';
        control.innerHTML = `
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input
                type="text"
                id="${inputId}"
                role="combobox"
                aria-expanded="false"
                aria-controls="${listboxId}"
                aria-autocomplete="list"
                autocomplete="off"
                placeholder="Ketik no. rumah (B1-11), kode bayar (010), atau nama warga..."
                class="field-input combobox-input"
            >
            <div class="combobox-actions">
                <button type="button" class="combobox-icon-btn combobox-clear" hidden aria-label="Hapus pilihan warga" title="Hapus pilihan">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
                <button type="button" class="combobox-icon-btn combobox-chevron" aria-expanded="false" aria-label="Buka daftar warga">
                    <svg class="h-4 w-4 transition-transform duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
            </div>
        `;

        const listbox = document.createElement('div');
        listbox.id = listboxId;
        listbox.className = 'combobox-list';
        listbox.setAttribute('role', 'listbox');
        listbox.hidden = true;

        wrapper.appendChild(control);
        wrapper.appendChild(listbox);

        const input = control.querySelector('input');
        const clearBtn = control.querySelector('.combobox-clear');
        const toggleBtn = control.querySelector('.combobox-chevron');

        let filtered = [...options];
        let activeIdx = -1;
        let isOpen = false;

        const updateClearBtn = () => {
            clearBtn.hidden = input.value.trim() === '' && select.value === '';
        };

        const renderList = () => {
            listbox.innerHTML = '';

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'combobox-empty';
                empty.textContent = `Tidak ditemukan warga untuk "${input.value.trim()}"`;
                listbox.appendChild(empty);
                return;
            }

            filtered.forEach((item, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'combobox-option' + (idx === activeIdx ? ' is-active' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', String(item.value === select.value));
                btn.dataset.value = item.value;

                const statusBadge = item.unpaidCount > 0
                    ? `<span class="shrink-0 rounded-full bg-[#FFEDD5] px-2 py-0.5 font-numeric text-[10px] font-bold text-[#C2410C]">-${item.unpaidCount} bln</span>`
                    : `<span class="shrink-0 rounded-full bg-[#ECFDF5] px-2 py-0.5 text-[10px] font-bold text-[#047857]">Lunas</span>`;

                const esc = (s) => String(s).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

                const codeBadge = item.paymentCode
                    ? `<span class="inline-flex shrink-0 rounded-md border border-[#BAE6FD] bg-[#F0F9FF] px-1.5 py-0.5 font-numeric text-[10px] font-bold text-[#0369A1]">#${esc(item.paymentCode)}</span>`
                    : '';

                btn.innerHTML = `
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex shrink-0 rounded-md bg-[#059669] px-1.5 py-0.5 font-numeric text-[10px] font-bold text-white">${esc(item.unit)}</span>
                            ${codeBadge}
                            <span class="truncate text-xs font-bold text-[#0F172A]">${esc(item.name)}</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-[#64748B]">${esc(item.block)} · <span class="font-numeric">${formatRupiah(item.fee)}/bln</span></p>
                    </div>
                    ${statusBadge}
                `;

                btn.addEventListener('pointerdown', (e) => {
                    if (e.pointerType === 'mouse') {
                        e.preventDefault();
                        chooseItem(item);
                    }
                });

                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    chooseItem(item);
                });

                listbox.appendChild(btn);
            });
        };

        const openList = () => {
            if (isOpen) {
                return;
            }
            isOpen = true;
            listbox.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            toggleBtn.setAttribute('aria-expanded', 'true');
            renderList();
        };

        const closeList = () => {
            if (!isOpen) {
                return;
            }
            isOpen = false;
            listbox.hidden = true;
            activeIdx = -1;
            input.setAttribute('aria-expanded', 'false');
            toggleBtn.setAttribute('aria-expanded', 'false');
        };

        const filterOptions = (query) => {
            const tokens = query.trim().toLowerCase().split(/\s+/).filter(Boolean);
            if (tokens.length === 0) {
                filtered = [...options];
            } else {
                filtered = options.filter((item) => tokens.every((tok) => item.searchKey.includes(tok)));
            }
            activeIdx = filtered.length > 0 ? 0 : -1;
        };

        const chooseItem = (item) => {
            select.value = item.value;
            input.value = item.display;
            updateClearBtn();
            closeList();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const syncFromSelect = () => {
            const matched = options.find((o) => o.value === select.value);
            input.value = matched ? matched.display : '';
            filterOptions('');
            updateClearBtn();
        };

        input.addEventListener('click', () => {
            filterOptions(select.value ? '' : input.value);
            openList();
        });

        input.addEventListener('input', () => {
            if (select.value !== '') {
                select.value = '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            filterOptions(input.value);
            updateClearBtn();
            openList();
            renderList();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openList();
                }
                if (filtered.length > 0) {
                    activeIdx = (activeIdx + 1) % filtered.length;
                    renderList();
                    listbox.children[activeIdx]?.scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (isOpen && filtered.length > 0) {
                    activeIdx = (activeIdx - 1 + filtered.length) % filtered.length;
                    renderList();
                    listbox.children[activeIdx]?.scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activeIdx >= 0 && filtered[activeIdx]) {
                    chooseItem(filtered[activeIdx]);
                } else if (filtered.length === 1) {
                    chooseItem(filtered[0]);
                }
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                e.stopPropagation();
                closeList();
            }
        });

        document.addEventListener('pointerdown', (e) => {
            if (isOpen && !wrapper.contains(e.target)) {
                closeList();
                const matched = options.find((o) => o.value === select.value);
                input.value = matched ? matched.display : '';
                updateClearBtn();
            }
        });

        clearBtn.addEventListener('click', () => {
            select.value = '';
            input.value = '';
            filterOptions('');
            updateClearBtn();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            input.focus();
            openList();
        });

        toggleBtn.addEventListener('click', () => {
            if (isOpen) {
                closeList();
            } else {
                filterOptions('');
                input.focus();
                openList();
            }
        });

        select.addEventListener('combobox:sync', syncFromSelect);
        select.addEventListener('combobox:close', closeList);
        select.addEventListener('combobox:refresh-option', (e) => {
            const detail = e.detail || {};
            const target = options.find((o) => o.value === String(detail.value || ''));
            if (target && typeof detail.unpaidCount === 'number') {
                target.unpaidCount = detail.unpaidCount;
                if (isOpen) {
                    renderList();
                }
            }
        });
        syncFromSelect();
    });
}

function initAutoFilters() {
    const forms = Array.from(document.querySelectorAll('form[data-auto-filter]'));
    if (forms.length === 0) {
        return;
    }

    const progressBar = document.getElementById('tab-progress-bar');

    // Restore search input focus & cursor position after debounced auto-submit
    try {
        const savedRaw = window.sessionStorage.getItem('lokaipl_search_focus');
        if (savedRaw) {
            window.sessionStorage.removeItem('lokaipl_search_focus');
            const saved = JSON.parse(savedRaw);
            if (saved && saved.path === window.location.pathname && saved.id) {
                const targetInput = document.getElementById(saved.id);
                if (targetInput && typeof targetInput.focus === 'function') {
                    targetInput.focus({ preventScroll: true });
                    if (typeof saved.pos === 'number' && typeof targetInput.setSelectionRange === 'function') {
                        targetInput.setSelectionRange(saved.pos, saved.pos);
                    }
                }
            }
        }
    } catch {
        // Ignore storage errors in private mode
    }

    const submitForm = (form, searchInput = null) => {
        if (searchInput && searchInput.id) {
            try {
                window.sessionStorage.setItem(
                    'lokaipl_search_focus',
                    JSON.stringify({
                        path: window.location.pathname,
                        id: searchInput.id,
                        pos: searchInput.selectionStart ?? searchInput.value.length,
                    }),
                );
            } catch {
                // Ignore storage errors
            }
        }
        if (progressBar) {
            progressBar.classList.add('is-loading');
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    forms.forEach((form) => {
        let debounceTimer = null;

        form.querySelectorAll('select, input[type="month"], input[type="date"]').forEach((el) => {
            el.addEventListener('change', () => {
                window.clearTimeout(debounceTimer);
                submitForm(form);
            });
        });

        form.querySelectorAll('input[type="search"], input[type="text"]').forEach((input) => {
            let lastSubmittedValue = input.value;

            input.addEventListener('input', () => {
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(() => {
                    if (input.value !== lastSubmittedValue) {
                        lastSubmittedValue = input.value;
                        submitForm(form, input);
                    }
                }, 380);
            });

            input.addEventListener('search', () => {
                window.clearTimeout(debounceTimer);
                if (input.value !== lastSubmittedValue) {
                    lastSubmittedValue = input.value;
                    submitForm(form, input);
                }
            });
        });
    });
}

function initOnboardingGuide() {
    const checklistCard = document.getElementById('onboarding-checklist-card');
    if (checklistCard) {
        let dismissed = false;
        try {
            dismissed = localStorage.getItem('lokaipl_onboarding_dismissed') === '1';
        } catch {
            dismissed = false;
        }
        const allDone = checklistCard.dataset.allDone === '1';
        if (!dismissed && !allDone) {
            checklistCard.hidden = false;
        }
    }

    document.addEventListener('click', (e) => {
        const startTourBtn = e.target.closest('[data-start-tour]');
        if (startTourBtn) {
            document.querySelectorAll('dialog[open]').forEach((d) => d.close());
            import('./tour.js')
                .then(({ startAppTour }) => {
                    window.requestAnimationFrame(() => startAppTour(window.location.pathname));
                })
                .catch(() => {
                    showToast('Gagal memuat panduan tur. Periksa koneksi internet Anda.');
                });
            return;
        }

        const dismissBtn = e.target.closest('[data-dismiss-onboarding]');
        if (dismissBtn) {
            try {
                localStorage.setItem('lokaipl_onboarding_dismissed', '1');
            } catch {
                // Ignore storage errors
            }
            if (checklistCard) {
                checklistCard.hidden = true;
            }
            showToast('Checklist disembunyikan. Anda bisa membukanya lagi lewat tombol tanda tanya (?).');
            return;
        }

        const showChecklistBtn = e.target.closest('[data-show-onboarding-checklist]');
        if (showChecklistBtn) {
            try {
                localStorage.removeItem('lokaipl_onboarding_dismissed');
            } catch {
                // Ignore storage errors
            }
            document.querySelectorAll('dialog[open]').forEach((d) => d.close());
            if (checklistCard) {
                checklistCard.hidden = false;
                checklistCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                const dashUrl = showChecklistBtn.getAttribute('data-dashboard-url') || '/';
                window.location.href = dashUrl;
            }
        }
    });
}

initTabViewTransitions();

document.addEventListener('DOMContentLoaded', () => {
    createIcons({ icons: appIcons });
    initScrollAndRowMemory();
    initThemeToggle();
    initRupiahInputs();
    initDialogs();
    initAjaxConfirmDelete();
    initBulkSelection();
    initQuickBatchForms();
    initPaymentFormReactivity();
    initEditPaymentFormReactivity();
    initSearchableSelects();
    initPdfImportPreview();
    initAutoFilters();
    initCopyReminders();
    initPinToggle();
    initOnboardingGuide();
    initScrollReveals();
    initRupiahCounters();
    initCharts();

    document.querySelectorAll('[data-print-page]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            // Ensure lazy charts chunk is loaded, all offscreen charts mounted with animation=false, and count-ups finalized
            try {
                await chartsReadyPromise;
                document.querySelectorAll('[data-countup]').forEach((el) => {
                    const target = Number(el.getAttribute('data-countup'));
                    if (Number.isFinite(target)) {
                        el.dataset.counted = '1';
                        el.textContent = formatRupiah(target);
                    }
                });
                if (chartsApi && typeof chartsApi.prepareChartsForPrint === 'function') {
                    chartsApi.prepareChartsForPrint();
                }
            } catch {
                // Never prevent native print dialog from opening
            }
            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => {
                    window.print();
                });
            });
        });
    });
});
