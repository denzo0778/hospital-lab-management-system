USE hospital_lab_system;

ALTER TABLE lab_orders
    ADD COLUMN cancellation_reason VARCHAR(255) NULL AFTER urgency,
    ADD COLUMN cancelled_by INT NULL AFTER cancellation_reason,
    ADD COLUMN cancelled_at DATETIME NULL AFTER cancelled_by,
    ADD CONSTRAINT fk_lab_orders_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(user_id);

ALTER TABLE results
    ADD COLUMN result_status ENUM('normal','abnormal','critical') NOT NULL DEFAULT 'normal' AFTER is_abnormal;

ALTER TABLE invoices
    ADD COLUMN paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER payment_status,
    ADD COLUMN paid_by INT NULL AFTER payment_date,
    ADD CONSTRAINT fk_invoices_paid_by FOREIGN KEY (paid_by) REFERENCES users(user_id);

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id)
);
