<?php

require_once __DIR__ . '/../core/Model.php';

class Payment extends Model {

    public function getAll($societyId = 1) {
        $stmt = $this->db->prepare("SELECT * FROM payments WHERE society_id = :society_id ORDER BY id DESC");
        $stmt->execute([':society_id' => $societyId]);
        return $stmt->fetchAll();
    }

    public function findById($id, $societyId = null) {
        if ($societyId !== null) {
            $stmt = $this->db->prepare("SELECT * FROM payments WHERE id = :id AND society_id = :society_id LIMIT 1");
            $stmt->execute([':id' => $id, ':society_id' => $societyId]);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM payments WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
        }
        return $stmt->fetch();
    }

    public function create($data) {
        $receiptNumber = 'RC-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $stmt = $this->db->prepare("INSERT INTO payments (
            society_id, bill_id, user_id, receipt_number, flat_number, owner_name,
            amount, payment_mode, payment_date, reference_no,
            cheque_number, cheque_bank, upi_id, proof_image_path, notes, status
        ) VALUES (
            :society_id, :bill_id, :user_id, :receipt_number, :flat_number, :owner_name,
            :amount, :payment_mode, :payment_date, :reference_no,
            :cheque_number, :cheque_bank, :upi_id, :proof_image_path, :notes, :status
        )");

        $stmt->execute([
            ':society_id' => $data['society_id'] ?? 1,
            ':bill_id' => !empty($data['bill_id']) ? intval($data['bill_id']) : null,
            ':user_id' => !empty($data['user_id']) ? intval($data['user_id']) : null,
            ':receipt_number' => $receiptNumber,
            ':flat_number' => strtoupper(trim($data['flat_number'])),
            ':owner_name' => trim($data['owner_name'] ?? 'Resident'),
            ':amount' => floatval($data['amount']),
            ':payment_mode' => $data['payment_mode'] ?? 'UPI',
            ':payment_date' => $data['payment_date'] ?? date('Y-m-d'),
            ':reference_no' => !empty($data['reference_no']) ? trim($data['reference_no']) : null,
            ':cheque_number' => !empty($data['cheque_number']) ? trim($data['cheque_number']) : null,
            ':cheque_bank' => !empty($data['cheque_bank']) ? trim($data['cheque_bank']) : null,
            ':upi_id' => !empty($data['upi_id']) ? trim($data['upi_id']) : null,
            ':proof_image_path' => $data['proof_image_path'] ?? null,
            ':notes' => !empty($data['notes']) ? trim($data['notes']) : null,
            ':status' => $data['status'] ?? 'Pending'
        ]);

        return $receiptNumber;
    }

    public function approve($id, $societyId, $approver) {
        $payment = $this->findById($id, $societyId);
        if (!$payment) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE payments SET
            status = 'Paid',
            approved_by_user_id = :uid,
            approved_by_name = :uname,
            approved_by_role = :urole,
            approved_at = NOW(),
            rejection_reason = NULL
            WHERE id = :id AND society_id = :society_id");

        $ok = $stmt->execute([
            ':uid' => $approver['user_id'] ?? null,
            ':uname' => $approver['name'] ?? 'Committee',
            ':urole' => $approver['role'] ?? 'Chairman',
            ':id' => $id,
            ':society_id' => $societyId
        ]);

        if ($ok) {
            // Mark linked maintenance bill as Paid
            if (!empty($payment['bill_id'])) {
                $stmtBill = $this->db->prepare("UPDATE maintenance_bills SET status = 'Paid' WHERE id = :bill_id AND society_id = :society_id");
                $stmtBill->execute([':bill_id' => $payment['bill_id'], ':society_id' => $societyId]);
            } else {
                $stmtBill = $this->db->prepare("UPDATE maintenance_bills SET status = 'Paid' WHERE society_id = :society_id AND UPPER(TRIM(flat_number)) = UPPER(TRIM(:flat)) AND status != 'Paid' ORDER BY due_date ASC LIMIT 1");
                $stmtBill->execute([':society_id' => $societyId, ':flat' => $payment['flat_number']]);
            }
        }

        return $ok;
    }

    public function reject($id, $societyId, $approver, $reason = '') {
        $stmt = $this->db->prepare("UPDATE payments SET
            status = 'Rejected',
            approved_by_user_id = :uid,
            approved_by_name = :uname,
            approved_by_role = :urole,
            approved_at = NOW(),
            rejection_reason = :reason
            WHERE id = :id AND society_id = :society_id");

        return $stmt->execute([
            ':uid' => $approver['user_id'] ?? null,
            ':uname' => $approver['name'] ?? 'Committee',
            ':urole' => $approver['role'] ?? 'Chairman',
            ':reason' => !empty($reason) ? trim($reason) : 'Declined by authority',
            ':id' => $id,
            ':society_id' => $societyId
        ]);
    }
}
