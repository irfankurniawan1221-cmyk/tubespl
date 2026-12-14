-- Data contoh untuk demo CalorieTrack.
-- Import SETELAH database/calorie_management.sql.
-- Tanggal dibuat relatif terhadap hari import (CURDATE()), sehingga dashboard selalu berisi data terbaru.

START TRANSACTION;

INSERT INTO users (full_name, gender, date_of_birth, height_cm, weight_kg) VALUES ('Ahmad Fauzi', 'Laki-laki', '2003-05-14', 172.00, 68.50);
SET @ahmad = LAST_INSERT_ID();

-- Morning gym & protein shake
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 0 DAY), 'Morning gym & protein shake');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Oatmeal pisang & madu', 395.00), (@r, 2, 'Nasi ayam bakar', 660.00), (@r, 3, 'Ikan bakar & sayur', 530.00), (@r, 4, 'Greek yogurt & granola', 220.00), (@r, 5, 'Protein shake', 395.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1680.00), (@r, 2, 'Gym: upper body', 320.00);

-- Weekend cheat lunch
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Weekend cheat lunch');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Roti bakar telur', 400.00), (@r, 2, 'Burger & kentang goreng', 1000.00), (@r, 3, 'Soto ayam', 500.00), (@r, 4, 'Martabak manis 2 potong', 400.00), (@r, 5, 'Es teh manis', 200.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1780.00), (@r, 3, 'Badminton 1 jam', 420.00);

-- Recovery jog 5km
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Recovery jog 5km');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 460.00), (@r, 2, 'Gado-gado', 545.00), (@r, 3, 'Ayam rica & nasi', 630.00), (@r, 4, 'Pisang & kacang', 250.00), (@r, 5, 'Kopi susu', 215.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1650.00), (@r, 1, 'Jogging 5 km', 350.00);

-- Upper body strength session
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Upper body strength session');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Telur rebus & roti gandum', 370.00), (@r, 2, 'Nasi pecel', 590.00), (@r, 3, 'Sup ayam', 520.00), (@r, 4, 'Apel', 150.00), (@r, 5, 'Susu rendah lemak', 220.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1700.00), (@r, 2, 'Strength: chest & back', 400.00);

-- Rest day maintenance
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Rest day maintenance');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Oatmeal pisang & madu', 360.00), (@r, 2, 'Nasi ayam bakar', 600.00), (@r, 3, 'Ikan bakar & sayur', 480.00), (@r, 4, 'Greek yogurt & granola', 200.00), (@r, 5, 'Protein shake', 360.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1820.00), (@r, 4, 'Jalan santai sore', 180.00);

-- HIIT cardio & core training
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'HIIT cardio & core training');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Roti bakar telur', 310.00), (@r, 2, 'Burger & kentang goreng', 780.00), (@r, 3, 'Soto ayam', 390.00), (@r, 4, 'Martabak manis 2 potong', 310.00), (@r, 5, 'Es teh manis', 160.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1700.00), (@r, 1, 'HIIT 30 menit', 380.00), (@r, 2, 'Core training', 120.00);

-- Heavy leg day refeed
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Heavy leg day refeed');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 530.00), (@r, 2, 'Gado-gado', 625.00), (@r, 3, 'Ayam rica & nasi', 720.00), (@r, 4, 'Pisang & kacang', 290.00), (@r, 5, 'Kopi susu', 235.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1670.00), (@r, 2, 'Leg day (squat & lunges)', 430.00);

-- Cycling 18km evening
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Cycling 18km evening');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Telur rebus & roti gandum', 380.00), (@r, 2, 'Nasi pecel', 610.00), (@r, 3, 'Sup ayam', 530.00), (@r, 4, 'Apel', 150.00), (@r, 5, 'Susu rendah lemak', 230.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1600.00), (@r, 1, 'Bersepeda 18 km', 450.00);

-- Chest and triceps routine
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Chest and triceps routine');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Oatmeal pisang & madu', 385.00), (@r, 2, 'Nasi ayam bakar', 645.00), (@r, 3, 'Ikan bakar & sayur', 515.00), (@r, 4, 'Greek yogurt & granola', 215.00), (@r, 5, 'Protein shake', 390.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1690.00), (@r, 2, 'Chest & triceps', 310.00);

-- Low carb clean intake
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Low carb clean intake');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Roti bakar telur', 290.00), (@r, 2, 'Burger & kentang goreng', 720.00), (@r, 3, 'Soto ayam', 360.00), (@r, 4, 'Martabak manis 2 potong', 290.00), (@r, 5, 'Es teh manis', 140.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1680.00), (@r, 1, 'Jogging 6 km', 420.00);

