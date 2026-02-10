<?php
function syncUnitStatus($conn, $equipment_unit_id, $maintenance_status)
{
    switch ($maintenance_status) {
        case 'reported':
        case 'in progress':
            $unit_status = 'Under Maintenance';
            break;

        case 'completed':
            $unit_status = 'Available';
            break;

        case 'unrepairable':
            $unit_status = 'Unrepairable';
            break;

        default:
            return;
    }

    $stmt = $conn->prepare("
        UPDATE equipment_units 
        SET unit_status = ?
        WHERE id = ?
    ");
    $stmt->bind_param("si", $unit_status, $equipment_unit_id);
    $stmt->execute();
    $stmt->close();
}
?>