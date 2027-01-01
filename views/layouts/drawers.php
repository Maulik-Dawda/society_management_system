<!-- ===================== DRAWERS & MODALS ===================== -->


<!-- Add Member Drawer -->
<div class="overlay" id="memberform">
  <form class="drawer" action="/members/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('memberform').classList.remove('open')">✕</button>
    <h2>Add member</h2>
    <div class="hint">Flat, ownership, and user login details in one record.</div>

    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; background:var(--primary-light); border:1px solid var(--primary-tint); padding:10px 12px; border-radius:10px; margin-bottom:16px;">
      <div style="font-size:12px; color:var(--primary-dark);">
        <b>Bulk Import?</b> Add multiple members via Excel
      </div>
      <div style="display:flex; gap:6px; align-items:center;">
        <button type="button" class="rowbtn" onclick="downloadDemoSheet('member')" style="font-size:11px; padding:5px 8px;">⬇ Demo Sheet</button>
        <button type="button" class="btn" onclick="document.getElementById('memberform').classList.remove('open'); document.getElementById('memberExcelModal').classList.add('open');" style="font-size:11.5px; padding:6px 10px;">📊 Add Using Excel</button>
      </div>
    </div>

    <div class="sectionlbl">Flat & owner details</div>
    <div class="row2">
      <div class="field"><label>Flat number *</label><input type="text" name="flat_number" placeholder="e.g. A-102" required></div>
      <div class="field"><label>Area (sq.ft)</label><input type="number" name="area_sqft" placeholder="980"></div>
    </div>
    <div class="field"><label>Owner name *</label><input type="text" id="addOwnerName" name="owner_name" placeholder="Full name" required></div>
    <div class="row2">
      <div class="field">
        <label>Owner phone * (Mobile Login)</label>
        <input type="text" id="addOwnerPhone" name="owner_phone" placeholder="10-digit Mobile" required oninput="checkExistingMobile(this.value)">
      </div>
      <div class="field"><label>Owner email</label><input type="email" id="addOwnerEmail" name="owner_email" placeholder="name@email.com"></div>
    </div>

    <!-- Live Mobile Check Info Banner -->
    <div id="mobileCheckStatus" style="display:none; padding:10px 14px; border-radius:8px; font-size:12.5px; margin-bottom:14px; line-height:1.4;"></div>

    <!-- Password Field (Disabled if Mobile Exists in DB) -->
    <div class="field" id="passwordFieldGroup">
      <label>User Login Password * <small style="color:var(--ink-soft); font-weight:normal;">(Set password for new user account)</small></label>
      <input type="password" id="addPassword" name="password" placeholder="Set user login password">
    </div>

    <div class="sectionlbl">Occupancy & Committee Role</div>
    <div class="field">
      <label>Initial Committee Role</label>
      <select name="committee_role">
        <option value="Resident">🏠 Resident</option>
        <option value="Chairman">★ Chairman</option>
        <option value="Secretary">📜 Secretary</option>
        <option value="Treasurer">💰 Treasurer</option>
        <option value="Committee Member">🛡️ Committee Member</option>
      </select>
    </div>

    <label class="rentcheck">
      <input type="checkbox" id="rentCheck" name="is_rented" value="1" onchange="toggleRent()">
      <div class="txt">This flat is on rent<span class="sub">Check if a tenant occupies this flat instead of owner</span></div>
    </label>
    <div class="tenantbox" id="tenantBox">
      <div class="tlbl">Tenant details</div>
      <div class="row2">
        <div class="field"><label>Tenant name</label><input type="text" name="tenant_name" placeholder="Full name"></div>
        <div class="field"><label>Tenant phone</label><input type="text" name="tenant_phone" placeholder="+91"></div>
      </div>
      <div class="row2">
        <div class="field"><label>Agreement start</label><input type="date" name="agreement_start"></div>
        <div class="field"><label>Agreement end</label><input type="date" name="agreement_end"></div>
      </div>
      <div class="field"><label>ID proof</label><input type="text" name="id_proof" placeholder="Aadhaar / Passport no."></div>
    </div>
    <button type="submit" class="save-btn">Save Member to Database</button>
  </form>
</div>

<!-- Register Vehicle Drawer -->
<div class="overlay" id="regform">
  <form class="drawer" action="/vehicles/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('regform').classList.remove('open')">✕</button>
    <h2>Register vehicle</h2>
    <div class="hint">Add a resident's vehicle and assign a parking slot.</div>
    <div class="field"><label>Flat number *</label><input type="text" name="flat_number" placeholder="e.g. A-102" required></div>
    <div class="row2">
      <div class="field">
        <label>Vehicle type</label>
        <select name="vehicle_type"><option value="Car">Car</option><option value="Two-wheeler">Two-wheeler</option></select>
      </div>
      <div class="field"><label>Parking slot</label><input type="text" name="parking_slot" placeholder="e.g. A-P14"></div>
    </div>
    <div class="field"><label>Vehicle number *</label><input type="text" name="vehicle_number" placeholder="MH 04 AB 1234" required></div>
    <div class="row2">
      <div class="field"><label>Make & model</label><input type="text" name="make_model" placeholder="e.g. Maruti Swift"></div>
      <div class="field"><label>Colour</label><input type="text" name="colour" placeholder="e.g. White"></div>
    </div>
    <button type="submit" class="save-btn">Save Vehicle</button>
  </form>
</div>

<!-- Generate Bill Drawer -->
<div class="overlay" id="genbill">
  <form class="drawer" action="/maintenance/generate" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('genbill').classList.remove('open')">✕</button>
    <h2>Generate bill</h2>
    <div class="hint">Raise maintenance bills for a billing cycle.</div>
    <div class="field"><label>Billing cycle *</label><input type="month" name="billing_cycle" value="<?= date('Y-m') ?>" required></div>
    <div class="field">
      <label>Apply to</label>
      <select name="apply_to"><option value="All">All flats</option><option value="Wing A">Wing A only</option><option value="Overdue">Overdue flats only</option></select>
    </div>
    <div class="field">
      <label>Charge basis</label>
      <select name="charge_basis"><option value="Fixed">Fixed</option><option value="Per sq.ft">Per sq.ft</option><option value="Slab-based">Slab-based</option></select>
    </div>
    <div class="row2">
      <div class="field"><label>Amount (₹) *</label><input type="number" name="amount" placeholder="10000" value="10000" required></div>
      <div class="field"><label>Due date *</label><input type="date" name="due_date" value="<?= date('Y-m-10', strtotime('+1 month')) ?>" required></div>
    </div>
    <div class="field"><label>Late fee rule</label><input type="text" name="late_fee_rule" value="₹200 flat + 1.5% monthly"></div>
    <button type="submit" class="save-btn">Generate Maintenance Bills</button>
  </form>
