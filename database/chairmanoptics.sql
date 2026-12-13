-- =====================================================================
-- Chairman Optics and Lens Centre
-- CS442 E-Commerce Final Project: full database
--
-- This file creates every table the system needs, for both the online
-- shop (customers) and the back office (clinic, inventory, accounting).
--
-- Every table and view starts with co_ (for Chairman Optics). This lets
-- the project share one database with other projects, such as the
-- shoppn lab, without any name clashes. Apart from the prefix, names
-- follow the shoppn lab (co_customer, co_categories, co_brands,
-- co_products, co_cart, co_orders, co_orderdetails, co_payment).
--
-- HOW TO IMPORT (school server or XAMPP):
--   1. In phpMyAdmin, click your database in the left panel FIRST.
--   2. Click Import, choose this file and click Import once.
--   The file only creates, deletes and re-creates tables that start
--   with co_, so other tables in the same database are never touched.
--   Re-importing deletes all co_ test data.
-- =====================================================================

-- Every table is created as utf8mb4, so it can store the cedi sign (₵)
-- and Ghanaian letters such as Ɔ and Ɛ. Without this, a table takes the
-- database's default, which on some servers is the old latin1.
SET NAMES utf8mb4;

-- Remove old co_ tables so the file can be imported again.
-- Foreign key checks are switched off only while deleting, so the
-- tables can be dropped in any order.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS co_frame_options, co_frame_styles, co_chatbot_questions, co_chatbot_faq, co_product_images, co_product_views, co_wishlist, co_reviews, co_settings, co_contact_messages, co_blog_posts, co_audit_log, co_notifications, co_expenses, co_payment,
    co_order_status_history, co_orderdetails, co_orders, co_cart, co_prescriptions,
    co_exam_attachments, co_eye_exams, co_appointments, co_stock_movements,
    co_lens_options, co_products, co_brands, co_categories, co_patients, co_staff,
    co_roles, co_customer;
SET FOREIGN_KEY_CHECKS = 1;


