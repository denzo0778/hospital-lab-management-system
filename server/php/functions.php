<?php
require_once 'config.php';

function getPatients($role = null, $userId = null) {
    global $pdo;
    try {
        if ($role === 'doctor') {
            $stmt = $pdo->prepare("SELECT DISTINCT p.*
                                   FROM patients p
                                   JOIN lab_orders o ON p.patient_id = o.patient_id
                                   JOIN doctors d ON o.doctor_id = d.doctor_id
                                   WHERE d.user_id = ?
                                   ORDER BY p.full_name");
            $stmt->execute([(int)$userId]);
        } else {
            $stmt = $pdo->query("SELECT * FROM patients ORDER BY registered_at DESC");
        }
        $patients = $stmt->fetchAll();
        return ['success' => true, 'data' => $patients];
    } catch (PDOException $e) {
        logError('getPatients failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to get patients'];
    }
}

function createPatient($data) {
    global $pdo;
    
    $full_name = trim(sanitize($data['full_name'] ?? ''));
    $dobInput = trim((string)($data['dob'] ?? ''));
    $dob = $dobInput !== '' ? sanitize($dobInput) : null;
    $gender = sanitize($data['gender'] ?? 'M');
    $phone = trim(sanitize($data['phone'] ?? ''));
    $address = trim(sanitize($data['address'] ?? ''));
    
    if (empty($full_name)) {
        return ['success' => false, 'message' => 'Patient name is required'];
    }

    if (!in_array($gender, ['M', 'F', 'Other'], true)) {
        return ['success' => false, 'message' => 'Select a valid gender'];
    }
    
    if ($dob && !isValidDate($dob)) {
        return ['success' => false, 'message' => 'Invalid date format'];
    }
    
    if ($phone && !isValidPhone($phone)) {
        return ['success' => false, 'message' => 'Invalid phone number'];
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO patients (full_name, dob, gender, phone, address) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$full_name, $dob, $gender, $phone, $address]);
        
        logInfo('Patient created', ['patient_id' => $pdo->lastInsertId(), 'name' => $full_name]);
        
        return ['success' => true, 'message' => 'Patient created successfully', 'patient_id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        logError('createPatient failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to create patient'];
    }
}


function getTests() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT t.*, d.name as department_name, s.name as sample_type_name 
                            FROM test_catalog t 
                            LEFT JOIN departments d ON t.department_id = d.department_id 
                            LEFT JOIN sample_types s ON t.sample_type_id = s.sample_type_id 
                            ORDER BY t.test_name");
        $tests = $stmt->fetchAll();
        return ['success' => true, 'data' => $tests];
    } catch (PDOException $e) {
        logError('getTests failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to get tests'];
    }
}


function getOrders($status = null, $limit = null, $role = null, $userId = null) {
    global $pdo;
    
    try {
        $sql = "SELECT o.*, o.lab_order_id as order_id, p.full_name as patient_name,
                doctor_user.name as doctor_name,
                (SELECT COUNT(*) FROM lab_order_tests WHERE lab_order_id = o.lab_order_id) as test_count
                FROM lab_orders o 
                LEFT JOIN patients p ON o.patient_id = p.patient_id 
                LEFT JOIN doctors d ON o.doctor_id = d.doctor_id
                LEFT JOIN users doctor_user ON d.user_id = doctor_user.user_id";
        
        $params = [];
        $conditions = [];

        if ($status && $status !== 'all') {
            $conditions[] = "o.status = ?";
            $params[] = $status;
        }

        if ($role === 'doctor') {
            $conditions[] = "doctor_user.user_id = ?";
            $params[] = (int)$userId;
        }

        if ($conditions) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY o.order_date DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        
        foreach ($orders as &$order) {
                 $testStmt = $pdo->prepare("SELECT lot.lab_order_test_id, t.*, d.name as department_name,
                                   r.result_value, r.status as result_status
                                      FROM lab_order_tests lot 
                                      JOIN test_catalog t ON lot.test_id = t.test_id 
                                      LEFT JOIN departments d ON t.department_id = d.department_id 
                               LEFT JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id
                                      WHERE lot.lab_order_id = ?");
            $testStmt->execute([$order['lab_order_id']]);
            $tests = $testStmt->fetchAll();
            
            foreach ($tests as &$test) {
                $resultStmt = $pdo->prepare("SELECT * FROM results WHERE lab_order_test_id = ?");
                $resultStmt->execute([$test['lab_order_test_id']]);
                $test['has_result'] = $resultStmt->rowCount() > 0;
            }
            
            $order['tests'] = $tests;
        }
        
        return ['success' => true, 'data' => $orders];
    } catch (PDOException $e) {
        logError('getOrders failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to get orders'];
    }
}

function getPendingVerification() {
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT r.result_id, r.result_value, r.is_abnormal, r.result_status, r.entered_at,
                                    o.lab_order_id as order_id, o.order_date, p.full_name as patient_name,
                                    t.test_name, t.unit, t.normal_range_min, t.normal_range_max
                             FROM results r
                             JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id
                             JOIN lab_orders o ON lot.lab_order_id = o.lab_order_id
                             JOIN patients p ON o.patient_id = p.patient_id
                             JOIN test_catalog t ON lot.test_id = t.test_id
                             WHERE r.status = 'draft'
                             ORDER BY r.is_abnormal DESC, o.order_date ASC");

        return ['success' => true, 'data' => $stmt->fetchAll()];
    } catch (PDOException $e) {
        logError('getPendingVerification failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to load results for verification'];
    }
}

