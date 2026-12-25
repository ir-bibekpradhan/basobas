-- Basobas demo data. Import AFTER schema.sql (see docs/SETUP_MANUAL.md).
-- Demo logins:  admin@basobas.test / Admin@123   landlord1@basobas.test / Landlord@123   tenant1@basobas.test / Tenant@123
-- Dates are relative to the day you import, so the demo always has upcoming and recent visits.
USE basobas;
SET NAMES utf8mb4;

INSERT INTO users (id, name, email, phone, password_hash, role, is_verified, email_verified, created_at) VALUES
(1, 'Basobas Admin', 'admin@basobas.test', '9800000001', '$2y$10$AADA5Oj0OidKeGl/d4aAeefzsrt2L79PzzkNRjldrtUPnKuy9.LkO', 'admin', 1, 1, DATE_SUB(NOW(), INTERVAL 39 DAY)),
(2, 'Ram Bahadur Thapa', 'landlord1@basobas.test', '9841000001', '$2y$10$IW1egWhTmrpwqVzZmdDssuUXbcin45hqZpqy3i81nG7eTA9OgOMsq', 'landlord', 1, 1, DATE_SUB(NOW(), INTERVAL 38 DAY)),
(3, 'Sita Maharjan', 'landlord2@basobas.test', '9841000002', '$2y$10$IW1egWhTmrpwqVzZmdDssuUXbcin45hqZpqy3i81nG7eTA9OgOMsq', 'landlord', 1, 1, DATE_SUB(NOW(), INTERVAL 37 DAY)),
(4, 'Hari Prasad Gurung', 'landlord3@basobas.test', '9841000003', '$2y$10$IW1egWhTmrpwqVzZmdDssuUXbcin45hqZpqy3i81nG7eTA9OgOMsq', 'landlord', 1, 1, DATE_SUB(NOW(), INTERVAL 36 DAY)),
(5, 'Gopal Shrestha', 'landlord4@basobas.test', '9841000004', '$2y$10$IW1egWhTmrpwqVzZmdDssuUXbcin45hqZpqy3i81nG7eTA9OgOMsq', 'landlord', 0, 1, DATE_SUB(NOW(), INTERVAL 35 DAY)),
(6, 'Anita Karki', 'tenant1@basobas.test', '9851000001', '$2y$10$63JT.AZcYUv8jMAbfxwJeuz0p8UFdSDxbA25ZFpQqy1msBsEd481a', 'tenant', 0, 1, DATE_SUB(NOW(), INTERVAL 34 DAY)),
(7, 'Binod Rai', 'tenant2@basobas.test', '9851000002', '$2y$10$63JT.AZcYUv8jMAbfxwJeuz0p8UFdSDxbA25ZFpQqy1msBsEd481a', 'tenant', 0, 1, DATE_SUB(NOW(), INTERVAL 33 DAY)),
(8, 'Pooja Tamang', 'tenant3@basobas.test', '9851000003', '$2y$10$63JT.AZcYUv8jMAbfxwJeuz0p8UFdSDxbA25ZFpQqy1msBsEd481a', 'tenant', 0, 1, DATE_SUB(NOW(), INTERVAL 32 DAY));

INSERT INTO areas (id, name, lat, lng) VALUES
(1, 'Kirtipur', 27.6786, 85.2778),
(2, 'Kalanki', 27.6935, 85.2815),
(3, 'Balkhu', 27.684, 85.297),
(4, 'Thamel', 27.7154, 85.3123),
(5, 'New Baneshwor', 27.6915, 85.342),
(6, 'Koteshwor', 27.678, 85.349),
(7, 'Pulchowk', 27.682, 85.3189),
(8, 'Kupondole', 27.688, 85.317),
(9, 'Bhaktapur', 27.671, 85.4298),
(10, 'Maharajgunj', 27.737, 85.33),
(11, 'Chabahil', 27.718, 85.347),
(12, 'Satdobato', 27.659, 85.325);

