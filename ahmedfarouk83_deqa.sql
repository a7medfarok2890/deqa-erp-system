-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: 16 أكتوبر 2025 الساعة 16:02
-- إصدار الخادم: 5.7.43
-- PHP Version: 8.1.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ahmedfarouk83_deqa`
--

DELIMITER $$
--
-- الإجراءات
--
CREATE DEFINER=`ahmedfarouk83`@`localhost` PROCEDURE `sp_post_expense` (IN `p_expense_id` BIGINT)   BEGIN
  DECLARE v_date DATE;
  DECLARE v_amount DECIMAL(18,2);
  DECLARE v_method VARCHAR(50);
  DECLARE v_desc VARCHAR(255);
  DECLARE v_branch_id INT;
  DECLARE v_account_id INT;
  DECLARE v_vendor_account_id INT;
  SELECT e.branch_id, e.account_id, e.expense_date, e.amount, e.method, e.memo, v.account_id INTO v_branch_id, v_account_id, v_date, v_amount, v_method, v_desc, v_vendor_account_id FROM expenses e LEFT JOIN vendors v ON e.vendor_id = v.id WHERE e.id = p_expense_id;
  IF v_date IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Expense not found'; END IF;
  IF NOT EXISTS (SELECT 1 FROM journal_entries WHERE source='expense' AND source_id=p_expense_id) THEN
    SET @cash_acc := (SELECT v FROM gl_settings WHERE k=IF(LOWER(v_method) IN ('bank','transfer'),'bank_acc','cash_acc'));
    START TRANSACTION;
      INSERT INTO journal_entries(branch_id, entry_date, memo, source, source_id) VALUES (v_branch_id, v_date, CONCAT('سند صرف #', p_expense_id), 'expense', p_expense_id);
      SET @je := LAST_INSERT_ID();
      INSERT INTO journal_lines(entry_id, account_id, description, debit) VALUES (@je, v_account_id, v_desc, v_amount);
      IF v_vendor_account_id IS NOT NULL THEN
        INSERT INTO journal_lines(entry_id, account_id, description, credit) VALUES (@je, v_vendor_account_id, 'سداد مورد', v_amount);
      ELSE
        INSERT INTO journal_lines(entry_id, account_id, description, credit) VALUES (@je, @cash_acc, 'صرف', v_amount);
      END IF;
    COMMIT;
  END IF;
END$$

CREATE DEFINER=`ahmedfarouk83`@`localhost` PROCEDURE `sp_post_invoice` (IN `p_invoice_id` BIGINT)   BEGIN
  DECLARE v_date DATE;
  DECLARE v_subtotal DECIMAL(18,2);
  DECLARE v_tax DECIMAL(18,2);
  DECLARE v_total DECIMAL(18,2);
  DECLARE v_branch_id INT;
  DECLARE v_customer_account_id INT;
  SELECT i.branch_id, i.invoice_date, i.subtotal, i.vat_amount, i.total, c.account_id INTO v_branch_id, v_date, v_subtotal, v_tax, v_total, v_customer_account_id FROM invoices i JOIN customers c ON i.customer_id = c.id WHERE i.id = p_invoice_id;
  IF v_customer_account_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='خطأ: العميل المحدد ليس له حساب مرتبط.'; END IF;
  IF NOT EXISTS (SELECT 1 FROM journal_entries WHERE source='invoice' AND source_id=p_invoice_id) THEN
    SET @revenue_acc := (SELECT v FROM gl_settings WHERE k='revenue_acc');
    SET @vat_acc := (SELECT v FROM gl_settings WHERE k='vat_acc');
    START TRANSACTION;
      INSERT INTO journal_entries(branch_id, entry_date, memo, source, source_id) VALUES (v_branch_id, v_date, CONCAT('فاتورة #', p_invoice_id), 'invoice', p_invoice_id);
      SET @je := LAST_INSERT_ID();
      INSERT INTO journal_lines(entry_id, account_id, description, debit) VALUES (@je, v_customer_account_id, 'فاتورة مبيعات', v_total);
      INSERT INTO journal_lines(entry_id, account_id, description, credit) VALUES (@je, @revenue_acc, 'إيراد خدمة', v_subtotal);
      IF v_tax > 0 THEN INSERT INTO journal_lines(entry_id, account_id, description, credit) VALUES (@je, @vat_acc, 'ضريبة مستحقة', v_tax); END IF;
    COMMIT;
  END IF;
END$$

CREATE DEFINER=`ahmedfarouk83`@`localhost` PROCEDURE `sp_post_receipt` (IN `p_receipt_id` BIGINT)   BEGIN
  DECLARE v_date DATE;
  DECLARE v_amount DECIMAL(18,2);
  DECLARE v_method VARCHAR(50);
  DECLARE v_branch_id INT;
  DECLARE v_customer_account_id INT;
  SELECT r.branch_id, r.receipt_date, r.amount, r.method, c.account_id INTO v_branch_id, v_date, v_amount, v_method, v_customer_account_id FROM receipts r JOIN customers c ON r.customer_id = c.id WHERE r.id = p_receipt_id;
  IF v_customer_account_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='خطأ: العميل المحدد ليس له حساب مرتبط.'; END IF;
  IF NOT EXISTS (SELECT 1 FROM journal_entries WHERE source='receipt' AND source_id=p_receipt_id) THEN
    SET @cash_acc := (SELECT v FROM gl_settings WHERE k=IF(LOWER(v_method) IN ('bank','transfer'),'bank_acc','cash_acc'));
    START TRANSACTION;
      INSERT INTO journal_entries(branch_id, entry_date, memo, source, source_id) VALUES (v_branch_id, v_date, CONCAT('سند قبض #', p_receipt_id), 'receipt', p_receipt_id);
      SET @je := LAST_INSERT_ID();
      INSERT INTO journal_lines(entry_id, account_id, description, debit) VALUES (@je, @cash_acc, 'قبض', v_amount);
      INSERT INTO journal_lines(entry_id, account_id, description, credit) VALUES (@je, v_customer_account_id, 'تسديد عميل', v_amount);
    COMMIT;
  END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `accounts`
--

CREATE TABLE `accounts` (
  `id` int(11) NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','revenue','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `accounts`
--

INSERT INTO `accounts` (`id`, `code`, `name`, `type`, `parent_id`, `is_active`, `deleted_at`) VALUES
(1, '1000', 'الأصول', 'asset', NULL, 1, NULL),
(2, '2000', 'الالتزامات', 'liability', NULL, 1, NULL),
(3, '3000', 'حقوق الملكية', 'equity', NULL, 1, NULL),
(4, '4000', 'الإيرادات', 'revenue', NULL, 1, NULL),
(5, '5000', 'المصروفات', 'expense', NULL, 1, NULL),
(100, '1100', 'الأصول المتداولة', 'asset', 1, 1, NULL),
(101, '1101', 'النقدية وما في حكمها', 'asset', 100, 1, NULL),
(102, '1102', 'البنوك', 'asset', 100, 1, NULL),
(103, '1103', 'الذمم المدينة (العملاء)', 'asset', 100, 1, NULL),
(104, '1104', 'المخزون', 'asset', 100, 1, NULL),
(105, '1105', 'مصروفات مدفوعة مقدمًا', 'asset', 100, 1, NULL),
(150, '1200', 'الأصول الثابتة', 'asset', 1, 1, NULL),
(151, '1201', 'معدات وأدوات الورشة', 'asset', 150, 1, NULL),
(152, '1202', 'أثاث وتجهيزات مكتبية', 'asset', 150, 1, NULL),
(153, '1203', 'سيارات الشركة', 'asset', 150, 1, NULL),
(200, '2100', 'الالتزامات المتداولة', 'liability', 2, 1, NULL),
(201, '2101', 'الذمم الدائنة (الموردون)', 'liability', 200, 1, NULL),
(202, '2102', 'ضريبة القيمة المضافة المستحقة', 'liability', 200, 1, NULL),
(203, '2103', 'مصروفات مستحقة', 'liability', 200, 1, NULL),
(250, '2200', 'الالتزامات طويلة الأجل', 'liability', 2, 1, NULL),
(301, '3101', 'رأس المال', 'equity', 3, 1, NULL),
(302, '3201', 'الأرباح المرحلة / المحتجزة', 'equity', 3, 1, NULL),
(303, '3301', 'المسحوبات الشخصية للمالك', 'equity', 3, 1, NULL),
(400, '4100', 'إيرادات النشاط التشغيلي', 'revenue', 4, 1, NULL),
(401, '4101', 'إيراد صيانة ميكانيكية وكهربائية', 'revenue', 400, 1, NULL),
(402, '4102', 'إيراد سمكرة وصبغ', 'revenue', 400, 1, NULL),
(403, '4103', 'إيراد صيانة دورية', 'revenue', 400, 1, NULL),
(404, '4104', 'إيراد مبيعات قطع غيار', 'revenue', 400, 1, NULL),
(500, '5100', 'تكلفة الإيرادات (COGS)', 'expense', 5, 1, NULL),
(501, '5101', 'تكلفة قطع الغيار المستخدمة', 'expense', 500, 1, NULL),
(550, '5200', 'المصروفات التشغيلية والإدارية', 'expense', 5, 1, NULL),
(551, '5201', 'رواتب وأجور', 'expense', 550, 1, NULL),
(552, '5202', 'إيجار الورشة', 'expense', 550, 1, NULL),
(553, '5203', 'كهرباء ومياه', 'expense', 550, 1, NULL),
(554, '5204', 'مستهلكات ورشة', 'expense', 550, 1, NULL),
(555, '5205', 'دعاية وإعلان', 'expense', 550, 1, NULL),
(556, '5206', 'رسوم حكومية وتراخيص', 'expense', 550, 1, NULL),
(557, '5207', 'صيانة معدات', 'expense', 550, 1, NULL),
(558, '5208', 'رسوم بنكية', 'expense', 550, 1, NULL),
(590, '5300', 'مصروف الإهلاك', 'expense', 5, 1, NULL),
(591, '5301', 'إهلاك معدات الورشة', 'expense', 590, 1, NULL),
(10101, '110101', 'الصندوق الرئيسي (الكاشير)', 'asset', 101, 1, NULL),
(10102, '110102', 'حسابات العهد', 'asset', 101, 1, NULL),
(10401, '110401', 'مخزون قطع غيار', 'asset', 104, 1, NULL),
(10402, '110402', 'مخزون زيوت وإطارات', 'asset', 104, 1, NULL),
(10500, '1103002', 'رامي', 'asset', 103, 1, NULL),
(10501, '1103003', 'محمد زاهر', 'asset', 103, 1, NULL),
(10502, '110102001', 'عهدة أحمد فاروق', 'asset', 10102, 1, NULL),
(10503, '110102002', 'عهدة كريم حسن', 'asset', 10102, 1, NULL),
(10504, '110102003', 'عهدة أحمد جاموس', 'asset', 10102, 1, NULL),
(10505, '3301001', 'جاري الشريك أحمد فاروق', 'equity', 303, 1, NULL),
(10506, '3301002', 'جاري الشريك كريم حسن', 'equity', 303, 1, NULL),
(10507, '1102001', 'بنك أديب ', 'asset', 102, 1, NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `branches`
--

INSERT INTO `branches` (`id`, `name`, `city`) VALUES
(1, 'الفرع الرئيسي', 'الشارقة');

-- --------------------------------------------------------

--
-- بنية الجدول `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `car_plate` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `customers`
--

