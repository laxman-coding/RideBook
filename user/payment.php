<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../includes/fare.php';

// Only the trip identity comes from the URL. Distance and fare are priced
// server-side, so editing the query string cannot change what the user pays.
$from    = $_GET['from'] ?? '';
$to      = $_GET['to'] ?? '';
$vehicle = $_GET['vehicle'] ?? '';

$quote = quote_trip($conn, $from, $to, $vehicle);

if (!$quote['ok']) {
    header("Location: booking.php");
    exit();
}

$distance = $quote['distance_km'];
$fare     = $quote['fare'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #eef1f5;
               min-height: 100vh; color: #222; }
        .page-wrap { width: min(980px, calc(100% - 32px));
                     margin: 0 auto; padding: 24px 0 40px; }

        /* Header */
        .header { display: flex; align-items: center;
                  padding: 18px 20px; border-bottom: 1px solid #eee; }
        .back-btn { font-size: 22px; margin-right: 15px;
                    text-decoration: none; color: #333; }
        .header h2 { font-size: 18px; color: #333; }

        /* Fare Summary */
        .fare-summary { background: #fff8ee; margin: 20px;
                        border-radius: 14px; padding: 16px 20px;
                        border: 1px solid #f5a623; }
        .fare-summary h3 { font-size: 13px; color: #888; margin-bottom: 8px; }
        .fare-row { display: flex; justify-content: space-between;
                    font-size: 14px; color: #555; margin-bottom: 5px; }
        .fare-amount { display: flex; justify-content: space-between;
                       margin-top: 10px; padding-top: 10px;
                       border-top: 1px dashed #f5a623; }
        .fare-amount span:first-child { font-size: 15px; font-weight: bold; color: #333; }
        .fare-amount span:last-child { font-size: 22px; font-weight: bold; color: #f5a623; }

        /* Section Title */
        .section-title { padding: 5px 20px 12px;
                         font-size: 15px; font-weight: bold; color: #333; }

        /* Payment Options */
        .payment-options { padding: 0 20px; }
        .payment-card { display: flex; align-items: center;
                        border: 2px solid #eee; border-radius: 14px;
                        padding: 16px; margin-bottom: 12px;
                        cursor: pointer; transition: all 0.2s; }
        .payment-card:hover { border-color: #f5a623; background: #fffaf3; }
        .payment-card.selected { border-color: #f5a623; background: #fff8ee; }
        .payment-icon { font-size: 28px; margin-right: 15px; }
        .payment-info h4 { font-size: 15px; color: #222; }
        .payment-info p { font-size: 12px; color: #999; margin-top: 3px; }
        .radio-dot { margin-left: auto; width: 20px; height: 20px;
                     border: 2px solid #ddd; border-radius: 50%;
                     display: flex; align-items: center; justify-content: center; }
        .radio-dot.checked { border-color: #f5a623; }
        .radio-dot.checked::after { content: ''; width: 10px; height: 10px;
                                     background: #f5a623; border-radius: 50%; }

        /* Debit Card Form */
        .card-form { background: #f9f9f9; border-radius: 14px;
                     padding: 20px; margin: 0 20px 15px; display: none; }
        .card-form.show { display: block; }

        /* Card Preview */
        .card-preview { background: linear-gradient(135deg, #1a1a2e, #16213e);
                        border-radius: 16px; padding: 22px;
                        margin-bottom: 18px; color: white; }
        .card-preview .bank-name { font-size: 13px; color: #aaa; margin-bottom: 20px; }
        .card-preview .card-number { font-size: 18px; letter-spacing: 3px;
                                      margin-bottom: 18px; font-family: monospace; }
        .card-preview .card-bottom { display: flex; justify-content: space-between; }
        .card-preview .card-bottom .label { font-size: 10px; color: #aaa; }
        .card-preview .card-bottom .value { font-size: 14px; font-weight: bold; }
        .card-chip { font-size: 24px; margin-bottom: 10px; }

        .form-group { margin-bottom: 14px; }
        .form-group label { font-size: 12px; color: #888; margin-bottom: 5px; display: block; }
        .form-group input { width: 100%; padding: 12px 14px;
                            border: 1px solid #eee; border-radius: 10px;
                            font-size: 14px; background: white; outline: none; }
        .form-group input:focus { border-color: #f5a623; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

        /* UPI Options */
        .upi-options { background: #f9f9f9; border-radius: 14px;
                       padding: 20px; margin: 0 20px 15px; display: none; }
        .upi-options.show { display: block; }
        .upi-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .upi-card { border: 2px solid #eee; border-radius: 12px;
                    padding: 16px 10px; text-align: center;
                    cursor: pointer; transition: all 0.2s; background: white; }
        .upi-card:hover { border-color: #f5a623; }
        .upi-card.selected { border-color: #f5a623; background: #fff8ee; }
        .upi-emoji { font-size: 32px; margin-bottom: 8px; }
        .upi-name { font-size: 13px; font-weight: bold; color: #333; }
        .upi-sub { font-size: 11px; color: #999; margin-top: 2px; }

        .upi-input-box { margin-top: 16px; display: none; }
        .upi-input-box.show { display: block; }
        .upi-input-box input { width: 100%; padding: 12px 14px;
                               border: 1px solid #eee; border-radius: 10px;
                               font-size: 14px; outline: none; background: white; }
        .upi-input-box input:focus { border-color: #f5a623; }

        /* Net Banking */
        .netbanking-form { background: #f9f9f9; border-radius: 14px;
                           padding: 20px; margin: 0 20px 15px; display: none; }
        .netbanking-form.show { display: block; }
        .bank-list { display: grid; grid-template-columns: repeat(2,1fr); gap: 10px; }
        .bank-item { border: 2px solid #eee; border-radius: 10px;
                     padding: 12px; text-align: center; cursor: pointer;
                     background: white; font-size: 13px; color: #333;
                     font-weight: 500; transition: all 0.2s; }
        .bank-item:hover { border-color: #f5a623; }
        .bank-item.selected { border-color: #f5a623; background: #fff8ee; }
        .bank-emoji { font-size: 22px; margin-bottom: 5px; }

        /* Pay Button */
        .pay-btn-box { padding: 20px; }
        .pay-btn { width: 100%; padding: 15px; background: #f5a320;
                   color: white; border: none; border-radius: 14px;
                   font-size: 17px; font-weight: bold; cursor: pointer; }
        .pay-btn:hover { background: #e0951f; }
        .pay-btn:disabled { background: #ddd; cursor: not-allowed; }

        .page-end { height: 30px; }
        @media (min-width: 860px) {
            .payment-options { display: grid; grid-template-columns: repeat(3, 1fr);
                               gap: 12px; }
            .payment-card { margin-bottom: 0; align-items: flex-start; }
            .upi-grid, .bank-list { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 560px) {
            .page-wrap { width: 100%; padding: 0 0 30px; }
            .form-row, .upi-grid, .bank-list { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main class="page-wrap">

<!-- Header -->
<div class="header">
    <a href="booking.php" class="back-btn">‹</a>
    <h2>Payment</h2>
</div>

<!-- Fare Summary -->
<div class="fare-summary">
    <h3>Booking Summary</h3>
    <div class="fare-row">
        <span>Route</span>
        <span><?= h($from) ?> → <?= h($to) ?></span>
    </div>
    <div class="fare-row">
        <span>Vehicle</span>
        <span><?= h(ucfirst($vehicle)) ?></span>
    </div>
    <div class="fare-row">
        <span>Distance</span>
        <span><?= h($distance) ?> km</span>
    </div>
    <div class="fare-amount">
        <span>Total Amount</span>
        <span>₹<?= number_format($fare, 0) ?></span>
    </div>
</div>

<!-- Payment Method -->
<div class="section-title">Choose your payment method</div>

<div class="payment-options">

    <!-- Debit Card -->
    <div class="payment-card" onclick="selectMethod('card')" id="opt-card">
        <div class="payment-icon">💳</div>
        <div class="payment-info">
            <h4>Debit / Credit Card</h4>
            <p>Visa, Mastercard, Rupay</p>
        </div>
        <div class="radio-dot" id="dot-card"></div>
    </div>

    <!-- UPI -->
    <div class="payment-card" onclick="selectMethod('upi')" id="opt-upi">
        <div class="payment-icon">📱</div>
        <div class="payment-info">
            <h4>UPI</h4>
            <p>GPay, PhonePe, Paytm, BharatPe</p>
        </div>
        <div class="radio-dot" id="dot-upi"></div>
    </div>

    <!-- Net Banking -->
    <div class="payment-card" onclick="selectMethod('netbanking')" id="opt-netbanking">
        <div class="payment-icon">🏦</div>
        <div class="payment-info">
            <h4>Net Banking</h4>
            <p>SBI, HDFC, ICICI, PNB aur aur</p>
        </div>
        <div class="radio-dot" id="dot-netbanking"></div>
    </div>

</div>

<!-- Debit Card Form -->
<div class="card-form" id="card-form">
    <!-- Card Preview -->
    <div class="card-preview">
        <div class="card-chip">▣</div>
        <div class="bank-name">YOUR BANK</div>
        <div class="card-number" id="preview-number">•••• •••• •••• ••••</div>
        <div class="card-bottom">
            <div>
                <div class="label">CARD HOLDER</div>
                <div class="value" id="preview-name">FULL NAME</div>
            </div>
            <div>
                <div class="label">EXPIRES</div>
                <div class="value" id="preview-expiry">MM/YY</div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Card Number</label>
        <input type="text" id="card-number" maxlength="19"
               placeholder="1234 5678 9012 3456"
               oninput="formatCard(this)">
    </div>
    <div class="form-group">
        <label>Card Holder Name</label>
        <input type="text" id="card-name" placeholder="Enter your name"
               oninput="document.getElementById('preview-name').textContent = this.value.toUpperCase() || 'FULL NAME'">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Expiry Date</label>
            <input type="text" id="card-expiry" placeholder="MM/YY"
                   maxlength="5" oninput="formatExpiry(this)">
        </div>
        <div class="form-group">
            <label>CVV</label>
            <input type="password" id="card-cvv" placeholder="•••" maxlength="3">
        </div>
    </div>
</div>

<!-- UPI Options -->
<div class="upi-options" id="upi-form">
    <div class="upi-grid">
        <div class="upi-card" onclick="selectUPI('gpay', this)">
            <div class="upi-emoji">🔵</div>
            <div class="upi-name">Google Pay</div>
            <div class="upi-sub">GPay</div>
        </div>
        <div class="upi-card" onclick="selectUPI('phonepe', this)">
            <div class="upi-emoji">🟣</div>
            <div class="upi-name">PhonePe</div>
            <div class="upi-sub">PhonePe UPI</div>
        </div>
        <div class="upi-card" onclick="selectUPI('paytm', this)">
            <div class="upi-emoji">🔷</div>
            <div class="upi-name">Paytm</div>
            <div class="upi-sub">Paytm UPI</div>
        </div>
        <div class="upi-card" onclick="selectUPI('bharatpe', this)">
            <div class="upi-emoji">🟠</div>
            <div class="upi-name">BharatPe</div>
            <div class="upi-sub">BharatPe UPI</div>
        </div>
    </div>

    <!-- UPI ID Input -->
    <div class="upi-input-box" id="upi-input-box">
        <div class="form-group" style="margin-top:14px; margin-bottom:0;">
            <label id="upi-label">Enter UPI ID</label>
            <input type="text" id="upi-id" placeholder="yourname@upi">
        </div>
    </div>
</div>

<!-- Net Banking -->
<div class="netbanking-form" id="netbanking-form">
    <div class="bank-list">
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>SBI
        </div>
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>HDFC
        </div>
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>ICICI
        </div>
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>PNB
        </div>
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>Axis Bank
        </div>
        <div class="bank-item" onclick="selectBank(this)">
            <div class="bank-emoji">🏦</div>Bank of Baroda
        </div>
    </div>
</div>

<!-- Pay Button -->
<div class="pay-btn-box">
    <button class="pay-btn" id="pay-btn" onclick="processPayment()">
        🔒 ₹<?= number_format($fare, 0) ?> Pay 
    </button>
</div>

<div class="page-end"></div>
</main>

<script>
let selectedMethod = '';
let selectedUPI    = '';
let selectedBank   = '';

// js() emits its own quotes and escapes anything that could break out of
// this <script> block, so these values are safe even though they trace back
// to the query string.
const fare     = <?= js((float) $fare) ?>;
const from     = <?= js($from) ?>;
const to       = <?= js($to) ?>;
const vehicle  = <?= js($vehicle) ?>;
const distance = <?= js((string) $distance) ?>;

function selectMethod(method) {
    // Reset all
    ['card','upi','netbanking'].forEach(m => {
        document.getElementById('opt-' + m).classList.remove('selected');
        document.getElementById('dot-' + m).classList.remove('checked');
    });
    document.getElementById('card-form').classList.remove('show');
    document.getElementById('upi-form').classList.remove('show');
    document.getElementById('netbanking-form').classList.remove('show');

    // Select chosen
    selectedMethod = method;
    document.getElementById('opt-' + method).classList.add('selected');
    document.getElementById('dot-' + method).classList.add('checked');

    if (method === 'card')       document.getElementById('card-form').classList.add('show');
    if (method === 'upi')        document.getElementById('upi-form').classList.add('show');
    if (method === 'netbanking') document.getElementById('netbanking-form').classList.add('show');
}

function selectUPI(app, el) {
    document.querySelectorAll('.upi-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    selectedUPI = app;
    document.getElementById('upi-input-box').classList.add('show');
    const labels = { gpay: 'Google Pay UPI ID', phonepe: 'PhonePe UPI ID',
                     paytm: 'Paytm UPI ID', bharatpe: 'BharatPe UPI ID' };
    document.getElementById('upi-label').textContent = labels[app];
    document.getElementById('upi-id').placeholder = 'yourname@' + app;
}

function selectBank(el) {
    document.querySelectorAll('.bank-item').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
    selectedBank = el.innerText.trim();
}

function formatCard(input) {
    let val = input.value.replace(/\D/g, '').substring(0, 16);
    input.value = val.replace(/(.{4})/g, '$1 ').trim();
    let display = val.padEnd(16, '•');
    document.getElementById('preview-number').textContent =
        display.replace(/(.{4})/g, '$1 ').trim();
}

function formatExpiry(input) {
    let val = input.value.replace(/\D/g, '');
    if (val.length >= 2) val = val.substring(0,2) + '/' + val.substring(2,4);
    input.value = val;
    document.getElementById('preview-expiry').textContent = val || 'MM/YY';
}

function processPayment() {
    if (!selectedMethod) {
        alert('Payment method choose karo pehle!');
        return;
    }

    // Basic validation
    if (selectedMethod === 'card') {
        const num  = document.getElementById('card-number').value.replace(/\s/g,'');
        const name = document.getElementById('card-name').value;
        const exp  = document.getElementById('card-expiry').value;
        const cvv  = document.getElementById('card-cvv').value;
        if (num.length < 16 || !name || exp.length < 5 || cvv.length < 3) {
            alert('Enter the full card details correctly!');
            return;
        }
    }
    if (selectedMethod === 'upi') {
        if (!selectedUPI) { alert('UPI app select karo!'); return; }
        const uid = document.getElementById('upi-id').value;
        if (!uid.includes('@')) { alert('Enter valid UPI ID (e.g. name@gpay)'); return; }
    }
    if (selectedMethod === 'netbanking') {
        if (!selectedBank) { alert('Select your bank!'); return; }
    }

    // Redirect to success with booking save
    const btn = document.getElementById('pay-btn');
    btn.disabled = true;
    btn.textContent = '⏳ Processing...';

    setTimeout(() => {
        // Fare and distance are deliberately not passed — booking_confirm.php
        // reprices the trip from the database before saving it.
        window.location.href =
            `booking_confirm.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`
            + `&vehicle=${encodeURIComponent(vehicle)}&method=${encodeURIComponent(selectedMethod)}`;
    }, 1500);
}
</script>

</body>
</html>
