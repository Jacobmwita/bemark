// ============================================================
//  BEMAK Real Estate - Main JavaScript (Local, No CDN)
// ============================================================

// --- MODAL ---
function openModal(id) {
    var m = document.getElementById(id);
    if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}
// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
});

// --- TABLE SEARCH ---
function tableSearch(inputId, tableId) {
    var input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('keyup', function() {
        var q = this.value.toLowerCase();
        var rows = document.querySelectorAll('#' + tableId + ' tbody tr');
        rows.forEach(function(row) {
            row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
        });
    });
}

// --- TABS ---
function initTabs(containerSel) {
    var container = document.querySelector(containerSel);
    if (!container) return;
    var btns  = container.querySelectorAll('.tab-btn');
    var panes = container.querySelectorAll('.tab-pane');
    btns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            btns.forEach(function(b)  { b.classList.remove('active'); });
            panes.forEach(function(p) { p.classList.remove('active'); });
            btn.classList.add('active');
            var target = document.getElementById(btn.getAttribute('data-tab'));
            if (target) target.classList.add('active');
        });
    });
}

// --- CONFIRM DELETE ---
function confirmDelete(msg, formId) {
    if (confirm(msg || 'Are you sure you want to delete this record?')) {
        document.getElementById(formId).submit();
    }
}

// --- FLASH MESSAGE AUTO-DISMISS ---
document.addEventListener('DOMContentLoaded', function() {
    var alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(a) {
        setTimeout(function() {
            a.style.transition = 'opacity .5s';
            a.style.opacity = '0';
            setTimeout(function() { if (a.parentNode) a.parentNode.removeChild(a); }, 500);
        }, 4000);
    });
});

// --- PRINT RECEIPT ---
function printReceipt() {
    var w = window.open('', '_blank', 'width=500,height=700');
    var html = document.getElementById('receipt-content').innerHTML;
    w.document.write('<html><head><title>Payment Receipt</title>');
    w.document.write('<style>body{font-family:"Courier New",monospace;padding:24px;font-size:13px;color:#111}.receipt-header{text-align:center;border-bottom:2px dashed #ccc;padding-bottom:14px;margin-bottom:14px}.receipt-header h2{font-size:18px}.receipt-row{display:flex;justify-content:space-between;margin-bottom:6px}.receipt-row.total{border-top:2px dashed #ccc;padding-top:8px;margin-top:8px;font-size:16px;font-weight:800}.receipt-footer{text-align:center;margin-top:16px;border-top:2px dashed #ccc;padding-top:12px;font-size:11px;color:#555}</style>');
    w.document.write('</head><body>');
    w.document.write(html);
    w.document.write('</body></html>');
    w.document.close();
    w.focus();
    setTimeout(function() { w.print(); }, 400);
}

// --- PRINT PAGE ---
function printPage() {
    window.print();
}

// --- FORM VALIDATION ---
function validateForm(formId) {
    var form = document.getElementById(formId);
    if (!form) return true;
    var valid = true;
    form.querySelectorAll('[required]').forEach(function(el) {
        el.style.borderColor = '';
        if (!el.value.trim()) {
            el.style.borderColor = '#e74c3c';
            valid = false;
        }
    });
    if (!valid) {
        showAlert('Please fill in all required fields.', 'danger');
    }
    return valid;
}

// --- SHOW ALERT (dynamic) ---
function showAlert(msg, type) {
    type = type || 'info';
    var icons = { success:'✅', danger:'❌', warning:'⚠️', info:'ℹ️' };
    var div = document.createElement('div');
    div.className = 'alert alert-' + type + ' alert-dismissible';
    div.style.position = 'fixed';
    div.style.top = '20px';
    div.style.right = '20px';
    div.style.zIndex = '9999';
    div.style.minWidth = '280px';
    div.style.boxShadow = '0 4px 20px rgba(0,0,0,.15)';
    div.innerHTML = (icons[type] || '') + ' ' + msg;
    document.body.appendChild(div);
    setTimeout(function() {
        div.style.transition = 'opacity .4s';
        div.style.opacity = '0';
        setTimeout(function() { if (div.parentNode) div.parentNode.removeChild(div); }, 400);
    }, 3500);
}

// --- DATE HELPERS ---
function today() {
    return new Date().toISOString().slice(0, 10);
}

// Set default date on date inputs
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[type="date"].auto-today').forEach(function(el) {
        if (!el.value) el.value = today();
    });

    // Init search boxes
    document.querySelectorAll('[data-search-table]').forEach(function(input) {
        var tableId = input.getAttribute('data-search-table');
        input.addEventListener('keyup', function() {
            var q = this.value.toLowerCase();
            document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function(row) {
                row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    });
});

// --- PAYMENT METHOD TOGGLE ---
function togglePaymentRef(selectEl) {
    var method = selectEl.value;
    var refRow  = document.getElementById('ref-row');
    var refLabel = document.getElementById('ref-label');
    if (!refRow) return;
    if (method === 'Cash') {
        refRow.style.display = 'none';
    } else {
        refRow.style.display = '';
        if (refLabel) {
            if (method === 'Mpesa')         refLabel.textContent = 'Mpesa Transaction Code';
            else if (method === 'Bank Transfer') refLabel.textContent = 'Bank Reference No.';
            else if (method === 'Cheque')   refLabel.textContent = 'Cheque Number';
        }
    }
}

// --- CONFIRM APPROVE ---
function confirmApprove(msg, href) {
    if (confirm(msg || 'Approve this payment?')) {
        window.location.href = href;
    }
}
