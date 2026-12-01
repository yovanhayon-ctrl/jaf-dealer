/*
 * Form pengajuan pembelian (/mobil/{slug}/ajukan) — tanpa library.
 * Menampilkan/menyembunyikan isian kredit dan ringkasan cicilan live memakai rumus yang sama
 * dengan server (window.DealerCredit dari credit-simulation.js). Nilai yang disimpan tetap
 * dihitung ulang di server; tanpa JavaScript isian kredit selalu tampil.
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-purchase-form]');

    if (!form || !window.DealerCredit || typeof BigInt !== 'function') {
        return;
    }

    var credit = window.DealerCredit.create(form);
    var basePrice = BigInt(form.getAttribute('data-base-price') || form.getAttribute('data-price'));
    var price = BigInt(form.getAttribute('data-price'));
    var colorSelect = form.querySelector('#color');
    var purchasePriceEl = document.getElementById('purchaseCarPrice');
    var purchaseOldPriceEl = document.getElementById('purchaseOldPrice');
    var purchaseThumbEl = document.getElementById('purchaseCarThumb');
    var creditFields = form.querySelector('[data-credit-fields]');
    var dpInput = form.querySelector('[data-purchase-dp]');
    var tenorSelect = form.querySelector('[data-purchase-tenor]');
    var preview = form.querySelector('[data-purchase-preview]');
    var formatter = new Intl.NumberFormat('id-ID');
    var rupiah = function (value) { return 'Rp ' + formatter.format(value); };

    var updatePriceFromColor = function () {
        if (!colorSelect) return;
        var selectedOpt = colorSelect.options[colorSelect.selectedIndex];
        var extraPrice = 0n;
        if (selectedOpt && selectedOpt.getAttribute('data-extra-price')) {
            extraPrice = BigInt(selectedOpt.getAttribute('data-extra-price'));
        }
        price = basePrice + extraPrice;
        form.setAttribute('data-price', price.toString());

        if (purchaseOldPriceEl) {
            var baseRawPrice = BigInt(purchaseOldPriceEl.getAttribute('data-base-raw-price') || '0');
            if (baseRawPrice > 0n) {
                purchaseOldPriceEl.textContent = rupiah(baseRawPrice + extraPrice);
            }
        }
        if (purchasePriceEl) {
            purchasePriceEl.textContent = rupiah(price);
        }
        if (purchaseThumbEl && selectedOpt) {
            var thumbUrl = selectedOpt.getAttribute('data-thumb-url');
            if (thumbUrl) {
                purchaseThumbEl.src = thumbUrl;
            }
        }
        if (dpInput) {
            var minDp = credit.minDownPayment(price);
            var parent = dpInput.closest('.col-sm-6');
            if (parent) {
                var help = parent.querySelector('.form-text');
                if (help) {
                    help.textContent = 'Minimal ' + rupiah(minDp) + ' (' + (form.getAttribute('data-dp-min') || '20') + '%), maksimal ' + (form.getAttribute('data-dp-max') || '90') + '%.';
                }
            }
            var currentDigits = (dpInput.value || '').replace(/\D/g, '');
            if (currentDigits !== '' && BigInt(currentDigits) < minDp) {
                dpInput.value = formatter.format(minDp);
            }
        }
    };

    var isCredit = function () {
        var checked = form.querySelector('input[name="payment_method"]:checked');
        return checked !== null && checked.value === 'credit';
    };

    var render = function () {
        creditFields.classList.toggle('d-none', !isCredit());

        // Langkah "Pembayaran" di kotak langkah: hanya versi metode yang dipilih.
        form.querySelectorAll('[data-step-method]').forEach(function (step) {
            step.classList.toggle('d-none', step.getAttribute('data-step-method') !== (isCredit() ? 'credit' : 'cash'));
        });

        var digits = (dpInput.value || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 13);
        var downPayment = digits === '' ? null : BigInt(digits);
        var tenor = parseInt(tenorSelect.value, 10);
        var valid = downPayment !== null
            && downPayment >= credit.minDownPayment(price)
            && downPayment <= credit.maxDownPayment(price)
            && tenor in credit.rates;

        preview.classList.toggle('d-none', !valid);

        if (!valid) {
            return;
        }

        var result = credit.calculate(price, downPayment, tenor);
        ['monthly_installment', 'principal', 'total_payment'].forEach(function (key) {
            var element = preview.querySelector('[data-preview="' + key + '"]');
            if (element) {
                element.textContent = rupiah(result[key]);
            }
        });
        preview.querySelector('[data-preview="tenor_months"]').textContent = String(tenor);
    };

    if (colorSelect) {
        colorSelect.addEventListener('change', function () {
            updatePriceFromColor();
            render();
        });
    }

    form.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
        radio.addEventListener('change', render);
    });
    dpInput.addEventListener('input', render);
    tenorSelect.addEventListener('change', render);
    render();

    var addressInput = form.querySelector('[data-purchase-address]');
    if (addressInput) {
        var addressGroup = addressInput.closest('.mb-3');
        var helpText = addressGroup ? addressGroup.querySelector('.form-text') : null;
        var feedback = addressGroup ? addressGroup.querySelector('.invalid-feedback') : null;
        if (!feedback && addressGroup) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            addressGroup.appendChild(feedback);
        }

        var addressErrorMessage = function (raw) {
            var val = (raw || '').trim();
            if (val === '') {
                return 'Alamat lengkap wajib diisi.';
            }
            if (val.length < 10) {
                return 'Alamat terlalu pendek, tuliskan alamat lengkap (minimal 10 karakter).';
            }
            if (!/^[\p{L}\p{N}\s.,\-\/()#'’]+$/u.test(val) || /([^\s])\1{4,}/u.test(val) || /\d{6,}/.test(val)) {
                return 'Alamat lengkap tidak valid. Cantumkan nama jalan/komplek dan kota dengan benar, bukan hanya angka atau huruf acak.';
            }
            var letters = val.match(/\p{L}/gu) || [];
            var words = val.match(/\p{L}{2,}/gu) || [];
            var uniqueLetters = new Set(letters.map(function (c) { return c.toLowerCase(); }));
            if (letters.length < 6 || words.length < 2 || uniqueLetters.size < 4) {
                return 'Alamat lengkap tidak valid. Cantumkan nama jalan/komplek dan kota dengan benar, bukan hanya angka atau huruf acak.';
            }
            return '';
        };

        var syncAddressValidity = function (forceShow) {
            var msg = addressErrorMessage(addressInput.value);
            if (!forceShow && msg === '') {
                addressInput.classList.remove('is-invalid');
                if (feedback) feedback.textContent = '';
                if (helpText) helpText.classList.remove('d-none');
                return true;
            }
            if (msg !== '' && (forceShow || addressInput.dataset.touched === '1')) {
                addressInput.classList.add('is-invalid');
                if (feedback) feedback.textContent = msg;
                if (helpText) helpText.classList.add('d-none');
                return false;
            }
            addressInput.classList.remove('is-invalid');
            if (helpText) helpText.classList.remove('d-none');
            return true;
        };

        addressInput.addEventListener('blur', function () {
            addressInput.dataset.touched = '1';
            syncAddressValidity(true);
        });

        addressInput.addEventListener('input', function () {
            if (addressInput.dataset.touched === '1' || addressInput.classList.contains('is-invalid')) {
                syncAddressValidity(false);
            }
        });

        form.addEventListener('submit', function (event) {
            addressInput.dataset.touched = '1';
            if (!syncAddressValidity(true)) {
                event.preventDefault();
                event.stopImmediatePropagation();
                addressInput.focus();
            }
        });
    }
});
