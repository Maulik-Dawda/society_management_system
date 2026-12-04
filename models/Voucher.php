<?php

require_once __DIR__ . '/../core/Model.php';

class Voucher extends Model {

    public function getAll($societyId = 1) {
        $stmt = $this->db->prepare("SELECT * FROM vouchers WHERE society_id = :society_id ORDER BY voucher_date DESC, id DESC");
        $stmt->execute([':society_id' => $societyId]);
        return $stmt->fetchAll();
    }

    public function findById($id, $societyId = null) {
        if ($societyId !== null) {
            $stmt = $this->db->prepare("SELECT * FROM vouchers WHERE id = :id AND society_id = :society_id LIMIT 1");
            $stmt->execute([':id' => $id, ':society_id' => $societyId]);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM vouchers WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
        }
        return $stmt->fetch();
    }

    public function generateNextVoucherNumber($societyId = 1) {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM vouchers WHERE society_id = :society_id AND YEAR(created_at) = :yr");
        $stmt->execute([':society_id' => $societyId, ':yr' => $year]);
        $count = intval($stmt->fetchColumn()) + 1;
        return sprintf("VCH-%s-%04d", $year, $count);
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO vouchers (
            society_id, voucher_number, voucher_date, company_name, bill_number, bill_date,
            category, items_json, amount, payment_mode, payment_ref, notes,
            bill_pdf_path, bill_pdf_name, created_by_user_id, created_by_name, created_by_role
        ) VALUES (
            :society_id, :voucher_number, :voucher_date, :company_name, :bill_number, :bill_date,
            :category, :items_json, :amount, :payment_mode, :payment_ref, :notes,
            :bill_pdf_path, :bill_pdf_name, :created_by_user_id, :created_by_name, :created_by_role
        )");

        $ok = $stmt->execute([
            ':society_id' => $data['society_id'] ?? 1,
            ':voucher_number' => trim($data['voucher_number']),
            ':voucher_date' => $data['voucher_date'] ?? date('Y-m-d'),
            ':company_name' => trim($data['company_name']),
            ':bill_number' => !empty($data['bill_number']) ? trim($data['bill_number']) : null,
            ':bill_date' => !empty($data['bill_date']) ? $data['bill_date'] : null,
            ':category' => $data['category'] ?? 'General',
            ':items_json' => $data['items_json'] ?? '[]',
            ':amount' => floatval($data['amount']),
            ':payment_mode' => $data['payment_mode'] ?? 'Bank Transfer',
            ':payment_ref' => !empty($data['payment_ref']) ? trim($data['payment_ref']) : null,
            ':notes' => !empty($data['notes']) ? trim($data['notes']) : null,
            ':bill_pdf_path' => $data['bill_pdf_path'],
            ':bill_pdf_name' => $data['bill_pdf_name'] ?? 'bill.pdf',
            ':created_by_user_id' => $data['created_by_user_id'] ?? null,
            ':created_by_name' => $data['created_by_name'] ?? null,
            ':created_by_role' => $data['created_by_role'] ?? null
        ]);

        return $ok ? $this->db->lastInsertId() : false;
    }

    public function delete($id, $societyId = 1) {
        $stmt = $this->db->prepare("DELETE FROM vouchers WHERE id = :id AND society_id = :society_id");
        return $stmt->execute([':id' => $id, ':society_id' => $societyId]);
    }
}