-- =====================================================================
-- PART A: PEOPLE (customers, staff, roles, patients)
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_customer: people who register on the website.
-- Unchanged from the version already built, so registration and login
-- keep working without any code changes.
-- ---------------------------------------------------------------------
CREATE TABLE co_customer (
    customer_id      INT AUTO_INCREMENT PRIMARY KEY,
    customer_fname   VARCHAR(50)  NOT NULL,
    customer_lname   VARCHAR(50)  NOT NULL,
    customer_gender  VARCHAR(20)  NOT NULL,           -- fits "Prefer not to say"
    customer_email   VARCHAR(100) NOT NULL UNIQUE,
    customer_contact VARCHAR(15)  NOT NULL,           -- saved as +233...
    customer_pass    VARCHAR(255) NOT NULL,           -- bcrypt hash
    date_created     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_roles: the five staff roles agreed with the owner.
-- ---------------------------------------------------------------------
CREATE TABLE co_roles (
    role_id   INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_staff: back office users. Each staff member has exactly one role.
-- Staff are kept separate from customers so a customer can never log
-- in to staff pages by mistake.
-- ---------------------------------------------------------------------
CREATE TABLE co_staff (
    staff_id      INT AUTO_INCREMENT PRIMARY KEY,
    role_id       INT          NOT NULL,
    staff_fname   VARCHAR(50)  NOT NULL,
    staff_lname   VARCHAR(50)  NOT NULL,
    staff_email   VARCHAR(100) NOT NULL UNIQUE,
    staff_contact VARCHAR(15)  NOT NULL,
    staff_pass    VARCHAR(255) NOT NULL,              -- bcrypt hash
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,    -- 0 = account disabled
    last_login    DATETIME     NULL,
    date_created  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES co_roles(role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_patients: clinic records with a folder number.
-- A patient may also have an online account (customer_id), but walk-in
-- patients do not need one, so customer_id can be NULL.
-- folder_no is generated in PHP, for example CO-2026-0001.
-- ---------------------------------------------------------------------
CREATE TABLE co_patients (
    patient_id      INT AUTO_INCREMENT PRIMARY KEY,
    folder_no       VARCHAR(20)  NOT NULL UNIQUE,
    customer_id     INT          NULL,
    patient_fname   VARCHAR(50)  NOT NULL,
    patient_lname   VARCHAR(50)  NOT NULL,
    patient_gender  VARCHAR(20)  NOT NULL,            -- fits "Prefer not to say"
    date_of_birth   DATE         NULL,
    patient_contact VARCHAR(15)  NOT NULL,
    patient_email   VARCHAR(100) NULL,
    patient_address VARCHAR(255) NULL,
    occupation      VARCHAR(100) NULL,
    access_needs    VARCHAR(255) NULL,                -- support at visits, e.g. wheelchair access, large print
    registered_by   INT          NULL,                -- staff member who registered them
    date_registered DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id)   REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (registered_by) REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_patient_name (patient_lname, patient_fname),
    INDEX idx_patient_contact (patient_contact)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- PART B: PRODUCTS AND STOCK
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_categories: product types (frames, sunglasses, contact lenses ...).
-- Same columns as the shoppn lab.
-- ---------------------------------------------------------------------
CREATE TABLE co_categories (
    cat_id   INT AUTO_INCREMENT PRIMARY KEY,
    cat_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_brands: frame and lens brands. Same columns as the shoppn lab.
-- ---------------------------------------------------------------------
CREATE TABLE co_brands (
    brand_id   INT AUTO_INCREMENT PRIMARY KEY,
    brand_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_products: everything sold, online or in the shop.
-- The first eight columns match the shoppn lab. The extra columns
-- support colour filtering, stock control and services.
-- is_service = 1 marks things like an eye exam fee, which can be
-- invoiced but have no stock.
-- ---------------------------------------------------------------------
CREATE TABLE co_products (
    product_id       INT AUTO_INCREMENT PRIMARY KEY,
    product_cat      INT           NOT NULL,
    product_brand    INT           NULL,             -- services have no brand
    product_title    VARCHAR(200)  NOT NULL,
    product_price    DECIMAL(10,2) NOT NULL,
    product_desc     TEXT          NULL,
    product_image    VARCHAR(255)  NULL,             -- e.g. images/products/frame1.jpg
    product_keywords VARCHAR(255)  NULL,
    -- extra columns (not in shoppn)
    product_colour   VARCHAR(50)   NULL,
    product_gender   VARCHAR(10)   NULL,             -- Men, Women, Unisex, Kids
    product_stock    INT           NOT NULL DEFAULT 0,
    reorder_level    INT           NOT NULL DEFAULT 5,  -- low-stock alert when stock <= this
    is_service       TINYINT(1)    NOT NULL DEFAULT 0,
    needs_lenses     TINYINT(1)    NOT NULL DEFAULT 0,  -- 1 = frame that can take prescription lenses
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,  -- 0 = hidden from the shop
    date_added       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_cat)   REFERENCES co_categories(cat_id),
    FOREIGN KEY (product_brand) REFERENCES co_brands(brand_id) ON DELETE SET NULL,
    INDEX idx_product_price (product_price),
    INDEX idx_product_colour (product_colour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_lens_options: lenses chosen when ordering prescription glasses.
-- option_group separates the lens type (single vision, bifocal,
-- progressive) from the coating (photochromic, blue cut).
-- ---------------------------------------------------------------------
CREATE TABLE co_lens_options (
    lens_id      INT AUTO_INCREMENT PRIMARY KEY,
    lens_name    VARCHAR(100)  NOT NULL UNIQUE,
    option_group ENUM('Lens type', 'Coating') NOT NULL,
    lens_price   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    lens_desc    VARCHAR(255)  NULL,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_stock_movements: every change to stock, so staff can see why a
-- number went up or down. Positive change_qty = stock in,
-- negative = stock out.
-- ---------------------------------------------------------------------
CREATE TABLE co_stock_movements (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT          NOT NULL,
    change_qty  INT          NOT NULL,
    reason      ENUM('Restock', 'Sale', 'Return', 'Adjustment') NOT NULL,
    order_id    INT          NULL,                    -- filled in for sales and returns
    staff_id    INT          NULL,                    -- NULL for online sales
    note        VARCHAR(255) NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id),
    FOREIGN KEY (staff_id)   REFERENCES co_staff(staff_id) ON DELETE SET NULL
    -- order_id foreign key is added after the orders table is created
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- PART C: CLINIC (appointments, exams, prescriptions)
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_appointments: eye exam bookings, online or at the front desk.
-- An online booking has a customer_id. Reception links it to a
-- patient_id when the person arrives.
-- ---------------------------------------------------------------------
CREATE TABLE co_appointments (
    appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT          NULL,
    patient_id       INT          NULL,
    optometrist_id   INT          NULL,               -- staff member assigned
    appointment_date DATE         NOT NULL,
    appointment_time TIME         NOT NULL,
    reason           VARCHAR(255) NULL,
    access_needs     VARCHAR(255) NULL,               -- support asked for at this visit
    visit_type       ENUM('In person', 'Online') NOT NULL DEFAULT 'In person',  -- Online = video consultation
    meeting_link     VARCHAR(255) NULL,               -- optional video link (e.g. Google Meet) added by staff
    notify_email     TINYINT(1)   NOT NULL DEFAULT 1, -- send the confirmation and reminder by email
    notify_whatsapp  TINYINT(1)   NOT NULL DEFAULT 1, -- ... and/or on WhatsApp
    booked_via       ENUM('Online', 'Walk-in', 'Phone') NOT NULL DEFAULT 'Online',
    appointment_status ENUM('Booked', 'Confirmed', 'Completed', 'Cancelled', 'No-show')
                     NOT NULL DEFAULT 'Booked',
    notes            TEXT         NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id)    REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (patient_id)     REFERENCES co_patients(patient_id)  ON DELETE SET NULL,
    FOREIGN KEY (optometrist_id) REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_appointment_day (appointment_date, appointment_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_eye_exams: one row per clinical eye exam.
-- Visual acuity is stored as text because it is written like 6/6 or
-- 6/18. RE = right eye, LE = left eye.
-- The refraction result is stored in the prescriptions table below.
-- ---------------------------------------------------------------------
CREATE TABLE co_eye_exams (
    exam_id         INT AUTO_INCREMENT PRIMARY KEY,
    patient_id      INT          NOT NULL,
    appointment_id  INT          NULL,
    optometrist_id  INT          NULL,
    exam_date       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chief_complaint VARCHAR(255) NULL,
    va_unaided_re   VARCHAR(10)  NULL,
    va_unaided_le   VARCHAR(10)  NULL,
    va_aided_re     VARCHAR(10)  NULL,
    va_aided_le     VARCHAR(10)  NULL,
    va_pinhole_re   VARCHAR(10)  NULL,
    va_pinhole_le   VARCHAR(10)  NULL,
    diagnosis       TEXT         NULL,
    notes           TEXT         NULL,
    FOREIGN KEY (patient_id)     REFERENCES co_patients(patient_id),
    FOREIGN KEY (appointment_id) REFERENCES co_appointments(appointment_id) ON DELETE SET NULL,
    FOREIGN KEY (optometrist_id) REFERENCES co_staff(staff_id)              ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_exam_attachments: files added to an exam (scans, referral letters).
-- Files are saved in uploads/, which the .htaccess file protects.
-- ---------------------------------------------------------------------
CREATE TABLE co_exam_attachments (
    attachment_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id       INT          NOT NULL,
    file_name     VARCHAR(255) NOT NULL,              -- original name shown to staff
    file_path     VARCHAR(255) NOT NULL,              -- saved name inside uploads/
    uploaded_by   INT          NULL,
    uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id)     REFERENCES co_eye_exams(exam_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES co_staff(staff_id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_prescriptions: glasses prescriptions from two sources.
--   'Exam'   = written by the optometrist after refraction (exam_id set)
--   'Upload' = uploaded by a customer when ordering online (file_path set)
-- SPH = sphere, CYL = cylinder, AXIS = 0 to 180, ADD = reading addition,
-- PD = pupillary distance in mm.
-- ---------------------------------------------------------------------
CREATE TABLE co_prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    source          ENUM('Exam', 'Upload') NOT NULL,
    patient_id      INT          NULL,
    customer_id     INT          NULL,
    exam_id         INT          NULL,
    re_sphere       DECIMAL(5,2) NULL,
    re_cylinder     DECIMAL(5,2) NULL,
    re_axis         SMALLINT     NULL,
    re_add          DECIMAL(4,2) NULL,
    le_sphere       DECIMAL(5,2) NULL,
    le_cylinder     DECIMAL(5,2) NULL,
    le_axis         SMALLINT     NULL,
    le_add          DECIMAL(4,2) NULL,
    pd              DECIMAL(4,1) NULL,
    file_path       VARCHAR(255) NULL,                -- uploaded prescription image or PDF
    notes           TEXT         NULL,
    is_verified     TINYINT(1)   NOT NULL DEFAULT 0,  -- optometrist has checked an upload
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id)  REFERENCES co_patients(patient_id)  ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (exam_id)     REFERENCES co_eye_exams(exam_id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- PART D: SHOPPING (cart, orders, order items, order tracking)
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_cart: items waiting to be bought.
-- Like shoppn, p_id, ip_add, c_id and qty are kept. Guests are tracked
-- by IP address until they log in.
-- cart_id is added as a primary key, and the lens and prescription
-- columns are added for prescription glasses.
-- ---------------------------------------------------------------------
CREATE TABLE co_cart (
    cart_id         INT AUTO_INCREMENT PRIMARY KEY,
    p_id            INT         NOT NULL,
    ip_add          VARCHAR(50) NULL,
    c_id            INT         NULL,
    qty             INT         NOT NULL DEFAULT 1,
    lens_type_id    INT         NULL,
    lens_coating_id INT         NULL,
    prescription_id INT         NULL,
    custom_spec     TEXT          NULL,               -- a "Design Your Glasses" design (JSON)
    custom_price    DECIMAL(10,2) NULL,               -- its extras, on top of frame + lenses
    added_at        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (p_id)            REFERENCES co_products(product_id)           ON DELETE CASCADE,
    FOREIGN KEY (c_id)            REFERENCES co_customer(customer_id)          ON DELETE CASCADE,
    FOREIGN KEY (lens_type_id)    REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (lens_coating_id) REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES co_prescriptions(prescription_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_orders: one row per sale, online or in the shop.
-- Online orders have a customer_id. Shop sales to walk-in patients
-- have a patient_id. order_status follows the lab workflow agreed with
-- the owner. order_total is saved at checkout so later price changes
-- do not change old invoices.
-- ---------------------------------------------------------------------
CREATE TABLE co_orders (
    order_id         INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT           NULL,
    patient_id       INT           NULL,
    guest_name       VARCHAR(100)  NULL,              -- a guest who bought without an account
    guest_email      VARCHAR(100)  NULL,
    guest_phone      VARCHAR(20)   NULL,
    invoice_no       VARCHAR(30)   NOT NULL UNIQUE,   -- e.g. INV-2026-00001
    order_date       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_status     ENUM('Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered', 'Cancelled')
                     NOT NULL DEFAULT 'Pending',
    order_source     ENUM('Online', 'In-store') NOT NULL DEFAULT 'Online',
    order_total      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_method  ENUM('Pickup', 'Delivery') NOT NULL DEFAULT 'Pickup',
    delivery_address VARCHAR(255)  NULL,
    created_by       INT           NULL,              -- staff member, for in-store sales
    notes            TEXT          NULL,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (patient_id)  REFERENCES co_patients(patient_id)  ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_order_status (order_status),
    INDEX idx_order_date (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Now that orders exists, link stock movements to orders.
ALTER TABLE co_stock_movements
    ADD FOREIGN KEY (order_id) REFERENCES co_orders(order_id) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- co_orderdetails: the items inside each order (shoppn name kept).
-- Prices are copied in at checkout for the same reason as order_total.
-- ---------------------------------------------------------------------
CREATE TABLE co_orderdetails (
    detail_id       INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT           NOT NULL,
    product_id      INT           NOT NULL,
    qty             INT           NOT NULL DEFAULT 1,
    unit_price      DECIMAL(10,2) NOT NULL,
    lens_type_id    INT           NULL,
    lens_coating_id INT           NULL,
    lens_price      DECIMAL(10,2) NOT NULL DEFAULT 0.00,  -- lens type + coating price per pair
    prescription_id INT           NULL,
    custom_spec     TEXT          NULL,               -- the design as bought (JSON), frozen
    custom_price    DECIMAL(10,2) NULL,               -- its extras at the price paid
    FOREIGN KEY (order_id)        REFERENCES co_orders(order_id)               ON DELETE CASCADE,
    FOREIGN KEY (product_id)      REFERENCES co_products(product_id),
    FOREIGN KEY (lens_type_id)    REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (lens_coating_id) REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES co_prescriptions(prescription_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_order_status_history: every status change, with who made it.
-- The customer's tracking page reads this to show a timeline.
-- ---------------------------------------------------------------------
CREATE TABLE co_order_status_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT          NOT NULL,
    status     ENUM('Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered', 'Cancelled') NOT NULL,
    changed_by INT          NULL,                     -- NULL when the system changed it
    note       VARCHAR(255) NULL,
    changed_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)   REFERENCES co_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES co_staff(staff_id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- PART E: MONEY (payments, expenses)
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_payment: money received (shoppn name kept, plus extra columns).
-- An order can have more than one payment, for example a deposit at
-- the shop and the balance on collection. pay_reference holds the
-- Paystack reference, and it is unique so the same payment is never
-- recorded twice.
-- ---------------------------------------------------------------------
CREATE TABLE co_payment (
    pay_id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT           NOT NULL,
    customer_id    INT           NULL,
    amt            DECIMAL(10,2) NOT NULL,
    currency       VARCHAR(3)    NOT NULL DEFAULT 'GHS',
    payment_method ENUM('Mobile Money', 'Card', 'Cash', 'Bank Transfer') NOT NULL,
    pay_reference  VARCHAR(100)  NULL UNIQUE,
    pay_status     ENUM('Pending', 'Success', 'Failed') NOT NULL DEFAULT 'Pending',
    received_by    INT           NULL,                -- staff member, for cash at the shop
    payment_date   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)    REFERENCES co_orders(order_id),
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (received_by) REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_expenses: money spent by the business, used for the P&L report.
-- expense_category is plain text so the owner's categories can be
-- added in PHP without changing the database.
-- ---------------------------------------------------------------------
CREATE TABLE co_expenses (
    expense_id       INT AUTO_INCREMENT PRIMARY KEY,
    expense_category VARCHAR(50)   NOT NULL,
    description      VARCHAR(255)  NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    expense_date     DATE          NOT NULL,
    receipt_file     VARCHAR(255)  NULL,              -- optional scan inside uploads/
    recorded_by      INT           NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_expense_date (expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Debtors and low-stock alerts
-- There are no tables for these. They are worked out with a query each
-- time they are needed, so the numbers are always correct and never
-- need updating by hand. (The school server does not allow CREATE VIEW,
-- so these queries live in the PHP model classes instead.)
--
-- Debtors: orders not fully paid
--   SELECT o.order_id, o.invoice_no, o.order_date, o.customer_id,
--          o.patient_id, o.order_total,
--          COALESCE(SUM(CASE WHEN p.pay_status = 'Success' THEN p.amt END), 0) AS amount_paid,
--          o.order_total - COALESCE(SUM(CASE WHEN p.pay_status = 'Success' THEN p.amt END), 0) AS balance
--   FROM co_orders o
--   LEFT JOIN co_payment p ON p.order_id = o.order_id
--   WHERE o.order_status <> 'Cancelled'
--   GROUP BY o.order_id, o.invoice_no, o.order_date, o.customer_id,
--            o.patient_id, o.order_total
--   HAVING balance > 0;
--
-- Low stock: products at or below their reorder level
--   SELECT product_id, product_title, product_stock, reorder_level
--   FROM co_products
--   WHERE is_service = 0 AND is_active = 1
--     AND product_stock <= reorder_level;
-- ---------------------------------------------------------------------


-- =====================================================================
-- PART F: SYSTEM (notifications, audit trail)
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_notifications: a record of every SMS and email sent, with the
-- provider's reply, so failed messages can be found and resent.
-- notif_type says what the message was about (e.g. appointment_reminder),
-- so a reminder is never sent twice for the same appointment.
-- ---------------------------------------------------------------------
CREATE TABLE co_notifications (
    notification_id   INT AUTO_INCREMENT PRIMARY KEY,
    channel           ENUM('SMS', 'Email', 'WhatsApp') NOT NULL,
    notif_type        VARCHAR(30)  NOT NULL DEFAULT 'general',
    recipient         VARCHAR(100) NOT NULL,          -- phone number or email address
    message           TEXT         NOT NULL,
    customer_id       INT          NULL,
    patient_id        INT          NULL,
    order_id          INT          NULL,
    appointment_id    INT          NULL,
    notif_status      ENUM('Queued', 'Sent', 'Failed') NOT NULL DEFAULT 'Queued',
    provider_response TEXT         NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at           DATETIME     NULL,
    FOREIGN KEY (customer_id)    REFERENCES co_customer(customer_id)         ON DELETE SET NULL,
    FOREIGN KEY (patient_id)     REFERENCES co_patients(patient_id)          ON DELETE SET NULL,
    FOREIGN KEY (order_id)       REFERENCES co_orders(order_id)              ON DELETE SET NULL,
    FOREIGN KEY (appointment_id) REFERENCES co_appointments(appointment_id)  ON DELETE SET NULL,
    INDEX idx_notif_type (notif_type, appointment_id),
    INDEX idx_notif_status (notif_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_blog_posts: eye-health articles written by staff for the public
-- Blog page. The body is plain text (no HTML), so a post can never add
-- scripts to the site. Only published posts are shown to visitors.
-- ---------------------------------------------------------------------
CREATE TABLE co_blog_posts (
    post_id      INT AUTO_INCREMENT PRIMARY KEY,
    post_title   VARCHAR(150) NOT NULL,
    post_summary VARCHAR(300) NOT NULL,              -- shown on the Blog list and home page
    post_body    TEXT         NOT NULL,
    is_published TINYINT(1)   NOT NULL DEFAULT 0,
    author_id    INT          NULL,                  -- staff member who wrote it
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at DATETIME     NULL,
    FOREIGN KEY (author_id) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_post_published (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_contact_messages: messages sent with the Contact page form.
-- The front desk reads them and marks them handled.
-- ---------------------------------------------------------------------
CREATE TABLE co_contact_messages (
    message_id   INT AUTO_INCREMENT PRIMARY KEY,
    sender_name  VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20)  NULL,
    sender_email VARCHAR(100) NULL,
    subject      VARCHAR(100) NOT NULL,
    message      TEXT         NOT NULL,
    customer_id  INT          NULL,                  -- set when a logged-in customer sends it
    is_handled   TINYINT(1)   NOT NULL DEFAULT 0,
    handled_by   INT          NULL,
    handled_at   DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (handled_by)  REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_contact_handled (is_handled, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_settings: business details the owner can change on the Business
-- Settings page (phone, opening hours, booking rules, website text ...).
-- One row per setting. A setting with no row uses its default, listed in
-- core/settings.php, so this table starts empty.
-- ---------------------------------------------------------------------
CREATE TABLE co_settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT        NOT NULL,
    updated_by    INT         NULL,
    updated_at    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- E-COMMERCE FEATURES: reviews, wishlist, product views, extra photos
-- =====================================================================

-- Customer reviews with star ratings (only from people who bought the
-- product; staff approve each one before it is shown)
CREATE TABLE co_reviews (
    review_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT           NOT NULL,
    customer_id   INT           NULL,
    reviewer_name VARCHAR(60)   NOT NULL,              -- e.g. "Ama T." (first name and initial only)
    rating        TINYINT       NOT NULL,              -- 1 to 5 stars
    comment       VARCHAR(1000) NOT NULL,
    review_status ENUM('Pending', 'Approved', 'Hidden') NOT NULL DEFAULT 'Pending',
    moderated_by  INT           NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id)   REFERENCES co_products(product_id)   ON DELETE CASCADE,
    FOREIGN KEY (customer_id)  REFERENCES co_customer(customer_id)  ON DELETE SET NULL,
    FOREIGN KEY (moderated_by) REFERENCES co_staff(staff_id)        ON DELETE SET NULL,
    UNIQUE KEY one_review_each (product_id, customer_id),
    INDEX idx_review_status (review_status, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saved frames (wishlist)
CREATE TABLE co_wishlist (
    customer_id INT      NOT NULL,
    product_id  INT      NOT NULL,
    added_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id)  REFERENCES co_products(product_id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product page views, for "recommended for you" and the product insights
CREATE TABLE co_product_views (
    view_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT      NOT NULL,
    customer_id INT      NULL,                          -- NULL for visitors who are not logged in
    viewed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id)  REFERENCES co_products(product_id)  ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    INDEX idx_views_product (product_id, viewed_at),
    INDEX idx_views_customer (customer_id, viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extra photos for a product (the main photo stays in co_products)
CREATE TABLE co_product_images (
    image_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT          NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0,
    added_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE CASCADE,
    INDEX idx_images_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Answers that staff write for the "Ask us" assistant (Admin > Chatbot Answers)
CREATE TABLE co_chatbot_faq (
    faq_id        INT AUTO_INCREMENT PRIMARY KEY,
    faq_question  VARCHAR(200)  NOT NULL,              -- shown as a suggestion button, e.g. "What is glaucoma?"
    faq_keywords  VARCHAR(500)  NOT NULL DEFAULT '',   -- other words people use, comma separated
    faq_answer    VARCHAR(1500) NOT NULL,              -- plain text; {phone}, {hours} ... are filled in live
    faq_category  VARCHAR(50)   NOT NULL DEFAULT 'General',
    link_label    VARCHAR(60)   NULL,                  -- optional button under the answer
    link_url      VARCHAR(255)  NULL,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    times_used    INT           NOT NULL DEFAULT 0,
    updated_by    INT           NULL,
    updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_faq_active (is_active, faq_category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Questions the assistant could not answer, so staff can add answers.
-- The same question asked again only adds 1 to times_asked.
CREATE TABLE co_chatbot_questions (
    question_id   INT AUTO_INCREMENT PRIMARY KEY,
    question_text VARCHAR(300) NOT NULL,               -- long numbers are hidden before saving
    question_key  VARCHAR(191) NOT NULL,               -- the main words, sorted, so repeats are grouped
    times_asked   INT          NOT NULL DEFAULT 1,
    first_asked   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_asked    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    q_status      ENUM('Open', 'Answered', 'Ignored') NOT NULL DEFAULT 'Open',
    faq_id        INT          NULL,                   -- the answer written for it
    FOREIGN KEY (faq_id) REFERENCES co_chatbot_faq(faq_id) ON DELETE SET NULL,
    UNIQUE KEY one_key (question_key),
    INDEX idx_questions_status (q_status, last_asked)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_frame_styles: the frame shapes customers can design from.
-- Each style is linked to a real frame in co_products: the frame's price
-- is the base price, and its stock is what gets sold. A style with no
-- frame linked (product_id NULL) is not shown to customers.
-- ---------------------------------------------------------------------
CREATE TABLE co_frame_styles (
    style_id    INT AUTO_INCREMENT PRIMARY KEY,
    style_name  VARCHAR(60)  NOT NULL UNIQUE,          -- e.g. Round
    product_id  INT          NULL,                     -- the base frame
    svg_key     VARCHAR(20)  NOT NULL,                 -- which drawing: round, rectangle, cateye, aviator, browline
    description VARCHAR(255) NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order  INT          NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_frame_options: everything else a customer chooses, with any extra
-- price on top of the frame. option_value holds:
--   frame_colour, temple_colour, tint: a hex colour such as #1F2F5C
--   size: a short guide, e.g. "Lens width about 50-53 mm"
--   engraving: not used (the customer types the text)
-- Options are switched off, never deleted, because past orders use them.
-- ---------------------------------------------------------------------
CREATE TABLE co_frame_options (
    option_id    INT AUTO_INCREMENT PRIMARY KEY,
    option_group ENUM('frame_colour', 'temple_colour', 'size', 'tint', 'engraving') NOT NULL,
    option_label VARCHAR(60)   NOT NULL,               -- shown to the customer, e.g. Navy
    option_value VARCHAR(100)  NULL,
    extra_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    sort_order   INT           NOT NULL DEFAULT 0,
    UNIQUE KEY one_label_per_group (option_group, option_label),
    INDEX idx_frame_options (option_group, is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_audit_log: who did what and when in the back office.
-- Rows are only ever added, never edited or deleted.
-- ---------------------------------------------------------------------
CREATE TABLE co_audit_log (
    log_id     INT AUTO_INCREMENT PRIMARY KEY,
    staff_id   INT          NULL,
    action     VARCHAR(50)  NOT NULL,                 -- e.g. LOGIN, CREATE, UPDATE, DELETE
    table_name VARCHAR(50)  NULL,
    record_id  INT          NULL,
    details    TEXT         NULL,
    ip_address VARCHAR(50)  NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_audit_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- PART G: STARTING DATA
-- Only structural data goes here. Real products, brands and prices
-- come from the owner and are added through the admin pages.
-- =====================================================================

-- The five agreed roles.
INSERT INTO co_roles (role_name) VALUES
    ('Admin'),
    ('Receptionist'),
    ('Optometrist'),
    ('Lab Technician'),
    ('Accountant');

-- First Admin account, so you can log in to the back office.
-- Email:    admin@chairmanoptics.local
-- Password: ChangeMe@2026
-- Change both straight after your first login, and always before
-- going live.
INSERT INTO co_staff (role_id, staff_fname, staff_lname, staff_email, staff_contact, staff_pass)
VALUES (1, 'System', 'Admin', 'admin@chairmanoptics.local', '+233000000000',
        '$2y$10$tNj0rQ.3mKnWdDAmnn5ym.kNdhfbmUFwrAj4Fm5qfJtxhQPurOG/a');

-- Product categories. [Confirm this list with the owner.]
INSERT INTO co_categories (cat_name) VALUES
    ('Eyeglass Frames'),
    ('Sunglasses'),
    ('Contact Lenses'),
    ('Lens Care'),
    ('Accessories'),
    ('Reading Glasses'),
    ('Safety Goggles'),
    ('Photochromic Glasses'),
    ('Services');

-- Lens options from the agreed requirements.
-- Prices are 0.00 until the owner gives the real prices.
INSERT INTO co_lens_options (lens_name, option_group, lens_price) VALUES
    ('Single Vision', 'Lens type', 0.00),
    ('Bifocal',       'Lens type', 0.00),
    ('Progressive',   'Lens type', 0.00),
    ('Photochromic',  'Coating',   0.00),
    ('Blue Cut',      'Coating',   0.00);

-- Starter answers for the "Ask us" assistant.
-- General eye-care knowledge, written to be safe for the public: it never
-- diagnoses, and always sends people to an eye exam or urgent care.
-- [Confirm these with the optometrist before going live.]
-- Answers that need the owner's own details are switched OFF (is_active 0)
-- and contain [Confirm ...]: staff fill them in, then switch them on.
INSERT INTO co_chatbot_faq (faq_category, faq_question, faq_keywords, faq_answer, link_label, link_url, is_active) VALUES
('Eye health', 'How often should I have an eye test?',
 'how often, every year, regular, routine, eye check, how frequently, when should',
 'Most adults should have an eye test every 1 to 2 years, and children every year, or sooner if your sight changes. People with diabetes, high blood pressure, or glaucoma in the family may need checks more often. Our optometrist will tell you what is right for you.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What is glaucoma?',
 'glaucoma, eye pressure, high pressure, optic nerve, tunnel vision',
 'Glaucoma is a group of eye conditions that damage the optic nerve, often because the pressure inside the eye is too high. It usually has no early signs, so many people only find out at an eye exam. It is more common in people of African descent and runs in families. Lost sight cannot be brought back, but treatment can slow it down, so regular eye checks are important.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What is a cataract?',
 'cataract, cloudy, misty, hazy, faded colours, white in the eye, operation, surgery',
 'A cataract is when the clear lens inside the eye slowly becomes cloudy. Sight becomes blurry or misty, colours look faded and bright lights may dazzle. Cataracts are common as people get older. They are treated with a routine operation. We can check your eyes and refer you to an eye surgeon if you need one.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'My eyes are red and itchy. What should I do?',
 'red eye, red eyes, itchy, itching, apollo, conjunctivitis, pink eye, sticky, discharge, watery, watering, allergy',
 'Red, itchy, watery or sticky eyes are often caused by conjunctivitis ("Apollo") or an allergy. Wash your hands often, do not rub your eyes, do not share towels, and do not use other people''s eye drops or remedies a health worker has not recommended. If it lasts more than a few days, is painful, or your sight is affected, please see us or a doctor.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Why are my eyes dry or tired?',
 'dry eye, dry eyes, gritty, burning, tired eyes, sore eyes, heavy eyes',
 'Dry or tired eyes are common, especially with long screen use, dust, air conditioning or fans. Blink often, take regular screen breaks and drink enough water. Lubricating eye drops ("artificial tears") from a pharmacy can help. If it does not get better, we can check your eyes and find the cause.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Does using my phone or computer damage my eyes?',
 'screen, screens, phone, computer, laptop, tv, television, eye strain, 20 20 20, gaming, screen time, computer glasses, glasses for computer, computer work, office work',
 'Screens do not cause permanent damage, but long use can strain the eyes and make them dry and tired. Try the 20-20-20 rule: every 20 minutes, look at something about 20 feet (6 metres) away for 20 seconds. Keep the screen at arm''s length and blink often. If your eyes are often tired, an eye test will show whether glasses would help.',
 'Lens prices', 'views/services.php#lenses', 1),
('Eye health', 'Can my eyes cause headaches?',
 'headache, headaches, migraine, head pain, forehead, headache when reading, headache after reading',
 'Headaches can come from many causes, and one of them is a sight problem that is not corrected, or eye strain. An eye exam can show whether glasses would help. A sudden, very bad headache, especially with blurred or double vision, needs urgent medical care.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'I have diabetes. Why do I need eye checks?',
 'diabetes, diabetic, sugar, blood sugar, retinopathy',
 'Diabetes can damage the small blood vessels at the back of the eye (diabetic retinopathy), often with no early signs. People with diabetes should have an eye exam at least once a year, even if they see well. Keeping your blood sugar and blood pressure under control also protects your eyes.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Does high blood pressure affect the eyes?',
 'blood pressure, hypertension, bp, high bp, stroke',
 'Yes. High blood pressure can damage the blood vessels at the back of the eye. An eye exam can show signs of it, so regular checks are a good idea, alongside the care from your doctor.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What is the difference between short sight and long sight?',
 'short sight, short sighted, long sight, long sighted, myopia, hyperopia, astigmatism, see far, see near, cannot see far, blurry far, blurry near',
 'Short sight (myopia) means far things look blurry. Long sight (hyperopia) means near things are harder to see clearly, and the eyes may feel tired. Astigmatism makes things look blurred or stretched at any distance. All three are common and are corrected with glasses or contact lenses after an eye exam.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Why is reading harder after 40?',
 'reading, read, small print, after 40, over 40, age, presbyopia, arm length, phone text, near vision',
 'From around 40, the lens inside the eye becomes less flexible, so near things like a phone or small print get harder to see. This is called presbyopia and happens to everyone. Reading glasses, bifocals or progressive lenses fix it. An eye exam makes sure you get the right strength, and also checks your eye health.',
 'Lens prices', 'views/services.php#lenses', 1),
('Eye health', 'How do I know if my child needs glasses?',
 'child glasses, sits close, close to tv, blackboard, board, squinting, rubbing eyes, school work, holds book close',
 'Signs include sitting very close to the TV, holding books close, squinting, rubbing the eyes, headaches, one eye turning, or trouble seeing the board at school. Many children do not complain because they think everyone sees the same way. A yearly eye exam is the best way to be sure.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What is a squint or lazy eye?',
 'squint, lazy eye, crossed eyes, cross eyed, eye turn, turning eye, amblyopia, wandering eye',
 'A squint is when the eyes do not point the same way. A lazy eye (amblyopia) is when one eye does not develop normal sight in childhood. Both are best treated early, ideally before age 7, with glasses, patching or other care. If you notice an eye turning, please book an eye exam soon.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What are floaters?',
 'floaters, floater, spots, specks, cobwebs, dots, things floating',
 'Floaters are small specks or threads that drift across your sight. A few that you have had for a long time are common and usually harmless. But a sudden shower of new floaters, flashes of light, or a shadow or curtain over your sight needs urgent care the same day, as it can mean a retinal problem.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'How do I protect my eyes from the sun?',
 'sun, sunlight, uv, ultraviolet, protect, protection, outdoor, bright light, look at the sun',
 'Strong sunlight can harm the eyes over time. Wear sunglasses marked UV400 or "100% UV protection", and a hat with a brim when you are outside for long. Never look straight at the sun. Photochromic lenses, which darken outdoors, are another option if you wear glasses.',
 'Shop sunglasses', 'views/all_products.php', 1),
('Eye health', 'Can I use home remedies in my eyes?',
 'home remedy, remedies, traditional, herbs, herbal, breast milk, urine, salt water, leaves, local medicine',
 'Please do not put anything in your eyes that a health worker has not recommended, such as herbs, breast milk or other home remedies. They can cause infections and serious damage. Clean water is safe for rinsing. For any eye problem, see an eye care professional.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Will wearing glasses make my eyes weaker?',
 'weaker, weaken, dependent, addicted, get worse, used to glasses, stop wearing, borrow glasses, someone else glasses',
 'No. The right glasses do not weaken your eyes; they simply help you see clearly and comfortably. Your eyes may change over time with age, with or without glasses. Wearing someone else''s glasses, or the wrong strength, can cause headaches and eye strain, so it is best to have your own prescription.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'Can I use eye drops from the pharmacy?',
 'eye drops, drops, pharmacy, chemist, over the counter, antibiotic drops, steroid drops, eye medicine',
 'Lubricating eye drops ("artificial tears") from a pharmacy are usually safe for dry, tired eyes. Other eye drops, especially antibiotic or steroid drops, should only be used when a health professional prescribes them, because the wrong drops can harm the eye. Never use someone else''s eye drops, and do not use drops after their expiry date.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Eye health', 'What foods are good for the eyes?',
 'food, foods, diet, eat, eating, carrot, carrots, vitamin, vitamins, fruit, vegetables, kontomire, improve my eyesight, better eyesight',
 'A balanced diet helps keep eyes healthy: dark green leafy vegetables (such as kontomire), orange and yellow fruits and vegetables, fish, beans and eggs. Not smoking and keeping blood sugar and blood pressure under control also protect your sight. Food cannot replace glasses or eye checks, though.',
 NULL, NULL, 1),

('Glasses and lenses', 'What are progressive lenses?',
 'progressive, progressives, varifocal, varifocals, multifocal, no line, what are progressive',
 'Progressive lenses let you see far, in the middle (like a computer) and near (reading), all in one lens with no visible line. They suit most people over about 40. It can take one to two weeks to get used to them.',
 'Lens prices', 'views/services.php#lenses', 1),
('Glasses and lenses', 'What is the difference between single vision and bifocal lenses?',
 'single vision, bifocal, bifocals, difference, which lens, line in the lens, two powers',
 'Single vision lenses have one strength, for either distance or reading. Bifocal lenses have two strengths: the top for distance and a small area at the bottom for reading, with a visible line between them. Progressive lenses do the same as bifocals but with no line. Our optometrist will suggest the best type for your eyes and daily needs.',
 'Lens prices', 'views/services.php#lenses', 1),
('Glasses and lenses', 'What are photochromic lenses?',
 'photochromic, transitions, transition, darken, darkens, change colour, tint, reactolite, sun lens',
 'Photochromic lenses are clear indoors and darken automatically in sunlight, so one pair works as both your glasses and your sunglasses. They also block UV light. They darken less inside a car, because car windows block much of the UV.',
 'Lens prices', 'views/services.php#lenses', 1),
('Glasses and lenses', 'What are blue cut lenses?',
 'blue cut, blue light, blue block, blue filter, blue lens, anti blue',
 'Blue cut lenses filter some of the blue light from screens and lights. Many people find them more comfortable for long screen use. They do not replace screen breaks, and they are not needed to protect your eyes from damage.',
 'Lens prices', 'views/services.php#lenses', 1),
('Glasses and lenses', 'What is an anti-reflective coating?',
 'anti reflective, anti glare, antiglare, glare, reflection, reflections, night driving, coating',
 'An anti-reflective (anti-glare) coating reduces reflections on your lenses. Your sight is clearer, especially at night and on screens, and people can see your eyes better in photos and video calls.',
 'Lens prices', 'views/services.php#lenses', 1),
('Glasses and lenses', 'How do I clean my glasses?',
 'clean, cleaning, wipe, smudge, scratch, scratches, care for glasses, look after',
 'Rinse your glasses under clean running water, rub gently with a drop of mild washing-up liquid, rinse again and dry with a clean microfibre cloth. Do not use your shirt, tissue or paper, as they scratch the lenses. Keep your glasses in a case and never put them lens-down.',
 NULL, NULL, 1),
('Glasses and lenses', 'Why do my new glasses feel strange?',
 'new glasses, strange, uncomfortable, dizzy, dizziness, getting used, adjust, floor looks curved, headache new glasses',
 'It is normal for new glasses to feel a little strange for a few days, and up to two weeks for progressive lenses. Wear them as much as you can. If they still feel wrong after that, or the frame hurts behind your ears or on your nose, come back and we will check them and adjust the fit.',
 NULL, NULL, 1),
('Glasses and lenses', 'How long is a prescription valid?',
 'valid, validity, expire, expired, expiry, old prescription, how old, last prescription',
 'For ordering glasses with us, we accept prescriptions from the last {rx_valid}. Even if your sight seems fine, it is good to have your eyes checked regularly.',
 'Order with prescription', 'views/prescription_order.php', 1),
('Glasses and lenses', 'Can you put new lenses in my old frame?',
 'old frame, my frame, own frame, reuse frame, change lenses, replace lenses, new lenses only',
 '[Confirm with the owner: whether new lenses can be fitted into a customer''s own frame, and any conditions.]',
 'Book an eye exam', 'views/book_appointment.php', 0),

('Contact lenses', 'How do I use contact lenses safely?',
 'contact lens safety, contacts, sleep in contacts, swim, swimming, water, lens solution, lens case, wear contacts, look after contact lenses, clean contact lenses, care for contact lenses',
 'Always wash and dry your hands before touching your lenses. Use only fresh contact lens solution, never water or saliva. Do not sleep or swim in your lenses unless your optometrist says you can, and replace them as often as you were told. If an eye becomes red, painful or blurry, take the lens out and see us or a doctor straight away.',
 NULL, NULL, 1),
('Contact lenses', 'Do you sell contact lenses?',
 'sell contact lenses, buy contacts, contact lens fitting, coloured contacts, colored lenses',
 '[Confirm with the owner: whether contact lenses and fittings are offered, and which types.] Contact lenses should always be fitted by an eye care professional, including coloured lenses.',
 'Book an eye exam', 'views/book_appointment.php', 0),

('Visits', 'What happens during an eye exam?',
 'what happens, during exam, eye exam process, expect, what to expect, steps, how is exam done, how long exam',
 'An eye exam usually includes: questions about your sight and health, reading letters on a chart, finding your glasses prescription, and checking the health of your eyes, including the eye pressure. Sometimes drops are used to widen the pupils.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Visits', 'What should I bring to my appointment?',
 'bring, need to bring, prepare, before appointment, what to take, documents',
 'Please bring your current glasses or contact lenses, any old prescription, and a list of medicines you take. Sunglasses are useful in case drops are used to widen your pupils.',
 'My appointments', 'views/account/my_appointments.php', 1),
('Visits', 'Can I drive after an eye test?',
 'drive, driving, dilate, dilated, dilation, pupils, widen pupils, blurry after exam',
 'If drops are used to widen your pupils, your sight may be blurry and sensitive to light for a few hours, so it is safer not to drive straight after. Bring sunglasses and, if you can, someone to take you home. Ask us when you book whether drops are likely.',
 'Book an eye exam', 'views/book_appointment.php', 1),
('Visits', 'Is there parking near the shop?',
 'park, parking, car park, where to park, park my car',
 '[Confirm with the owner: where customers can park.]',
 'Where are you?', 'views/contact.php', 0),
('Visits', 'Do I need an appointment, or can I walk in?',
 'walk in, walk-in, without appointment, just come, come anytime, queue',
 '[Confirm with the owner: whether walk-in patients are seen, and how long they may wait.] Booking online guarantees your time.',
 'Book an eye exam', 'views/book_appointment.php', 0),
('Visits', 'Do you do eye tests for a driving licence or work?',
 'driving licence, license, dvla, work medical, employment, visa medical, certificate, report',
 '[Confirm with the owner: whether eye tests and reports for a driving licence, work or school are offered, and the fee.]',
 'Book an eye exam', 'views/book_appointment.php', 0),

('Shop and orders', 'Do you accept health insurance or NHIS?',
 'insurance, nhis, health insurance, medical insurance, company pays, employer, claim',
 '[Confirm with the owner: which insurance schemes are accepted, and for which services.]',
 'Contact us', 'views/contact.php', 0),
('Shop and orders', 'What is your returns or warranty policy?',
 'return, returns, refund, exchange, warranty, guarantee, faulty, broke after',
 '[Confirm with the owner: the returns, refund and warranty policy for frames and lenses.]',
 'Contact us', 'views/contact.php', 0),
('Shop and orders', 'Can someone else collect my glasses?',
 'someone else collect, collect for me, send someone, pick up for me, relative collect',
 '[Confirm with the owner: whether someone else can collect, and what they need to bring, for example the invoice number.]',
 'Track an order', 'views/track_order.php', 0),

('About us', 'Which languages do you speak?',
 'language, languages, twi, ga, ewe, hausa, french, speak',
 '[Confirm with the owner: the languages staff speak.]',
 NULL, NULL, 0),
('About us', 'Are you a robot?',
 'robot, bot, chatbot, ai, are you real, who are you, your name, what are you',
 'I am the automatic assistant of {business}. I can answer common questions about eye care, our services, prices and your orders. For anything else, our team is happy to help on {phone}.',
 'Contact us', 'views/contact.php', 1),
('About us', 'What can you help me with?',
 'help, what can you do, can you help, options, menu, questions',
 'I can help you book an eye exam, give our opening hours and address, show lens and service prices, track your order, find products, and answer common eye-care questions. Just type your question in your own words.',
 NULL, NULL, 1);

-- "Design Your Glasses" starter styles and options.
-- Confirm these options and prices with the owner.
-- Every extra price starts at 0.00 until the owner gives the real prices
-- (Admin > Frame Designer). Each style is linked to a frame that takes
-- lenses, matched by name where possible ("Round" frame for the Round
-- style); staff can change the link on the same page.
INSERT INTO co_frame_styles (style_name, product_id, svg_key, description, sort_order) VALUES
('Round', COALESCE(
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 AND product_title LIKE '%round%' ORDER BY product_id LIMIT 1),
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1)),
 'round', 'Soft circles: a classic, friendly look.', 1),
('Rectangle', COALESCE(
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 AND product_title LIKE '%rect%' ORDER BY product_id LIMIT 1),
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1 OFFSET 1)),
 'rectangle', 'Clean straight lines for work and everyday wear.', 2),
('Cat-eye', COALESCE(
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 AND product_title LIKE '%cat%' ORDER BY product_id LIMIT 1),
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1 OFFSET 2)),
 'cateye', 'Upswept outer corners for a bold, stylish look.', 3),
('Aviator', COALESCE(
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 AND product_title LIKE '%aviator%' ORDER BY product_id LIMIT 1),
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1 OFFSET 3)),
 'aviator', 'Teardrop lenses with a double bridge; great as sunglasses.', 4),
('Browline', COALESCE(
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 AND product_title LIKE '%brow%' ORDER BY product_id LIMIT 1),
    (SELECT product_id FROM co_products WHERE needs_lenses = 1 AND is_service = 0 AND is_active = 1 ORDER BY product_id LIMIT 1 OFFSET 4)),
 'browline', 'A strong top bar with a fine lower rim.', 5);

INSERT INTO co_frame_options (option_group, option_label, option_value, extra_price, sort_order) VALUES
('frame_colour',  'Black',          '#1B1B1B', 0.00, 1),
('frame_colour',  'Navy',           '#1F2F5C', 0.00, 2),
('frame_colour',  'Tortoise brown', '#6B3E1F', 0.00, 3),
('frame_colour',  'Burgundy',       '#7A1F2E', 0.00, 4),
('frame_colour',  'Gold',           '#C9A227', 0.00, 5),
('frame_colour',  'Silver',         '#A8ADB3', 0.00, 6),
('temple_colour', 'Black',          '#1B1B1B', 0.00, 1),
('temple_colour', 'Navy',           '#1F2F5C', 0.00, 2),
('temple_colour', 'Tortoise brown', '#6B3E1F', 0.00, 3),
('temple_colour', 'Gold',           '#C9A227', 0.00, 4),
('temple_colour', 'Silver',         '#A8ADB3', 0.00, 5),
('size',          'Small',          'Lens width about 46-49 mm', 0.00, 1),
('size',          'Medium',         'Lens width about 50-53 mm', 0.00, 2),
('size',          'Large',          'Lens width about 54-57 mm', 0.00, 3),
('tint',          'Grey',           '#4A4F55', 0.00, 1),
('tint',          'Brown',          '#6B4A2B', 0.00, 2),
('tint',          'Green',          '#3E5B45', 0.00, 3),
('engraving',     'Engraving on the arm', NULL, 0.00, 1);
