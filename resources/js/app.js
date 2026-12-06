import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';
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
    Copy,
    Download,
    Eye,
    EyeOff,
    ExternalLink,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    FileUp,
    Globe,
    Home,
    Inbox,
    Landmark,
    LayoutGrid,
    Lock,
    LogIn,
    LogOut,
    MessageSquareText,
    MinusCircle,
    Moon,
    PartyPopper,
    Pencil,
    PlusCircle,
    Printer,
    Receipt,
    ReceiptText,
    Search,
    Send,
    Settings2,
    ShieldCheck,
    Sparkles,
    Sun,
    Table2,
    Tag,
    Trash2,
    TrendingDown,
    TrendingUp,
    Upload,
    UserPlus,
    Users,
    Wallet,
    WalletCards,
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
    Copy,
    Download,
    Eye,
    EyeOff,
    ExternalLink,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    FileUp,
    Globe,
    Home,
    Inbox,
    Landmark,
    LayoutGrid,
    Lock,
    LogIn,
    LogOut,
    MessageSquareText,
    MinusCircle,
    Moon,
    PartyPopper,
    Pencil,
    PlusCircle,
    Printer,
    Receipt,
    ReceiptText,
    Search,
    Send,
    Settings2,
    ShieldCheck,
    Sparkles,
    Sun,
    Table2,
    Tag,
    Trash2,
    TrendingDown,
    TrendingUp,
    Upload,
    UserPlus,
    Users,
    Wallet,
    WalletCards,
    X,
    Zap,
};

Chart.register(
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Filler,
    Tooltip,
    Legend,
    ChartDataLabels,
);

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

function showToast(message) {
    let toast = document.getElementById('app-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'app-toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        toast.className = 'fixed bottom-20 lg:bottom-6 right-5 z-50 rounded-xl bg-[#047857] px-4 py-3 text-sm font-semibold text-white shadow-xl transition-opacity duration-200';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.opacity = '1';
    window.clearTimeout(toast._timer);
    toast._timer = window.setTimeout(() => {
        toast.style.opacity = '0';
    }, 3000);
}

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
    });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-open-dialog]');
        if (!trigger) {
            return;
        }
        const targetId = trigger.getAttribute('data-open-dialog');
        const dialog = document.getElementById(targetId);
        if (!dialog) {
            return;
        }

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
    });
}

function populateConfirmDeleteModal(trigger) {
    const form = document.getElementById('form-confirm-delete');
    const desc = document.getElementById('confirm-delete-desc');
    if (!form) {
        return;
    }
    form.action = trigger.getAttribute('data-delete-action') || '';
    const itemName = trigger.getAttribute('data-delete-label') || 'data ini';
    if (desc) {
        desc.textContent = `Apakah Anda yakin ingin menghapus ${itemName}? Tindakan ini tidak dapat dibatalkan.`;
    }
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

function applyAutoPromoDiscount() {
    const amountInput = document.getElementById('pay-amount');
    const discountInput = document.getElementById('pay-discount');
    const checkedMonths = document.querySelector('input[name="months_count"]:checked');
    if (!amountInput || !discountInput) {
        return;
    }
    const monthsCount = checkedMonths ? Number(checkedMonths.value) : 1;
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
    const monthsRadios = document.querySelectorAll('input[name="months_count"]');

    if (!select) {
        return;
    }

    const residentId = trigger.getAttribute('data-resident-id');
    const startMonth = trigger.getAttribute('data-start-month');
    const fee = trigger.getAttribute('data-fee');
    const suggestedMonths = trigger.getAttribute('data-months-count');

    if (residentId) {
        select.value = residentId;
    } else {
        select.value = '';
    }
    select.dispatchEvent(new CustomEvent('combobox:sync'));
    if (startMonth && monthInput) {
        monthInput.value = startMonth;
    }
    if (fee && amountInput) {
        amountInput.value = formatDigitsWithDots(fee);
    }
    if (suggestedMonths) {
        const clamped = Math.min(Math.max(Number(suggestedMonths), 1), 24);
        let matched = false;
        monthsRadios.forEach((radio) => {
            if (Number(radio.value) === clamped) {
                radio.checked = true;
                matched = true;
            }
        });
        if (!matched && monthsRadios.length > 0) {
            monthsRadios[0].checked = true;
        }
    } else if (monthsRadios.length > 0) {
        monthsRadios[0].checked = true;
    }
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
    const checkedMonths = document.querySelector('input[name="months_count"]:checked');
    const monthsCount = checkedMonths ? Number(checkedMonths.value) : 1;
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
            const firstMonthRadio = document.getElementById('pay-months-1');
            if (firstMonthRadio) {
                firstMonthRadio.checked = true;
            }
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

    document.querySelectorAll('input[name="months_count"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            applyAutoPromoDiscount();
            updatePaymentPreview();
        });
    });

    updatePaymentPreview();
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
    setVal('edit-pay-amount', 'data-amount', true);
    setVal('edit-pay-date', 'data-date');
    setVal('edit-pay-ref', 'data-ref');
    setVal('edit-pay-notes', 'data-notes');

    const method = trigger.getAttribute('data-method');
    form.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
        radio.checked = radio.value === method;
    });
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

    const viewportLimit = window.innerHeight + 80;
    const belowFold = [];
    let initialIdx = 0;

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top <= viewportLimit) {
            revealElement(el, initialIdx++);
        } else {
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
}

