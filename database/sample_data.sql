-- Sample Data for AI Fraud Detection System - Nigerian Government (West Africa)
USE ai_fraud_detection;

-- Sample Beneficiaries (Nigerian Government Workers & Pensioners)
INSERT INTO beneficiaries (full_name, account_number, bank_name, bvn, phone, email, address, registration_date, status, risk_score, risk_level) VALUES
('Alhaji Musa Ibrahim', '3012345678', 'First Bank of Nigeria', '22345678901', '08012345678', 'musa.ibrahim@mda.gov.ng', 'Block 5, Federal Secretariat, Abuja FCT', '2020-03-15', 'active', 5.00, 'low'),
('Dr. (Mrs.) Adebayo Folake Johnson', '3023456789', 'Guaranty Trust Bank', '23456789012', '08023456789', 'folake.johnson@finance.gov.ng', 'No. 22 Ahmadu Bello Way, Victoria Island, Lagos', '2019-07-20', 'active', 8.00, 'low'),
('Chief Chinedu Okafor', '3034567890', 'United Bank for Africa', '24567890123', '08034567890', 'chinedu.okafor@education.gov.ng', 'Plot 8, Independence Layout, Enugu State', '2018-11-10', 'active', 12.00, 'low'),
('Test User Fake', '9999999999', 'Unknown Microfinance Bank', '', '', '', '', '2026-05-01', 'flagged', 85.00, 'high'),
('Hajiya Amina Mohammed Bello', '3045678901', 'Zenith Bank Plc', '25678901234', '08045678901', 'amina.bello@health.gov.ng', 'No. 45 Kano Road, Sabon Gari, Kaduna State', '2021-02-05', 'active', 10.00, 'low'),
('Phantom Account', '8888888888', 'Fake Bank Nigeria', '', '00000000000', 'test@test.com', '', '2026-05-10', 'flagged', 92.00, 'critical'),
('Mallam Yusuf Aliyu', '3056789012', 'Access Bank Plc', '26789012345', '08056789012', 'yusuf.aliyu@agriculture.gov.ng', 'No. 12 Constitution Avenue, Asokoro, Abuja', '2020-08-12', 'active', 15.00, 'low'),
('Mrs. Ngozi Eze-Okafor', '3067890123', 'Fidelity Bank Plc', '27890123456', '08067890123', 'ngozi.eze@power.gov.ng', 'No. 30 Owerri Road, Wetheral, Imo State', '2019-04-18', 'active', 7.00, 'low'),
('Unknown Ghost Worker', '7777777777', 'Ghost Bank', '00000000000', '', '', '', '2026-05-15', 'flagged', 95.00, 'critical'),
('Alh. (Dr.) Bola Adeyemi SAN', '3078901234', 'Sterling Bank Plc', '28901234567', '08078901234', 'bola.adeyemi@justice.gov.ng', 'No. 18 Ibadan Road, Dugbe, Oyo State', '2017-09-22', 'active', 9.00, 'low'),
('Senator Aliyu Mohammed Gusau', '3089012345', 'Union Bank of Nigeria', '29012345678', '08089012345', 'aliyu.gusau@defence.gov.ng', 'No. 25 Sokoto Road, Tambugwaza, Sokoto State', '2016-01-30', 'active', 11.00, 'low'),
('Dr. Grace Okonkwo', '3090123456', 'Ecobank Nigeria', '30123456789', '08090123456', 'grace.okonkwo@petroleum.gov.ng', 'No. 7 Port Harcourt Road, Trans Amadi, Rivers State', '2020-06-14', 'active', 6.00, 'low'),
('Fake Worker 123', '6666666666', 'Invalid Bank', '', '', '', '', '2026-05-18', 'suspended', 88.00, 'high'),
('Barrister Emeka Nwankwo', '3101234567', 'Stanbic IBTC Bank', '31234567890', '08001234567', 'emeka.nwankwo@solidminerals.gov.ng', 'No. 33 Calabar Street, Marian, Cross River State', '2021-10-08', 'active', 13.00, 'low'),
('Hajiya Hauwa Bello Abdullahi', '3112345678', 'Polaris Bank Ltd', '32345678901', '08011234568', 'hauwa.bello@womenaffairs.gov.ng', 'No. 19 Maiduguri Road, Gwange, Borno State', '2019-12-25', 'active', 8.00, 'low'),
('Alhaji Abdullahi Gamboru', '3123456789', 'Keystone Bank Ltd', '33456789012', '08012345679', 'abdullahi.g@works.gov.ng', 'No. 56 Damaturu Road, Maiduguri, Yobe State', '2020-05-20', 'active', 14.00, 'low'),
('Prof. Oluwaseun Adekunle', '3134567890', 'Wema Bank Plc', '34567890124', '08023456780', 'oluwaseun.a@science.gov.ng', 'No. 41 Ile-Ife Road, Akure, Ondo State', '2018-08-15', 'active', 9.50, 'low'),
('Mrs. Aisha Buhari Mohammed', '3145678901', 'Jaiz Bank Plc', '35678901235', '08034567891', 'aisha.mohammed@education.gov.ng', 'No. 28 Dutsin-Ma Road, Katsina State', '2017-03-10', 'active', 7.50, 'low');