</div>

<?php
$paySocName = $society['name'] ?? (Session::get('active_society_name') ?? 'Meridian Heights CHS');
$payBankName = $society['bank_name'] ?? '';
$payAccNo = $society['account_number'] ?? '';
$defaultFlat = Session::get('user_flat') ?? '';
$defaultName = Session::get('user_name') ?? '';
?>
<!-- Maintenance Payment Drawer (Cash, Cheque, UPI QR, Bank Transfer) -->
<div class="overlay" id="collect">
  <form class="drawer" id="collectPaymentForm" action="/payments/collect" method="POST" enctype="multipart/form-data" style="width:520px; max-width:96vw;">
    <button type="button" class="close-btn" onclick="document.getElementById('collect').classList.remove('open')">✕</button>
    <h2>Maintenance Payment</h2>
    <div class="hint">Select a payment method (Cash, Cheque, UPI, or Bank Transfer). Payments are verified & approved by Chairman / Secretary / Treasurer.</div>

    <input type="hidden" name="bill_id" id="payBillId" value="">
    <input type="hidden" name="payment_mode" id="payModeInput" value="UPI">

    <div class="row2">
      <div class="field">
        <label>Flat Number *</label>
        <input type="text" name="flat_number" id="payFlatNumber" value="<?= htmlspecialchars($defaultFlat) ?>" placeholder="e.g. A-101" oninput="updateUpiQr()" required>
      </div>
      <div class="field">
        <label>Resident / Owner Name *</label>
        <input type="text" name="owner_name" id="payOwnerName" value="<?= htmlspecialchars($defaultName) ?>" placeholder="Full name" required>
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Amount (₹) *</label>
        <input type="number" name="amount" id="payAmount" step="0.01" min="1" placeholder="10000" oninput="updateUpiQr()" required>
      </div>
      <div class="field">
        <label>Payment Date</label>
        <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>">
      </div>
    </div>

    <div class="field">
      <label>Select Payment Option *</label>
      <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:8px;" id="payModeButtons">
        <button type="button" class="chip pay-mode-btn" data-mode="Cash" onclick="selectPayMode('Cash')" style="text-align:center; padding:9px 6px;">💵 Cash</button>
        <button type="button" class="chip pay-mode-btn" data-mode="Cheque" onclick="selectPayMode('Cheque')" style="text-align:center; padding:9px 6px;">🧾 Cheque</button>
        <button type="button" class="chip pay-mode-btn active" data-mode="UPI" onclick="selectPayMode('UPI')" style="text-align:center; padding:9px 6px;">📱 UPI QR</button>
        <button type="button" class="chip pay-mode-btn" data-mode="Bank Transfer" onclick="selectPayMode('Bank Transfer')" style="text-align:center; padding:9px 6px;">🏦 Bank</button>
      </div>
    </div>

    <!-- Option 1: Cash Details -->
    <div id="payBoxCash" style="display:none; background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:16px;">
      <div style="font-size:13px; font-weight:700; color:var(--primary-dark); margin-bottom:4px;">💵 Cash Payment</div>
      <div style="font-size:12px; color:var(--text-soft); line-height:1.5;">
        Hand over the cash to the <b>Chairman, Secretary, or Treasurer</b>. Once submitted here, they will approve <b>"Cash Received"</b> in the software and your receipt will be issued.
      </div>
    </div>

    <!-- Option 2: Cheque Details -->
    <div id="payBoxCheque" style="display:none; background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:16px;">
      <div style="font-size:13px; font-weight:700; color:var(--primary-dark); margin-bottom:8px;">🧾 Cheque Details</div>
      <div class="row2">
        <div class="field" style="margin-bottom:8px;">
          <label>Cheque Number *</label>
          <input type="text" name="cheque_number" id="payChequeNumber" placeholder="6-digit Cheque No.">
        </div>
        <div class="field" style="margin-bottom:8px;">
          <label>Cheque Bank Name</label>
          <input type="text" name="cheque_bank" id="payChequeBank" placeholder="e.g. HDFC / SBI">
        </div>
      </div>
      <div style="font-size:11.5px; color:var(--text-soft);">
        Submit the cheque to the Chairman, Secretary, or Treasurer. Once the cheque clears, they will approve it.
      </div>
    </div>

    <!-- Option 3: UPI QR Code -->
    <div id="payBoxUpi" style="display:block; background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:16px;">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
        <div style="font-size:13px; font-weight:700; color:var(--primary-dark);">📱 Scan & Pay via UPI</div>
        <button type="button" class="rowbtn" onclick="navigator.clipboard && navigator.clipboard.writeText('maulikdawda1818@oksbi').then(()=>alert('UPI ID copied!'))">Copy UPI ID</button>
      </div>
      <div style="display:flex; align-items:center; gap:16px; background:#fff; padding:12px; border-radius:10px; border:1px solid var(--border); flex-wrap:wrap;">
        <div id="upiQrBox" style="width:136px; height:136px; display:flex; align-items:center; justify-content:center; background:#fff; padding:6px; border:1px solid var(--border); border-radius:8px; flex-shrink:0;"></div>
        <div style="flex:1; min-width:180px;">
          <div style="font-size:11px; text-transform:uppercase; color:var(--text-muted); font-weight:600;">Society UPI ID</div>
          <div style="font-family:'IBM Plex Mono', monospace; font-size:13.5px; font-weight:700; color:var(--primary); margin:4px 0 8px;">maulikdawda1818@oksbi</div>
          <div style="font-size:11.5px; color:var(--text-soft); line-height:1.45;">
            1. Scan QR with GPay / PhonePe / Paytm.<br>
            2. Upload the payment screenshot below.<br>
            3. Chairman / Secretary / Treasurer will verify & approve.
          </div>
        </div>
      </div>
    </div>

    <!-- Option 4: Bank Transfer Details -->
    <div id="payBoxBank" style="display:none; background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:16px;">
      <div style="font-size:13px; font-weight:700; color:var(--primary-dark); margin-bottom:8px;">🏦 Society Bank Account Details</div>
      <div style="background:#fff; padding:12px; border-radius:8px; border:1px solid var(--border); font-size:12.5px; line-height:1.7;">
        <div><b>Account Name:</b> <?= htmlspecialchars($paySocName) ?></div>
        <div><b>Bank Name:</b> <?= htmlspecialchars($payBankName ?: 'HDFC Bank Ltd. (Update in Society Registration)') ?></div>
        <div><b>Account Number:</b> <code style="color:var(--primary); font-weight:700;"><?= htmlspecialchars($payAccNo ?: 'Please contact Treasurer / Admin') ?></code></div>
      </div>
      <div style="font-size:11.5px; color:var(--text-soft); margin-top:8px;">
        After transferring via NEFT / IMPS / RTGS, upload the payment screenshot below for approval by Chairman / Secretary / Treasurer.
      </div>
    </div>

    <!-- Proof Upload (Required for UPI & Bank Transfer) -->
    <div class="field" id="payProofField">
      <label id="payProofLabel">Upload Payment Screenshot / Photo * (.jpg, .png, .pdf)</label>
      <input type="file" name="proof_image" id="payProofInput" accept="image/*,.pdf" required style="background:var(--bg-subtle); padding:10px; border:1.5px dashed var(--primary); border-radius:10px;">
    </div>

    <div class="row2">
      <div class="field">
        <label>UTR / Transaction Ref No.</label>
        <input type="text" name="reference_no" id="payReferenceNo" placeholder="Optional UTR / Ref">
      </div>
      <div class="field">
        <label>Notes</label>
        <input type="text" name="notes" placeholder="e.g. Monthly maintenance">
      </div>
    </div>

    <button type="submit" class="save-btn" id="paySubmitBtn">Submit Payment for Approval</button>
  </form>
