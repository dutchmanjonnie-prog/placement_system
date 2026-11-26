ATTACHMENT AND INTERNSHIP PLACEMENT SYSTEM (HTML, CSS, PHP and MySQL)
Acacia College, Kitui County

1. Install XAMPP (Apache, MySQL, PHP 8). Start Apache and MySQL in the XAMPP control panel.
2. Copy this folder into C:\xampp\htdocs and name it placement_system.
3. Open http://localhost/phpmyadmin, choose Import, and import sql/schema.sql.
4. Create the administrator: in phpMyAdmin open the placement database, choose SQL and run
      CALL create_admin('admin@placement.local', 'choose-a-strong-password');
   (Optional) import sql/seed_demo.sql for demonstration data; it creates the same admin with password demo-pass-123.
5. config.php uses user root with an empty password (XAMPP default). Change it if yours differs.
6. Open http://localhost/placement_system/ and log in.
7. Optional: import sql/test_cases.sql to run the database tests; the result table lists PASS or FAIL for each case.
