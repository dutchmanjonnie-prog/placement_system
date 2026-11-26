-- Demonstration data (run after schema.sql). Password for every demo account: demo-pass-123
USE placement;
CALL create_admin('admin@placement.local','demo-pass-123');
CALL register_company('hr@kitunet.co.ke','demo-pass-123','Kitui Networks','Kitui','0700000001');
CALL register_company('hr@kituitech.co.ke','demo-pass-123','Kitui Tech Ltd','Kitui','0700000004');
CALL register_company('info@kituidigital.co.ke','demo-pass-123','Kitui Digital','Mwingi','0700000005');
CALL register_student('jonnie@student.acacia','demo-pass-123','Jonnie Munywoki Munuve','T1211/552409/2024','Diploma in ICT','0700000006');
CALL register_student('faith@student.acacia','demo-pass-123','Faith Wanjiru','T1211/552410/2024','Diploma in ICT','0700000002');
CALL register_student('brian@student.acacia','demo-pass-123','Brian Kariuki','T1211/552411/2024','Diploma in ICT','0700000003');
CALL register_student('mercy@student.acacia','demo-pass-123','Mercy Mutua','T1211/552412/2024','Diploma in ICT','0700000007');
UPDATE users SET verified = 1
 WHERE email IN ('hr@kitunet.co.ke','hr@kituitech.co.ke','jonnie@student.acacia','faith@student.acacia','brian@student.acacia');
INSERT INTO opportunities (company_id, title, description, field, slots, duration_weeks, deadline)
SELECT id, 'Network Technician Attachment', 'Install and maintain office networks.', 'Networking', 2, 12, DATE_ADD(CURDATE(), INTERVAL 30 DAY)
FROM companies WHERE name = 'Kitui Networks';
INSERT INTO opportunities (company_id, title, description, field, slots, duration_weeks, deadline)
SELECT id, 'Database Support Attachment', 'Assist with backups and reports.', 'Databases', 2, 12, DATE_ADD(CURDATE(), INTERVAL 45 DAY)
FROM companies WHERE name = 'Kitui Tech Ltd';
INSERT INTO opportunities (company_id, title, description, field, slots, duration_weeks, deadline)
SELECT id, 'Web Support Internship', 'Update and test small business websites.', 'Software', 1, 8, DATE_ADD(CURDATE(), INTERVAL 20 DAY)
FROM companies WHERE name = 'Kitui Tech Ltd';
INSERT INTO applications (student_id, opportunity_id, statement)
SELECT s.id, o.id, 'I enjoy networking and completed my CCNA labs.'
FROM students s, opportunities o WHERE s.admission_no = 'T1211/552410/2024' AND o.title = 'Network Technician Attachment';
INSERT INTO applications (student_id, opportunity_id, statement)
SELECT s.id, o.id, 'I have built small databases in my course work.'
FROM students s, opportunities o WHERE s.admission_no = 'T1211/552411/2024' AND o.title = 'Database Support Attachment';
INSERT INTO applications (student_id, opportunity_id, statement)
SELECT s.id, o.id, 'I want to build websites and support small businesses.'
FROM students s, opportunities o WHERE s.admission_no = 'T1211/552409/2024' AND o.title = 'Web Support Internship';
SET @faith_app = (SELECT a.id FROM applications a JOIN students s ON s.id = a.student_id WHERE s.admission_no = 'T1211/552410/2024');
SET @admin_id  = (SELECT id FROM users WHERE email = 'admin@placement.local');
CALL decide_application(@faith_app, @admin_id, 'approved', 'Suitable');