</div>

<!-- Payment Proof Preview Modal -->
<div class="modal-overlay" id="proofPreviewModal">
  <div class="receipt" style="width:520px; max-width:95vw;">
    <button type="button" class="rclose" onclick="document.getElementById('proofPreviewModal').classList.remove('open')">✕</button>
    <div class="rhead">
      <h3 style="margin-bottom:4px;">Payment Proof</h3>
      <div style="font-size:12px; color:var(--text-muted);" id="proofPreviewMeta"></div>
    </div>
    <div id="proofPreviewBody" style="text-align:center; margin:14px 0; max-height:60vh; overflow:auto;"></div>
    <div style="text-align:center;">
      <a id="proofDownloadLink" href="#" target="_blank" class="btn" style="padding:8px 16px; font-size:12.5px;">Open Full Size</a>
    </div>
  </div>
</div>

<!-- Add Expense Drawer -->
<div class="overlay" id="overlay-exp">
  <form class="drawer" action="/expenses/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('overlay-exp').classList.remove('open')">✕</button>
    <h2>Add expense</h2>
    <div class="hint">Fill in the bill details and attach a copy for the record.</div>
    <div class="row2">
      <div class="field"><label>Date *</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
      <div class="field">
        <label>Category *</label>
        <select name="category" required><option value="Electricity">Electricity</option><option value="Housekeeping">Housekeeping</option><option value="Lift AMC">Lift AMC</option><option value="Repairs">Repairs</option><option value="Security">Security</option></select>
      </div>
    </div>
    <div class="field"><label>Vendor name *</label><input type="text" name="vendor_name" placeholder="CleanPro / DHBVN / OTIS" required></div>
    <div class="row2">
      <div class="field"><label>Amount (₹) *</label><input type="number" name="amount" placeholder="0.00" required></div>
      <div class="field"><label>GST %</label><input type="number" name="gst_pct" value="18"></div>
    </div>
    <div class="row2">
      <div class="field"><label>Bill number</label><input type="text" name="bill_number" placeholder="Vendor's invoice no."></div>
      <div class="field">
        <label>Payment mode</label>
        <select name="payment_mode"><option value="Bank transfer">Bank transfer</option><option value="UPI">UPI</option><option value="Cash">Cash</option></select>
      </div>
    </div>
    <div class="field"><label>Notes</label><textarea name="notes" rows="3" placeholder="Additional details"></textarea></div>
    <button type="submit" class="save-btn">Save Expense to Database</button>
  </form>
</div>

<!-- Post Notice Modal -->
<div class="overlay" id="postNoticeModal">
  <form class="drawer" action="/notices/add" method="POST" enctype="multipart/form-data">
    <button type="button" class="close-btn" onclick="document.getElementById('postNoticeModal').classList.remove('open')">✕</button>
    <h2>Post Notice</h2>
    <div class="hint">Publish a notice or circular PDF for all society members.</div>
    <div class="field"><label>Notice Date *</label><input type="date" name="notice_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label>Title *</label><input type="text" name="title" placeholder="Notice subject" required></div>
    <div class="field">
      <label>Category</label>
      <select name="category"><option value="General">General</option><option value="Maintenance">Maintenance</option><option value="Event">Event</option><option value="Security">Security</option></select>
    </div>
    <div class="field">
      <label><input type="checkbox" name="is_urgent" value="1"> ⚠️ Mark as URGENT Notice</label>
    </div>
    <div class="field"><label>Content</label><textarea name="content" rows="3" placeholder="Enter notice announcement text..."></textarea></div>
    <div class="field">
      <label>Attach Notice PDF (Optional, .pdf)</label>
      <input type="file" name="notice_pdf" accept="application/pdf,.pdf" style="background:var(--bg-subtle); padding:10px; border:1.5px dashed var(--primary); border-radius:10px;">
    </div>
    <button type="submit" class="save-btn">Publish Notice</button>
  </form>
</div>

<!-- Assign Committee Role Modal -->
<div class="overlay" id="assignCommitteeModal">
  <form class="drawer" action="/committee/assign" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('assignCommitteeModal').classList.remove('open')">✕</button>
    <h2>Edit User Role & Designation</h2>
    <div class="hint">Select a society member and assign their role in the committee or set as resident.</div>
    <div class="field">
      <label>Select Member *</label>
      <select name="member_id" id="assignMemberId" required>
        <option value="">-- Choose Member --</option>
        <?php 
        $membersList = !empty($allMembers) ? $allMembers : (!empty($members) ? $members : []); 
        ?>
        <?php if (!empty($membersList)): ?>
          <?php foreach ($membersList as $m): ?>
            <?php if (strtolower(trim($m['owner_email'] ?? '')) === 'maulik@septixtechnologies.com') continue; ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['owner_name']) ?> (Flat: <?= htmlspecialchars($m['flat_number']) ?>) - Current Role: <?= htmlspecialchars($m['committee_role'] ?? 'Resident') ?></option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label>Designated Role *</label>
      <select name="committee_role" id="assignCommitteeRoleSelect" required>
        <option value="Resident">🏠 Normal Resident</option>
        <option value="Chairman">★ Chairman</option>
        <option value="Secretary">📜 Secretary</option>
        <option value="Treasurer">💰 Treasurer</option>
        <option value="Committee Member">🛡️ Committee Member</option>
      </select>
    </div>
    <button type="submit" class="save-btn">Update Role & Designation</button>
  </form>
