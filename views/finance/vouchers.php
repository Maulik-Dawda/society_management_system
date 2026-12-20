<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Voucher Generation - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
</head>
<body>

<div class="app">
  <?php $activePage = 'vouchers'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <?php
      $voucherList = $vouchers ?? [];
      $totalVouchers = count($voucherList);
      $totalAmount = array_sum(array_map(fn($v) => floatval($v['amount'] ?? 0), $voucherList));
      $thisMonthCount = count(array_filter($voucherList, fn($v) => substr($v['voucher_date'] ?? '', 0, 7) === date('Y-m')));
      ?>

      <div class="topbar">
        <div>
          <h1>Payment Vouchers</h1>
          <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">Upload vendor bills, enter itemized details, and download official vouchers with attached bill PDFs.</div>
        </div>
        <div class="meta">Total Vouchers<br><b><?= $totalVouchers ?></b> generated</div>
      </div>

      <?php
      $flashSuccess = Session::getFlash('success');
      $flashError = Session::getFlash('error');
      ?>
      <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($flashError) ?></div>
      <?php endif; ?>

      <?php if (empty($canGenerateVoucher)): ?>
        <div class="alert" style="background:var(--accent-amber-tint); color:#92400E; border:1px solid rgba(245,158,11,0.3);">
          ℹ️ <strong>Read-Only View:</strong> Only the <b>Secretary, Chairman, Treasurer, or System Admin</b> can upload bills and generate new payment vouchers.
        </div>
      <?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="label">Total Vouchers</div>
          <div class="val"><?= $totalVouchers ?></div>
          <div class="sub">With attached bills</div>
        </div>
        <div class="stat-card">
          <div class="label">Total Voucher Value</div>
          <div class="val" style="color:var(--primary);">₹ <?= number_format($totalAmount, 0) ?></div>
          <div class="sub">Cumulative billed</div>
        </div>
        <div class="stat-card">
          <div class="label">This Month</div>
          <div class="val"><?= $thisMonthCount ?></div>
          <div class="sub"><?= date('M Y') ?></div>
        </div>
        <div class="stat-card">
          <div class="label">PDF Format</div>
          <div class="val">Merged</div>
          <div class="sub">Voucher + Attached Bill</div>
        </div>
      </div>

      <div class="controls">
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="text" id="voucherSearch" class="form-control" placeholder="Search voucher, company, bill no..." oninput="filterVouchers()" style="width:260px; padding:9px 14px; font-size:13px;">
        </div>
        <?php if (!empty($canGenerateVoucher)): ?>
          <button type="button" class="btn" onclick="document.getElementById('voucherDrawer').classList.add('open')">＋ Generate New Voucher</button>
        <?php endif; ?>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:130px 105px 1.3fr 130px 115px 190px;">
          <div>Voucher No.</div>
          <div>Date</div>
          <div>Company & Items</div>
          <div>Prepared By</div>
          <div style="text-align:right;">Amount</div>
          <div style="text-align:right;">Download / Bill</div>
        </div>

        <?php if (!empty($voucherList)): ?>
          <?php foreach ($voucherList as $v): ?>
            <?php
              $items = json_decode($v['items_json'] ?? '[]', true);
              $itemCount = is_array($items) ? count($items) : 0;
              $firstItem = ($itemCount > 0) ? ($items[0]['description'] ?? '') : '';
            ?>
            <div class="lrow voucher-row"
                 data-search="<?= htmlspecialchars(strtolower(($v['voucher_number'] ?? '') . ' ' . ($v['company_name'] ?? '') . ' ' . ($v['bill_number'] ?? '') . ' ' . ($v['category'] ?? ''))) ?>"
                 style="grid-template-columns:130px 105px 1.3fr 130px 115px 190px;">
              <div>
                <span class="slot"><?= htmlspecialchars($v['voucher_number']) ?></span>
                <span style="display:block; font-size:11px; color:var(--text-muted);"><?= htmlspecialchars($v['category'] ?? 'General') ?></span>
              </div>
              <div class="date"><?= date('d M Y', strtotime($v['voucher_date'])) ?></div>
              <div class="cat">
                <?= htmlspecialchars($v['company_name']) ?>
                <span class="sub">
                  <?php if (!empty($v['bill_number'])): ?>Bill: <?= htmlspecialchars($v['bill_number']) ?> · <?php endif; ?>
                  <?= $itemCount > 0 ? ($itemCount . ' item(s): ' . htmlspecialchars($firstItem)) : htmlspecialchars($v['notes'] ?: 'Attached Bill PDF') ?>
                </span>
              </div>
              <div class="vendor">
                <strong style="color:var(--text-main);"><?= htmlspecialchars($v['created_by_name'] ?? 'Authority') ?></strong>
                <span style="display:block; font-size:11px;"><?= htmlspecialchars($v['created_by_role'] ?? 'Secretary') ?></span>
              </div>
              <div class="amt" style="color:var(--primary-dark);">₹ <?= number_format(floatval($v['amount']), 2) ?></div>
              <div style="display:flex; justify-content:flex-end; gap:6px; flex-wrap:wrap;">
                <button type="button" class="btn" style="padding:7px 11px; font-size:12px;" onclick="downloadMergedVoucherPdf(<?= intval($v['id']) ?>, this)">⬇ Download PDF</button>
                <a href="/vouchers/bill?id=<?= intval($v['id']) ?>" target="_blank" class="rowbtn" style="text-decoration:none;">Bill</a>
                <?php if (!empty($canGenerateVoucher)): ?>
                  <form action="/vouchers/delete" method="POST" style="display:inline;" onsubmit="return confirm('Delete voucher <?= htmlspecialchars($v['voucher_number']) ?>?');">
                    <input type="hidden" name="id" value="<?= intval($v['id']) ?>">
                    <button type="submit" class="rowbtn" style="color:var(--accent-rose); border-color:rgba(225,29,72,0.3);">✕</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding:40px 20px; text-align:center; color:var(--text-muted);">
            <div style="font-size:30px; margin-bottom:8px;">🧾</div>
            <div style="font-weight:600; color:var(--text-main); margin-bottom:4px;">No vouchers generated yet</div>
            <div style="font-size:13px;">Upload a vendor bill PDF and fill in the bill details to generate a downloadable voucher with the bill attached.</div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php if (!empty($canGenerateVoucher)): ?>
