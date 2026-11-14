<!-- ===================== DRAWERS & MODALS ===================== -->


<!-- Add Member Drawer -->
<div class="overlay" id="memberform">
  <form class="drawer" action="/members/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('memberform').classList.remove('open')">✕</button>
    <h2>Add member</h2>
    <div class="hint">Flat, ownership, and user login details in one record.</div>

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

<!-- Collect Payment Drawer -->
<div class="overlay" id="collect">
  <form class="drawer" action="/payments/collect" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('collect').classList.remove('open')">✕</button>
    <h2>Collect payment</h2>
    <div class="hint">Record a maintenance payment received.</div>
    <div class="field"><label>Flat number *</label><input type="text" name="flat_number" placeholder="e.g. B-304" required></div>
    <div class="field"><label>Owner / Resident Name</label><input type="text" name="owner_name" placeholder="Full name"></div>
    <div class="row2">
      <div class="field"><label>Amount received (₹) *</label><input type="number" name="amount" placeholder="11500" required></div>
      <div class="field"><label>Payment date</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="field">
      <label>Payment Mode</label>
      <select name="payment_mode"><option value="UPI">UPI</option><option value="Bank transfer">Bank transfer</option><option value="Cash">Cash</option><option value="Cheque">Cheque</option></select>
    </div>
    <div class="field"><label>Reference / Transaction No.</label><input type="text" name="reference_no" placeholder="UPI Ref / Cheque No."></div>
    <button type="submit" class="save-btn">Record Payment & Generate Receipt</button>
  </form>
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
  <form class="drawer" action="/notices/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('postNoticeModal').classList.remove('open')">✕</button>
    <h2>Post Notice</h2>
    <div class="hint">Publish a notice for all society members.</div>
    <div class="field"><label>Notice Date *</label><input type="date" name="notice_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label>Title *</label><input type="text" name="title" placeholder="Notice subject" required></div>
    <div class="field">
      <label>Category</label>
      <select name="category"><option value="General">General</option><option value="Maintenance">Maintenance</option><option value="Event">Event</option><option value="Security">Security</option></select>
    </div>
    <div class="field">
      <label><input type="checkbox" name="is_urgent" value="1"> ⚠️ Mark as URGENT Notice</label>
    </div>
    <div class="field"><label>Content *</label><textarea name="content" rows="4" placeholder="Enter notice announcement text..." required></textarea></div>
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
  <form class="drawer" action="/complaints/add" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('fileComplaintModal').classList.remove('open')">✕</button>
    <h2>Lodge Complaint</h2>
    <div class="hint">Register a maintenance issue or grievance for committee review.</div>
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

<script>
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
    if (memberId) {
        const select = document.getElementById('assignMemberId');
        if (select) select.value = memberId;
    }
    if (role) {
        const roleSelect = document.getElementById('assignCommitteeRoleSelect');
        if (roleSelect) roleSelect.value = role;
    }
    const modal = document.getElementById('assignCommitteeModal');
    if (modal) modal.classList.add('open');
}
</script>