</div>

<!-- File Complaint Modal -->
<div class="overlay" id="fileComplaintModal">
  <form class="drawer" action="/complaints/add" method="POST" enctype="multipart/form-data">
    <button type="button" class="close-btn" onclick="document.getElementById('fileComplaintModal').classList.remove('open')">✕</button>
    <h2>Lodge Complaint</h2>
    <div class="hint">Register a maintenance issue or grievance with optional photos.</div>
    <div class="field"><label>Subject / Issue Title *</label><input type="text" name="title" placeholder="e.g. Water Leakage in Main Pipe" required></div>
    <div class="field">
      <label>Category</label>
      <select name="category">
        <option value="General">General</option>
        <option value="Plumbing">Plumbing</option>
        <option value="Electrical">Electrical</option>
        <option value="Elevator">Elevator / Lift</option>
        <option value="Security">Security</option>
        <option value="Cleanliness">Cleanliness</option>
      </select>
    </div>
    <div class="field"><label>Description *</label><textarea name="description" rows="4" placeholder="Describe the issue in detail..." required></textarea></div>
    <div class="field">
      <label>Attach Photos (Optional — select 1 or more images)</label>
      <input type="file" name="images[]" accept="image/*" multiple style="background:var(--bg-subtle); padding:10px; border:1.5px dashed var(--primary); border-radius:10px;">
    </div>
    <button type="submit" class="save-btn">Lodge Complaint</button>
  </form>
</div>

<!-- Receipt Preview Modal -->
<div class="modal-overlay" id="receiptModal">
  <div class="receipt">
    <button type="button" class="rclose" onclick="document.getElementById('receiptModal').classList.remove('open')">✕</button>
    <div class="stamp">PAID</div>
    <div class="receipt-top"><div class="rbrand">Meridian Heights CHS</div><div class="rtitle">Payment Receipt</div></div>
    <div class="receipt-body">
      <div class="rline"><span>Receipt No.</span><b id="recNo">RC-2026-0847</b></div>
      <div class="rline"><span>Date</span><b><?= date('d M Y') ?></b></div>
      <div class="rline"><span>Flat</span><b id="recFlat">B-304</b></div>
      <div class="rline"><span>Towards</span><b>Maintenance Collection</b></div>
      <div class="rline"><span>Status</span><b style="color:var(--green-dark);">Confirmed & Recorded</b></div>
    </div>
    <div class="rtotal"><span class="lbl">Amount Paid</span><span class="val" id="recAmt">₹ 11,500.00</span></div>
    <div class="rfoot">Auto-generated system receipt. No signature required.</div>
  </div>
</div>

<!-- View User Profile Modal -->
<div class="modal-overlay" id="viewProfileModal">
  <div class="receipt" style="width:480px; padding:28px;">
    <button type="button" class="rclose" onclick="document.getElementById('viewProfileModal').classList.remove('open')">✕</button>
    <div style="font-family:'Fraunces',serif; font-size:22px; font-weight:600; color:var(--green-dark); margin-bottom:4px;" id="vpName">Member Profile</div>
    <div style="font-size:12.5px; color:var(--ink-soft); margin-bottom:18px; border-bottom:1px solid var(--line); padding-bottom:12px;" id="vpSubtitle">Member Roster Information</div>
    
    <div class="receipt-body">
      <div class="rline"><span>Flat Number:</span><b id="vpFlat">A-101</b></div>
      <div class="rline"><span>Mobile Number:</span><b id="vpPhone" style="font-family:'IBM Plex Mono',monospace;">+91 98200 11234</b></div>
      <div class="rline"><span>Email Address:</span><b id="vpEmail">user@society.com</b></div>
      <div class="rline"><span>Occupancy Status:</span><b id="vpOccupancy">Owner Occupied</b></div>
      <div class="rline"><span>Flat Area:</span><b id="vpArea">980 sq.ft</b></div>
      <div class="rline"><span>Committee Role:</span><b id="vpRole" style="color:var(--gold);">Resident</b></div>
      <div class="rline"><span>ID Proof:</span><b id="vpIdProof">Aadhaar Verified</b></div>
    </div>
    
    <div style="margin-top:20px; display:flex; gap:10px;">
      <button type="button" class="save-btn" style="margin-top:0; background:var(--gold);" onclick="document.getElementById('viewProfileModal').classList.remove('open'); openAssignModal(currentProfileMemberId, currentProfileRole);">★ Change Committee Role</button>
      <button type="button" class="save-btn" style="margin-top:0; background:var(--paper); color:var(--ink); border:1px solid var(--line);" onclick="document.getElementById('viewProfileModal').classList.remove('open')">Close</button>
    </div>
  </div>
</div>

<script data-global-script="1">
let currentProfileMemberId = 0;
let currentProfileRole = 'Resident';

function toggleRent() {
    const rentCheck = document.getElementById('rentCheck');
    const tenantBox = document.getElementById('tenantBox');
    if (rentCheck && tenantBox) {
        tenantBox.className = rentCheck.checked ? 'tenantbox show' : 'tenantbox';
    }
}

function openReceipt(receiptNo, flat, amount) {
    if (receiptNo) document.getElementById('recNo').textContent = receiptNo;
    if (flat) document.getElementById('recFlat').textContent = flat;
    if (amount) document.getElementById('recAmt').textContent = '₹ ' + amount;
    const modal = document.getElementById('receiptModal');
    if (modal) modal.classList.add('open');
}