-- Meal prep Sunday
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Meal prep Sunday');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 450.00), (@r, 2, 'Gado-gado', 535.00), (@r, 3, 'Ayam rica & nasi', 615.00), (@r, 4, 'Pisang & kacang', 245.00), (@r, 5, 'Kopi susu', 205.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1730.00), (@r, 4, 'Belanja & jalan kaki', 220.00);

-- Family dinner
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'Family dinner');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Telur rebus & roti gandum', 460.00), (@r, 2, 'Nasi pecel', 735.00), (@r, 3, 'Sup ayam', 645.00), (@r, 4, 'Apel', 185.00), (@r, 5, 'Susu rendah lemak', 275.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1770.00), (@r, 4, 'Jalan pagi 4 km', 230.00);

-- Futsal with friends
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Futsal with friends');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Oatmeal pisang & madu', 350.00), (@r, 2, 'Nasi ayam bakar', 585.00), (@r, 3, 'Ikan bakar & sayur', 470.00), (@r, 4, 'Greek yogurt & granola', 195.00), (@r, 5, 'Protein shake', 350.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1630.00), (@r, 3, 'Futsal 1 jam', 520.00);

-- Office day, light walk
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'Office day, light walk');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Roti bakar telur', 320.00), (@r, 2, 'Burger & kentang goreng', 800.00), (@r, 3, 'Soto ayam', 400.00), (@r, 4, 'Martabak manis 2 potong', 320.00), (@r, 5, 'Es teh manis', 160.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1750.00), (@r, 4, 'Jalan kaki ke kantor', 150.00);

-- Swimming 1km
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'Swimming 1km');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 495.00), (@r, 2, 'Gado-gado', 585.00), (@r, 3, 'Ayam rica & nasi', 675.00), (@r, 4, 'Pisang & kacang', 270.00), (@r, 5, 'Kopi susu', 225.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1700.00), (@r, 1, 'Renang 1 km', 400.00);

-- Start tracking
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@ahmad, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Start tracking');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Telur rebus & roti gandum', 380.00), (@r, 2, 'Nasi pecel', 610.00), (@r, 3, 'Sup ayam', 530.00), (@r, 4, 'Apel', 150.00), (@r, 5, 'Susu rendah lemak', 230.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1800.00), (@r, 4, 'Jalan sore', 200.00);

INSERT INTO users (full_name, gender, date_of_birth, height_cm, weight_kg) VALUES ('Siti Rahma', 'Perempuan', '2004-09-02', 158.00, 52.00);
SET @siti = LAST_INSERT_ID();

-- Yoga pagi
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@siti, DATE_SUB(CURDATE(), INTERVAL 0 DAY), 'Yoga pagi');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 385.00), (@r, 2, 'Gado-gado', 455.00), (@r, 3, 'Ayam rica & nasi', 525.00), (@r, 4, 'Pisang & kacang', 210.00), (@r, 5, 'Kopi susu', 175.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1640.00), (@r, 5, 'Yoga 45 menit', 180.00);

-- Makan malam keluarga
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@siti, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Makan malam keluarga');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Telur rebus & roti gandum', 380.00), (@r, 2, 'Nasi pecel', 610.00), (@r, 3, 'Sup ayam', 530.00), (@r, 4, 'Apel', 150.00), (@r, 5, 'Susu rendah lemak', 230.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1580.00), (@r, 4, 'Jalan sore', 120.00);

-- Zumba class
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@siti, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Zumba class');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Oatmeal pisang & madu', 295.00), (@r, 2, 'Nasi ayam bakar', 495.00), (@r, 3, 'Ikan bakar & sayur', 395.00), (@r, 4, 'Greek yogurt & granola', 165.00), (@r, 5, 'Protein shake', 300.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1450.00), (@r, 1, 'Zumba 1 jam', 350.00);

-- Hari kuliah biasa
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@siti, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Hari kuliah biasa');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Roti bakar telur', 290.00), (@r, 2, 'Burger & kentang goreng', 720.00), (@r, 3, 'Soto ayam', 360.00), (@r, 4, 'Martabak manis 2 potong', 290.00), (@r, 5, 'Es teh manis', 140.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1640.00), (@r, 4, 'Jalan kaki kampus', 160.00);

-- Renang santai
INSERT INTO daily_records (user_id, record_date, notes) VALUES (@siti, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Renang santai');
SET @r = LAST_INSERT_ID();
INSERT INTO calorie_in_details (record_id, in_category_id, item_name, calories) VALUES (@r, 1, 'Nasi uduk', 375.00), (@r, 2, 'Gado-gado', 440.00), (@r, 3, 'Ayam rica & nasi', 510.00), (@r, 4, 'Pisang & kacang', 205.00), (@r, 5, 'Kopi susu', 170.00);
INSERT INTO calorie_out_details (record_id, out_category_id, activity_name, calories) VALUES (@r, 5, 'Aktivitas harian & metabolisme basal', 1600.00), (@r, 1, 'Renang 30 menit', 300.00);

COMMIT;