function getDoctorResults($userId) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT r.result_id, r.result_value, r.is_abnormal, r.result_status, r.verified_at,
                                      o.lab_order_id as order_id, o.order_date, p.full_name as patient_name,
                                      t.test_name, t.unit, t.normal_range_min, t.normal_range_max
                               FROM results r
                               JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id
                               JOIN lab_orders o ON lot.lab_order_id = o.lab_order_id
                               JOIN doctors d ON o.doctor_id = d.doctor_id
                               JOIN patients p ON o.patient_id = p.patient_id
                               JOIN test_catalog t ON lot.test_id = t.test_id
                               WHERE d.user_id = ? AND r.status = 'verified'
                               ORDER BY r.verified_at DESC");
        $stmt->execute([$userId]);

        return ['success' => true, 'data' => $stmt->fetchAll()];
    } catch (PDOException $e) {
        logError('getDoctorResults failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to load verified results'];
    }
}

function verifyResult($resultId, $userId) {
    global $pdo;

    if ($resultId <= 0) {
        return ['success' => false, 'message' => 'Invalid result ID'];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE results
                               SET status = 'verified', verified_by = ?, verified_at = NOW()
                               WHERE result_id = ? AND status = 'draft'");
        $stmt->execute([$userId, $resultId]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Result is not pending verification'];
        }

        $orderStmt = $pdo->prepare("SELECT lot.lab_order_id
                                    FROM results r
                                    JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id
                                    WHERE r.result_id = ?");
        $orderStmt->execute([$resultId]);
        $orderId = (int)$orderStmt->fetchColumn();
        $remainingStmt = $pdo->prepare("SELECT COUNT(*)
                                        FROM lab_order_tests lot
                                        LEFT JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id
                                        WHERE lot.lab_order_id = ? AND (r.result_id IS NULL OR r.status != 'verified')");
        $remainingStmt->execute([$orderId]);
        if ((int)$remainingStmt->fetchColumn() === 0) {
            $completeStmt = $pdo->prepare("UPDATE lab_orders SET status = 'completed' WHERE lab_order_id = ?");
            $completeStmt->execute([$orderId]);
        }

        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'verified lab result', 'results', ?)");
        $auditStmt->execute([$userId, $resultId]);
        $doctorStmt = $pdo->prepare("SELECT du.user_id
                                     FROM results r
                                     JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id
                                     JOIN lab_orders o ON lot.lab_order_id = o.lab_order_id
                                     JOIN doctors d ON o.doctor_id = d.doctor_id
                                     JOIN users du ON d.user_id = du.user_id
                                     WHERE r.result_id = ?");
        $doctorStmt->execute([$resultId]);
        $doctorId = $doctorStmt->fetchColumn();
        if ($doctorId) {
            $notificationStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link)
                                                VALUES (?, 'Result verified', 'A laboratory result has been verified.', '/mobile/results')");
            $notificationStmt->execute([$doctorId]);
        }
        $pdo->commit();

        logInfo('Result verified', ['result_id' => $resultId, 'user_id' => $userId]);
        return ['success' => true, 'message' => 'Result verified and authorized'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logError('verifyResult failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to verify result'];
    }
}

function createOrder($data) {
    global $pdo;
    
    $patient_id = (int)$data['patient_id'];
    $doctor_id = isset($data['doctor_id']) ? (int)$data['doctor_id'] : null;
    $urgency = isset($data['urgency']) ? sanitize($data['urgency']) : 'routine';
    $tests = isset($data['tests']) ? $data['tests'] : [];
    
    if ($patient_id <= 0) {
        return ['success' => false, 'message' => 'Invalid patient ID'];
    }
    
    if (empty($tests)) {
        return ['success' => false, 'message' => 'At least one test is required'];
    }
    
    try {
        $pdo->beginTransaction();
        
        $orderStmt = $pdo->prepare("INSERT INTO lab_orders (patient_id, doctor_id, urgency, status) 
                                    VALUES (?, ?, ?, 'pending')");
        $orderStmt->execute([$patient_id, $doctor_id, $urgency]);
        $order_id = $pdo->lastInsertId();
        
        $testStmt = $pdo->prepare("INSERT INTO lab_order_tests (lab_order_id, test_id) VALUES (?, ?)");
        foreach ($tests as $test_id) {
            $testStmt->execute([$order_id, $test_id]);
        }
        
        $pdo->commit();
        
        logInfo('Order created', ['order_id' => $order_id, 'patient_id' => $patient_id]);
        
        return ['success' => true, 'message' => 'Order created successfully', 'order_id' => $order_id];
    } catch (PDOException $e) {
        $pdo->rollBack();
        logError('createOrder failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to create order'];
    }
}


function submitResults($data) {
    global $pdo;
    
    $order_id = (int)$data['order_id'];
    $results = isset($data['results']) ? $data['results'] : [];
    $user_id = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    
    if ($order_id <= 0) {
        return ['success' => false, 'message' => 'Invalid order ID'];
    }

    if ($user_id <= 0) {
        return ['success' => false, 'message' => 'An authenticated user is required'];
    }
    
    if (empty($results)) {
        return ['success' => false, 'message' => 'No results to submit'];
    }
    
    try {
        $pdo->beginTransaction();
        
        foreach ($results as $test_id => $value) {
            $lotStmt = $pdo->prepare("SELECT lot.lab_order_test_id, t.normal_range_min, t.normal_range_max
                                      FROM lab_order_tests lot
                                      JOIN test_catalog t ON lot.test_id = t.test_id
                                      WHERE lot.lab_order_id = ? AND lot.test_id = ?");
            $lotStmt->execute([$order_id, $test_id]);
            $lotRow = $lotStmt->fetch();
            
            if (!$lotRow) {
                throw new InvalidArgumentException('A submitted test does not belong to this order');
            }
            
            $lab_order_test_id = $lotRow['lab_order_test_id'];
            if (!is_numeric($value)) {
                throw new InvalidArgumentException('Result values must be numeric');
            }
            $is_abnormal = ($lotRow['normal_range_min'] !== null && $value < $lotRow['normal_range_min'])
                || ($lotRow['normal_range_max'] !== null && $value > $lotRow['normal_range_max']);
            $result_status = 'normal';
            if ($is_abnormal) {
                $result_status = 'abnormal';
                $rangeMin = $lotRow['normal_range_min'] !== null ? (float)$lotRow['normal_range_min'] : null;
                $rangeMax = $lotRow['normal_range_max'] !== null ? (float)$lotRow['normal_range_max'] : null;
                $rangeWidth = ($rangeMin !== null && $rangeMax !== null) ? max($rangeMax - $rangeMin, 1) : 1;
                $deviation = $rangeMin !== null && $value < $rangeMin
                    ? $rangeMin - $value
                    : ($rangeMax !== null ? $value - $rangeMax : 0);
                if ($deviation >= $rangeWidth * 0.5) {
                    $result_status = 'critical';
                }
            }
            
            $checkStmt = $pdo->prepare("SELECT result_id, status FROM results WHERE lab_order_test_id = ?");
            $checkStmt->execute([$lab_order_test_id]);
            $existingResult = $checkStmt->fetch();
            
            if ($existingResult) {
                if ($existingResult['status'] === 'verified') {
                    throw new InvalidArgumentException('An authorized result cannot be changed by result entry');
                }
                $updateStmt = $pdo->prepare("UPDATE results
                                             SET result_value = ?, entered_by = ?, is_abnormal = ?, result_status = ?,
                                                 status = 'draft', verified_by = NULL, verified_at = NULL
                                             WHERE lab_order_test_id = ?");
                $updateStmt->execute([$value, $user_id, (int)$is_abnormal, $result_status, $lab_order_test_id]);
            } else {
                $insertStmt = $pdo->prepare("INSERT INTO results
                                             (lab_order_test_id, result_value, entered_by, is_abnormal, result_status, status)
                                             VALUES (?, ?, ?, ?, ?, 'draft')");
                $insertStmt->execute([$lab_order_test_id, $value, $user_id, (int)$is_abnormal, $result_status]);
            }
        }
        
        $statusStmt = $pdo->prepare("UPDATE lab_orders SET status = 'in_progress' WHERE lab_order_id = ?");
        $statusStmt->execute([$order_id]);
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'submitted results for review', 'lab_orders', ?)");
        $auditStmt->execute([$user_id, $order_id]);
        $criticalStmt = $pdo->prepare("SELECT COUNT(*) FROM results r
                                        JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id
                                        WHERE lot.lab_order_id = ? AND r.result_status = 'critical' AND r.status = 'draft'");
        $criticalStmt->execute([$order_id]);
        if ((int)$criticalStmt->fetchColumn() > 0) {
            $pathologists = $pdo->query("SELECT u.user_id FROM users u JOIN roles r ON u.role_id = r.role_id
                                         WHERE r.role_name = 'pathologist' AND u.is_active = 1")->fetchAll();
            $notificationStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link)
                                                VALUES (?, 'Critical result', 'A critical laboratory result requires verification.', '/mobile/verify-results')");
            foreach ($pathologists as $pathologist) {
                $notificationStmt->execute([$pathologist['user_id']]);
            }
        }
        
        $pdo->commit();
        
        logInfo('Results submitted', ['order_id' => $order_id, 'user_id' => $user_id]);
        
        return ['success' => true, 'message' => 'Results submitted successfully'];
    } catch (PDOException $e) {
        $pdo->rollBack();
        logError('submitResults failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to submit results'];
    } catch (InvalidArgumentException $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}


function getInvoices() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT i.*, p.full_name as patient_name 
                            FROM invoices i 
                            LEFT JOIN patients p ON i.patient_id = p.patient_id 
                            ORDER BY i.created_at DESC");
        $invoices = $stmt->fetchAll();
        return ['success' => true, 'data' => $invoices];
    } catch (PDOException $e) {
        logError('getInvoices failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to get invoices'];
    }
}

function createInvoice($order_id) {
    global $pdo;
    
    try {
        $existingStmt = $pdo->prepare("SELECT invoice_id FROM invoices WHERE lab_order_id = ?");
        $existingStmt->execute([$order_id]);
        if ($existingStmt->fetchColumn()) {
            return ['success' => false, 'message' => 'An invoice already exists for this order'];
        }
        $orderStmt = $pdo->prepare("SELECT patient_id FROM lab_orders WHERE lab_order_id = ?");
        $orderStmt->execute([$order_id]);
        $order = $orderStmt->fetch();
        
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }
        
        $testStmt = $pdo->prepare("SELECT SUM(t.price) as total 
                                  FROM lab_order_tests lot 
                                  JOIN test_catalog t ON lot.test_id = t.test_id 
                                  WHERE lot.lab_order_id = ?");
        $testStmt->execute([$order_id]);
        $total = $testStmt->fetch();
        
        $total_amount = $total['total'] ?? 0;
        
        $invoiceStmt = $pdo->prepare("INSERT INTO invoices (lab_order_id, patient_id, total_amount, payment_status) 
                                     VALUES (?, ?, ?, 'unpaid')");
        $invoiceStmt->execute([$order_id, $order['patient_id'], $total_amount]);
        
        logInfo('Invoice created', ['order_id' => $order_id, 'amount' => $total_amount]);
        
        return ['success' => true, 'message' => 'Invoice created successfully'];
    } catch (PDOException $e) {
        logError('createInvoice failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to create invoice'];
    }
}

function collectSample($data, $userId) {
    global $pdo;
    $orderId = (int)($data['order_id'] ?? 0);
    $sampleTypeId = (int)($data['sample_type_id'] ?? 0);
    if ($orderId <= 0 || $sampleTypeId <= 0) {
        return ['success' => false, 'message' => 'Order and sample type are required'];
    }
    try {
        $pdo->beginTransaction();
        $orderStmt = $pdo->prepare("SELECT status FROM lab_orders WHERE lab_order_id = ?");
        $orderStmt->execute([$orderId]);
        $order = $orderStmt->fetch();
        if (!$order) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Order not found'];
        }
        if (in_array($order['status'], ['completed', 'cancelled'], true)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Samples cannot be collected for this order'];
        }
        $sampleCode = 'SMP-' . date('Ymd') . '-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("INSERT INTO samples (lab_order_id, sample_type_id, sample_code, collected_by, collected_at, status)
                               VALUES (?, ?, ?, ?, NOW(), 'collected')
                               ON DUPLICATE KEY UPDATE sample_type_id = VALUES(sample_type_id), collected_by = VALUES(collected_by),
                               collected_at = NOW(), status = 'collected'");
        $stmt->execute([$orderId, $sampleTypeId, $sampleCode, $userId]);
        $updateStmt = $pdo->prepare("UPDATE lab_orders SET status = 'sample_collected' WHERE lab_order_id = ?");
        $updateStmt->execute([$orderId]);
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'collected lab sample', 'lab_orders', ?)");
        $auditStmt->execute([$userId, $orderId]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Sample recorded successfully'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        logError('collectSample failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to record sample'];
    }
}

function cancelOrder($orderId, $reason, $userId) {
    global $pdo;
    $orderId = (int)$orderId;
    $reason = trim(sanitize($reason));
    if ($orderId <= 0 || $reason === '') {
        return ['success' => false, 'message' => 'Order and cancellation reason are required'];
    }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE lab_orders
                               SET status = 'cancelled', cancellation_reason = ?, cancelled_by = ?, cancelled_at = NOW()
                               WHERE lab_order_id = ? AND status NOT IN ('completed', 'cancelled')");
        $stmt->execute([$reason, $userId, $orderId]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Order cannot be cancelled'];
        }
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'cancelled lab order', 'lab_orders', ?)");
        $auditStmt->execute([$userId, $orderId]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Order cancelled successfully'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        logError('cancelOrder failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to cancel order'];
    }
}

function updateInvoicePayment($invoiceId, $amount, $status, $userId) {
    global $pdo;
    $invoiceId = (int)$invoiceId;
    $amount = (float)$amount;
    if ($invoiceId <= 0 || $amount < 0 || !in_array($status, ['unpaid', 'paid', 'partial'], true)) {
        return ['success' => false, 'message' => 'Invalid payment data'];
    }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT total_amount FROM invoices WHERE invoice_id = ?");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Invoice not found'];
        }
        $total = (float)$invoice['total_amount'];
        if ($amount > $total) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Paid amount cannot exceed invoice total'];
        }
        if ($status === 'paid') $amount = $total;
        if ($status === 'unpaid') $amount = 0;
        if ($status === 'partial' && ($amount <= 0 || $amount >= $total)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Partial payment must be between zero and the invoice total'];
        }
        $updateStmt = $pdo->prepare("UPDATE invoices
                                     SET paid_amount = ?, payment_status = ?, payment_date = ?, paid_by = ?
                                     WHERE invoice_id = ?");
        $updateStmt->execute([$amount, $status, $amount > 0 ? date('Y-m-d H:i:s') : null, $amount > 0 ? $userId : null, $invoiceId]);
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'updated invoice payment', 'invoices', ?)");
        $auditStmt->execute([$userId, $invoiceId]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Payment updated successfully'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        logError('updateInvoicePayment failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to update payment'];
    }
}

function getNotifications($userId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([(int)$userId]);
        return ['success' => true, 'data' => $stmt->fetchAll()];
    } catch (PDOException $e) {
        logError('getNotifications failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to load notifications'];
    }
}

function markNotificationRead($notificationId, $userId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
        $stmt->execute([(int)$notificationId, (int)$userId]);
        return ['success' => true, 'message' => 'Notification updated'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Failed to update notification'];
    }
}

function updateUserProfile($data, $userId) {
    global $pdo;
    $name = trim(sanitize($data['name'] ?? ''));
    $phone = trim(sanitize($data['phone'] ?? ''));
    $password = $data['password'] ?? '';
    if ($name === '') {
        return ['success' => false, 'message' => 'Name is required'];
    }
    try {
        $pdo->beginTransaction();
        if ($password !== '') {
            if (!isValidPassword($password)) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Password must be 8-72 characters with upper, lower, number, and special character'];
            }
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password = ? WHERE user_id = ?");
            $stmt->execute([$name, $phone, hashPassword($password), (int)$userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ?");
            $stmt->execute([$name, $phone, (int)$userId]);
        }
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'updated user profile', 'users', ?)");
        $auditStmt->execute([(int)$userId, (int)$userId]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        logError('updateUserProfile failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
}

function getAdminUsers() {
    global $pdo;

    try {
        $users = $pdo->query("SELECT u.user_id, u.name, u.email, u.phone, u.department_id,
                                     u.is_active, u.created_at, r.role_name, d.name AS department_name
                              FROM users u
                              LEFT JOIN roles r ON u.role_id = r.role_id
                              LEFT JOIN departments d ON u.department_id = d.department_id
                              ORDER BY u.name")->fetchAll();
        $roles = $pdo->query("SELECT role_id, role_name FROM roles ORDER BY role_name")->fetchAll();
        $departments = $pdo->query("SELECT department_id, name FROM departments ORDER BY name")->fetchAll();

        return ['success' => true, 'data' => [
            'users' => $users,
            'roles' => $roles,
            'departments' => $departments,
        ]];
    } catch (PDOException $e) {
        logError('getAdminUsers failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to load users'];
    }
}

function createManagedUser($data, $actorUserId) {
    global $pdo;

    $name = trim((string)($data['name'] ?? ''));
    $email = strtolower(trim((string)($data['email'] ?? '')));
    $password = $data['password'] ?? '';
    $phone = trim((string)($data['phone'] ?? ''));
    $roleName = normalizeRoleName($data['role'] ?? '');
    $departmentId = isset($data['department_id']) && $data['department_id'] !== ''
        ? (int)$data['department_id']
        : null;

    if ($name === '' || strlen($name) > 100 || !isValidEmail($email)) {
        return ['success' => false, 'message' => 'Enter a name (up to 100 characters) and a valid email'];
    }
    if (!isValidPassword($password)) {
        return ['success' => false, 'message' => 'Password must be 8-72 characters with upper, lower, number, and special character'];
    }
    if ($phone !== '' && !isValidPhone($phone)) {
        return ['success' => false, 'message' => 'Phone must use the local format, for example 0712345678'];
    }

    try {
        $roleStmt = $pdo->prepare('SELECT role_id FROM roles WHERE role_name = ?');
        $roleStmt->execute([$roleName]);
        $roleId = $roleStmt->fetchColumn();
        if (!$roleId) {
            return ['success' => false, 'message' => 'Select a valid role'];
        }

        if ($departmentId !== null) {
            $departmentStmt = $pdo->prepare('SELECT department_id FROM departments WHERE department_id = ?');
            $departmentStmt->execute([$departmentId]);
            if (!$departmentStmt->fetchColumn()) {
                return ['success' => false, 'message' => 'Select a valid department'];
            }
        }

        $pdo->beginTransaction();
        $insertStmt = $pdo->prepare('INSERT INTO users (name, email, password, role_id, department_id, phone, is_active)
                                     VALUES (?, ?, ?, ?, ?, ?, 0)');
        $insertStmt->execute([$name, $email, hashPassword($password), $roleId, $departmentId, $phone ?: null]);
        $userId = (int)$pdo->lastInsertId();

        if ($roleName === 'doctor') {
            $doctorStmt = $pdo->prepare('INSERT INTO doctors (user_id) VALUES (?)');
            $doctorStmt->execute([$userId]);
        }

        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'created staff account', 'users', ?)");
        $auditStmt->execute([$actorUserId, $userId]);
        $pdo->commit();

        logInfo('Managed user created', ['user_id' => $userId, 'role' => $roleName]);
        return ['success' => true, 'message' => 'User account created and is awaiting administrator approval'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return ['success' => false, 'message' => 'That email address is already registered'];
        }
        logError('createManagedUser failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to create user account'];
    }
}

function setManagedUserActive($targetUserId, $isActive, $actorUserId) {
    global $pdo;

    if ($targetUserId <= 0 || $actorUserId <= 0) {
        return ['success' => false, 'message' => 'Invalid user'];
    }
    if ($targetUserId === $actorUserId && !filter_var($isActive, FILTER_VALIDATE_BOOLEAN)) {
        return ['success' => false, 'message' => 'You cannot deactivate your own account'];
    }

    try {
        $pdo->beginTransaction();
        $targetStmt = $pdo->prepare("SELECT u.is_active, r.role_name
                                     FROM users u
                                     JOIN roles r ON u.role_id = r.role_id
                                     WHERE u.user_id = ? FOR UPDATE");
        $targetStmt->execute([$targetUserId]);
        $target = $targetStmt->fetch();
        if (!$target) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'User not found'];
        }

        $active = filter_var($isActive, FILTER_VALIDATE_BOOLEAN);
        if (!$active && $target['role_name'] === 'admin' && (bool)$target['is_active']) {
            $activeAdmins = $pdo->query("SELECT u.user_id FROM users u
                                         JOIN roles r ON u.role_id = r.role_id
                                         WHERE r.role_name = 'admin' AND u.is_active = 1
                                         FOR UPDATE")->fetchAll();
            if (count($activeAdmins) <= 1) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'The last active administrator cannot be deactivated'];
            }
        }

        $updateStmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
        $updateStmt->execute([$active ? 1 : 0, $targetUserId]);
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, ?, 'users', ?)");
        $auditStmt->execute([
            $actorUserId,
            $active ? 'activated staff account' : 'deactivated staff account',
            $targetUserId,
        ]);
        $pdo->commit();

        return ['success' => true, 'message' => $active ? 'User account activated' : 'User account deactivated'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logError('setManagedUserActive failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to update user status'];
    }
}

function ensureSystemSettingsTable() {
    global $pdo;
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function getSystemSettings() {
    global $pdo;

    $settings = [
        'system_name' => 'Hospital Lab Management System',
        'timezone' => 'Africa/Nairobi',
        'email_notifications' => '1',
        'sms_notifications' => '0',
    ];

    try {
        ensureSystemSettingsTable();
        $savedSettings = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
        foreach ($savedSettings as $setting) {
            if (array_key_exists($setting['setting_key'], $settings)) {
                $settings[$setting['setting_key']] = $setting['setting_value'];
            }
        }
        return ['success' => true, 'data' => $settings];
    } catch (PDOException $e) {
        logError('getSystemSettings failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to load system settings'];
    }
}

function updateSystemSettings($data, $actorUserId) {
    global $pdo;

    $systemName = trim((string)($data['system_name'] ?? ''));
    $timezone = trim((string)($data['timezone'] ?? ''));
    $validTimezones = DateTimeZone::listIdentifiers();
    if ($systemName === '' || strlen($systemName) > 150) {
        return ['success' => false, 'message' => 'System name is required and must be 150 characters or fewer'];
    }
    if (!in_array($timezone, $validTimezones, true)) {
        return ['success' => false, 'message' => 'Select a valid time zone'];
    }

    $settings = [
        'system_name' => $systemName,
        'timezone' => $timezone,
        'email_notifications' => filter_var($data['email_notifications'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
        'sms_notifications' => filter_var($data['sms_notifications'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
    ];

    try {
        ensureSystemSettingsTable();
        $pdo->beginTransaction();
        $saveStmt = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($settings as $key => $value) {
            $saveStmt->execute([$key, $value]);
        }
        $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                    VALUES (?, 'updated system settings', 'system_settings', NULL)");
        $auditStmt->execute([$actorUserId]);
        $pdo->commit();

        return ['success' => true, 'message' => 'System settings saved', 'data' => $settings];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logError('updateSystemSettings failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to save system settings'];
    }
}


function getDashboardStats($role = '', $userId = 0) {
    global $pdo;
    
    try {
        $count = function($sql, $params = []) use ($pdo) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        };
        $stats = ['totalOrders' => 0, 'pendingOrders' => 0, 'completedOrders' => 0, 'totalPatients' => 0,
                  'totalTests' => 0, 'awaitingResults' => 0, 'verifiedToday' => 0];

        if ($role === 'admin') {
            $stats['totalOrders'] = $count("SELECT COUNT(*) FROM lab_orders");
            $stats['pendingOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'pending'");
            $stats['completedOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'completed'");
            $stats['totalPatients'] = $count("SELECT COUNT(*) FROM patients");
            $stats['totalTests'] = $count("SELECT COUNT(*) FROM test_catalog");
            $stats['totalRevenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices")->fetchColumn();
            $stats['paidRevenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'paid'")->fetchColumn();
            $stats['unpaidRevenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status != 'paid'")->fetchColumn();
            $stats['awaitingResults'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status IN ('in_progress', 'sample_collected')");
            $stats['verifiedToday'] = $count("SELECT COUNT(*) FROM results WHERE DATE(verified_at) = CURDATE()");
        } elseif ($role === 'receptionist') {
            $stats['totalOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE DATE(order_date) = CURDATE()");
            $stats['pendingOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'pending'");
            $stats['totalPatients'] = $count("SELECT COUNT(*) FROM patients WHERE DATE(registered_at) = CURDATE()");
            $stats['totalTests'] = $count("SELECT COUNT(*) FROM test_catalog");
            $stats['totalRevenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'paid' AND DATE(created_at) = CURDATE()")->fetchColumn();
            $stats['unpaidRevenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status != 'paid'")->fetchColumn();
        } elseif ($role === 'technician') {
            $stats['totalOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'in_progress'");
            $stats['pendingOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status IN ('pending', 'sample_collected')");
            $stats['totalTests'] = $count("SELECT COUNT(*) FROM test_catalog");
            $stats['awaitingResults'] = $count("SELECT COUNT(*) FROM results WHERE status = 'draft'");
            $stats['completedOrders'] = $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'completed' AND DATE(order_date) = CURDATE()");
        } elseif ($role === 'pathologist') {
            $stats['awaitingResults'] = $count("SELECT COUNT(*) FROM results WHERE status = 'draft'");
            $stats['criticalResults'] = $count("SELECT COUNT(*) FROM results WHERE status = 'draft' AND is_abnormal = 1");
            $stats['completedOrders'] = $count("SELECT COUNT(*) FROM results WHERE status = 'verified' AND DATE(verified_at) = CURDATE()");
            $stats['totalOrders'] = $count("SELECT COUNT(*) FROM results WHERE status = 'draft'");
        } elseif ($role === 'doctor') {
            $stats['totalOrders'] = $count("SELECT COUNT(*) FROM lab_orders o JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ?", [$userId]);
            $stats['pendingOrders'] = $count("SELECT COUNT(*) FROM lab_orders o JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ? AND o.status NOT IN ('completed', 'cancelled')", [$userId]);
            $stats['totalPatients'] = $count("SELECT COUNT(DISTINCT o.patient_id) FROM lab_orders o JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ?", [$userId]);
            $stats['awaitingResults'] = $count("SELECT COUNT(*) FROM results r JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id JOIN lab_orders o ON lot.lab_order_id = o.lab_order_id JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ? AND r.status = 'verified'", [$userId]);
        }

        if (in_array($role, ['doctor', 'pathologist', 'receptionist', 'technician'], true)) {
            $stats['totalTests'] = $count("SELECT COUNT(*) FROM test_catalog");
        }
        return ['success' => true, 'data' => $stats];
    } catch (PDOException $e) {
        logError('getDashboardStats failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'message' => 'Failed to get dashboard stats'];
    }
}
?>