function initCharts() {
    Chart.defaults.font.family = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.color = '#52606D';
    const isMobile = window.matchMedia('(max-width: 639px)').matches;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const chartAnimation = prefersReducedMotion
        ? false
        : {
              duration: 950,
              easing: 'easeOutBack',
              delay: (ctx) => {
                  if (ctx.type !== 'data' || ctx.mode !== 'default') {
                      return 0;
                  }
                  return ctx.dataIndex * 85 + ctx.datasetIndex * 55;
              },
          };

    const mountChart = (canvas) => {
        if (canvas.dataset.chartRendered === '1') {
            return;
        }
        canvas.dataset.chartRendered = '1';

        const type = canvas.dataset.chart;
        const isEagerPrintChart = canvas.dataset.eagerChart === '1';
        const effectiveAnimation = isEagerPrintChart ? false : chartAnimation;

        if (type === 'cashflow') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const income = payload.income || [];
            const expense = payload.expense || [];
            const maxVal = Math.max(...income, ...expense, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Pemasukan IPL',
                            data: income,
                            backgroundColor: '#10B981',
                            hoverBackgroundColor: '#059669',
                            borderRadius: isMobile ? 6 : 8,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: isMobile ? 0.78 : 0.64,
                        },
                        {
                            label: 'Pengeluaran Kas',
                            data: expense,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: isMobile ? 6 : 8,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: isMobile ? 0.78 : 0.64,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: isMobile ? 22 : 28, right: 6, left: 2, bottom: 0 } },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                padding: isMobile ? 10 : 16,
                                font: { size: isMobile ? 11 : 12, weight: '600' },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: isMobile ? 2 : 3,
                            clamp: true,
                            color: (ctx) => (ctx.datasetIndex === 0 ? '#047857' : '#C2410C'),
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : ''),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 12, weight: '600' }, color: '#334155' },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                padding: isMobile ? 4 : 8,
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'expense-donut') {
            const items = JSON.parse(canvas.dataset.payload || '[]');
            if (items.length === 0) {
                return;
            }
            const total = items.reduce((acc, item) => acc + item.total, 0);

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: items.map((i) => (isMobile && i.name.length > 15 ? `${i.name.slice(0, 14)}…` : i.name)),
                    datasets: [
                        {
                            data: items.map((i) => i.total),
                            backgroundColor: items.map((i) => i.color),
                            borderColor: '#FFFFFF',
                            borderWidth: 3,
                            hoverOffset: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion
                        ? false
                        : { animateRotate: true, animateScale: true, duration: 1050, easing: 'easeOutBack' },
                    cutout: '50%',
                    layout: { padding: 8 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : '0';
                                    return ` ${formatRupiah(ctx.parsed)} (${pct}%)`;
                                },
                            },
                        },
                        datalabels: {
                            color: '#FFFFFF',
                            anchor: 'center',
                            align: 'center',
                            font: { family: "'JetBrains Mono', monospace", size: 10, weight: '700' },
                            formatter: (val) => {
                                const pct = total > 0 ? (val / total) * 100 : 0;
                                return pct < 11 ? '' : formatCompactRupiah(val);
                            },
                        },
                    },
                },
            });
        } else if (type === 'balance-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const values = payload.cumulative_balance || [];
            const maxVal = Math.max(...values, 100000);

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Saldo Kas Kumulatif',
                            data: values,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                            borderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#059669',
                            pointBorderWidth: 2.5,
                            tension: 0.32,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion ? false : { duration: 950, easing: 'easeOutQuart' },
                    animations: prefersReducedMotion
                        ? false
                        : {
                              y: {
                                  from: (ctx) => (ctx.type === 'data' ? ctx.chart.scales.y.getPixelForValue(0) : undefined),
                                  delay: (ctx) => (ctx.type === 'data' ? ctx.dataIndex * 95 : 0),
                                  duration: 750,
                                  easing: 'easeOutQuart',
                              },
                          },
                    layout: { padding: { top: 32, right: isMobile ? 16 : 28, left: isMobile ? 6 : 12, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` Saldo Kas: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 6,
                            clamp: true,
                            backgroundColor: 'rgba(255,255,255,0.96)',
                            borderColor: '#CBE7DA',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: { top: 3, bottom: 3, left: 6, right: 6 },
                            color: '#047857',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 12, weight: '600' } },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'block-collection') {
            const blocks = JSON.parse(canvas.dataset.payload || '[]');
            const collected = blocks.map((b) => b.collected);
            const arrears = blocks.map((b) => b.arrears);
            const maxVal = Math.max(...collected, ...arrears, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: blocks.map((b) => `${b.block} (${b.compliance_pct}%)`),
                    datasets: [
                        {
                            label: 'Terkumpul Bulan Ini',
                            data: collected,
                            backgroundColor: '#10B981',
                            hoverBackgroundColor: '#059669',
                            borderRadius: 8,
                            borderSkipped: false,
                        },
                        {
                            label: 'Total Tunggakan',
                            data: arrears,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: 8,
                            borderSkipped: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: isMobile ? 22 : 28, right: 8, left: 4, bottom: 0 } },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, font: { size: isMobile ? 11 : 12, weight: '600' } },
                        },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 3,
                            color: (ctx) => (ctx.datasetIndex === 0 ? '#047857' : '#C2410C'),
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : 'Rp 0'),
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: isMobile ? 10 : 12, weight: '600' } } },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'expense-horizontal') {
            const items = JSON.parse(canvas.dataset.payload || '[]');
            const values = items.map((i) => i.total);
            const maxVal = Math.max(...values, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: items.map((i) => (isMobile && i.name.length > 15 ? `${i.name.slice(0, 14)}…` : i.name)),
                    datasets: [
                        {
                            label: 'Total Pengeluaran',
                            data: values,
                            backgroundColor: items.map((i) => i.color),
                            borderRadius: 8,
                            borderSkipped: false,
                            barThickness: isMobile ? 20 : 24,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { right: isMobile ? 76 : 112, left: 2, top: 6, bottom: 6 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` ${formatRupiah(ctx.parsed.x)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'right',
                            offset: isMobile ? 5 : 8,
                            color: '#0F172A',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11, weight: '700' },
                            formatter: (val) => (isMobile ? formatCompactRupiah(val) : formatRupiah(val)),
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.15,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 10 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10.5 : 12, weight: '600' }, color: '#1E293B' },
                        },
                    },
                },
            });
        } else if (type === 'monthly-income-expense') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const inc = Number(payload.income) || 0;
            const exp = Number(payload.expense) || 0;
            const surplus = Number(payload.surplus) || 0;
            const maxVal = Math.max(inc, exp, Math.abs(surplus), 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan IPL', 'Pengeluaran Kas', surplus >= 0 ? 'Surplus Kas' : 'Defisit Kas'],
                    datasets: [
                        {
                            label: 'Nominal (Rp)',
                            data: [inc, exp, Math.abs(surplus)],
                            backgroundColor: ['#10B981', '#FB923C', surplus >= 0 ? '#0EA5E9' : '#EF4444'],
                            hoverBackgroundColor: ['#059669', '#EA580C', surplus >= 0 ? '#0284C7' : '#DC2626'],
                            borderRadius: 10,
                            borderSkipped: false,
                            maxBarThickness: isMobile ? 48 : 68,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 28, right: 12, left: 4, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    if (ctx.dataIndex === 2 && surplus < 0) {
                                        return ` Defisit: ${formatRupiah(surplus)}`;
                                    }
                                    return ` ${ctx.label}: ${formatRupiah(ctx.parsed.y)}`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 4,
                            clamp: true,
                            color: (ctx) => {
                                if (ctx.dataIndex === 0) {
                                    return '#047857';
                                }
                                if (ctx.dataIndex === 1) {
                                    return '#C2410C';
                                }
                                return surplus >= 0 ? '#0369A1' : '#B91C1C';
                            },
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11, weight: '700' },
                            formatter: (val, ctx) => {
                                if (ctx.dataIndex === 2 && surplus < 0) {
                                    return `-${formatCompactRupiah(val)}`;
                                }
                                return formatCompactRupiah(val);
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10.5 : 12, weight: '600' }, color: '#1E293B' },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'daily-payment-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const labels = payload.labels || [];
            const amounts = payload.amounts || [];
            const counts = payload.counts || [];
            const maxVal = Math.max(...amounts, 100000);

            const barColors = labels.map((lbl) => {
                const day = Number(lbl);
                if (day <= 10) {
                    return '#10B981';
                }
                if (day <= 20) {
                    return '#F59E0B';
                }
                return '#F97316';
            });

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Pembayaran Masuk',
                            data: amounts,
                            backgroundColor: barColors,
                            borderRadius: 5,
                            borderSkipped: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 22, right: 6, left: 2, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                title: (items) => `Tanggal ${items[0]?.label || ''}`,
                                label: (ctx) => {
                                    const txCount = counts[ctx.dataIndex] || 0;
                                    return ` ${formatRupiah(ctx.parsed.y)} (${txCount} transaksi)`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 2,
                            clamp: true,
                            display: (ctx) => {
                                const v = Number(ctx.dataset.data[ctx.dataIndex]) || 0;
                                return v > 0 && (!isMobile || v >= maxVal * 0.25);
                            },
                            color: '#334155',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8 : 9, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : ''),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            title: {
                                display: true,
                                text: 'Tanggal Pembayaran (1 – akhir bulan)',
                                font: { size: 10.5, weight: '600' },
                                color: '#64748B',
                            },
                            ticks: {
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10, weight: '600' },
                                color: '#334155',
                                maxRotation: 0,
                                autoSkip: isMobile,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.24,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10.5 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'monthly-payment-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const labels = payload.labels || [];
            const income = payload.income || [];
            const txCounts = payload.tx_counts || [];
            const maxVal = Math.max(...income, 100000);

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Total Pembayaran IPL',
                            data: income,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                            borderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#059669',
                            pointBorderWidth: 2.5,
                            tension: 0.3,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion ? false : { duration: 900, easing: 'easeOutQuart' },
                    layout: { padding: { top: 32, right: isMobile ? 16 : 26, left: isMobile ? 6 : 12, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const c = txCounts[ctx.dataIndex] || 0;
                                    return ` Pemasukan: ${formatRupiah(ctx.parsed.y)} (${c} trx)`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 6,
                            clamp: true,
                            backgroundColor: 'rgba(255,255,255,0.96)',
                            borderColor: '#CBE7DA',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: { top: 3, bottom: 3, left: 6, right: 6 },
                            color: '#047857',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 12, weight: '600' }, color: '#334155' },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.24,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'fund-allocation') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const segments = payload.segments || [];
            const amounts = segments.map((s) => Number(s.amount || 0));
            const maxVal = Math.max(...amounts, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: segments.map((s) => s.label),
                    datasets: [
                        {
                            label: 'Alokasi Dana',
                            data: amounts,
                            backgroundColor: segments.map((s) => s.color),
                            borderRadius: 10,
                            borderSkipped: false,
                            barThickness: isMobile ? 24 : 30,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 6, right: isMobile ? 68 : 96, left: 4, bottom: 4 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const seg = segments[ctx.dataIndex];
                                    const pct = seg ? `${seg.percentage}%` : '';
                                    return ` ${formatRupiah(ctx.parsed.x)} (${pct})`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'end',
                            offset: 6,
                            clamp: true,
                            color: '#0F172A',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.18,
                            grid: { color: '#EEF4F1' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 5,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11 },
                                callback: (v) => formatCompactRupiah(v),
                            },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: '#334155',
                                font: { size: isMobile ? 10.5 : 12, weight: '600' },
                            },
                        },
                    },
                },
            });
        } else if (type === 'forward-projection') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const locked = payload.locked_amounts || [];
            const remaining = payload.remaining_amounts || [];
            const lockedUnits = payload.locked_units || [];
            const routineBaseline = payload.routine_baseline || [];
            const activeUnits = Number(payload.active_units || 0);
            const totalPerMonth = locked.map((v, i) => Number(v || 0) + Number(remaining[i] || 0));
            const maxVal = Math.max(...totalPerMonth, ...routineBaseline, 100000);

            const datasets = [
                {
                    type: 'bar',
                    label: 'Sudah Lunas di Muka',
                    data: locked,
                    backgroundColor: '#059669',
                    hoverBackgroundColor: '#047857',
                    borderRadius: 6,
                    stack: 'ipl',
                    barPercentage: 0.72,
                    categoryPercentage: 0.76,
                    datalabels: {
                        display: (ctx) => Number(ctx.dataset.data[ctx.dataIndex] || 0) > 0,
                        anchor: 'center',
                        align: 'center',
                        color: '#FFFFFF',
                        font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 9.5, weight: '700' },
                        formatter: (val) => formatCompactRupiah(val).replace('Rp ', ''),
                    },
                },
                {
                    type: 'bar',
                    label: 'Potensi Tagihan Tersisa',
                    data: remaining,
                    backgroundColor: '#DCE9E2',
                    hoverBackgroundColor: '#CBD8D2',
                    borderRadius: 6,
                    stack: 'ipl',
                    barPercentage: 0.72,
                    categoryPercentage: 0.76,
                    datalabels: { display: false },
                },
            ];

            if (Number(payload.avg_monthly_routine || 0) > 0) {
                datasets.push({
                    type: 'line',
                    label: 'Estimasi Biaya Rutin / Bln',
                    data: routineBaseline,
                    borderColor: '#EA580C',
                    backgroundColor: '#EA580C',
                    borderWidth: 2,
                    borderDash: [6, 4],
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    fill: false,
                    order: 0,
                    datalabels: { display: false },
                });
            }

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 8, right: 6, left: 2, bottom: 0 } },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: isMobile ? 10 : 14,
                                font: { size: isMobile ? 10.5 : 11.5, weight: '600' },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                afterTitle: (items) => {
                                    const idx = items[0]?.dataIndex ?? 0;
                                    const u = lockedUnits[idx] || 0;
                                    return `Terkunci di muka: ${u}/${activeUnits} unit aktif`;
                                },
                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 9.5 : 11, weight: '600' } },
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.15,
                            grid: { color: '#EEF4F1' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 5,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11 },
                                callback: (v) => formatCompactRupiah(v),
                            },
                        },
                    },
                },
            });
        }

        applyThemeToCharts();
    };

    const canvases = Array.from(document.querySelectorAll('canvas[data-chart]'));
    const eagerCanvases = canvases.filter((c) => c.dataset.eagerChart === '1');
    const lazyCanvases = canvases.filter((c) => c.dataset.eagerChart !== '1');
    eagerCanvases.forEach(mountChart);
    if (lazyCanvases.length > 0) {
        observeWhenVisible(lazyCanvases, mountChart);
    }

    const officialChartsToggle = document.getElementById('toggle-official-charts');
    const officialChartsSection = document.getElementById('official-print-charts');
    if (officialChartsToggle && officialChartsSection) {
        const syncOfficialCharts = () => {
            officialChartsSection.hidden = !officialChartsToggle.checked;
        };
        officialChartsToggle.addEventListener('change', syncOfficialCharts);
        syncOfficialCharts();
    }

    applyThemeToCharts();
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