-- Sample Transactions (Nigerian Government Payments)
INSERT INTO transactions (beneficiary_id, amount, transaction_date, description, payment_type, status, risk_flag, ml_score) VALUES
(1, 450000.00, '2026-05-01 10:30:00', 'May 2026 Salary - Grade Level 14 Step 5', 'salary', 'completed', 'none', 5.00),
(2, 520000.00, '2026-05-01 11:00:00', 'May 2026 Salary - Director Level', 'salary', 'completed', 'none', 3.00),
(3, 480000.00, '2026-05-01 11:30:00', 'May 2026 Salary - Grade Level 15', 'salary', 'completed', 'none', 4.00),
(4, 50000000.00, '2026-05-02 02:15:00', 'Special Intervention Fund - Suspicious', 'grant', 'flagged', 'critical', 95.00),
(5, 380000.00, '2026-05-01 12:00:00', 'May 2026 Salary - Medical Officer', 'salary', 'completed', 'none', 6.00),
(6, 75000000.00, '2026-05-03 03:45:00', 'Emergency Contract Payment - Flagged', 'allowance', 'flagged', 'high', 88.00),
(7, 350000.00, '2026-05-01 12:30:00', 'May 2026 Salary - Administrative Staff', 'salary', 'completed', 'none', 5.00),
(8, 420000.00, '2026-05-01 13:00:00', 'May 2026 Salary - Engineer Level', 'salary', 'completed', 'none', 7.00),
(9, 120000000.00, '2026-05-04 01:20:00', 'Special Allocation - Ghost Worker', 'other', 'flagged', 'critical', 98.00),
(10, 650000.00, '2026-05-01 13:30:00', 'May 2026 Salary - Senior Counsel', 'salary', 'completed', 'none', 4.00),
(11, 580000.00, '2026-05-01 14:00:00', 'May 2026 Salary - Permanent Secretary', 'salary', 'completed', 'none', 5.00),
(12, 490000.00, '2026-05-01 14:30:00', 'May 2026 Salary - Chief Medical Director', 'salary', 'completed', 'none', 3.00),
(13, 85000000.00, '2026-05-05 04:10:00', 'Suspicious Contract Award', 'grant', 'flagged', 'high', 92.00),
(14, 410000.00, '2026-05-01 15:00:00', 'May 2026 Salary - Mineral Inspector', 'salary', 'completed', 'none', 6.00),
(15, 360000.00, '2026-05-01 15:30:00', 'May 2026 Salary - Program Officer', 'salary', 'completed', 'none', 8.00),
(16, 395000.00, '2026-05-01 16:00:00', 'May 2026 Salary - Works Department', 'salary', 'completed', 'none', 7.00),
(17, 540000.00, '2026-05-01 16:30:00', 'May 2026 Salary - Professor Level', 'salary', 'completed', 'none', 5.50),
(18, 375000.00, '2026-05-01 17:00:00', 'May 2026 Salary - Education Officer', 'salary', 'completed', 'none', 6.50);

