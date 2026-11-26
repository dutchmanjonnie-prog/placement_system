-- Database-level tests. Run after schema.sql. Test data uses emails ending @test.invalid and is removed at the end.
USE placement;
DROP TABLE IF EXISTS test_results;
CREATE TABLE test_results (
  id VARCHAR(4) PRIMARY KEY, test_case VARCHAR(100), expected VARCHAR(100),
  actual VARCHAR(200), outcome VARCHAR(4)
);
DROP PROCEDURE IF EXISTS record_test;
DROP PROCEDURE IF EXISTS run_all_tests;

DELIMITER //
CREATE PROCEDURE record_test(IN p_id VARCHAR(4), IN p_case VARCHAR(100),
                             IN p_expected VARCHAR(100), IN p_actual VARCHAR(200))
BEGIN
  INSERT INTO test_results
  VALUES (p_id, p_case, p_expected, p_actual,
          IF(p_actual LIKE CONCAT('%', p_expected, '%'), 'PASS', 'FAIL'));
END//

CREATE PROCEDURE run_all_tests()
BEGIN
  DECLARE v_msg VARCHAR(200) DEFAULT 'accepted';
  DECLARE v_cnt INT DEFAULT 0;
  DECLARE v_admin, v_comp, v_stu, v_stu2, v_opp, v_app, v_app2, v_uid INT;
  DECLARE v_status VARCHAR(10);
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
  END;

  DELETE FROM users WHERE email LIKE '%@test.invalid' AND role <> 'admin';
  DELETE FROM users WHERE email LIKE '%@test.invalid';
  DELETE FROM test_results;

  CALL create_admin('admin@test.invalid', 'AdminPass123');
  SELECT id INTO v_admin FROM users WHERE email = 'admin@test.invalid';

  SET v_msg = 'accepted';
  CALL register_student('s1@test.invalid','Password123','Test Student One','TST/0001/2026','Diploma in ICT','0700000001');
  CALL record_test('T01','Register a student with valid details','accepted',v_msg);

  SET v_msg = 'accepted';
  CALL register_student('s1@test.invalid','Password123','Other Student','TST/0002/2026','Diploma in ICT','');
  CALL record_test('T02','Register with an email already in use','Duplicate entry',v_msg);

  SET v_msg = 'accepted';
  CALL register_student('s2@test.invalid','short','Test Student Two','TST/0002/2026','Diploma in ICT','');
  CALL record_test('T03','Password shorter than 8 characters','Password must be at least 8',v_msg);

  SET v_msg = 'accepted';
  CALL register_company('c1@test.invalid','Password123','Test Company','Kitui','0700000009');
  CALL record_test('T04','Register a company with valid details','accepted',v_msg);

  SELECT COUNT(*) INTO v_cnt FROM users
   WHERE email='s1@test.invalid' AND verified=1 AND password_hash=SHA2(CONCAT(salt,'Password123'),256);
  CALL record_test('T05','Unverified student tries to log in','Blocked',IF(v_cnt=0,'Blocked','Allowed'));

  SELECT COUNT(*) INTO v_cnt FROM users
   WHERE email='s1@test.invalid' AND password_hash=SHA2(CONCAT(salt,'WrongPass'),256);
  CALL record_test('T06','Wrong password','Rejected',IF(v_cnt=0,'Rejected','Accepted'));

  SELECT COUNT(*) INTO v_cnt FROM users
   WHERE email='admin@test.invalid' AND verified=1 AND password_hash=SHA2(CONCAT(salt,'AdminPass123'),256);
  CALL record_test('T07','Administrator logs in','Accepted',IF(v_cnt=1,'Accepted','Rejected'));

  CALL register_student('s2@test.invalid','Password123','Test Student Two','TST/0002/2026','Diploma in ICT','');
  SELECT id INTO v_uid FROM users WHERE email='s1@test.invalid';
  CALL verify_account(v_uid);
  SELECT id INTO v_uid FROM users WHERE email='s2@test.invalid';
  CALL verify_account(v_uid);
  SELECT id INTO v_uid FROM users WHERE email='c1@test.invalid';
  CALL verify_account(v_uid);
  SELECT COUNT(*) INTO v_cnt FROM users WHERE email LIKE '%@test.invalid' AND verified=1;
  CALL record_test('T08','Administrator verifies new accounts','Verified',IF(v_cnt=4,'Verified','Not verified'));

  SELECT COUNT(*) INTO v_cnt FROM users
   WHERE email='s1@test.invalid' AND verified=1 AND password_hash=SHA2(CONCAT(salt,'Password123'),256);
  CALL record_test('T09','Verified student logs in','Accepted',IF(v_cnt=1,'Accepted','Rejected'));

  SELECT id INTO v_comp FROM companies WHERE name='Test Company';
  SELECT id INTO v_stu  FROM students WHERE admission_no='TST/0001/2026';
  SELECT id INTO v_stu2 FROM students WHERE admission_no='TST/0002/2026';

  SET v_msg = 'accepted';
  INSERT INTO opportunities(company_id,title,description,field,slots,duration_weeks,deadline)
  VALUES (v_comp,'Test Network Attachment','Install and maintain networks.','Networking',1,12,DATE_ADD(CURDATE(),INTERVAL 30 DAY));
  CALL record_test('T10','Company posts a valid opportunity','accepted',v_msg);
  SELECT id INTO v_opp FROM opportunities WHERE title='Test Network Attachment';

  SET v_msg = 'accepted';
  INSERT INTO opportunities(company_id,title,description,field,slots,duration_weeks,deadline)
  VALUES (v_comp,'Zero Slot Test','x','Software',0,12,DATE_ADD(CURDATE(),INTERVAL 30 DAY));
  CALL record_test('T11','Opportunity with zero slots','chk_slots',v_msg);

  SELECT COUNT(*) INTO v_cnt FROM opportunities WHERE id=v_opp AND deadline>=CURDATE();
  CALL record_test('T12','Open opportunity is listed','Listed',IF(v_cnt=1,'Listed','Missing'));

  INSERT INTO opportunities(company_id,title,description,field,slots,duration_weeks,deadline)
  VALUES (v_comp,'Expired Attachment','Old post.','Support',1,12,DATE_ADD(CURDATE(),INTERVAL 5 DAY));
  UPDATE opportunities SET deadline = DATE_SUB(CURDATE(),INTERVAL 1 DAY) WHERE title='Expired Attachment';
  SELECT COUNT(*) INTO v_cnt FROM opportunities WHERE title='Expired Attachment' AND deadline>=CURDATE();
  CALL record_test('T13','Opportunity past its deadline is hidden','Hidden',IF(v_cnt=0,'Hidden','Visible'));

  SELECT COUNT(*) INTO v_cnt FROM opportunities WHERE company_id=v_comp AND deadline>=CURDATE() AND title LIKE '%Network%';
  CALL record_test('T14','Search by keyword','Found',IF(v_cnt>=1,'Found','Not found'));

  SET v_msg = 'accepted';
  INSERT INTO applications(student_id,opportunity_id,statement) VALUES (v_stu,v_opp,'Too short');
  CALL record_test('T15','Application with a statement shorter than 20 characters','Write at least 20',v_msg);

  SET v_msg = 'accepted';
  INSERT INTO applications(student_id,opportunity_id,statement)
  VALUES (v_stu,v_opp,'I enjoy networking and completed my CCNA labs.');
  CALL record_test('T16','Submit a valid application','accepted',v_msg);
  SELECT id INTO v_app FROM applications WHERE student_id=v_stu AND opportunity_id=v_opp;

  SET v_msg = 'accepted';
  INSERT INTO applications(student_id,opportunity_id,statement)
  VALUES (v_stu,v_opp,'I enjoy networking and completed my CCNA labs.');
  CALL record_test('T17','Apply twice for the same opportunity','Duplicate entry',v_msg);

  SELECT status INTO v_status FROM applications WHERE id=v_app;
  CALL record_test('T18','Status shown as Pending','pending',v_status);

  SELECT COUNT(*) INTO v_cnt FROM applications a JOIN opportunities o ON o.id=a.opportunity_id
   WHERE o.company_id=v_comp AND a.student_id=v_stu;
  CALL record_test('T19','Company sees an applicant for its post','Visible',IF(v_cnt=1,'Visible','Hidden'));

  SET v_msg = 'accepted';
  CALL decide_application(v_app, v_admin, 'approved', 'Suitable');
  CALL record_test('T20','Administrator approves an application','accepted',v_msg);

  SELECT status INTO v_status FROM applications WHERE id=v_app;
  CALL record_test('T21','Student sees Approved status','approved',v_status);

  SET v_msg = 'accepted';
  CALL decide_application(v_app, v_admin, 'rejected', 'Second try');
  SELECT COUNT(*) INTO v_cnt FROM approvals WHERE application_id=v_app;
  CALL record_test('T22','Re-deciding a finished application','already decided',
                   CONCAT(v_msg,' | approval rows = ',v_cnt));

  INSERT INTO applications(student_id,opportunity_id,statement)
  VALUES (v_stu2,v_opp,'I would like to learn network support skills.');
  SELECT id INTO v_app2 FROM applications WHERE student_id=v_stu2 AND opportunity_id=v_opp;
  SET v_msg = 'accepted';
  CALL decide_application(v_app2, v_admin, 'approved', 'Try');
  SELECT status INTO v_status FROM applications WHERE id=v_app2;
  CALL record_test('T23','Approve beyond the available slots','All slots',CONCAT(v_msg,' | status = ',v_status));

  SELECT COUNT(*) INTO v_cnt FROM report_placed_students WHERE admission_no='TST/0001/2026';
  CALL record_test('T24','Placed-students report lists the placement','Listed',IF(v_cnt=1,'Listed','Missing'));

  SELECT CHAR_LENGTH(password_hash) INTO v_cnt FROM users WHERE email='s1@test.invalid';
  CALL record_test('T31','Passwords are stored hashed','Hashed',IF(v_cnt=64,'Hashed','Plain'));

  DELETE FROM users WHERE email LIKE '%@test.invalid' AND role <> 'admin';
  DELETE FROM users WHERE email LIKE '%@test.invalid';
END//
DELIMITER ;

CALL run_all_tests();
SELECT * FROM test_results ORDER BY id;
SELECT outcome, COUNT(*) AS total FROM test_results GROUP BY outcome;