INSERT INTO `customers` (`id`, `branch_id`, `account_id`, `name`, `phone`, `email`, `address`, `car_plate`, `notes`, `created_at`, `deleted_at`) VALUES
(2, 1, NULL, 'تجربة الحذف', '055555555555', '', '', '', '', '2025-09-29 12:23:41', '2025-09-29 12:23:48'),
(5, 1, NULL, 'تامر فاروق محمد ابراهيم', '00971507090329', '', '', '', '', '2025-09-30 15:02:47', NULL),
(7, 1, NULL, 'التيما / محمد صقر - طرف تامر', '00971524826129', '', '', '', '', '2025-10-01 17:16:16', NULL),
(8, 1, 10500, 'رامي', '00971581174348', '', 'دبي', '57132 دبي', '', '2025-10-13 15:06:30', NULL),
(9, 1, 10501, 'محمد زاهر', '0097157776850', '', 'دبي', '46115 دبي', 'تبع ابو حسن', '2025-10-13 15:09:04', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `expense_date` date NOT NULL,
  `account_id` int(11) NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `method` enum('cash','bank') COLLATE utf8mb4_unicode_ci NOT NULL,
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `gl_settings`
--

CREATE TABLE `gl_settings` (
  `k` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `v` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `gl_settings`
--

INSERT INTO `gl_settings` (`k`, `v`) VALUES
('ap_acc', 201),
('ar_acc', 103),
('bank_acc', NULL),
('cash_acc', 201),
('expense_acc', NULL),
('revenue_acc', NULL),
('vat_acc', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `invoice_date` date NOT NULL,
  `subtotal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `vat_percentage` decimal(5,2) NOT NULL DEFAULT '15.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','posted','paid','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) NOT NULL,
  `invoice_id` bigint(20) NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `qty` decimal(18,3) NOT NULL DEFAULT '1.000',
  `unit_price` decimal(18,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(18,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `job_cards`
--

CREATE TABLE `job_cards` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `vehicle_info` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'اسم ورقم لوحة السيارة',
  `date_received` date NOT NULL,
  `date_delivery_expected` date DEFAULT NULL,
  `date_delivered` date DEFAULT NULL,
  `status` enum('مستلمة','تحت الفحص','قيد العمل','بانتظار قطع الغيار','جاهزة للتسليم','تم التسليم','سيارات عائدة') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'مستلمة',
  `reported_faults` text COLLATE utf8mb4_unicode_ci COMMENT 'شكوى العميل',
  `technician_notes` text COLLATE utf8mb4_unicode_ci COMMENT 'ملاحظات الفني',
  `expected_amount` decimal(10,2) DEFAULT NULL,
  `invoice_id` bigint(20) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `inspection_start_date` datetime DEFAULT NULL,
  `inspection_end_date` datetime DEFAULT NULL,
  `work_start_date` datetime DEFAULT NULL,
  `technician_diagnosis` text COLLATE utf8mb4_unicode_ci COMMENT 'تشخيص الفني بعد الفحص',
  `original_job_id` int(11) DEFAULT NULL COMMENT 'رقم بطاقة العمل الأصلية في حال العودة'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `job_cards`
--

INSERT INTO `job_cards` (`id`, `customer_id`, `vehicle_info`, `date_received`, `date_delivery_expected`, `date_delivered`, `status`, `reported_faults`, `technician_notes`, `expected_amount`, `invoice_id`, `created_by`, `created_at`, `inspection_start_date`, `inspection_end_date`, `work_start_date`, `technician_diagnosis`, `original_job_id`) VALUES
(1, 7, 'التيما / محمد صقر - طرف تامر - ', '2025-10-01', '2025-10-07', NULL, 'تحت الفحص', 'بطارية - دينمو - متفرقة', '', 1500.00, NULL, NULL, '2025-10-01 17:17:44', NULL, NULL, NULL, NULL, NULL),
(2, 7, 'التيما / محمد صقر - طرف تامر - ', '2025-10-02', NULL, NULL, 'بانتظار قطع الغيار', 'hhgghghgggh', '', 3000.00, NULL, 1, '2025-10-02 14:23:27', NULL, NULL, NULL, NULL, NULL),
(3, 8, 'رامي - 57132 دبي', '2025-10-13', NULL, NULL, 'مستلمة', 'تسريب زيت - حرارة بالماكينة', '', 1200.00, NULL, 1, '2025-10-13 15:07:07', NULL, NULL, NULL, NULL, NULL),
(4, 9, 'محمد زاهر - 46115 دبي', '2025-10-13', NULL, NULL, 'مستلمة', 'متنوعه', '', 1500.00, NULL, 1, '2025-10-13 15:09:34', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `job_card_history`
--

CREATE TABLE `job_card_history` (
  `id` int(11) NOT NULL,
  `job_card_id` int(11) NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `changed_by_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `job_card_history`
--

INSERT INTO `job_card_history` (`id`, `job_card_id`, `status`, `notes`, `changed_by_user_id`, `created_at`) VALUES
(1, 1, 'مستلمة', 'تم تغيير الحالة من \'تحت الفحص\' إلى \'مستلمة\'.', NULL, '2025-10-01 17:17:57'),
(2, 1, 'تحت الفحص', 'تم تغيير الحالة من \'مستلمة\' إلى \'تحت الفحص\'.', 1, '2025-10-02 14:23:54'),
(3, 2, 'قيد العمل', 'تم تغيير الحالة من \'تحت الفحص\' إلى \'قيد العمل\'.', 1, '2025-10-02 14:24:07'),
(4, 2, 'بانتظار قطع الغيار', 'تم تغيير الحالة من \'قيد العمل\' إلى \'بانتظار قطع الغيار\'.', 1, '2025-10-02 14:24:20'),
(5, 3, 'مستلمة', 'تم تغيير الحالة من \'تحت الفحص\' إلى \'مستلمة\'.', 1, '2025-10-13 15:07:26'),
(6, 4, 'مستلمة', 'تم تغيير الحالة من \'تحت الفحص\' إلى \'مستلمة\'.', 1, '2025-10-13 15:09:47');

-- --------------------------------------------------------

--
-- بنية الجدول `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` bigint(20) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source` enum('invoice','receipt','expense','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `source_id` bigint(20) NOT NULL DEFAULT '0',
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `journal_entries`
--

INSERT INTO `journal_entries` (`id`, `branch_id`, `entry_date`, `memo`, `source`, `source_id`, `created_by`) VALUES
(1, 1, '2025-10-14', 'قيد افتتاحى', 'manual', 0, 1);

-- --------------------------------------------------------

--
-- بنية الجدول `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint(20) NOT NULL,
  `entry_id` bigint(20) NOT NULL,
  `account_id` int(11) NOT NULL,
  `debit` decimal(18,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(18,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `journal_lines`
--

INSERT INTO `journal_lines` (`id`, `entry_id`, `account_id`, `debit`, `credit`, `description`) VALUES
(1, 1, 10502, 618.00, 0.00, 'قيد افتتاحى - رصيد العهدة حتى 14/10/2025'),
(2, 1, 10503, 975.00, 0.00, 'قيد افتتاحى - رصيد العهدة حتى 14/10/2025'),
(3, 1, 10504, 1080.00, 0.00, 'قيد افتتاحى - رصيد العهدة حتى 14/10/2025'),
(4, 1, 401, 0.00, 2673.00, 'قيد افتتاحى - رصيد العهدة حتى 14/10/2025'),
(5, 1, 10505, 0.00, 36430.00, 'تجديد رخصة 35 الف + رسوم تسهيل 430 + الف درهم عربون شراء الكراج تم صرفه فى تخليص المعاملات'),
(6, 1, 10506, 0.00, 28580.00, '3500 ضريبة + 17500 دفعة اولى من الايجار +توثيق العقد 4700 + الف درهم لعقبة + 1380 من تامر لكريم وتم دفعها اثناء تجديد الرخصة'),
(7, 1, 151, 90000.00, 0.00, 'موجودات الورشة حسب كشف الاكسيل'),
(8, 1, 152, 10000.00, 0.00, 'موجودات الورشة حسب كشف الاكسيل'),
(9, 1, 301, 0.00, 100000.00, 'المدفوع نظير شراء الورشة'),
(10, 1, 556, 36430.00, 0.00, 'تجديد رخصة 35 الف + رسوم تسهيل 430 + الف درهم عربون شراء الكراج تم صرفه فى تخليص المعاملات'),
(11, 1, 552, 21000.00, 0.00, '3500 ضريبة + 17500 دفعة اولى من الايجار'),
(12, 1, 556, 7580.00, 0.00, 'توثيق العقد 4700 + الف درهم لعقبة + 1380 من تامر لكريم وتم دفعها اثناء تجديد الرخصة');

-- --------------------------------------------------------

--
-- بنية الجدول `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `permissions`
--

INSERT INTO `permissions` (`id`, `code`, `description`) VALUES
(1, 'customer.view', 'عرض العملاء'),
(2, 'customer.create', 'إضافة عملاء'),
(3, 'customer.update', 'تعديل العملاء'),
(4, 'customer.delete', 'حذف العملاء'),
(5, 'invoice.view', 'عرض الفواتير'),
(6, 'invoice.create', 'إنشاء فواتير'),
(7, 'invoice.post', 'ترحيل الفواتير محاسبيًا'),
(8, 'receipt.create', 'إنشاء سندات قبض'),
(9, 'expense.create', 'إنشاء سندات صرف'),
(10, 'report.view', 'عرض التقارير'),
(11, 'user.manage', 'إدارة المستخدمين والصلاحيات'),
(12, 'settings.manage', 'إدارة الإعدادات'),
(13, 'jobcard.view', 'عرض بطاقات العمل'),
(14, 'jobcard.manage', 'إدارة بطاقات العمل (إضافة/تعديل)');

-- --------------------------------------------------------

--
-- بنية الجدول `receipts`
--

CREATE TABLE `receipts` (
  `id` bigint(20) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `receipt_date` date NOT NULL,
  `method` enum('cash','bank') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'وصول كامل للنظام'),
(2, 'accountant', 'وصول للأمور المحاسبية والتقارير'),
(3, 'service_advisor', 'مشرف كراج، يدير بطاقات العمل والعملاء'),
(4, 'cashier', 'مسؤول عن سندات القبض والصرف');

-- --------------------------------------------------------

--
-- بنية الجدول `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 14);

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `header_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `footer_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AED'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`id`, `company_name`, `tax_number`, `address`, `header_image_path`, `footer_image_path`, `currency_code`) VALUES
(1, 'دقة الاداء لصيانة ', '', '', '/uploads/settings/68e11c3dba9f0-header.png', '/uploads/settings/68e20c8c928fa-footer.png', 'AED');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `branch_id`, `username`, `full_name`, `email`, `password_hash`, `role`, `is_active`, `deleted_at`) VALUES
(1, 1, 'ahmed', 'Ahmed Farouk', 'a7medfarok36@gmail.com', '$2y$10$E6BCUvvzYkHaP4u5NBaXwu4C4cFs9jNrFzC47cFxohE4nuJcmR9Jm', 'admin', 1, NULL),
(2, 1, 'ah1', 'ahmed jamoos', 'aaa@gmail.com', '$2y$10$0Ind9bITAoWpB1Efr/BiB.kcfipLb4Zhp8FHE8exKjPAIOnRZxniu', 'service_advisor', 1, NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `vendors`
--

INSERT INTO `vendors` (`id`, `account_id`, `name`, `phone`, `email`, `address`, `created_at`) VALUES
(1, NULL, 'النيل للاصباغ1', '0655555555', '', '', '2025-09-29 12:21:51'),
(3, NULL, 'محمود سعيد للدهانات', '154648564', '', '', '2025-09-29 12:46:05');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_balance_sheet`
-- (See below for the actual view)
--
CREATE TABLE `v_balance_sheet` (
`assets` decimal(41,2)
,`liabilities` decimal(41,2)
,`equity` decimal(41,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_general_ledger`
-- (See below for the actual view)
--
CREATE TABLE `v_general_ledger` (
`account_id` int(11)
,`code` varchar(20)
,`name` varchar(150)
,`entry_date` date
,`ref_type` varchar(255)
,`ref_id` bigint(20)
,`debit` decimal(18,2)
,`credit` decimal(18,2)
,`memo` varchar(255)
,`running_balance` decimal(41,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_gl_trial_balance`
-- (See below for the actual view)
--
CREATE TABLE `v_gl_trial_balance` (
`account_id` int(11)
,`code` varchar(20)
,`name` varchar(150)
,`type` enum('asset','liability','equity','revenue','expense')
,`total_debit` decimal(40,2)
,`total_credit` decimal(40,2)
,`balance` decimal(41,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_income_statement`
-- (See below for the actual view)
--
CREATE TABLE `v_income_statement` (
`revenues` decimal(41,2)
,`expenses` decimal(41,2)
,`net_income` decimal(42,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_balance_sheet`
--
DROP TABLE IF EXISTS `v_balance_sheet`;

CREATE ALGORITHM=UNDEFINED DEFINER=`ahmedfarouk83`@`localhost` SQL SECURITY DEFINER VIEW `v_balance_sheet`  AS SELECT sum((case when (`a`.`type` = 'asset') then (`jl`.`debit` - `jl`.`credit`) else 0 end)) AS `assets`, sum((case when (`a`.`type` = 'liability') then (`jl`.`credit` - `jl`.`debit`) else 0 end)) AS `liabilities`, sum((case when (`a`.`type` = 'equity') then (`jl`.`credit` - `jl`.`debit`) else 0 end)) AS `equity` FROM (`journal_lines` `jl` join `accounts` `a` on((`a`.`id` = `jl`.`account_id`))) ;

-- --------------------------------------------------------

--
-- Structure for view `v_general_ledger`
--
DROP TABLE IF EXISTS `v_general_ledger`;

CREATE ALGORITHM=UNDEFINED DEFINER=`ahmedfarouk83`@`localhost` SQL SECURITY DEFINER VIEW `v_general_ledger`  AS SELECT `jl`.`account_id` AS `account_id`, `a`.`code` AS `code`, `a`.`name` AS `name`, `je`.`entry_date` AS `entry_date`, `je`.`memo` AS `ref_type`, `je`.`id` AS `ref_id`, `jl`.`debit` AS `debit`, `jl`.`credit` AS `credit`, `jl`.`description` AS `memo`, (select sum((`x`.`debit` - `x`.`credit`)) from (`journal_lines` `x` join `journal_entries` `y` on((`y`.`id` = `x`.`entry_id`))) where ((`x`.`account_id` = `jl`.`account_id`) and ((`y`.`entry_date` < `je`.`entry_date`) or ((`y`.`entry_date` = `je`.`entry_date`) and (`y`.`id` <= `je`.`id`))))) AS `running_balance` FROM ((`journal_lines` `jl` join `accounts` `a` on((`a`.`id` = `jl`.`account_id`))) join `journal_entries` `je` on((`je`.`id` = `jl`.`entry_id`))) ORDER BY `a`.`code` ASC, `je`.`entry_date` ASC, `je`.`id` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `v_gl_trial_balance`
--
DROP TABLE IF EXISTS `v_gl_trial_balance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`ahmedfarouk83`@`localhost` SQL SECURITY DEFINER VIEW `v_gl_trial_balance`  AS SELECT `a`.`id` AS `account_id`, `a`.`code` AS `code`, `a`.`name` AS `name`, `a`.`type` AS `type`, ifnull(sum(`jl`.`debit`),0) AS `total_debit`, ifnull(sum(`jl`.`credit`),0) AS `total_credit`, (ifnull(sum(`jl`.`debit`),0) - ifnull(sum(`jl`.`credit`),0)) AS `balance` FROM ((`accounts` `a` left join `journal_lines` `jl` on((`jl`.`account_id` = `a`.`id`))) left join `journal_entries` `je` on((`je`.`id` = `jl`.`entry_id`))) GROUP BY `a`.`id`, `a`.`code`, `a`.`name`, `a`.`type` ORDER BY `a`.`code` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `v_income_statement`
--
DROP TABLE IF EXISTS `v_income_statement`;

CREATE ALGORITHM=UNDEFINED DEFINER=`ahmedfarouk83`@`localhost` SQL SECURITY DEFINER VIEW `v_income_statement`  AS SELECT sum((case when (`a`.`type` = 'revenue') then (`jl`.`credit` - `jl`.`debit`) else 0 end)) AS `revenues`, sum((case when ((`a`.`type` = 'cogs') or (`a`.`type` = 'expense')) then (`jl`.`debit` - `jl`.`credit`) else 0 end)) AS `expenses`, (sum((case when (`a`.`type` = 'revenue') then (`jl`.`credit` - `jl`.`debit`) else 0 end)) - sum((case when ((`a`.`type` = 'cogs') or (`a`.`type` = 'expense')) then (`jl`.`debit` - `jl`.`credit`) else 0 end))) AS `net_income` FROM (`journal_lines` `jl` join `accounts` `a` on((`a`.`id` = `jl`.`account_id`))) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_acc_parent` (`parent_id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`),
  ADD KEY `fk_cust_branch` (`branch_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_exp_branch` (`branch_id`),
  ADD KEY `fk_exp_acc` (`account_id`);

--
-- Indexes for table `gl_settings`
--
ALTER TABLE `gl_settings`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_inv_branch` (`branch_id`),
  ADD KEY `fk_inv_cust` (`customer_id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_invitem_inv` (`invoice_id`);

--
-- Indexes for table `job_cards`
--
ALTER TABLE `job_cards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `job_card_history`
--
ALTER TABLE `job_card_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_card_id` (`job_card_id`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_je_branch` (`branch_id`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_jl_entry` (`entry_id`),
  ADD KEY `fk_jl_acc` (`account_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rc_branch` (`branch_id`),
  ADD KEY `fk_rc_cust` (`customer_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_rp_perm` (`permission_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_user_branch` (`branch_id`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10515;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `job_cards`
--
ALTER TABLE `job_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `job_card_history`
--
ALTER TABLE `job_card_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `receipts`
--
ALTER TABLE `receipts`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `accounts`
--
ALTER TABLE `accounts`
  ADD CONSTRAINT `fk_acc_parent` FOREIGN KEY (`parent_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- قيود الجداول `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_cust_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `fk_cust_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `fk_exp_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `fk_exp_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `fk_inv_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `fk_inv_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- قيود الجداول `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `fk_invitem_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `fk_je_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `fk_jl_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `fk_jl_entry` FOREIGN KEY (`entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `receipts`
--
ALTER TABLE `receipts`
  ADD CONSTRAINT `fk_rc_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `fk_rc_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- قيود الجداول `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- قيود الجداول `vendors`
--
ALTER TABLE `vendors`
  ADD CONSTRAINT `fk_vend_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
