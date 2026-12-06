COZY STAY HOTEL – Check-in, Billing & Live Room Monitoring (PHP 8 + MySQL)

INSTALL (XAMPP)
1. Copy the "cozystay" folder to C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/cozystay/setup.php  (creates database, tables, users, 18 sample rooms)
4. Sign in at http://localhost/cozystay/login.php
   admin / admin123 · frontdesk / desk123 · housekeeping / clean123
5. Change the passwords (Users page) and delete setup.php.
DB settings are in config.php. (Or import database.sql manually, then run setup.php.)

FLOW
Check-In -> room becomes Occupied -> guest bill runs (nights + extra charges + tax - discount)
-> payments/deposits -> Settle & Check Out -> invoice -> room goes to Cleaning -> housekeeping marks Available.
The Live Monitor refreshes every 5 seconds (POLL_SECONDS in config.php) so all screens stay in sync.

ROLES: admin (all) · front_desk (check-in, billing, rooms, reports) · housekeeping (monitor + room status)
BILLING RULES: nights = calendar dates between check-in and check-out (min 1); staying past the planned date
auto-bills extra nights; tax rate/check-out time are in the settings table.