<!-- Generate Voucher Drawer -->
<div class="overlay" id="voucherDrawer">
  <form class="drawer" action="/vouchers/create" method="POST" enctype="multipart/form-data" style="width:540px; max-width:96vw;">
    <button type="button" class="close-btn" onclick="document.getElementById('voucherDrawer').classList.remove('open')">✕</button>
    <h2>Generate Payment Voucher</h2>
    <div class="hint">Upload the vendor Bill PDF first to auto-fill details. Any fields not found in the bill will remain empty for manual entry.</div>

    <!-- Step 1: Upload Bill PDF First -->
    <div class="field" style="background:var(--primary-light); border:1.5px dashed var(--primary); border-radius:12px; padding:14px; margin-bottom:18px;">
      <label style="color:var(--primary-dark); margin-bottom:8px;">1. Upload Vendor Bill PDF * (.pdf only)</label>
      <input type="file" id="billPdfInput" name="bill_pdf" accept="application/pdf,.pdf" required onchange="extractBillPdfData(this)" style="background:#fff; padding:10px; border:1px solid var(--border); border-radius:8px;">
      <div id="billExtractStatus" style="font-size:11.5px; color:var(--text-muted); margin-top:6px;">
        Upload a bill PDF to automatically extract company, bill number, date, items, and amount.
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Voucher Number *</label>
        <input type="text" name="voucher_number" id="vVoucherNumber" value="<?= htmlspecialchars($nextVoucherNumber ?? 'VCH-2026-0001') ?>" required>
      </div>
      <div class="field">
        <label>Voucher Date *</label>
        <input type="date" name="voucher_date" id="vVoucherDate" value="<?= date('Y-m-d') ?>" required>
      </div>
    </div>

    <div class="field">
      <label>Company / Vendor Name *</label>
      <input type="text" name="company_name" id="vCompanyName" placeholder="e.g. Apex Lift & Electricals Pvt. Ltd." required>
    </div>

    <div class="row2">
      <div class="field">
        <label>Bill / Invoice Number</label>
        <input type="text" name="bill_number" id="vBillNumber" placeholder="e.g. INV-2026-412">
      </div>
      <div class="field">
        <label>Bill Date</label>
        <input type="date" name="bill_date" id="vBillDate" value="">
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Expense Category</label>
        <select name="category" id="vCategory">
          <option value="">-- Select Category --</option>
          <option value="Repairs & Maintenance">Repairs & Maintenance</option>
          <option value="Electricity">Electricity</option>
          <option value="Water & Tanker">Water & Tanker</option>
          <option value="Security Services">Security Services</option>
          <option value="Housekeeping">Housekeeping</option>
          <option value="Lift AMC">Lift AMC</option>
          <option value="Garden & Landscaping">Garden & Landscaping</option>
          <option value="Office & Admin">Office & Admin</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <div class="field">
        <label>Payment Mode</label>
        <select name="payment_mode" id="vPaymentMode">
          <option value="">-- Select Mode --</option>
          <option value="Bank Transfer / NEFT">Bank Transfer / NEFT</option>
          <option value="UPI">UPI</option>
          <option value="Cheque">Cheque</option>
          <option value="Cash">Cash</option>
        </select>
      </div>
    </div>

    <div class="sectionlbl" style="display:flex; justify-content:space-between; align-items:center;">
      <span>Bill Items / Particulars</span>
      <button type="button" class="rowbtn" onclick="addVoucherItemRow()">＋ Add Item</button>
    </div>

    <div id="voucherItemsWrap" style="margin-bottom:14px;">
      <div class="v-item-row" style="display:grid; grid-template-columns:1fr 65px 95px 32px; gap:8px; margin-bottom:8px; align-items:center;">
        <input type="text" name="item_name[]" placeholder="Item / Service description" style="padding:8px 10px; border:1px solid var(--border); border-radius:8px; font-size:13px;">
        <input type="number" name="item_qty[]" value="" min="1" step="1" oninput="recalcVoucherTotal()" placeholder="Qty" style="padding:8px 8px; border:1px solid var(--border); border-radius:8px; font-size:13px;">
        <input type="number" name="item_rate[]" value="" min="0" step="0.01" oninput="recalcVoucherTotal()" placeholder="Rate (₹)" style="padding:8px 8px; border:1px solid var(--border); border-radius:8px; font-size:13px;">
        <button type="button" onclick="removeVoucherItemRow(this)" style="background:none; border:none; color:var(--accent-rose); cursor:pointer; font-size:15px;">✕</button>
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Total Amount (₹) *</label>
        <input type="number" name="amount" id="voucherTotalAmount" step="0.01" min="1" placeholder="0.00" required>
      </div>
      <div class="field">
        <label>Payment Ref / Cheque No.</label>
        <input type="text" name="payment_ref" id="vPaymentRef" placeholder="UTR / Cheque No.">
      </div>
    </div>

    <div class="field">
      <label>Narration / Notes</label>
      <input type="text" name="notes" id="vNotes" placeholder="Brief note for audit & voucher">
    </div>

    <button type="submit" class="save-btn">Generate Voucher & Attach Bill</button>
  </form>
