<?php

require_once __DIR__ . '/../core/Model.php';

class ParkingAllocation extends Model {

    public function getAll($societyId = 1) {
        $stmt = $this->db->prepare("SELECT * FROM parking_allocations WHERE society_id = :society_id ORDER BY flat_number ASC, parking_number ASC");
        $stmt->execute([':society_id' => $societyId]);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM parking_allocations WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function findByParkingNumber($societyId, $parkingNumber, $excludeId = null) {
        $sql = "SELECT * FROM parking_allocations WHERE society_id = :society_id AND UPPER(TRIM(parking_number)) = UPPER(TRIM(:parking_number))";
        $params = [
            ':society_id' => $societyId,
            ':parking_number' => $parkingNumber
        ];
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO parking_allocations (
            society_id, flat_number, parking_number, slot_type, vehicle_type, allocated_to, status, notes
        ) VALUES (
            :society_id, :flat_number, :parking_number, :slot_type, :vehicle_type, :allocated_to, :status, :notes
        )");

        return $stmt->execute([
            ':society_id' => $data['society_id'] ?? 1,
            ':flat_number' => strtoupper(trim($data['flat_number'])),
            ':parking_number' => strtoupper(trim($data['parking_number'])),
            ':slot_type' => $data['slot_type'] ?? 'Covered',
            ':vehicle_type' => $data['vehicle_type'] ?? 'Car',
            ':allocated_to' => !empty($data['allocated_to']) ? trim($data['allocated_to']) : null,
            ':status' => $data['status'] ?? 'Allocated',
            ':notes' => !empty($data['notes']) ? trim($data['notes']) : null
        ]);
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE parking_allocations SET
            flat_number = :flat_number,
            parking_number = :parking_number,
            slot_type = :slot_type,
            vehicle_type = :vehicle_type,
            allocated_to = :allocated_to,
            status = :status,
            notes = :notes
            WHERE id = :id AND society_id = :society_id");

        return $stmt->execute([
            ':id' => $id,
            ':society_id' => $data['society_id'] ?? 1,
            ':flat_number' => strtoupper(trim($data['flat_number'])),
            ':parking_number' => strtoupper(trim($data['parking_number'])),
            ':slot_type' => $data['slot_type'] ?? 'Covered',
            ':vehicle_type' => $data['vehicle_type'] ?? 'Car',
            ':allocated_to' => !empty($data['allocated_to']) ? trim($data['allocated_to']) : null,
            ':status' => $data['status'] ?? 'Allocated',
            ':notes' => !empty($data['notes']) ? trim($data['notes']) : null
        ]);
    }

    public function delete($id, $societyId = 1) {
        $stmt = $this->db->prepare("DELETE FROM parking_allocations WHERE id = :id AND society_id = :society_id");
        return $stmt->execute([':id' => $id, ':society_id' => $societyId]);
    }
}
