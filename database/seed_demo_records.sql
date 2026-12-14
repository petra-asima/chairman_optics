-- DEVELOPMENT OR DEMO DATABASE ONLY. These are fictional patients and transactions.
-- Run after chairmanoptics.sql. Existing catalogue products may be used as order items.
-- All records are labelled DEMO. No customer accounts, uploads, or reminders are created.

START TRANSACTION;

INSERT INTO co_patients (folder_no, patient_fname, patient_lname, patient_gender, date_of_birth, patient_contact)
SELECT d.folder_no, d.first_name, 'Demo Patient', d.gender, d.dob, '0000000000'
FROM (
    SELECT 'DEMO-OPT-001' AS folder_no, 'Ama' AS first_name, 'Female' AS gender, '1994-06-14' AS dob
    UNION ALL SELECT 'DEMO-OPT-002', 'Kofi', 'Male', '1987-03-24'
    UNION ALL SELECT 'DEMO-OPT-003', 'Abena', 'Female', '2013-08-10'
    UNION ALL SELECT 'DEMO-OPT-004', 'Kwame', 'Male', '1971-11-03'
    UNION ALL SELECT 'DEMO-OPT-005', 'Akosua', 'Female', '2001-04-19'
) AS d
WHERE NOT EXISTS (SELECT 1 FROM co_patients p WHERE p.folder_no = d.folder_no);

INSERT INTO co_appointments (patient_id, appointment_date, appointment_time, reason, booked_via, appointment_status, notes, notify_email, notify_whatsapp)
SELECT p.patient_id, CURDATE() + INTERVAL d.day_offset DAY, d.visit_time, d.reason, d.booked_via, d.visit_status,
       'DEMO record. Fictional appointment for testing.', 0, 0
FROM (
    SELECT 'DEMO-OPT-001' AS folder_no, -4 AS day_offset, '09:00:00' AS visit_time, 'DEMO: Routine eye examination' AS reason, 'Walk-in' AS booked_via, 'Completed' AS visit_status
    UNION ALL SELECT 'DEMO-OPT-002', 0, '10:00:00', 'DEMO: Eye examination', 'Phone', 'Confirmed'
    UNION ALL SELECT 'DEMO-OPT-003', 1, '11:00:00', 'DEMO: Child eye examination', 'Phone', 'Booked'
    UNION ALL SELECT 'DEMO-OPT-004', -2, '14:00:00', 'DEMO: Prescription review', 'Walk-in', 'Completed'
    UNION ALL SELECT 'DEMO-OPT-005', 0, '14:30:00', 'DEMO: Frame fitting', 'Walk-in', 'Booked'
) AS d
JOIN co_patients p ON p.folder_no = d.folder_no
WHERE NOT EXISTS (SELECT 1 FROM co_appointments a WHERE a.patient_id = p.patient_id AND a.reason = d.reason);

INSERT INTO co_eye_exams (patient_id, appointment_id, exam_date, chief_complaint, va_unaided_re, va_unaided_le, notes)
SELECT p.patient_id, a.appointment_id, TIMESTAMP(a.appointment_date, a.appointment_time), 'DEMO: Routine visit', '6/9', '6/9',
       'DEMO record. Fictional measurements for interface testing only.'
FROM co_patients p JOIN co_appointments a ON a.patient_id = p.patient_id
WHERE p.folder_no IN ('DEMO-OPT-001', 'DEMO-OPT-004') AND a.reason LIKE 'DEMO:%' AND a.appointment_status = 'Completed'
  AND NOT EXISTS (SELECT 1 FROM co_eye_exams x WHERE x.appointment_id = a.appointment_id);

INSERT INTO co_prescriptions (source, patient_id, exam_id, re_sphere, le_sphere, re_cylinder, le_cylinder, notes, is_verified)
SELECT 'Exam', x.patient_id, x.exam_id, -0.75, -0.50, 0.00, 0.00, 'DEMO. Fictional prescription for software testing only.', 1
FROM co_eye_exams x JOIN co_patients p ON p.patient_id = x.patient_id
WHERE p.folder_no IN ('DEMO-OPT-001', 'DEMO-OPT-004') AND x.chief_complaint = 'DEMO: Routine visit'
  AND NOT EXISTS (SELECT 1 FROM co_prescriptions rx WHERE rx.exam_id = x.exam_id);

SET @demo_item = (SELECT product_id FROM co_products WHERE is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1);
SET @demo_price = (SELECT product_price FROM co_products WHERE product_id = @demo_item);

INSERT INTO co_orders (patient_id, invoice_no, order_status, order_source, order_total, notes)
SELECT p.patient_id, d.invoice_no, d.order_status, 'In-store', @demo_price, 'DEMO. Fictional order. No stock or money changed hands.'
FROM (
    SELECT 'DEMO-OPT-001' AS folder_no, 'DEMO-ORD-001' AS invoice_no, 'Pending' AS order_status
    UNION ALL SELECT 'DEMO-OPT-004', 'DEMO-ORD-002', 'Ready'
    UNION ALL SELECT 'DEMO-OPT-005', 'DEMO-ORD-003', 'Delivered'
) AS d
JOIN co_patients p ON p.folder_no = d.folder_no
WHERE @demo_item IS NOT NULL AND NOT EXISTS (SELECT 1 FROM co_orders o WHERE o.invoice_no = d.invoice_no);

INSERT INTO co_orderdetails (order_id, product_id, qty, unit_price)
SELECT o.order_id, @demo_item, 1, o.order_total
FROM co_orders o
WHERE @demo_item IS NOT NULL AND o.invoice_no IN ('DEMO-ORD-001', 'DEMO-ORD-002', 'DEMO-ORD-003')
  AND NOT EXISTS (SELECT 1 FROM co_orderdetails d WHERE d.order_id = o.order_id);

INSERT INTO co_payment (order_id, amt, payment_method, pay_reference, pay_status)
SELECT o.order_id, IF(o.invoice_no = 'DEMO-ORD-002', ROUND(o.order_total / 2, 2), o.order_total), 'Cash', CONCAT(o.invoice_no, '-PAY'), 'Success'
FROM co_orders o
WHERE o.invoice_no IN ('DEMO-ORD-002', 'DEMO-ORD-003') AND @demo_item IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM co_payment p WHERE p.pay_reference = CONCAT(o.invoice_no, '-PAY'));

INSERT INTO co_order_status_history (order_id, status, note)
SELECT o.order_id, o.order_status, 'DEMO: sample order activity.'
FROM co_orders o
WHERE o.invoice_no IN ('DEMO-ORD-001', 'DEMO-ORD-002', 'DEMO-ORD-003') AND @demo_item IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM co_order_status_history h WHERE h.order_id = o.order_id);

INSERT INTO co_contact_messages (sender_name, sender_email, subject, message)
SELECT 'Demo Enquiry', 'enquiry@example.invalid', 'DEMO: Frame adjustment', 'This fictional visitor is asking whether they can bring in a frame for a fitting adjustment.'
WHERE NOT EXISTS (SELECT 1 FROM co_contact_messages WHERE subject = 'DEMO: Frame adjustment' AND sender_email = 'enquiry@example.invalid');

INSERT INTO co_expenses (expense_category, description, amount, expense_date)
SELECT 'Supplies', 'DEMO: Cleaning supplies (fictional expense)', 35.00, CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM co_expenses WHERE description = 'DEMO: Cleaning supplies (fictional expense)');

COMMIT;