function checkExistingMobile(val) {
    const clean = val.replace(/[^0-9]/g, '');
    const statusDiv = document.getElementById('mobileCheckStatus');
    const pwdGroup = document.getElementById('passwordFieldGroup');
    const pwdInput = document.getElementById('addPassword');
    const ownerNameInput = document.getElementById('addOwnerName');
    const ownerEmailInput = document.getElementById('addOwnerEmail');

    if (clean.length < 10) {
        if (statusDiv) statusDiv.style.display = 'none';
        if (pwdGroup) pwdGroup.style.display = 'block';
        if (pwdInput) { pwdInput.disabled = false; pwdInput.required = true; }
        return;
    }

    fetch('/api/v1/users/check-mobile?mobile=' + encodeURIComponent(clean))
        .then(res => res.json())
        .then(data => {
            if (data.exists) {
                if (statusDiv) {
                    statusDiv.style.display = 'block';
                    statusDiv.style.background = 'var(--gold-tint)';
                    statusDiv.style.color = 'var(--gold)';
                    statusDiv.style.border = '1px solid rgba(185,129,42,0.3)';
                    statusDiv.innerHTML = '<strong>✓ Registered User Found:</strong> ' + (data.name || 'User') + '<br>Mobile already in database. Account will be linked without changing password.';
                }
                if (pwdGroup) pwdGroup.style.display = 'none';
                if (pwdInput) { pwdInput.disabled = true; pwdInput.required = false; pwdInput.value = ''; }
                if (ownerNameInput && !ownerNameInput.value) ownerNameInput.value = data.name || '';
                if (ownerEmailInput && !ownerEmailInput.value) ownerEmailInput.value = data.email || '';
            } else {
                if (statusDiv) {
                    statusDiv.style.display = 'block';
                    statusDiv.style.background = 'var(--green-tint)';
                    statusDiv.style.color = 'var(--green-dark)';
                    statusDiv.style.border = '1px solid rgba(31,92,74,0.3)';
                    statusDiv.innerHTML = '<strong>🆕 New Mobile Number:</strong> Please set a login password for this new user account.';
                }
                if (pwdGroup) pwdGroup.style.display = 'block';
                if (pwdInput) { pwdInput.disabled = false; pwdInput.required = true; }
            }
        })
        .catch(err => {
            if (statusDiv) statusDiv.style.display = 'none';
        });
}

function viewMemberProfile(m) {
    if (!m) return;
    currentProfileMemberId = m.id;
    currentProfileRole = m.committee_role || 'Resident';

    document.getElementById('vpName').textContent = m.owner_name || 'Member Profile';
    document.getElementById('vpSubtitle').textContent = 'Flat ' + (m.flat_number || '') + ' · ' + (m.committee_role || 'Resident');
    document.getElementById('vpFlat').textContent = m.flat_number || 'N/A';
    document.getElementById('vpPhone').textContent = m.owner_phone || 'N/A';
    document.getElementById('vpEmail').textContent = m.owner_email || 'N/A';
    document.getElementById('vpOccupancy').textContent = m.is_rented == 1 ? ('On Rent (Tenant: ' + (m.tenant_name || 'N/A') + ')') : 'Owner Occupied';
    document.getElementById('vpArea').textContent = (m.area_sqft || '0') + ' sq.ft';
    document.getElementById('vpRole').textContent = m.committee_role || 'Resident';
    document.getElementById('vpIdProof').textContent = m.id_proof || 'Verified';

    const modal = document.getElementById('viewProfileModal');
    if (modal) modal.classList.add('open');
}

function openAssignModal(memberId, role) {
    const select = document.getElementById('assignMemberId');
    if (select) {
        select.value = memberId ? String(memberId) : '';
    }
    if (role) {
        const roleSelect = document.getElementById('assignCommitteeRoleSelect');
        if (roleSelect) {
            const lower = String(role).toLowerCase();
            if (lower.includes('chairman')) roleSelect.value = 'Chairman';
            else if (lower.includes('secretary')) roleSelect.value = 'Secretary';
            else if (lower.includes('treasurer')) roleSelect.value = 'Treasurer';
            else if (lower.includes('committee member')) roleSelect.value = 'Committee Member';
            else roleSelect.value = 'Resident';
        }
    }
    const modal = document.getElementById('assignCommitteeModal');
    if (modal) modal.classList.add('open');
}
</script>

<!-- Bulk Import Members via Excel Drawer -->
<div class="overlay" id="memberExcelModal">
  <form class="drawer" id="memberExcelForm" action="/members/import-excel" method="POST" enctype="multipart/form-data" onsubmit="return submitExcelImport(event, 'member')">
    <button type="button" class="close-btn" onclick="document.getElementById('memberExcelModal').classList.remove('open')">✕</button>
    <h2>Add Members Using Excel</h2>
    <div class="hint">Upload an Excel (.xlsx, .xls) or CSV sheet to directly add multiple members into the database.</div>

    <div style="background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:18px;">
      <div style="font-size:12.5px; font-weight:600; color:var(--primary-dark); margin-bottom:6px;">Step 1: Download Demo Sheet</div>
      <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">Fill your flat numbers, owner names, mobile numbers, and roles in the demo template.</div>
      <button type="button" class="rowbtn" onclick="downloadDemoSheet('member')" style="background:#fff; border-color:var(--primary); color:var(--primary-dark); font-weight:600;">⬇ Download Members Demo Sheet (.xlsx)</button>
    </div>

    <div class="field">
      <label>Step 2: Upload Filled Excel / CSV File *</label>
      <input type="file" id="memberExcelFile" name="excel_file" accept=".xlsx,.xls,.csv" required onchange="previewExcelCount(this, 'memberExcelPreview')" style="background:var(--bg-subtle); padding:12px; border:1.5px dashed var(--primary); border-radius:10px;">
      <div id="memberExcelPreview" style="font-size:12px; color:var(--primary-dark); margin-top:8px; font-weight:500;"></div>
    </div>

    <input type="hidden" name="rows_json" id="memberRowsJson">
    <button type="submit" class="save-btn" id="memberExcelSubmitBtn">Upload & Add Members to Database</button>
  </form>
</div>

<!-- Bulk Import Societies via Excel Drawer -->
<div class="overlay" id="societyExcelModal">
  <form class="drawer" id="societyExcelForm" action="/societies/import-excel" method="POST" enctype="multipart/form-data" onsubmit="return submitExcelImport(event, 'society')">
    <button type="button" class="close-btn" onclick="document.getElementById('societyExcelModal').classList.remove('open')">✕</button>
    <h2>Register Society Using Excel</h2>
    <div class="hint">Upload an Excel (.xlsx, .xls) or CSV sheet to directly register one or more societies into the database.</div>

    <div style="background:var(--primary-light); border:1px solid var(--primary-tint); border-radius:10px; padding:14px; margin-bottom:18px;">
      <div style="font-size:12.5px; font-weight:600; color:var(--primary-dark); margin-bottom:6px;">Step 1: Download Demo Sheet</div>
      <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">Required columns: <code>society_name</code>, <code>registered_address</code>, <code>pan_number</code>.</div>
      <button type="button" class="rowbtn" onclick="downloadDemoSheet('society')" style="background:#fff; border-color:var(--primary); color:var(--primary-dark); font-weight:600;">⬇ Download Society Demo Sheet (.xlsx)</button>
    </div>

    <div class="field">
      <label>Step 2: Upload Filled Excel / CSV File *</label>
      <input type="file" id="societyExcelFile" name="excel_file" accept=".xlsx,.xls,.csv" required onchange="previewExcelCount(this, 'societyExcelPreview')" style="background:var(--bg-subtle); padding:12px; border:1.5px dashed var(--primary); border-radius:10px;">
      <div id="societyExcelPreview" style="font-size:12px; color:var(--primary-dark); margin-top:8px; font-weight:500;"></div>
    </div>

    <input type="hidden" name="rows_json" id="societyRowsJson">
    <button type="submit" class="save-btn" id="societyExcelSubmitBtn">Upload & Register Society in Database</button>
  </form>