</div>
<?php endif; ?>

<script>
function filterVouchers() {
  const q = (document.getElementById('voucherSearch').value || '').trim().toLowerCase();
  document.querySelectorAll('.voucher-row').forEach(row => {
    const text = row.getAttribute('data-search') || '';
    const match = (!q || text.includes(q));
    row.dataset.filterHidden = match ? '' : '1';
  });
  if (typeof window.refreshPagination === 'function') {
    window.refreshPagination(true);
  }
}

function addVoucherItemRow(desc = '', qty = '', rate = '') {
  const wrap = document.getElementById('voucherItemsWrap');
  const div = document.createElement('div');
  div.className = 'v-item-row';
  div.style.cssText = 'display:grid; grid-template-columns:1fr 65px 95px 32px; gap:8px; margin-bottom:8px; align-items:center;';

  const nameInp = document.createElement('input');
  nameInp.type = 'text';
  nameInp.name = 'item_name[]';
  nameInp.placeholder = 'Item / Service description';
  nameInp.value = desc;
  nameInp.style.cssText = 'padding:8px 10px; border:1px solid var(--border); border-radius:8px; font-size:13px;';

  const qtyInp = document.createElement('input');
  qtyInp.type = 'number';
  qtyInp.name = 'item_qty[]';
  qtyInp.min = '1';
  qtyInp.step = '1';
  qtyInp.placeholder = 'Qty';
  qtyInp.value = qty;
  qtyInp.oninput = recalcVoucherTotal;
  qtyInp.style.cssText = 'padding:8px 8px; border:1px solid var(--border); border-radius:8px; font-size:13px;';

  const rateInp = document.createElement('input');
  rateInp.type = 'number';
  rateInp.name = 'item_rate[]';
  rateInp.min = '0';
  rateInp.step = '0.01';
  rateInp.placeholder = 'Rate (₹)';
  rateInp.value = rate;
  rateInp.oninput = recalcVoucherTotal;
  rateInp.style.cssText = 'padding:8px 8px; border:1px solid var(--border); border-radius:8px; font-size:13px;';

  const rmBtn = document.createElement('button');
  rmBtn.type = 'button';
  rmBtn.textContent = '✕';
  rmBtn.onclick = function() { removeVoucherItemRow(this); };
  rmBtn.style.cssText = 'background:none; border:none; color:var(--accent-rose); cursor:pointer; font-size:15px;';

  div.appendChild(nameInp);
  div.appendChild(qtyInp);
  div.appendChild(rateInp);
  div.appendChild(rmBtn);
  wrap.appendChild(div);
}