-- Sample Salaries - Nigerian MDAs (With intentional ghost worker duplicates)
INSERT INTO salaries (employee_id, employee_name, department, salary_amount, payment_date, account_number, is_duplicate, status) VALUES
('FCT-2020-001', 'Alhaji Musa Ibrahim', 'Federal Ministry of Finance', 450000.00, '2026-05-01', '3012345678', 0, 'verified'),
('LAG-2019-045', 'Dr. (Mrs.) Adebayo Folake Johnson', 'Federal Ministry of Education', 520000.00, '2026-05-01', '3023456789', 0, 'verified'),
('ENU-2018-112', 'Chief Chinedu Okafor', 'Federal Ministry of Power', 480000.00, '2026-05-01', '3034567890', 0, 'verified'),
('FCT-2020-001', 'Alhaji Musa Ibrahim', 'Federal Ministry of Finance', 450000.00, '2026-05-01', '3012345678', 1, 'suspected_duplicate'),
('KAD-2021-078', 'Hajiya Amina Mohammed Bello', 'Federal Ministry of Health', 380000.00, '2026-05-01', '3045678901', 0, 'verified'),
('FCT-2020-156', 'Mallam Yusuf Aliyu', 'Federal Ministry of Agriculture', 350000.00, '2026-05-01', '3056789012', 0, 'verified'),
('IMO-2019-089', 'Mrs. Ngozi Eze-Okafor', 'Federal Ministry of Works', 420000.00, '2026-05-01', '3067890123', 0, 'verified'),
('LAG-2019-045', 'Dr. (Mrs.) Adebayo Folake Johnson', 'Federal Ministry of Education', 520000.00, '2026-05-01', '3023456789', 1, 'suspected_duplicate'),
('OYO-2017-234', 'Alh. (Dr.) Bola Adeyemi SAN', 'Federal Ministry of Justice', 650000.00, '2026-05-01', '3078901234', 0, 'verified'),
('SOK-2016-012', 'Senator Aliyu Mohammed Gusau', 'Federal Ministry of Defence', 580000.00, '2026-05-01', '3089012345', 0, 'verified'),
('RIV-2020-167', 'Dr. Grace Okonkwo', 'Federal Ministry of Petroleum', 490000.00, '2026-05-01', '3090123456', 0, 'verified'),
('CRS-2021-201', 'Barrister Emeka Nwankwo', 'Federal Ministry of Solid Minerals', 410000.00, '2026-05-01', '3101234567', 0, 'verified'),
('BOR-2019-145', 'Hajiya Hauwa Bello Abdullahi', 'Federal Ministry of Women Affairs', 360000.00, '2026-05-01', '3112345678', 0, 'verified'),
('ENO-2020-088', 'Alhaji Abdullahi Gamboru', 'Federal Ministry of Works & Housing', 395000.00, '2026-05-01', '3123456789', 0, 'verified'),
('OND-2018-156', 'Prof. Oluwaseun Adekunle', 'Federal Ministry of Science & Technology', 540000.00, '2026-05-01', '3134567890', 0, 'verified'),
('KTS-2017-067', 'Mrs. Aisha Buhari Mohammed', 'Federal Ministry of Education', 375000.00, '2026-05-01', '3145678901', 0, 'verified'),
('ENU-2018-112', 'Chief Chinedu Okafor', 'Federal Ministry of Power', 480000.00, '2026-05-01', '3034567890', 1, 'suspected_duplicate');

-- Sample Fraud Reports (Nigerian Government Context)
INSERT INTO fraud_reports (report_type, title, description, severity, related_entity_type, related_entity_id, status, created_by) VALUES
('fake_beneficiary', 'Ghost Worker Detected - Fake BVN', 'Beneficiary ID 4 flagged with invalid BVN and suspicious registration. Possible ghost worker in Federal Ministry.', 'high', 'beneficiary', 4, 'open', 1),
('transaction_anomaly', 'Unusual Grant Payment - ₦50M', 'Transaction ID 4 shows abnormal grant amount of ₦50,000,000 at 2:15 AM. Requires IPPIS verification.', 'critical', 'transaction', 4, 'investigating', 1),
('duplicate_salary', 'Duplicate Salary - Ghost Worker Alert', 'Employee FCT-2020-001 (Alhaji Musa Ibrahim) has duplicate salary record. Possible payroll fraud.', 'high', 'salary', 4, 'open', 1),
('fake_beneficiary', 'Critical Risk - Phantom Account', 'Beneficiary ID 6 flagged with critical risk score (92%). Fake bank account detected.', 'critical', 'beneficiary', 6, 'open', 1),
('transaction_anomaly', 'Suspicious Contract Payment - ₦120M', 'Transaction ID 9 shows ghost worker payment of ₦120,000,000. Report to EFCC recommended.', 'critical', 'transaction', 9, 'open', 1),
('duplicate_salary', 'Duplicate Salary Education Ministry', 'Employee LAG-2019-045 (Dr. Adebayo Folake Johnson) duplicate detected in IPPIS system.', 'high', 'salary', 8, 'resolved', 1),
('fake_beneficiary', 'Unknown Ghost Worker - No BVN', 'Beneficiary ID 9 has no valid contact information and zero BVN validation. Ghost worker suspected.', 'critical', 'beneficiary', 9, 'open', 1),
('transaction_anomaly', 'Suspicious Contract Award - ₦85M', 'Transaction ID 13 flagged for abnormal contract payment. Verify with Bureau of Public Procurement.', 'high', 'transaction', 13, 'investigating', 1);

-- Sample Audit Logs
INSERT INTO audit_logs (user_id, action, table_name, record_id, ip_address, user_agent) VALUES
(1, 'user_login', 'users', 1, '127.0.0.1', 'Mozilla/5.0'),
(1, 'beneficiary_created', 'beneficiaries', 1, '127.0.0.1', 'Mozilla/5.0'),
(1, 'transaction_created', 'transactions', 1, '127.0.0.1', 'Mozilla/5.0'),
(1, 'bulk_scan_performed', 'beneficiaries', NULL, '127.0.0.1', 'Mozilla/5.0');