</div>

<script data-global-script="1" src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
<script data-global-script="1">
function downloadDemoSheet(type) {
  if (typeof XLSX === 'undefined') {
    window.location.href = (type === 'society') ? '/societies/demo-sheet' : '/members/demo-sheet';
    return;
  }

  let rows, filename, sheetName;
  if (type === 'society') {
    filename = 'society_demo_sheet.xlsx';
    sheetName = 'Societies';
    rows = [
      {
        society_name: 'Green Valley CHS',
        registration_number: 'GUJ/AHM/HSG/2020/4512',
        registration_date: '2020-06-15',
        registered_address: 'Plot 45, Prahlad Nagar, Ahmedabad 380015',
        pan_number: 'AAACG1234F',
        gstin: '24AAACG1234F1Z2',
        total_wings: 3,
        total_flats: 60,
        total_members: 60,
        bank_balance: 250000,
        cash_in_hand: 15000,
        bank_name: 'ICICI Bank',
        account_number: '002405009876'
      }
    ];
  } else {
    filename = 'members_demo_sheet.xlsx';
    sheetName = 'Members';
    rows = [
      {
        flat_number: 'A-101',
        area_sqft: 1050,
        owner_name: 'Amit Patel',
        owner_phone: '9825012345',
        owner_email: 'amit.patel@example.com',
        password: 'User@1234',
        committee_role: 'Resident',
        is_rented: 0,
        tenant_name: '',
        tenant_phone: ''
      },
      {
        flat_number: 'A-102',
        area_sqft: 1200,
        owner_name: 'Priya Shah',
        owner_phone: '9825098765',
        owner_email: 'priya.shah@example.com',
        password: 'User@1234',
        committee_role: 'Secretary',
        is_rented: 1,
        tenant_name: 'Rohan Verma',
        tenant_phone: '9898011223'
      }
    ];
  }

  const ws = XLSX.utils.json_to_sheet(rows);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, sheetName);
  XLSX.writeFile(wb, filename);
}

function readSpreadsheetFile(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = function(e) {
      try {
        const data = new Uint8Array(e.target.result);
        const wb = XLSX.read(data, { type: 'array', cellDates: false });
        const firstSheet = wb.Sheets[wb.SheetNames[0]];
        const jsonRows = XLSX.utils.sheet_to_json(firstSheet, { defval: '', raw: false });
        resolve(jsonRows);
      } catch (err) {
        reject(err);
      }
    };
    reader.onerror = () => reject(new Error('Could not read file.'));
    reader.readAsArrayBuffer(file);
  });
}

async function previewExcelCount(input, previewId) {
  const el = document.getElementById(previewId);
  if (!input.files || !input.files[0]) {
    el.textContent = '';
    return;
  }
  const file = input.files[0];
  if (typeof XLSX === 'undefined') {
    el.textContent = 'Selected file: ' + file.name;
    return;
  }
  try {
    const rows = await readSpreadsheetFile(file);
    el.textContent = '✓ Ready to import ' + rows.length + ' row(s) from ' + file.name;
  } catch (err) {
    el.textContent = '⚠ Could not parse file: ' + err.message;
  }
}

function submitExcelImport(event, type) {
  const isSociety = (type === 'society');
  const fileInput = document.getElementById(isSociety ? 'societyExcelFile' : 'memberExcelFile');
  const hiddenInput = document.getElementById(isSociety ? 'societyRowsJson' : 'memberRowsJson');
  const form = document.getElementById(isSociety ? 'societyExcelForm' : 'memberExcelForm');
  const btn = document.getElementById(isSociety ? 'societyExcelSubmitBtn' : 'memberExcelSubmitBtn');

  if (!fileInput.files || !fileInput.files[0]) {
    alert('Please select an Excel (.xlsx/.xls) or CSV file first.');
    return false;
  }

  // If hiddenInput already populated by async pass, allow native submit
  if (hiddenInput.value) {
    return true;
  }

  // If SheetJS isn't loaded and it's CSV, let native form submit handle it
  if (typeof XLSX === 'undefined') {
    return true;
  }

  event.preventDefault();
  btn.disabled = true;
  btn.textContent = '⏳ Importing to Database...';

  readSpreadsheetFile(fileInput.files[0])
    .then(rows => {
      if (!rows || rows.length === 0) {
        alert('The uploaded file has no data rows.');
        btn.disabled = false;
        btn.textContent = isSociety ? 'Upload & Register Society in Database' : 'Upload & Add Members to Database';
        return;
      }
      hiddenInput.value = JSON.stringify(rows);
      form.submit();
    })
    .catch(err => {
      alert('Failed to read Excel file: ' + err.message);
      btn.disabled = false;
      btn.textContent = isSociety ? 'Upload & Register Society in Database' : 'Upload & Add Members to Database';
    });

  return false;
}