function resetBillDerivedFields() {
  const ids = ['vCompanyName', 'vBillNumber', 'vBillDate', 'voucherTotalAmount', 'vPaymentRef', 'vNotes'];
  ids.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  const cat = document.getElementById('vCategory');
  if (cat) cat.value = '';
  const pm = document.getElementById('vPaymentMode');
  if (pm) pm.value = '';

  const wrap = document.getElementById('voucherItemsWrap');
  if (wrap) {
    wrap.innerHTML = '';
    addVoucherItemRow('', '', '');
  }
}

function normalizeExtractedDate(raw) {
  if (!raw) return '';
  const cleaned = raw.trim();
  // YYYY-MM-DD or YYYY/MM/DD
  let m = cleaned.match(/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/);
  if (m) {
    return `${m[1]}-${m[2].padStart(2, '0')}-${m[3].padStart(2, '0')}`;
  }
  // DD/MM/YYYY or DD-MM-YYYY or DD.MM.YYYY
  m = cleaned.match(/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})$/);
  if (m) {
    const year = m[3].length === 2 ? ('20' + m[3]) : m[3];
    const day = m[1].padStart(2, '0');
    const month = m[2].padStart(2, '0');
    if (parseInt(month, 10) >= 1 && parseInt(month, 10) <= 12 && parseInt(day, 10) >= 1 && parseInt(day, 10) <= 31) {
      return `${year}-${month}-${day}`;
    }
  }
  // DD Mon YYYY
  const months = { jan:'01', feb:'02', mar:'03', apr:'04', may:'05', jun:'06', jul:'07', aug:'08', sep:'09', sept:'09', oct:'10', nov:'11', dec:'12' };
  m = cleaned.match(/^(\d{1,2})[\s\-]+([A-Za-z]{3,9})[\s,\-]+(\d{2,4})$/);
  if (m) {
    const mon = months[m[2].toLowerCase().slice(0, 4)] || months[m[2].toLowerCase().slice(0, 3)];
    if (mon) {
      const year = m[3].length === 2 ? ('20' + m[3]) : m[3];
      return `${year}-${mon}-${m[1].padStart(2, '0')}`;
    }
  }
  return '';
}