function applyThemeToCharts(forceLight = false) {
    const dark = forceLight ? false : isDarkModeActive();
    const tickColor = dark ? '#94A8A0' : '#52606D';
    const labelStrongColor = dark ? '#E2EFE9' : '#0F172A';
    const gridColor = dark ? '#1F352D' : '#EEF4F1';
    const legendColor = dark ? '#CBD8D2' : '#334155';

    Chart.defaults.color = tickColor;

    Object.values(Chart.instances || {}).forEach((chart) => {
        if (!chart || !chart.options) {
            return;
        }
        if (chart.options.plugins?.legend?.labels) {
            chart.options.plugins.legend.labels.color = legendColor;
        }
        if (chart.options.plugins?.datalabels && typeof chart.options.plugins.datalabels.color === 'string') {
            if (chart.options.plugins.datalabels.color !== '#FFFFFF') {
                chart.options.plugins.datalabels.color = labelStrongColor;
            }
        }
        Object.values(chart.options.scales || {}).forEach((scale) => {
            if (!scale) {
                return;
            }
            if (scale.ticks) {
                scale.ticks.color = tickColor;
            }
            if (scale.grid && scale.grid.display !== false) {
                scale.grid.color = gridColor;
            }
        });
        chart.update('none');
    });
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
        const dir = getTransitionDirection(window.location.href, link.href);
        if (dir) {
            const bar = document.getElementById('tab-progress-bar');
            if (bar) {
                bar.classList.remove('is-loading');
                void bar.offsetWidth;
                bar.classList.add('is-loading');
            }
            try {
                window.sessionStorage.setItem('lokaipl_nav_dir', dir);
            } catch {
                // Ignore storage errors in private mode
            }
        }
    });

    if ('onpageswap' in window) {
        window.addEventListener('pageswap', (e) => {
            if (!e.viewTransition) {
                return;
            }
            const fromUrl = e.activation?.from?.url || window.location.href;
            const toUrl = e.activation?.entry?.url;
            const dir = toUrl ? getTransitionDirection(fromUrl, toUrl) : null;
            if (dir) {
                e.viewTransition.types.add(dir);
            }
        });
    }

    if ('onpagereveal' in window) {
        window.addEventListener('pagereveal', (e) => {
            if (!e.viewTransition) {
                return;
            }
            const fromUrl = window.navigation?.activation?.from?.url;
            const toUrl = window.navigation?.activation?.entry?.url || window.location.href;
            let dir = fromUrl ? getTransitionDirection(fromUrl, toUrl) : null;

            if (!dir) {
                try {
                    dir = window.sessionStorage.getItem('lokaipl_nav_dir');
                    window.sessionStorage.removeItem('lokaipl_nav_dir');
                } catch {
                    dir = null;
                }
            }

            if (dir === 'forward' || dir === 'backward') {
                e.viewTransition.types.add(dir);
            }
        });
    } else {
        const main = document.querySelector('.page-content');
        if (main) {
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

                btn.addEventListener('mousedown', (e) => {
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

        input.addEventListener('focus', () => {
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

        input.addEventListener('blur', () => {
            window.setTimeout(() => {
                if (!wrapper.contains(document.activeElement)) {
                    closeList();
                    const matched = options.find((o) => o.value === select.value);
                    input.value = matched ? matched.display : '';
                    updateClearBtn();
                }
            }, 120);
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

initTabViewTransitions();

document.addEventListener('DOMContentLoaded', () => {
    createIcons({ icons: appIcons });
    initThemeToggle();
    initRupiahInputs();
    initDialogs();
    initPaymentFormReactivity();
    initSearchableSelects();
    initPdfImportPreview();
    initAutoFilters();
    initCopyReminders();
    initPinToggle();
    initScrollReveals();
    initRupiahCounters();
    initCharts();

    document.querySelectorAll('[data-print-page]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });
});