/* ==================== GLOBAL LIST PAGINATION ==================== */
(function() {
  const DEFAULT_PAGE_SIZE = 10;
  const instances = [];

  function initContainer(container, itemSelector) {
    if (!container || container.dataset.paginationInit === '1') return;
    const allItems = Array.from(container.querySelectorAll(itemSelector));
    if (allItems.length === 0) return;

    container.dataset.paginationInit = '1';
    const state = {
      container,
      itemSelector,
      page: 1,
      pageSize: parseInt(container.dataset.pageSize || DEFAULT_PAGE_SIZE, 10),
      bar: document.createElement('div'),
      countBadge: null
    };

    // Inject Screenshot-style Directory Toolbar on .ledger containers
    if (container.classList.contains('ledger') && !container.querySelector('.directory-toolbar')) {
      const pageHeading = document.querySelector('.topbar h1, .topbar .page-title');
      const titleText = container.dataset.title || (pageHeading ? pageHeading.textContent.trim() + ' Directory' : 'Records Directory');
      const toolbar = document.createElement('div');
      toolbar.className = 'directory-toolbar';
      toolbar.innerHTML = `
        <div>
          <div class="directory-title">${titleText}</div>
          <div class="directory-sub">Review details, status, and actions.</div>
        </div>
        <div class="directory-actions">
          <div class="directory-search-wrap">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="directory-search-input" placeholder="Search records...">
          </div>
          <span class="directory-count">Showing 0 of 0</span>
        </div>
      `;
      container.insertBefore(toolbar, container.firstChild);
      state.countBadge = toolbar.querySelector('.directory-count');
      const searchInput = toolbar.querySelector('.directory-search-input');
      searchInput.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        Array.from(container.querySelectorAll(itemSelector)).forEach(row => {
          const text = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
          row.dataset.filterHidden = (!q || text.includes(q)) ? '' : '1';
        });
        state.page = 1;
        render(state);
      });
    }

    state.bar.className = 'pagination-bar';
    container.insertAdjacentElement('afterend', state.bar);

    instances.push(state);
    render(state);
  }

  function render(state) {
    const items = Array.from(state.container.querySelectorAll(state.itemSelector));
    const filteredItems = items.filter(el => el.dataset.filterHidden !== '1');
    const total = filteredItems.length;
    const totalPages = Math.max(1, Math.ceil(total / state.pageSize));

    if (state.page > totalPages) state.page = totalPages;
    if (state.page < 1) state.page = 1;

    const startIdx = (state.page - 1) * state.pageSize;
    const endIdx = Math.min(startIdx + state.pageSize, total);

    items.forEach(el => {
      if (el.dataset.filterHidden === '1') {
        el.style.display = 'none';
      }
    });

    filteredItems.forEach((el, idx) => {
      if (idx >= startIdx && idx < endIdx) {
        el.style.display = '';
      } else {
        el.style.display = 'none';
      }
    });

    if (total === 0) {
      state.bar.style.display = 'none';
      if (state.countBadge) state.countBadge.textContent = 'Showing 0 of 0';
      return;
    }
    state.bar.style.display = 'flex';
    if (state.countBadge) {
      state.countBadge.textContent = `Showing ${endIdx - startIdx} of ${total}`;
    }

    // Build pagination bar HTML
    const showingStart = startIdx + 1;
    const showingEnd = endIdx;

    let pagesHtml = '';
    pagesHtml += `<button type="button" class="page-btn" ${state.page <= 1 ? 'disabled' : ''} data-page="${state.page - 1}">‹ Prev</button>`;

    const maxButtons = 5;
    let pStart = Math.max(1, state.page - 2);
    let pEnd = Math.min(totalPages, pStart + maxButtons - 1);
    if (pEnd - pStart < maxButtons - 1) {
      pStart = Math.max(1, pEnd - maxButtons + 1);
    }

    if (pStart > 1) {
      pagesHtml += `<button type="button" class="page-btn" data-page="1">1</button>`;
      if (pStart > 2) pagesHtml += `<span class="page-ellipsis">…</span>`;
    }

    for (let p = pStart; p <= pEnd; p++) {
      pagesHtml += `<button type="button" class="page-btn ${p === state.page ? 'active' : ''}" data-page="${p}">${p}</button>`;
    }

    if (pEnd < totalPages) {
      if (pEnd < totalPages - 1) pagesHtml += `<span class="page-ellipsis">…</span>`;
      pagesHtml += `<button type="button" class="page-btn" data-page="${totalPages}">${totalPages}</button>`;
    }

    pagesHtml += `<button type="button" class="page-btn" ${state.page >= totalPages ? 'disabled' : ''} data-page="${state.page + 1}">Next ›</button>`;

    state.bar.innerHTML = `
      <div class="pagination-left">
        <span>Showing <strong>${showingStart}–${showingEnd}</strong> of <strong>${total}</strong></span>
        <label style="display:inline-flex; align-items:center; gap:6px; margin:0; text-transform:none; letter-spacing:normal;">
          <span>Per page:</span>
          <select class="page-size-select">
            <option value="10" ${state.pageSize === 10 ? 'selected' : ''}>10</option>
            <option value="25" ${state.pageSize === 25 ? 'selected' : ''}>25</option>
            <option value="50" ${state.pageSize === 50 ? 'selected' : ''}>50</option>
            <option value="100" ${state.pageSize === 100 ? 'selected' : ''}>100</option>
          </select>
        </label>
      </div>
      <div class="pagination-controls">
        ${pagesHtml}
      </div>
    `;

    state.bar.querySelectorAll('.page-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const targetPage = parseInt(btn.dataset.page, 10);
        if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
          state.page = targetPage;
          render(state);
        }
      });
    });

    const sizeSel = state.bar.querySelector('.page-size-select');
    if (sizeSel) {
      sizeSel.addEventListener('change', () => {
        state.pageSize = parseInt(sizeSel.value, 10) || DEFAULT_PAGE_SIZE;
        state.page = 1;
        render(state);
      });
    }
  }

  window.refreshPagination = function(resetPage = true) {
    instances.forEach(state => {
      if (resetPage) state.page = 1;
      render(state);
    });
  };

  window.initListPagination = function() {
    document.querySelectorAll('.ledger:not([data-no-paginate])').forEach(el => {
      initContainer(el, '.lrow:not(.head)');
    });
    document.querySelectorAll('.noticegrid:not([data-no-paginate])').forEach(el => {
      initContainer(el, '.notice');
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    window.initListPagination();
  });
})();
</script>

<script data-global-script="1" src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script data-global-script="1">
let upiQrInstance = null;