async function extractBillPdfData(input) {
  const statusEl = document.getElementById('billExtractStatus');
  if (!input.files || !input.files[0]) return;

  resetBillDerivedFields();

  if (typeof pdfjsLib === 'undefined') {
    statusEl.innerHTML = '<span style="color:#B45309;">ℹ️ PDF text reader unavailable. Please fill in the bill details manually.</span>';
    return;
  }

  statusEl.innerHTML = '<span style="color:var(--primary-dark);">⏳ Reading bill PDF & extracting details...</span>';

  try {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    const arrayBuffer = await input.files[0].arrayBuffer();
    const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;

    const allLines = [];
    const maxPages = Math.min(pdf.numPages, 5);
    for (let p = 1; p <= maxPages; p++) {
      const page = await pdf.getPage(p);
      const tc = await page.getTextContent();
      const rowsByY = [];

      tc.items.forEach(item => {
        const str = (item.str || '').trim();
        if (!str) return;
        const x = item.transform[4];
        const y = item.transform[5];
        let bucket = rowsByY.find(r => Math.abs(r.y - y) <= 3.5);
        if (!bucket) {
          bucket = { y, items: [] };
          rowsByY.push(bucket);
        }
        bucket.items.push({ x, str });
      });

      rowsByY.sort((a, b) => b.y - a.y);
      rowsByY.forEach(row => {
        row.items.sort((a, b) => a.x - b.x);
        const line = row.items.map(i => i.str).join(' ').replace(/\s{2,}/g, ' ').trim();
        if (line) allLines.push(line);
      });
    }

    const fullText = allLines.join('\n');
    if (!fullText.trim()) {
      statusEl.innerHTML = '<span style="color:#B45309;">ℹ️ No selectable text found (scanned/image PDF). Please fill in the fields manually.</span>';
      return;
    }

    let filledCount = 0;

    // 1. Company / Vendor Name
    let companyName = '';
    const labeledCompany = fullText.match(/(?:Company\s*Name|Vendor\s*Name|Supplier\s*Name|Billed\s*By|Issued\s*By|From)\s*[:\-]\s*([^\n]{3,90})/i);
    if (labeledCompany) {
      companyName = labeledCompany[1].trim();
    } else {
      const skipHeaders = /^(tax\s*invoice|invoice|bill|receipt|original|duplicate|gstin|pan|date|page|to|bill\s*to|ship\s*to|customer|meridian\s*heights)/i;
      const orgHint = /(pvt|ltd|llp|inc|corp|enterprises|services|solutions|electricals|traders|associates|agency|industries|works|systems|mart|co\.)/i;
      for (const line of allLines.slice(0, 12)) {
        if (skipHeaders.test(line) || line.length < 3 || /^\d+$/.test(line)) continue;
        if (orgHint.test(line)) {
          companyName = line.replace(/\s*GSTIN.*$/i, '').trim();
          break;
        }
      }
      if (!companyName) {
        for (const line of allLines.slice(0, 6)) {
          if (!skipHeaders.test(line) && !/^(phone|tel|mob|email|www|http|gst|address)/i.test(line) && line.length >= 4 && line.length <= 75 && /[A-Za-z]{3,}/.test(line)) {
            companyName = line;
            break;
          }
        }
      }
    }
    if (companyName) {
      document.getElementById('vCompanyName').value = companyName;
      filledCount++;
    }

    // 2. Bill / Invoice Number
    const billMatch = fullText.match(/(?:Tax\s*Invoice|Invoice|Inv\.?|Bill|Receipt|Challan)\s*(?:No\.?|Number|#)\s*[:\-]?\s*([A-Z0-9][A-Z0-9\/\-\_]{1,30})/i);
    if (billMatch && billMatch[1]) {
      document.getElementById('vBillNumber').value = billMatch[1].trim();
      filledCount++;
    }

    // 3. Bill Date
    const dateMatch = fullText.match(/(?:Invoice\s*Date|Bill\s*Date|Dated|Date)\s*[:\-]?\s*(\d{1,4}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4}|\d{1,2}[\s\-]+[A-Za-z]{3,9}[\s,\-]+\d{2,4})/i);
    if (dateMatch && dateMatch[1]) {
      const isoDate = normalizeExtractedDate(dateMatch[1]);
      if (isoDate) {
        document.getElementById('vBillDate').value = isoDate;
        filledCount++;
      }
    }

    // 4. Total Amount
    const totalMatch = fullText.match(/(?:Grand\s*Total|Total\s*Amount|Net\s*Payable|Amount\s*Payable|Net\s*Amount|Invoice\s*Total|Bill\s*Amount|Total\s*(?:\(?Rs\.?\)?|INR)?)\s*[:\-]?\s*(?:Rs\.?|INR|₹)?\s*([\d,]+\.\d{1,2}|[\d,]{2,})/i);
    if (totalMatch && totalMatch[1]) {
      const amt = parseFloat(totalMatch[1].replace(/,/g, ''));
      if (!isNaN(amt) && amt > 0) {
        document.getElementById('voucherTotalAmount').value = amt.toFixed(2);
        filledCount++;
      }
    }

    // 5. Payment Mode & Ref
    if (/\bUPI\b/i.test(fullText)) {
      document.getElementById('vPaymentMode').value = 'UPI';
      filledCount++;
    } else if (/\bCheque\b|\bChq\b/i.test(fullText)) {
      document.getElementById('vPaymentMode').value = 'Cheque';
      filledCount++;
    } else if (/\bCash\b/i.test(fullText)) {
      document.getElementById('vPaymentMode').value = 'Cash';
      filledCount++;
    } else if (/\bNEFT\b|\bRTGS\b|\bIMPS\b|\bBank\s*Transfer\b/i.test(fullText)) {
      document.getElementById('vPaymentMode').value = 'Bank Transfer / NEFT';
      filledCount++;
    }

    const refMatch = fullText.match(/(?:UTR|Ref(?:erence)?\s*No\.?|Transaction\s*(?:ID|No\.?)|Cheque\s*No\.?)\s*[:\-]?\s*([A-Z0-9\-]{5,35})/i);
    if (refMatch && refMatch[1]) {
      document.getElementById('vPaymentRef').value = refMatch[1].trim();
      filledCount++;
    }

    // 6. Category (only if clear keyword match)
    if (/lift|elevator/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Lift AMC';
      filledCount++;
    } else if (/electric|power|mseb|msedcl|torrent|bescom/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Electricity';
      filledCount++;
    } else if (/water|tanker|plumb/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Water & Tanker';
      filledCount++;
    } else if (/security|guard|watchman/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Security Services';
      filledCount++;
    } else if (/housekeep|cleaning|sanit/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Housekeeping';
      filledCount++;
    } else if (/garden|landscap/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Garden & Landscaping';
      filledCount++;
    } else if (/repair|maint/i.test(fullText)) {
      document.getElementById('vCategory').value = 'Repairs & Maintenance';
      filledCount++;
    }

    // 7. Extract Line Items
    const extractedItems = [];
    let inItemsSection = false;
    const stopWords = /^(sub\s*total|subtotal|total|grand\s*total|cgst|sgst|igst|gst|tax|round\s*off|net\s*payable|amount\s*in\s*words|terms|bank\s*details|authorized)/i;

    for (const line of allLines) {
      if (/(?:description|particulars|item\s*name|service)/i.test(line) && /(?:qty|quantity|rate|price|amount|total)/i.test(line)) {
        inItemsSection = true;
        continue;
      }
      if (inItemsSection && stopWords.test(line)) {
        break;
      }
      if (inItemsSection) {
        // Match: [optional sr no] <description> <qty> <rate> <amount>
        let m3 = line.match(/^(?:\d+\s+)?(.{3,70}?)\s+(\d+(?:\.\d+)?)\s+(?:Rs\.?|₹)?\s*([\d,]+(?:\.\d{1,2})?)\s+(?:Rs\.?|₹)?\s*([\d,]+(?:\.\d{1,2})?)$/i);
        if (m3) {
          extractedItems.push({
            desc: m3[1].trim(),
            qty: parseFloat(m3[2]) || 1,
            rate: parseFloat(m3[3].replace(/,/g, '')) || ''
          });
          continue;
        }
        // Match: [optional sr no] <description> <amount>
        let m1 = line.match(/^(?:\d+\s+)?(.{4,70}?)\s+(?:Rs\.?|₹)?\s*([\d,]+\.\d{2})$/i);
        if (m1 && !stopWords.test(m1[1])) {
          extractedItems.push({
            desc: m1[1].trim(),
            qty: 1,
            rate: parseFloat(m1[2].replace(/,/g, '')) || ''
          });
        }
      }
    }

    if (extractedItems.length > 0) {
      const wrap = document.getElementById('voucherItemsWrap');
      wrap.innerHTML = '';
      extractedItems.slice(0, 12).forEach(it => addVoucherItemRow(it.desc, it.qty, it.rate));
      if (!document.getElementById('voucherTotalAmount').value) {
        recalcVoucherTotal();
      }
      filledCount++;
    }

    if (filledCount > 0) {
      statusEl.innerHTML = '<span style="color:var(--primary-dark); font-weight:600;">✓ Extracted available bill details! Any fields not found in the PDF are left empty for you to fill manually.</span>';
    } else {
      statusEl.innerHTML = '<span style="color:#B45309;">ℹ️ Could not detect structured fields in this PDF. Please fill in the details manually.</span>';
    }
  } catch (err) {
    statusEl.innerHTML = '<span style="color:#B45309;">ℹ️ Could not read PDF automatically (' + err.message + '). Please fill in the details manually.</span>';
  }
}

function removeVoucherItemRow(btn) {
  const rows = document.querySelectorAll('#voucherItemsWrap .v-item-row');
  if (rows.length > 1) {
    btn.closest('.v-item-row').remove();
    recalcVoucherTotal();
  }
}

function recalcVoucherTotal() {
  let sum = 0;
  document.querySelectorAll('#voucherItemsWrap .v-item-row').forEach(row => {
    const qty = parseFloat(row.querySelector('input[name="item_qty[]"]').value) || 0;
    const rate = parseFloat(row.querySelector('input[name="item_rate[]"]').value) || 0;
    sum += qty * rate;
  });
  if (sum > 0) {
    document.getElementById('voucherTotalAmount').value = sum.toFixed(2);
  }
}

function pdfSafe(str) {
  return String(str || '').replace(/[^\x20-\x7E]/g, ' ');
}

async function downloadMergedVoucherPdf(voucherId, btn) {
  const origLabel = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '⏳ Building PDF...';

  try {
    if (typeof PDFLib === 'undefined') {
      throw new Error('PDF library not loaded.');
    }

    const [dataRes, billRes] = await Promise.all([
      fetch('/vouchers/data?id=' + voucherId),
      fetch('/vouchers/bill?id=' + voucherId)
    ]);

    if (!dataRes.ok) throw new Error('Failed to load voucher details.');
    const payload = await dataRes.json();
    if (payload.status !== 'success') throw new Error(payload.message || 'Voucher lookup failed.');

    const v = payload.voucher;
    const s = payload.society;

    const { PDFDocument, StandardFonts, rgb } = PDFLib;
    const pdfDoc = await PDFDocument.create();
    const fontRegular = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);

    // Page 1: Official Payment Voucher (A4: 595.28 x 841.89)
    const page = pdfDoc.addPage([595.28, 841.89]);
    const { width, height } = page.getSize();
    const teal = rgb(0.05, 0.58, 0.53);
    const dark = rgb(0.06, 0.09, 0.16);
    const muted = rgb(0.39, 0.45, 0.55);
    const borderCol = rgb(0.82, 0.86, 0.91);
    const lightBg = rgb(0.94, 0.99, 0.98);

    // Outer frame
    page.drawRectangle({ x: 32, y: 36, width: width - 64, height: height - 72, borderColor: borderCol, borderWidth: 1.2 });

    // Top Header Banner
    page.drawRectangle({ x: 32, y: height - 130, width: width - 64, height: 94, color: teal });
    page.drawText(pdfSafe(s.name || 'Meridian Heights CHS').toUpperCase(), { x: 52, y: height - 68, size: 17, font: fontBold, color: rgb(1, 1, 1) });
    if (s.registered_address) {
      page.drawText(pdfSafe(s.registered_address).slice(0, 80), { x: 52, y: height - 88, size: 9.5, font: fontRegular, color: rgb(0.9, 0.98, 0.97) });
    }
    const regLine = [s.registration_number ? 'Reg: ' + s.registration_number : '', s.pan_number ? 'PAN: ' + s.pan_number : ''].filter(Boolean).join('   |   ');
    if (regLine) {
      page.drawText(pdfSafe(regLine), { x: 52, y: height - 104, size: 9, font: fontRegular, color: rgb(0.9, 0.98, 0.97) });
    }
    page.drawText('PAYMENT VOUCHER', { x: width - 195, y: height - 72, size: 14, font: fontBold, color: rgb(1, 1, 1) });

    // Voucher Meta Strip
    let y = height - 165;
    page.drawRectangle({ x: 48, y: y - 10, width: width - 96, height: 42, color: lightBg, borderColor: borderCol, borderWidth: 1 });
    page.drawText('Voucher No:', { x: 60, y: y + 14, size: 9, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.voucher_number), { x: 122, y: y + 14, size: 11, font: fontBold, color: dark });
    page.drawText('Voucher Date:', { x: 250, y: y + 14, size: 9, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.voucher_date), { x: 322, y: y + 14, size: 10, font: fontRegular, color: dark });
    page.drawText('Category:', { x: 410, y: y + 14, size: 9, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.category).slice(0, 20), { x: 460, y: y + 14, size: 10, font: fontRegular, color: dark });

    // Payee / Company & Bill Info
    y -= 48;
    page.drawText('Paid To (Company / Vendor):', { x: 52, y, size: 9.5, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.company_name), { x: 200, y, size: 11.5, font: fontBold, color: dark });

    y -= 22;
    page.drawText('Vendor Bill / Invoice No.:', { x: 52, y, size: 9.5, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.bill_number || 'N/A') + (v.bill_date ? '  (Date: ' + pdfSafe(v.bill_date) + ')' : ''), { x: 200, y, size: 10, font: fontRegular, color: dark });

    y -= 22;
    page.drawText('Payment Mode & Ref:', { x: 52, y, size: 9.5, font: fontBold, color: muted });
    page.drawText(pdfSafe(v.payment_mode) + (v.payment_ref ? '  |  Ref: ' + pdfSafe(v.payment_ref) : ''), { x: 200, y, size: 10, font: fontRegular, color: dark });

    // Items Table
    y -= 34;
    page.drawRectangle({ x: 48, y: y - 6, width: width - 96, height: 24, color: rgb(0.93, 0.95, 0.98) });
    page.drawText('#', { x: 58, y: y + 2, size: 9.5, font: fontBold, color: dark });
    page.drawText('Item / Particulars', { x: 85, y: y + 2, size: 9.5, font: fontBold, color: dark });
    page.drawText('Qty', { x: 355, y: y + 2, size: 9.5, font: fontBold, color: dark });
    page.drawText('Rate (Rs.)', { x: 405, y: y + 2, size: 9.5, font: fontBold, color: dark });
    page.drawText('Total (Rs.)', { x: 480, y: y + 2, size: 9.5, font: fontBold, color: dark });

    const items = Array.isArray(v.items) && v.items.length > 0
      ? v.items
      : [{ description: v.notes || ('Payment against Bill ' + (v.bill_number || v.company_name)), qty: 1, rate: v.amount, total: v.amount }];

    y -= 22;
    items.slice(0, 14).forEach((item, idx) => {
      page.drawText(String(idx + 1), { x: 58, y, size: 9.5, font: fontRegular, color: dark });
      page.drawText(pdfSafe(item.description).slice(0, 48), { x: 85, y, size: 9.5, font: fontRegular, color: dark });
      page.drawText(String(item.qty || 1), { x: 358, y, size: 9.5, font: fontRegular, color: dark });
      page.drawText(Number(item.rate || 0).toFixed(2), { x: 405, y, size: 9.5, font: fontRegular, color: dark });
      page.drawText(Number(item.total || 0).toFixed(2), { x: 480, y, size: 9.5, font: fontBold, color: dark });
      page.drawLine({ start: { x: 48, y: y - 6 }, end: { x: width - 48, y: y - 6 }, thickness: 0.5, color: borderCol });
      y -= 22;
    });

    // Total Amount Box
    y -= 10;
    page.drawRectangle({ x: 310, y: y - 10, width: width - 358, height: 32, color: lightBg, borderColor: teal, borderWidth: 1.2 });
    page.drawText('TOTAL AMOUNT:', { x: 322, y: y + 2, size: 10, font: fontBold, color: teal });
    page.drawText('Rs. ' + Number(v.amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }), { x: 430, y: y + 1, size: 12, font: fontBold, color: dark });

    if (v.notes) {
      y -= 34;
      page.drawText('Notes: ' + pdfSafe(v.notes).slice(0, 85), { x: 52, y, size: 9.5, font: fontRegular, color: muted });
    }

    // Signatures & Attachment Note
    page.drawText('Attached Document: ' + pdfSafe(v.bill_pdf_name) + ' (appended on following pages)', { x: 52, y: 150, size: 9, font: fontBold, color: teal });

    page.drawLine({ start: { x: 52, y: 92 }, end: { x: 210, y: 92 }, thickness: 0.8, color: muted });
    page.drawText('Prepared By: ' + pdfSafe(v.created_by_name), { x: 52, y: 78, size: 9, font: fontBold, color: dark });
    page.drawText(pdfSafe(v.created_by_role), { x: 52, y: 66, size: 8.5, font: fontRegular, color: muted });

    page.drawLine({ start: { x: 360, y: 92 }, end: { x: 540, y: 92 }, thickness: 0.8, color: muted });
    page.drawText('Approved By (Secretary / Chairman)', { x: 360, y: 78, size: 9, font: fontBold, color: dark });
    page.drawText('Authorized Signatory', { x: 360, y: 66, size: 8.5, font: fontRegular, color: muted });

    // Attach all pages from the uploaded Bill PDF
    if (billRes.ok) {
      const billBytes = await billRes.arrayBuffer();
      const billPdf = await PDFDocument.load(billBytes, { ignoreEncryption: true });
      const copiedPages = await pdfDoc.copyPages(billPdf, billPdf.getPageIndices());
      copiedPages.forEach((p) => pdfDoc.addPage(p));
    }

    const finalBytes = await pdfDoc.save();
    const blob = new Blob([finalBytes], { type: 'application/pdf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'Voucher_' + pdfSafe(v.voucher_number).replace(/[^a-zA-Z0-9_-]/g, '_') + '.pdf';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1500);
  } catch (err) {
    alert('Could not build merged PDF: ' + err.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = origLabel;
  }
}
</script>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