INSERT INTO landmarks (id, name, type, lat, lng) VALUES
(1, 'Tribhuvan University, Kirtipur', 'college', 27.6811, 85.2879),
(2, 'Pulchowk Campus (IOE)', 'college', 27.682, 85.3189),
(3, 'Ratna Rajya Laxmi Campus', 'college', 27.706, 85.316),
(4, 'Thapathali Campus', 'college', 27.693, 85.319),
(5, 'Patan Multiple Campus', 'college', 27.67, 85.323),
(6, 'Maharajgunj Medical Campus', 'college', 27.736, 85.3305),
(7, 'New Baneshwor business area', 'office', 27.6915, 85.342),
(8, 'Thamel', 'office', 27.7154, 85.3123);

INSERT INTO rooms (id, landlord_id, title, description, room_type, rent, area_id, address, latitude, longitude, has_wifi, has_parking, has_water, has_bath, status, admin_note, created_at) VALUES
(1, 2, 'Sunny single room near Pulchowk Campus', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 7500, 7, 'Near Pulchowk main road', 27.683, 85.3201, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 29 DAY)),
(2, 2, 'Quiet double room in Pulchowk', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 11500, 7, 'Near Pulchowk main road', 27.68, 85.3219, 1, 0, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(3, 3, 'Student hostel bed near Pulchowk', 'A bed in a clean shared hostel room with study space. Meals available on request. Strict gate time at 9 PM. Locker for every student. Wi-Fi in the common area.', 'hostel', 5500, 7, 'Near Pulchowk main road', 27.6855, 85.3164, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 27 DAY)),
(4, 3, 'Budget single room in Kirtipur', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 4800, 1, 'Near Kirtipur main road', 27.6806, 85.2828, 0, 0, 0, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(5, 3, 'Single room near TU gate, Kirtipur', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 6000, 1, 'Near Kirtipur main road', 27.6816, 85.2878, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(6, 3, '2BHK flat in Kirtipur', 'A family flat with a living room, kitchen and separate bedrooms. Sunny and well ventilated, near the main road. Sixty days notice is required before leaving. Electricity and water are paid separately.', 'flat', 17000, 1, 'Near Kirtipur main road', 27.6766, 85.2748, 1, 1, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 24 DAY)),
(7, 4, 'Girls hostel in Balkhu', 'A bed in a clean shared hostel room with study space. Meals available on request. Strict gate time at 9 PM. Locker for every student. Wi-Fi in the common area.', 'hostel', 6200, 3, 'Near Balkhu main road', 27.685, 85.299, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 23 DAY)),
(8, 4, 'Double room in Balkhu with water', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 9000, 3, 'Near Balkhu main road', 27.6825, 85.2975, 0, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 22 DAY)),
(9, 2, 'Flat with parking in Kalanki', 'A family flat with a living room, kitchen and separate bedrooms. Sunny and well ventilated, near the main road. Sixty days notice is required before leaving. Electricity and water are paid separately.', 'flat', 19500, 2, 'Near Kalanki main road', 27.6955, 85.2805, 1, 1, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 21 DAY)),
(10, 2, 'Single room in Kalanki near the highway', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 5200, 2, 'Near Kalanki main road', 27.6925, 85.2835, 0, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(11, 4, 'Cozy single room in Thamel', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 9500, 4, 'Near Thamel main road', 27.7164, 85.3108, 1, 0, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 19 DAY)),
(12, 4, 'Studio flat in Thamel', 'A family flat with a living room, kitchen and separate bedrooms. Sunny and well ventilated, near the main road. Sixty days notice is required before leaving. Electricity and water are paid separately.', 'flat', 26000, 4, 'Near Thamel main road', 27.7134, 85.3143, 1, 0, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(13, 2, 'Double room in New Baneshwor', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 12500, 5, 'Near New Baneshwor main road', 27.6925, 85.343, 1, 1, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 17 DAY)),
(14, 2, 'Single room near Baneshwor chowk', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 8000, 5, 'Near New Baneshwor main road', 27.6885, 85.34, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 16 DAY)),
(15, 3, '3BHK family flat in Koteshwor', 'A family flat with a living room, kitchen and separate bedrooms. Sunny and well ventilated, near the main road. Sixty days notice is required before leaving. Electricity and water are paid separately.', 'flat', 32000, 6, 'Near Koteshwor main road', 27.68, 85.35, 1, 1, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(16, 3, 'Koteshwor single room on the bus route', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 6500, 6, 'Near Koteshwor main road', 27.6765, 85.346, 0, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(17, 4, 'Hostel near Kupondole', 'A bed in a clean shared hostel room with study space. Meals available on request. Strict gate time at 9 PM. Locker for every student. Wi-Fi in the common area.', 'hostel', 7000, 8, 'Near Kupondole main road', 27.689, 85.319, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 13 DAY)),
(18, 4, 'Furnished double room in Kupondole', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 13500, 8, 'Near Kupondole main road', 27.686, 85.316, 1, 0, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(19, 2, 'Quiet room in old Bhaktapur', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 4500, 9, 'Near Bhaktapur main road', 27.674, 85.4338, 0, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(20, 3, 'Flat near Maharajgunj hospital', 'A family flat with a living room, kitchen and separate bedrooms. Sunny and well ventilated, near the main road. Sixty days notice is required before leaving. Electricity and water are paid separately.', 'flat', 22000, 10, 'Near Maharajgunj main road', 27.736, 85.331, 1, 1, 1, 1, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(21, 3, 'Single room in Maharajgunj', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 8500, 10, 'Near Maharajgunj main road', 27.739, 85.328, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(22, 4, 'Double room in Chabahil near Pashupati', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 10500, 11, 'Near Chabahil main road', 27.719, 85.348, 1, 0, 0, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(23, 2, 'Quiet single room in Satdobato', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 5800, 12, 'Near Satdobato main road', 27.66, 85.324, 0, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(24, 3, 'Kirtipur single room with Wi-Fi', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 5400, 1, 'Near Kirtipur main road', 27.6776, 85.2808, 1, 0, 1, 0, 'approved', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(25, 2, 'New double room near Ratna Rajya', 'A spacious room for two people with a wardrobe and two beds. Quiet family house, regular water supply. Kitchen can be shared. Electricity is paid as per the meter.', 'double_room', 9800, 4, 'Near Thamel main road', 27.7064, 85.3158, 1, 0, 1, 0, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(26, 4, 'Luxury room, unbelievable price!', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 2500, 1, 'Near Kirtipur main road', 27.6807, 85.2829, 1, 1, 1, 1, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 29 DAY)),
(27, 2, 'Room in Baneshwor', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 7000, 5, 'Near New Baneshwor main road', 27.6945, 85.344, 0, 0, 0, 0, 'rejected', 'Photos are missing and the address is unclear. Please add real photos and resubmit.', DATE_SUB(NOW(), INTERVAL 28 DAY)),
(28, 4, 'Cosy single room in Chabahil', 'A clean single room with a window and a study table. Quiet neighbourhood, close to shops and public transport. Rent includes water. Electricity is paid as per the meter. Suitable for one student or one working person.', 'single_room', 7200, 11, 'Near Chabahil main road', 27.716, 85.348, 1, 0, 1, 0, 'rented', NULL, DATE_SUB(NOW(), INTERVAL 27 DAY));

-- Warnings for the bait-price listing (room 26)
INSERT INTO fraud_flags (room_id, reason) VALUES
(26, 'Another landlord has a listing at the same map point (room #4).'),
(26, 'Rent is less than half of the area average (average Rs 5,400).');

INSERT INTO tenant_preferences (user_id, landmark_id, max_budget, max_distance_km, room_type, want_wifi, want_parking, want_water, want_bath, w_price, w_distance, w_type, w_facilities, w_rating) VALUES
(6, 2, 10000, 5.0, 'single_room', 1, 0, 1, 0, 30, 30, 15, 15, 10),
(8, 6, 20000, 8.0, 'flat', 1, 1, 0, 0, 25, 20, 20, 20, 15);

INSERT INTO favourites (user_id, room_id) VALUES (6, 1), (6, 5), (6, 11), (7, 7);

INSERT INTO bookings (id, room_id, tenant_id, visit_start, visit_end, move_in_date, status, deposit_amount, deposit_status, payment_method, dispute_status, dispute_note, fee_amount, payout_amount, paid_at, released_at) VALUES
(1, 1, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -20 DAY), '10:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -20 DAY), '10:30:00'), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'completed', 750, 'released', 'esewa', 'none', NULL, 38, 712, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -22 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '09:00:00')),
(2, 1, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '11:30:00'), DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'completed', 750, 'released', 'esewa', 'none', NULL, 38, 712, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '09:00:00')),
(3, 2, 8, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '14:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '14:30:00'), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'completed', 1150, 'released', 'esewa', 'none', NULL, 58, 1092, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -20 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '09:00:00')),
(4, 5, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '10:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '10:30:00'), DATE_ADD(CURDATE(), INTERVAL 27 DAY), 'completed', 600, 'released', 'esewa', 'none', NULL, 30, 570, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '09:00:00')),
(5, 5, 8, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '15:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '15:30:00'), DATE_ADD(CURDATE(), INTERVAL 22 DAY), 'completed', 600, 'released', 'esewa', 'none', NULL, 30, 570, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -10 DAY), '09:00:00')),
(6, 7, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '11:30:00'), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 'completed', 620, 'released', 'esewa', 'none', NULL, 31, 589, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '09:00:00')),
(7, 11, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '12:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '12:30:00'), DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'completed', 950, 'released', 'esewa', 'none', NULL, 48, 902, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '09:00:00')),
(8, 13, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '10:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '10:30:00'), DATE_ADD(CURDATE(), INTERVAL 23 DAY), 'completed', 1250, 'released', 'esewa', 'none', NULL, 62, 1188, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '09:00:00')),
(9, 14, 8, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '16:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '16:30:00'), DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'completed', 800, 'released', 'esewa', 'none', NULL, 40, 760, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '09:00:00')),
(10, 9, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -10 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -10 DAY), '11:30:00'), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'completed', 1950, 'released', 'esewa', 'none', NULL, 98, 1852, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -8 DAY), '09:00:00')),
(11, 20, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '13:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '13:30:00'), DATE_ADD(CURDATE(), INTERVAL 19 DAY), 'completed', 2200, 'released', 'esewa', 'none', NULL, 110, 2090, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -7 DAY), '09:00:00')),
(12, 4, 8, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '09:30:00'), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 'completed', 480, 'released', 'esewa', 'none', NULL, 24, 456, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -21 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '09:00:00')),
(13, 3, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:30:00'), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 'approved', 550, 'unpaid', 'none', 'none', NULL, 0, 0, NULL, NULL),
(14, 14, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:30:00'), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'pending', 0, 'none', 'none', 'none', NULL, 0, 0, NULL, NULL),
(15, 10, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '11:30:00'), DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'approved', 520, 'held', 'esewa', 'none', NULL, 0, 0, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00'), NULL),
(16, 17, 8, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '11:30:00'), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'approved', 700, 'held', 'esewa', 'none', NULL, 0, 0, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00'), NULL),
(17, 21, 7, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '15:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '15:30:00'), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'approved', 850, 'held', 'esewa', 'open', 'The room was smaller than in the description and there was no Wi-Fi.', 0, 0, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00'), NULL);

INSERT INTO payments (id, booking_id, transaction_uuid, amount, status, esewa_ref, created_at, completed_at) VALUES
(1, 1, 'BSB-1-SEED', 750, 'success', 'SEED0001', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -22 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -22 DAY), '09:00:00')),
(2, 2, 'BSB-2-SEED', 750, 'success', 'SEED0002', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '09:00:00')),
(3, 3, 'BSB-3-SEED', 1150, 'success', 'SEED0003', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -20 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -20 DAY), '09:00:00')),
(4, 4, 'BSB-4-SEED', 600, 'success', 'SEED0004', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '09:00:00')),
(5, 5, 'BSB-5-SEED', 600, 'success', 'SEED0005', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '09:00:00')),
(6, 6, 'BSB-6-SEED', 620, 'success', 'SEED0006', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '09:00:00')),
(7, 7, 'BSB-7-SEED', 950, 'success', 'SEED0007', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '09:00:00')),
(8, 8, 'BSB-8-SEED', 1250, 'success', 'SEED0008', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '09:00:00')),
(9, 9, 'BSB-9-SEED', 800, 'success', 'SEED0009', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '09:00:00')),
(10, 10, 'BSB-10-SEED', 1950, 'success', 'SEED0010', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '09:00:00')),
(11, 11, 'BSB-11-SEED', 2200, 'success', 'SEED0011', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '09:00:00')),
(12, 12, 'BSB-12-SEED', 480, 'success', 'SEED0012', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -21 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -21 DAY), '09:00:00')),
(15, 15, 'BSB-15-SEED', 520, 'success', 'SEED0015', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00')),
(16, 16, 'BSB-16-SEED', 700, 'success', 'SEED0016', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00')),
(17, 17, 'BSB-17-SEED', 850, 'success', 'SEED0017', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '09:00:00'));

INSERT INTO reviews (room_id, tenant_id, booking_id, rating, comment, created_at) VALUES
(1, 6, 1, 5, 'Exactly as described. The landlord was friendly and the room gets good sunlight.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -19 DAY), '18:00:00')),
(1, 7, 2, 4, 'Good room and regular water. The Wi-Fi is a little slow in the evening.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -14 DAY), '18:00:00')),
(2, 8, 3, 4, 'Spacious and quiet. Slightly higher rent, but worth it for the location.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -17 DAY), '18:00:00')),
(5, 6, 4, 5, 'Very close to the campus gate. Easy to walk to class every morning.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -16 DAY), '18:00:00')),
(5, 8, 5, 4, 'Clean room. The landlord keeps the common area tidy.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -11 DAY), '18:00:00')),
(7, 7, 6, 5, 'Safe hostel with good food. Strict but friendly warden.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -13 DAY), '18:00:00')),
(11, 6, 7, 4, 'Great location in Thamel, but the street can be noisy at night.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -15 DAY), '18:00:00')),
(13, 7, 8, 3, 'Room is fine but the bus is far from the house. Parking is limited.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -12 DAY), '18:00:00')),
(14, 8, 9, 4, 'Good value for the area. The water supply was steady.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -10 DAY), '18:00:00')),
(9, 6, 10, 5, 'Big flat with proper parking. Landlord replies quickly.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '18:00:00')),
(20, 7, 11, 4, 'Close to the hospital. A bit expensive but well maintained.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -8 DAY), '18:00:00')),
(4, 8, 12, 3, 'Cheap and basic. There is sometimes no water in the morning.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -18 DAY), '18:00:00'));

INSERT INTO notifications (user_id, message, kind, link, is_read, created_at) VALUES
(1, 'Room "New double room near Ratna Rajya" is waiting for approval.', 'room', '/admin/listings.php?room=25', 0, NOW()),
(1, 'Room "Luxury room, unbelievable price!" is waiting for approval.', 'room', '/admin/listings.php?room=26', 0, NOW()),
(1, 'New landlord "Gopal Shrestha" is waiting for verification.', 'account', '/admin/users.php?user=5', 0, NOW()),
(1, 'Dispute on booking #17 ("Single room in Maharajgunj"). Please review.', 'alert', '/admin/payments.php?booking=17', 0, NOW()),
(2, 'Binod Rai asked to visit "Single room near Baneshwor chowk" soon.', 'booking', '/landlord/bookings.php?booking=14', 0, NOW()),
(3, 'Anita Karki will pay the deposit at the visit for "Student hostel bed near Pulchowk".', 'payment', '/landlord/bookings.php?booking=13', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(6, 'Your visit to "Student hostel bed near Pulchowk" was approved. You can now pay the Rs 550 deposit.', 'booking', '/tenant/dashboard.php?booking=13', 0, NOW()),
(6, 'Hari Prasad Gurung sent you a message about "Student hostel bed near Pulchowk".', 'message', '/messages.php?booking_id=13', 0, DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(8, 'Your visit to "Hostel near Kupondole" is done. Please confirm that the room was as described.', 'booking', '/tenant/dashboard.php?booking=16', 0, NOW());

INSERT INTO messages (booking_id, sender_id, body, created_at) VALUES
(13, 6, 'Hello, is the hostel bed still available from 25 December?', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(13, 3, 'Yes, it is available. Please bring a copy of your ID when you come for the visit.', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(13, 6, 'Thank you. I will come tomorrow at 10.', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(13, 3, 'Great, see you then.', DATE_SUB(NOW(), INTERVAL 20 MINUTE));

INSERT INTO audit_logs (user_id, action, details, ip, created_at) VALUES
(1, 'login', '', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'landlord_verified', 'landlord1@basobas.test', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(1, 'room_approved', 'Room #1', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 29 DAY)),
(NULL, 'deposit_auto_released', 'Booking #1', NULL, DATE_SUB(NOW(), INTERVAL 17 DAY)),
(7, 'dispute_opened', 'Booking #17', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 5 HOUR));