function selectPayMode(mode) {
  const input = document.getElementById('payModeInput');
  if (input) input.value = mode;

  document.querySelectorAll('.pay-mode-btn').forEach(btn => {
    if (btn.getAttribute('data-mode') === mode) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  const cashBox = document.getElementById('payBoxCash');
  const chequeBox = document.getElementById('payBoxCheque');
  const upiBox = document.getElementById('payBoxUpi');
  const bankBox = document.getElementById('payBoxBank');
  const proofField = document.getElementById('payProofField');
  const proofInput = document.getElementById('payProofInput');
  const chequeNo = document.getElementById('payChequeNumber');

  if (cashBox) cashBox.style.display = (mode === 'Cash') ? 'block' : 'none';
  if (chequeBox) chequeBox.style.display = (mode === 'Cheque') ? 'block' : 'none';
  if (upiBox) upiBox.style.display = (mode === 'UPI') ? 'block' : 'none';
  if (bankBox) bankBox.style.display = (mode === 'Bank Transfer') ? 'block' : 'none';

  const requiresProof = (mode === 'UPI' || mode === 'Bank Transfer');
  if (proofField) proofField.style.display = requiresProof ? 'block' : 'none';
  if (proofInput) proofInput.required = requiresProof;
  if (chequeNo) chequeNo.required = (mode === 'Cheque');

  if (mode === 'UPI') {
    updateUpiQr();
  }
}

function updateUpiQr() {
  const qrBox = document.getElementById('upiQrBox');
  if (!qrBox) return;

  const flat = (document.getElementById('payFlatNumber')?.value || 'Flat').trim();
  const amtVal = parseFloat(document.getElementById('payAmount')?.value || '0');
  const socName = <?= json_encode($paySocName ?? 'Society Maintenance') ?>;
  let upiUri = `upi://pay?pa=maulikdawda1818@oksbi&pn=${encodeURIComponent(socName)}&cu=INR&tn=${encodeURIComponent('Maintenance-' + flat)}`;
  if (!isNaN(amtVal) && amtVal > 0) {
    upiUri += `&am=${amtVal.toFixed(2)}`;
  }

  qrBox.innerHTML = '';
  if (typeof QRCode !== 'undefined') {
    upiQrInstance = new QRCode(qrBox, {
      text: upiUri,
      width: 122,
      height: 122,
      colorDark: '#4C1D95',
      colorLight: '#FFFFFF',
      correctLevel: QRCode.CorrectLevel.M
    });
  } else {
    const img = document.createElement('img');
    img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=122x122&data=' + encodeURIComponent(upiUri);
    img.alt = 'UPI QR Code';
    img.width = 122;
    img.height = 122;
    qrBox.appendChild(img);
  }
}

function openPayMaintenanceModal(billId = '', flatNo = '', amount = '') {
  const billInp = document.getElementById('payBillId');
  const flatInp = document.getElementById('payFlatNumber');
  const amtInp = document.getElementById('payAmount');

  if (billInp) billInp.value = billId || '';
  if (flatInp && flatNo) flatInp.value = flatNo;
  if (amtInp && amount) amtInp.value = amount;

  selectPayMode('UPI');
  const modal = document.getElementById('collect');
  if (modal) modal.classList.add('open');
}

function viewPaymentProof(paymentId, receiptNo, mode) {
  const url = '/payments/proof?id=' + paymentId;
  document.getElementById('proofPreviewMeta').textContent = 'Receipt: ' + receiptNo + ' · Mode: ' + mode;
  document.getElementById('proofDownloadLink').href = url;
  document.getElementById('proofPreviewBody').innerHTML = `<img src="${url}" alt="Payment Proof" style="max-width:100%; border-radius:10px; border:1px solid var(--border);" onerror="this.outerHTML='<iframe src=\\'${url}\\' style=\\'width:100%; height:360px; border:none;\\'></iframe>'">`;
  document.getElementById('proofPreviewModal').classList.add('open');
}

document.addEventListener('DOMContentLoaded', () => {
  selectPayMode('UPI');
});

/* ==================== AJAX SPA NAVIGATION (NO BACK-HISTORY CLUTTER) ==================== */
(function() {
  const EXCLUDED_PATHS = [
    '/logout', '/login', '/register', '/select-society', '/select-active-society',
    '/reports/tally-export', '/notices/pdf', '/vouchers/bill', '/payments/proof',
    '/societies/demo-sheet', '/members/demo-sheet'
  ];

  function shouldInterceptLink(a) {
    if (!a || !a.getAttribute) return false;
    if (a.target === '_blank' || a.hasAttribute('download')) return false;
    const rawHref = a.getAttribute('href') || '';
    if (!rawHref.startsWith('/') || rawHref.startsWith('//')) return false;
    const path = rawHref.split('?')[0].split('#')[0];
    if (EXCLUDED_PATHS.some(p => path === p || path.startsWith('/uploads/'))) return false;
    return true;
  }

  function updateSidebarActive(urlPath) {
    const cleanPath = urlPath.split('?')[0].split('#')[0];
    document.querySelectorAll('.sidebar .navitem').forEach(item => {
      const href = (item.getAttribute('href') || '').split('?')[0];
      if (href === cleanPath || (cleanPath === '/parking' && href === '/vehicles')) {
        item.classList.add('active');
      } else {
        item.classList.remove('active');
      }
    });
  }

  async function loadPageAjax(url) {
    const mainEl = document.querySelector('.main');
    if (!mainEl) {
      window.location.href = url;
      return;
    }

    mainEl.style.opacity = '0.6';
    mainEl.style.transition = 'opacity 0.12s ease';

    try {
      const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });

      if (!res.ok) {
        window.location.href = url;
        return;
      }

      const finalUrl = res.url || url;
      const finalPath = new URL(finalUrl, window.location.origin).pathname;
      if (finalPath === '/login' || finalPath === '/select-society') {
        window.location.href = finalUrl;
        return;
      }

      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const newMain = doc.querySelector('.main');
      if (!newMain) {
        window.location.href = finalUrl;
        return;
      }

      // Close any open drawers/modals & mobile sidebar
      document.querySelectorAll('.overlay.open, .modal-overlay.open').forEach(m => m.classList.remove('open'));
      if (typeof toggleMobileSidebar === 'function') toggleMobileSidebar(false);

      // Replace main content & title
      mainEl.innerHTML = newMain.innerHTML;
      if (doc.title) document.title = doc.title;

      // Replace URL without pushing extra back-history entries
      history.replaceState({ ajaxUrl: finalUrl }, '', finalUrl);
      updateSidebarActive(finalPath);

      // Load external scripts not yet loaded (e.g. pdf-lib / pdf.js on /vouchers)
      const headScripts = Array.from(doc.querySelectorAll('head script[src]'));
      for (const s of headScripts) {
        const src = s.getAttribute('src');
        if (src && !document.querySelector(`script[src="${src}"]`)) {
          await new Promise(resolve => {
            const ns = document.createElement('script');
            ns.src = src;
            ns.onload = resolve;
            ns.onerror = resolve;
            document.head.appendChild(ns);
          });
        }
      }

      // Execute page-specific inline scripts
      doc.querySelectorAll('body script:not([data-global-script="1"]):not([src])').forEach(s => {
        const code = s.textContent || '';
        if (code.trim()) {
          const ns = document.createElement('script');
          ns.textContent = code;
          document.body.appendChild(ns);
          ns.remove();
        }
      });

      // Re-initialize pagination & directory toolbars for newly loaded lists
      if (typeof window.initListPagination === 'function') {
        window.initListPagination();
      }

      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
      window.location.href = url;
    } finally {
      mainEl.style.opacity = '1';
    }
  }

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a');
    if (!link || !shouldInterceptLink(link)) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    loadPageAjax(link.getAttribute('href'));
  });
})();
</script>
