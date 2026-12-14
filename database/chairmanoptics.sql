-- Application schema. Re-importing drops and recreates existing project tables.

-- Every table is created as utf8mb4, so it can store the cedi sign (₵)
-- and Ghanaian letters such as Ɔ and Ɛ. Without this, a table takes the
-- database's default, which on some servers is the old latin1.
SET NAMES utf8mb4;

-- Remove old co_ tables so the file can be imported again.
-- Foreign key checks are switched off only while deleting, so the
-- tables can be dropped in any order.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS co_product_colours, co_product_images, co_product_views, co_wishlist, co_reviews, co_settings, co_contact_messages, co_blog_media, co_blog_posts, co_audit_log, co_notifications, co_expenses, co_payment,
    co_order_status_history, co_orderdetails, co_orders, co_cart, co_prescriptions,
    co_exam_attachments, co_eye_exams, co_appointments, co_stock_movements,
    co_lens_options, co_products, co_brands, co_categories, co_patients, co_staff,
    co_roles, co_customer;
SET FOREIGN_KEY_CHECKS = 1;


-- PART A: PEOPLE (customers, staff, roles, patients)

-- co_customer: people who register on the website.
-- Unchanged from the version already built, so registration and login
-- keep working without any code changes.
CREATE TABLE co_customer (
    customer_id      INT AUTO_INCREMENT PRIMARY KEY,
    customer_fname   VARCHAR(50)  NOT NULL,
    customer_lname   VARCHAR(50)  NOT NULL,
    customer_gender  VARCHAR(20)  NOT NULL,
    customer_email   VARCHAR(100) NOT NULL UNIQUE,
    customer_contact VARCHAR(15)  NOT NULL,
    customer_pass    VARCHAR(255) NOT NULL,
    date_created     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_roles: the five staff roles agreed with the owner.
CREATE TABLE co_roles (
    role_id   INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_staff: back office users. Each staff member has exactly one role.
-- Staff are kept separate from customers so a customer can never log
-- in to staff pages by mistake.
CREATE TABLE co_staff (
    staff_id      INT AUTO_INCREMENT PRIMARY KEY,
    role_id       INT          NOT NULL,
    staff_fname   VARCHAR(50)  NOT NULL,
    staff_lname   VARCHAR(50)  NOT NULL,
    staff_email   VARCHAR(100) NOT NULL UNIQUE,
    staff_contact VARCHAR(15)  NOT NULL,
    staff_pass    VARCHAR(255) NOT NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,    -- 0 = account disabled
    last_login    DATETIME     NULL,
    date_created  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES co_roles(role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_patients: clinic records with a folder number.
-- A patient may also have an online account (customer_id), but walk-in
-- patients do not need one, so customer_id can be NULL.
-- folder_no is generated in PHP, for example CO-2026-0001.
CREATE TABLE co_patients (
    patient_id      INT AUTO_INCREMENT PRIMARY KEY,
    folder_no       VARCHAR(20)  NOT NULL UNIQUE,
    customer_id     INT          NULL,
    patient_fname   VARCHAR(50)  NOT NULL,
    patient_lname   VARCHAR(50)  NOT NULL,
    patient_gender  VARCHAR(20)  NOT NULL,
    date_of_birth   DATE         NULL,
    patient_contact VARCHAR(15)  NOT NULL,
    patient_email   VARCHAR(100) NULL,
    patient_address VARCHAR(255) NULL,
    occupation      VARCHAR(100) NULL,
    access_needs    VARCHAR(255) NULL,
    registered_by   INT          NULL,
    date_registered DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id)   REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (registered_by) REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_patient_name (patient_lname, patient_fname),
    INDEX idx_patient_contact (patient_contact)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- PART B: PRODUCTS AND STOCK

-- co_categories: product types (frames, sunglasses, contact lenses ...).
-- Same columns as the shoppn lab.
CREATE TABLE co_categories (
    cat_id   INT AUTO_INCREMENT PRIMARY KEY,
    cat_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_brands: frame and lens brands. Same columns as the shoppn lab.
CREATE TABLE co_brands (
    brand_id   INT AUTO_INCREMENT PRIMARY KEY,
    brand_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_products: everything sold, online or in the shop.
-- The first eight columns match the shoppn lab. The extra columns
-- support colour filtering, stock control and services.
-- is_service = 1 marks things like an eye exam fee, which can be
-- invoiced but have no stock.
CREATE TABLE co_products (
    product_id       INT AUTO_INCREMENT PRIMARY KEY,
    product_cat      INT           NOT NULL,
    product_brand    INT           NULL,
    product_title    VARCHAR(200)  NOT NULL,
    product_price    DECIMAL(10,2) NOT NULL,
    product_desc     TEXT          NULL,
    product_image    VARCHAR(255)  NULL,
    product_keywords VARCHAR(255)  NULL,
    product_colour   VARCHAR(50)   NULL,
    product_gender   VARCHAR(10)   NULL,
    product_stock    INT           NOT NULL DEFAULT 0,
    reorder_level    INT           NOT NULL DEFAULT 5,
    is_service       TINYINT(1)    NOT NULL DEFAULT 0,
    needs_lenses     TINYINT(1)    NOT NULL DEFAULT 0,  -- 1 = frame that can take prescription lenses
    frame_size       VARCHAR(10)   NULL,
    frame_shape      VARCHAR(20)   NULL,
    frame_material   VARCHAR(20)   NULL,
    lens_width       SMALLINT UNSIGNED NULL,
    bridge_width     SMALLINT UNSIGNED NULL,
    temple_length    SMALLINT UNSIGNED NULL,
    frame_width      SMALLINT UNSIGNED NULL,
    lens_height      SMALLINT UNSIGNED NULL,
    spring_hinges    TINYINT(1)    NULL,
    polarized        TINYINT(1)    NULL,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,  -- 0 = hidden from the shop
    date_added       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_cat)   REFERENCES co_categories(cat_id),
    FOREIGN KEY (product_brand) REFERENCES co_brands(brand_id) ON DELETE SET NULL,
    INDEX idx_product_price (product_price),
    INDEX idx_product_colour (product_colour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_product_colours: the colours a product comes in. The customer picks
-- one on the product page. A product with no rows here has one colour
-- (product_colour above). Stock is still counted per product; in_stock
-- only switches a colour off ("sold out") in the shop.
CREATE TABLE co_product_colours (
    colour_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT          NOT NULL,
    colour_name VARCHAR(50)  NOT NULL,
    colour_hex  CHAR(7)      NOT NULL,
    image_path  VARCHAR(255) NULL,
    in_stock    TINYINT(1)   NOT NULL DEFAULT 1,       -- 0 = shown as sold out
    sort_order  INT          NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE CASCADE,
    UNIQUE KEY one_name_per_product (product_id, colour_name),
    INDEX idx_colours_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_lens_options: lenses chosen when ordering prescription glasses.
-- option_group separates the lens type (single vision, bifocal,
-- progressive) from the coating (photochromic, blue cut).
CREATE TABLE co_lens_options (
    lens_id      INT AUTO_INCREMENT PRIMARY KEY,
    lens_name    VARCHAR(100)  NOT NULL UNIQUE,
    option_group ENUM('Lens type', 'Coating') NOT NULL,
    lens_price   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    lens_desc    VARCHAR(255)  NULL,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_stock_movements: every change to stock, so staff can see why a
-- number went up or down. Positive change_qty = stock in,
-- negative = stock out.
CREATE TABLE co_stock_movements (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT          NOT NULL,
    change_qty  INT          NOT NULL,
    reason      ENUM('Restock', 'Sale', 'Return', 'Adjustment') NOT NULL,
    order_id    INT          NULL,
    staff_id    INT          NULL,                    -- NULL for online sales
    note        VARCHAR(255) NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id),
    FOREIGN KEY (staff_id)   REFERENCES co_staff(staff_id) ON DELETE SET NULL
    -- order_id foreign key is added after the orders table is created
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- PART C: CLINIC (appointments, exams, prescriptions)

-- co_appointments: eye exam bookings, online or at the front desk.
-- An online booking has a customer_id. Reception links it to a
-- patient_id when the person arrives.
CREATE TABLE co_appointments (
    appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT          NULL,
    patient_id       INT          NULL,
    optometrist_id   INT          NULL,
    appointment_date DATE         NOT NULL,
    appointment_time TIME         NOT NULL,
    reason           VARCHAR(255) NULL,
    access_needs     VARCHAR(255) NULL,
    visit_type       ENUM('In person', 'Online') NOT NULL DEFAULT 'In person',
    meeting_link     VARCHAR(255) NULL,
    notify_email     TINYINT(1)   NOT NULL DEFAULT 1,
    notify_whatsapp  TINYINT(1)   NOT NULL DEFAULT 1,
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

-- co_eye_exams: one row per clinical eye exam.
-- Visual acuity is stored as text because it is written like 6/6 or
-- 6/18. RE = right eye, LE = left eye.
-- The refraction result is stored in the prescriptions table below.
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

-- co_exam_attachments: files added to an exam (scans, referral letters).
-- Files are saved in uploads/, which the .htaccess file protects.
CREATE TABLE co_exam_attachments (
    attachment_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id       INT          NOT NULL,
    file_name     VARCHAR(255) NOT NULL,
    file_path     VARCHAR(255) NOT NULL,
    uploaded_by   INT          NULL,
    uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id)     REFERENCES co_eye_exams(exam_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES co_staff(staff_id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_prescriptions: glasses prescriptions from two sources.
-- 'Exam'   = written by the optometrist after refraction (exam_id set)
-- 'Upload' = uploaded by a customer when ordering online (file_path set)
-- SPH = sphere, CYL = cylinder, AXIS = 0 to 180, ADD = reading addition,
-- PD = pupillary distance in mm.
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
    file_path       VARCHAR(255) NULL,
    notes           TEXT         NULL,
    is_verified     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id)  REFERENCES co_patients(patient_id)  ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (exam_id)     REFERENCES co_eye_exams(exam_id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- PART D: SHOPPING (cart, orders, order items, order tracking)

-- co_cart: items waiting to be bought.
-- Like shoppn, p_id, ip_add, c_id and qty are kept. Guests are tracked
-- by IP address until they log in.
-- cart_id is added as a primary key, and the lens and prescription
-- columns are added for prescription glasses.
CREATE TABLE co_cart (
    cart_id         INT AUTO_INCREMENT PRIMARY KEY,
    p_id            INT         NOT NULL,
    ip_add          VARCHAR(50) NULL,
    c_id            INT         NULL,
    qty             INT         NOT NULL DEFAULT 1,
    lens_type_id    INT         NULL,
    lens_coating_id INT         NULL,
    prescription_id INT         NULL,
    colour_id       INT         NULL,
    added_at        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (p_id)            REFERENCES co_products(product_id)           ON DELETE CASCADE,
    FOREIGN KEY (c_id)            REFERENCES co_customer(customer_id)          ON DELETE CASCADE,
    FOREIGN KEY (lens_type_id)    REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (lens_coating_id) REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES co_prescriptions(prescription_id) ON DELETE SET NULL,
    FOREIGN KEY (colour_id)       REFERENCES co_product_colours(colour_id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_orders: one row per sale, online or in the shop.
-- Online orders have a customer_id. Shop sales to walk-in patients
-- have a patient_id. order_status follows the lab workflow agreed with
-- the owner. order_total is saved at checkout so later price changes
-- do not change old invoices.
CREATE TABLE co_orders (
    order_id         INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT           NULL,
    patient_id       INT           NULL,
    guest_name       VARCHAR(100)  NULL,
    guest_email      VARCHAR(100)  NULL,
    guest_phone      VARCHAR(20)   NULL,
    invoice_no       VARCHAR(30)   NOT NULL UNIQUE,
    order_date       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_status     ENUM('Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered', 'Cancelled')
                     NOT NULL DEFAULT 'Pending',
    order_source     ENUM('Online', 'In-store') NOT NULL DEFAULT 'Online',
    order_total      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_method  ENUM('Pickup', 'Delivery') NOT NULL DEFAULT 'Pickup',
    delivery_address VARCHAR(255)  NULL,
    created_by       INT           NULL,
    notes            TEXT          NULL,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (patient_id)  REFERENCES co_patients(patient_id)  ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_order_status (order_status),
    INDEX idx_order_date (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE co_stock_movements
    ADD FOREIGN KEY (order_id) REFERENCES co_orders(order_id) ON DELETE SET NULL;

-- co_orderdetails: the items inside each order (shoppn name kept).
-- Prices are copied in at checkout for the same reason as order_total.
CREATE TABLE co_orderdetails (
    detail_id       INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT           NOT NULL,
    product_id      INT           NOT NULL,
    qty             INT           NOT NULL DEFAULT 1,
    unit_price      DECIMAL(10,2) NOT NULL,
    lens_type_id    INT           NULL,
    lens_coating_id INT           NULL,
    lens_price      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    prescription_id INT           NULL,
    colour_name     VARCHAR(50)   NULL,
    FOREIGN KEY (order_id)        REFERENCES co_orders(order_id)               ON DELETE CASCADE,
    FOREIGN KEY (product_id)      REFERENCES co_products(product_id),
    FOREIGN KEY (lens_type_id)    REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (lens_coating_id) REFERENCES co_lens_options(lens_id)          ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES co_prescriptions(prescription_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_order_status_history: every status change, with who made it.
-- The customer's tracking page reads this to show a timeline.
CREATE TABLE co_order_status_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT          NOT NULL,
    status     ENUM('Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered', 'Cancelled') NOT NULL,
    changed_by INT          NULL,
    note       VARCHAR(255) NULL,
    changed_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)   REFERENCES co_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES co_staff(staff_id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- PART E: MONEY (payments, expenses)

-- co_payment: money received (shoppn name kept, plus extra columns).
-- An order can have more than one payment, for example a deposit at
-- the shop and the balance on collection. pay_reference holds the
-- Paystack reference, and it is unique so the same payment is never
-- recorded twice.
CREATE TABLE co_payment (
    pay_id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT           NOT NULL,
    customer_id    INT           NULL,
    amt            DECIMAL(10,2) NOT NULL,
    currency       VARCHAR(3)    NOT NULL DEFAULT 'GHS',
    payment_method ENUM('Mobile Money', 'Card', 'Cash', 'Bank Transfer') NOT NULL,
    pay_reference  VARCHAR(100)  NULL UNIQUE,
    pay_status     ENUM('Pending', 'Success', 'Failed') NOT NULL DEFAULT 'Pending',
    received_by    INT           NULL,
    payment_date   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)    REFERENCES co_orders(order_id),
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (received_by) REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_expenses: money spent by the business, used for the P&L report.
-- expense_category is plain text so the owner's categories can be
-- added in PHP without changing the database.
CREATE TABLE co_expenses (
    expense_id       INT AUTO_INCREMENT PRIMARY KEY,
    expense_category VARCHAR(50)   NOT NULL,
    description      VARCHAR(255)  NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    expense_date     DATE          NOT NULL,
    receipt_file     VARCHAR(255)  NULL,
    recorded_by      INT           NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_expense_date (expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Debtor balances and low-stock alerts are calculated by the application.


-- PART F: SYSTEM (notifications, audit trail)

-- co_notifications: a record of every SMS and email sent, with the
-- provider's reply, so failed messages can be found and resent.
-- notif_type says what the message was about (e.g. appointment_reminder),
-- so a reminder is never sent twice for the same appointment.
CREATE TABLE co_notifications (
    notification_id   INT AUTO_INCREMENT PRIMARY KEY,
    channel           ENUM('SMS', 'Email', 'WhatsApp') NOT NULL,
    notif_type        VARCHAR(30)  NOT NULL DEFAULT 'general',
    recipient         VARCHAR(100) NOT NULL,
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

-- co_blog_posts: eye-health articles written by staff for the public
-- Blog page. The body is plain text (no HTML), so a post can never add
-- scripts to the site. Only published posts are shown to visitors.
CREATE TABLE co_blog_posts (
    post_id      INT AUTO_INCREMENT PRIMARY KEY,
    post_title   VARCHAR(150) NOT NULL,
    post_summary VARCHAR(300) NOT NULL,
    post_body    TEXT         NOT NULL,
    post_image   VARCHAR(255) NULL,
    is_published TINYINT(1)   NOT NULL DEFAULT 0,
    author_id    INT          NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at DATETIME     NULL,
    FOREIGN KEY (author_id) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_post_published (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE co_blog_media (
    post_id      INT          PRIMARY KEY,
    media_type   VARCHAR(20)  NOT NULL,
    media_data   MEDIUMBLOB   NOT NULL,
    FOREIGN KEY (post_id) REFERENCES co_blog_posts(post_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- co_contact_messages: messages sent with the Contact page form.
-- The front desk reads them and marks them handled.
CREATE TABLE co_contact_messages (
    message_id   INT AUTO_INCREMENT PRIMARY KEY,
    sender_name  VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20)  NULL,
    sender_email VARCHAR(100) NULL,
    subject      VARCHAR(100) NOT NULL,
    message      TEXT         NOT NULL,
    customer_id  INT          NULL,
    is_handled   TINYINT(1)   NOT NULL DEFAULT 0,
    handled_by   INT          NULL,
    handled_at   DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (handled_by)  REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_contact_handled (is_handled, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- co_settings: business details the owner can change on the Business
-- Settings page (phone, opening hours, booking rules, website text ...).
-- One row per setting. A setting with no row uses its default, listed in
-- core/settings.php, so this table starts empty.
CREATE TABLE co_settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT        NOT NULL,
    updated_by    INT         NULL,
    updated_at    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE co_reviews (
    review_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT           NOT NULL,
    customer_id   INT           NULL,
    reviewer_name VARCHAR(60)   NOT NULL,
    rating        TINYINT       NOT NULL,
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

CREATE TABLE co_wishlist (
    customer_id INT      NOT NULL,
    product_id  INT      NOT NULL,
    added_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id)  REFERENCES co_products(product_id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE co_product_images (
    image_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT          NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0,
    added_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE CASCADE,
    INDEX idx_images_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_audit_log: who did what and when in the back office.
-- Rows are only ever added, never edited or deleted.
-- ---------------------------------------------------------------------
CREATE TABLE co_audit_log (
    log_id     INT AUTO_INCREMENT PRIMARY KEY,
    staff_id   INT          NULL,
    action     VARCHAR(50)  NOT NULL,
    table_name VARCHAR(50)  NULL,
    record_id  INT          NULL,
    details    TEXT         NULL,
    ip_address VARCHAR(50)  NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_audit_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS co_rate_limits (
    try_id     BIGINT AUTO_INCREMENT PRIMARY KEY,
    limit_key  CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY key_time (limit_key, created_at),
    KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- PART G: STARTING DATA
-- Only structural data goes here. Real products, brands and prices
-- come from the owner and are added through the admin pages.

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

INSERT INTO co_lens_options (lens_name, option_group, lens_price) VALUES
    ('Single Vision', 'Lens type', 0.00),
    ('Bifocal',       'Lens type', 0.00),
    ('Progressive',   'Lens type', 0.00),
    ('Photochromic',  'Coating',   0.00),
    ('Blue Cut',      'Coating',   0.00);
