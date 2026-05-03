// ============================================================
// PHARMACY POS - MAIN JS
// ============================================================

$(document).ready(function () {

    // ---- Sidebar Toggle ----
    $('#sidebarToggle').on('click', function () {
        $('#sidebar-wrapper').toggleClass('collapsed');
        localStorage.setItem('sidebarCollapsed', $('#sidebar-wrapper').hasClass('collapsed'));
    });

    // Restore sidebar state
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        $('#sidebar-wrapper').addClass('collapsed');
    }

    // ---- Auto-dismiss alerts ----
    setTimeout(function () {
        $('.alert.alert-success, .alert.alert-info').fadeOut('slow');
    }, 4000);

    // ---- Confirm delete ----
    $(document).on('click', '.btn-delete', function (e) {
        if (!confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

    // ---- Confirm void/cancel ----
    $(document).on('click', '.btn-void', function (e) {
        if (!confirm('Are you sure you want to void this transaction?')) {
            e.preventDefault();
        }
    });

    // ---- Number formatting ----
    window.formatCurrency = function (amount) {
        return 'GHS' + parseFloat(amount || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    };

    // ---- Form validation helper ----
    $('form.needs-validation').on('submit', function (e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        $(this).addClass('was-validated');
    });

    // ---- Barcode input focus on POS ----
    if ($('#barcode-input').length) {
        $('#barcode-input').focus();
    }

    // ---- Tooltips ----
    $('[data-bs-toggle="tooltip"]').each(function () {
        new bootstrap.Tooltip(this);
    });
});

// ============================================================
// POS TERMINAL LOGIC
// ============================================================

var POSCart = {
    items: [],
    discount: 0,
    discountType: 'percentage',
    taxRate: 0,
    customerId: null,
    prescriptionId: null,
    insuranceCoverage: 0,

    addItem: function (medicine) {
        var existing = this.items.find(function (i) { return i.id === medicine.id && i.batch_id === medicine.batch_id; });
        if (existing) {
            if (existing.qty < medicine.max_qty) {
                existing.qty++;
                existing.total = existing.qty * existing.unit_price * (1 - existing.discount / 100);
            } else {
                alert('Cannot add more. Only ' + medicine.max_qty + ' units in stock.');
                return;
            }
        } else {
            this.items.push({
                id: medicine.id,
                name: medicine.name,
                batch_id: medicine.batch_id,
                batch_number: medicine.batch_number,
                unit_price: parseFloat(medicine.selling_price),
                qty: 1,
                max_qty: parseInt(medicine.stock),
                discount: 0,
                total: parseFloat(medicine.selling_price),
                requires_prescription: medicine.requires_prescription
            });
        }
        this.render();
    },

    removeItem: function (index) {
        this.items.splice(index, 1);
        this.render();
    },

    updateQty: function (index, qty) {
        qty = parseInt(qty);
        if (qty < 1) { this.removeItem(index); return; }
        if (qty > this.items[index].max_qty) {
            alert('Only ' + this.items[index].max_qty + ' units available.');
            qty = this.items[index].max_qty;
        }
        this.items[index].qty = qty;
        this.items[index].total = qty * this.items[index].unit_price * (1 - this.items[index].discount / 100);
        this.render();
    },

    updateItemDiscount: function (index, disc) {
        disc = Math.min(parseFloat(disc) || 0, 100);
        this.items[index].discount = disc;
        this.items[index].total = this.items[index].qty * this.items[index].unit_price * (1 - disc / 100);
        this.render();
    },

    subtotal: function () {
        return this.items.reduce(function (s, i) { return s + i.total; }, 0);
    },

    discountAmount: function () {
        var sub = this.subtotal();
        if (this.discountType === 'percentage') return sub * (this.discount / 100);
        return Math.min(parseFloat(this.discount) || 0, sub);
    },

    insuranceAmount: function () {
        return (this.subtotal() - this.discountAmount()) * (this.insuranceCoverage / 100);
    },

    taxAmount: function () {
        return (this.subtotal() - this.discountAmount() - this.insuranceAmount()) * (this.taxRate / 100);
    },

    total: function () {
        return Math.max(0, this.subtotal() - this.discountAmount() - this.insuranceAmount() + this.taxAmount());
    },

    clear: function () {
        this.items = [];
        this.discount = 0;
        this.discountType = 'percentage';
        this.insuranceCoverage = 0;
        this.customerId = null;
        this.prescriptionId = null;
        this.render();
    },

    render: function () {
        var html = '';
        if (this.items.length === 0) {
            html = '<div class="text-center text-muted py-4"><i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>Cart is empty</div>';
        } else {
            this.items.forEach(function (item, idx) {
                html += '<div class="cart-item">';
                html += '<div class="d-flex justify-content-between align-items-start">';
                html += '<div class="flex-grow-1 me-2"><span class="fw-semibold small">' + escapeHtml(item.name) + '</span>';
                if (item.requires_prescription) html += ' <span class="badge bg-warning text-dark" style="font-size:0.65rem">Rx</span>';
                html += '<br><small class="text-muted">Batch: ' + escapeHtml(item.batch_number) + ' · GHS' + item.unit_price.toFixed(2) + '</small></div>';
                html += '<button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="POSCart.removeItem(' + idx + ')"><i class="fas fa-times"></i></button>';
                html += '</div>';
                html += '<div class="d-flex align-items-center gap-2 mt-1">';
                html += '<div class="input-group input-group-sm" style="width:100px">';
                html += '<button class="btn btn-outline-secondary py-0" onclick="POSCart.updateQty(' + idx + ',' + (item.qty - 1) + ')">−</button>';
                html += '<input type="number" class="form-control text-center py-0" value="' + item.qty + '" min="1" max="' + item.max_qty + '" onchange="POSCart.updateQty(' + idx + ',this.value)" style="width:40px">';
                html += '<button class="btn btn-outline-secondary py-0" onclick="POSCart.updateQty(' + idx + ',' + (item.qty + 1) + ')">+</button>';
                html += '</div>';
                html += '<div class="input-group input-group-sm" style="width:90px">';
                html += '<span class="input-group-text py-0">%</span>';
                html += '<input type="number" class="form-control py-0" placeholder="Disc" value="' + item.discount + '" min="0" max="100" onchange="POSCart.updateItemDiscount(' + idx + ',this.value)">';
                html += '</div>';
                html += '<span class="ms-auto fw-bold small">GHS' + item.total.toFixed(2) + '</span>';
                html += '</div></div>';
            });
        }
        $('#cart-items').html(html);

        // Update totals
        $('#cart-subtotal').text('GHS' + this.subtotal().toFixed(2));
        $('#cart-discount').text('−GHS' + this.discountAmount().toFixed(2));
        $('#cart-insurance').text('−GHS' + this.insuranceAmount().toFixed(2));
        $('#cart-tax').text('+GHS' + this.taxAmount().toFixed(2));
        $('#cart-total').text('GHS' + this.total().toFixed(2));
        $('#cart-count').text(this.items.length);

        // Enable/disable checkout
        $('#btn-checkout').prop('disabled', this.items.length === 0);
    }
};

function escapeHtml(text) {
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function (m) { return map[m]; });
}
