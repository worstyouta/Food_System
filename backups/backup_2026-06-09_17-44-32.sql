-- Database Backup
-- Generated: 2026-06-09 17:44:32

DROP TABLE IF EXISTS admin_settings;
CREATE TABLE `admin_settings` (
  `id` int NOT NULL DEFAULT '1',
  `site_name` varchar(100) DEFAULT NULL,
  `site_email` varchar(100) DEFAULT NULL,
  `site_phone` varchar(20) DEFAULT NULL,
  `site_address` text,
  `logo` varchar(500) DEFAULT NULL,
  `message` text COMMENT 'Welcome message or announcement',
  `telegram` varchar(100) DEFAULT NULL COMMENT 'Telegram username or link',
  `facebook` varchar(255) DEFAULT NULL COMMENT 'Facebook page URL or username',
  `tiktok` varchar(255) DEFAULT NULL COMMENT 'TikTok profile URL or username',
  `day_open` varchar(100) DEFAULT 'Monday - Sunday' COMMENT 'Business days open',
  `hour_open` varchar(50) DEFAULT '9:00 AM - 9:00 PM' COMMENT 'Business hours open',
  `khqr_image` varchar(500) DEFAULT NULL COMMENT 'KHQR image path or URL',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO admin_settings VALUES("1","Food Shop","Yeunveta03@gmail.com","+885 96 2440 903","សង្កាត់ជ័យជំនះ, ខណ្ឌដូនពេញ, ក្រុងភ្នំពេញ","logo_1780565530.png","គឺជាវេទិកាបញ្ជាទិញអាហារឈានមុខគេនៅកម្ពុជា។ យើងផ្តល់ជូននូវមុខម្ហូបឆ្ងាញ់ៗពីភោជនីយដ្ឋានល្បីៗ ជាមួយនឹងសេវាកម្មដឹកជញ្ជូនលឿន និងទាន់ចិត្ត។","icebreaker_ta","itsmeveta","@worstyouta","ច័ន្ទ - អាទិត្យ","9:00 AM - 11:00 PM","khqr_1780565538.jpg","2026-06-07 13:36:33");

DROP TABLE IF EXISTS cart;
CREATE TABLE `cart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `food_id` int DEFAULT NULL,
  `quantity` int DEFAULT '1',
  `price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `size_id` int DEFAULT NULL,
  `size_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sugar_id` int DEFAULT NULL,
  `sugar_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_cart_item` (`user_id`,`food_id`,`size_id`,`sugar_id`),
  KEY `food_id` (`food_id`),
  KEY `idx_size_id` (`size_id`),
  KEY `idx_sugar_id` (`sugar_id`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=543 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO cart VALUES("97","4","25","1","1.50","2026-04-24 15:27:46","","","","");
INSERT INTO cart VALUES("183","4","5","3","0.15","2026-04-25 11:24:21","","","","");
INSERT INTO cart VALUES("184","4","17","1","2.00","2026-04-25 11:24:39","","","","");
INSERT INTO cart VALUES("186","4","1","1","1.25","2026-04-25 11:34:13","","","","");
INSERT INTO cart VALUES("442","6","26","1","4.95","2026-05-27 13:37:53","","","","");
INSERT INTO cart VALUES("443","6","12","1","3.50","2026-05-27 13:38:03","88","កែវធម្យម","95","50");
INSERT INTO cart VALUES("444","6","12","1","4.50","2026-05-27 13:38:06","89","កែវធំ","96","75");
INSERT INTO cart VALUES("445","6","12","1","2.50","2026-05-27 13:38:07","87","កែវធម្មតា","97","100");
INSERT INTO cart VALUES("535","1","17","3","4.50","2026-06-06 19:16:50","","","","");

DROP TABLE IF EXISTS categories;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO categories VALUES("1","ប៊ឺហ្គឺ","https://rhubarbandcod.com/wp-content/uploads/2022/06/The-Classic-Cheeseburger-1.jpg","2026-03-26 18:15:29");
INSERT INTO categories VALUES("2","ភីហ្សា","https://images.ctfassets.net/j8tkpy1gjhi5/5OvVmigx6VIUsyoKz1EHUs/b8173b7dcfbd6da341ce11bcebfa86ea/Salami-pizza-hero.jpg","2026-03-26 18:15:29");
INSERT INTO categories VALUES("3","ភេសជ្ជៈ","https://confessionsofanover-workedmom.com/wp-content/uploads/2011/01/build-your-own-slider-bar-sides.png","2026-03-26 18:15:29");
INSERT INTO categories VALUES("4","ម្ហូបខ្មែរ","../uploads/categories/category_1779423497_4299.jpg","2026-03-26 18:15:29");
INSERT INTO categories VALUES("5","បង្អែម","https://funcakes.com/content/uploads/2022/04/Fun-Cakes-20220414-Bavarois_chocoladeganache_dessert-02-960x960-c-default.jpg","2026-03-26 18:15:29");

DROP TABLE IF EXISTS favorites;
CREATE TABLE `favorites` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `food_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_favorite` (`user_id`,`food_id`),
  KEY `food_id` (`food_id`),
  CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=371 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO favorites VALUES("66","7","17","2026-04-03 16:09:03");
INSERT INTO favorites VALUES("68","4","17","2026-04-03 16:13:39");
INSERT INTO favorites VALUES("69","4","7","2026-04-03 16:13:43");
INSERT INTO favorites VALUES("86","4","1","2026-04-04 10:25:15");
INSERT INTO favorites VALUES("338","6","20","2026-05-24 18:10:42");
INSERT INTO favorites VALUES("342","6","23","2026-05-27 13:16:04");
INSERT INTO favorites VALUES("343","6","19","2026-05-27 13:16:07");
INSERT INTO favorites VALUES("344","6","6","2026-05-27 13:16:09");
INSERT INTO favorites VALUES("345","6","26","2026-05-27 13:44:06");
INSERT INTO favorites VALUES("368","1","26","2026-06-07 11:09:10");
INSERT INTO favorites VALUES("369","1","28","2026-06-07 11:09:12");
INSERT INTO favorites VALUES("370","1","20","2026-06-07 11:09:15");

DROP TABLE IF EXISTS foods;
CREATE TABLE `foods` (
  `id` int NOT NULL AUTO_INCREMENT,
  `category_id` int DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `description` text,
  `price` decimal(10,2) DEFAULT NULL,
  `discount` decimal(5,2) DEFAULT '0.00',
  `rating` decimal(2,1) DEFAULT '0.0',
  `image` varchar(255) DEFAULT NULL,
  `status` int DEFAULT '1',
  `has_sugar_options` int DEFAULT '0',
  `has_size_options` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `foods_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO foods VALUES("1","1","Cheese Burger","Delicious cheese burger","5.00","75.00","5.0","https://rhubarbandcod.com/wp-content/uploads/2022/06/The-Classic-Cheeseburger-1.jpg","1","0","1");
INSERT INTO foods VALUES("2","1","Beef Burger","Juicy beef burger","6.50","0.00","2.5","https://www.onceuponachef.com/images/2024/02/bulgogi-burgers-1.jpg","1","0","1");
INSERT INTO foods VALUES("3","2","Pepperoni Pizza","Pepperoni pizza","8.00","0.00","2.0","https://kalejunkie.com/wp-content/uploads/2024/08/KJ-High-Protein-Pepperoni-Pizza-5.jpg","1","0","1");
INSERT INTO foods VALUES("4","2","Seafood Pizza","Yummmmmmm","9.50","0.00","0.0","https://i0.wp.com/blog.slicelife.com/wp-content/uploads/2019/11/B2C-BlogPost-Seafood-Cover.jpg?fit=1200%2C630&ssl=1","1","0","1");
INSERT INTO foods VALUES("5","3","Coca Cola","Cold drink","0.01","0.00","2.5","https://media.cnn.com/api/v1/images/stellar/prod/gettyimages-2179849363.jpg?c=original","1","0","0");
INSERT INTO foods VALUES("6","3","Orange Juice","Fresh juice","2.00","50.00","3.0","https://www.bbassets.com/media/uploads/p/l/229910_8-real-fruit-power-juice-orange.jpg","1","0","0");
INSERT INTO foods VALUES("7","4","Fried Chicken","So yummy!","7.00","15.00","1.5","https://cdn.shopify.com/s/files/1/0173/8181/8422/files/20250701141944-fried-20chicken.jpg?v=1751379586&width=1600&height=900","1","0","1");
INSERT INTO foods VALUES("8","5","Ice Cream","Yummy sweet","3.00","20.00","5.0","https://www.carnation.co.uk/sites/default/files/2023-04/Untitled%20design%20%2837%29.png","1","0","1");
INSERT INTO foods VALUES("11","3","Matcha Latte","This Iced Matcha Latte recipe is a creamy and refreshing beverage. Matcha Lattes can be made hot and cold!","2.50","0.00","5.0","../uploads/foods/food_1779515030_1412.png","1","1","1");
INSERT INTO foods VALUES("12","3","Ice Coffee","There are some food and drinks out there that are so divisive, the various camps stay stubbornly headstrong that their side is best.","2.50","0.00","5.0","../uploads/foods/food_1779514904_3675.png","1","1","1");
INSERT INTO foods VALUES("17","3","Starbucks","Starbucks Is Giving Away Free Iced Espresso Drinks This Week","5.00","10.00","4.0","https://www.japancandystore.com/cdn/shop/articles/Starbucks-Japan-Featured-1_b88e1d3c-24e9-4cda-92df-e79987430575_960x.jpg?v=1771463203","1","1","1");
INSERT INTO foods VALUES("19","5","Strawberry Panna Cotta","Strawberry panna cotta is a creamy, sweet, and delicious Italian dessert. It\'s really easy to make and you only need 6 ingredients. If you\'re looking for something elegant, I highly recommend this tasty dessert. Even cooking novices will find it surprisingly straightforward.","15.00","25.00","5.0","https://allourway.com/wp-content/uploads/2022/01/Strawberry-Panna-Cotta-24-copy.jpg-1200-x-1200.jpg","1","0","1");
INSERT INTO foods VALUES("20","5","Charcuterie Board","This fun, festive, and gorgeous Dessert Charcuterie Board is filled with an assortment of mini pies, whipped cream, fresh blackberries, and cranberries. A super simple, budget-friendly, and fun dessert board that will shine at any event, party, or family gathering!","12.50","15.00","4.0","https://healthylittlepeach.com/wp-content/uploads/2021/11/diy-thanksgiving-charcuterie-board-layout.jpg","1","0","1");
INSERT INTO foods VALUES("21","5","នំចាក់កាចាន់","នំចាក់កាចាន់ ដែលមានការរចនា និងពណ៌ផ្សេងៗ ត្រូវបានគេយកទៅប្រើប្រាស់ជាប្រពៃណីក្នុងឱកាសបុណ្យពុទ្ធាភិសេក។ នៅថ្ងៃឈប់សម្រាកនេះ អ្នកនឹងឃើញមុខម្ហូប Num Chak Kachan លក់ពេញទំហឹង។","2.50","0.00","4.0","https://static.wixstatic.com/media/b71427_32aad7de312f45bb8e49e0b5c7093df4~mv2.png/v1/fill/w_568,h_362,al_c,q_85,enc_avif,quality_auto/b71427_32aad7de312f45bb8e49e0b5c7093df4~mv2.png","1","0","1");
INSERT INTO foods VALUES("22","5","នំអាកោរ","នំអាកោរ ជា​អាហារ​ស្តង់ដារ​របស់​ខ្មែរ​ដែល​មាន​ច្រើន​ទសវត្សរ៍​មក​ហើយ។ នេះ​ក៏​ជា​បង្អែម​ខ្មែរ​ដែល​អ្នក​កម្សាន្ត​រីករាយ​រាល់​ពេល​ទៅ​លេង​ប្រទេស​នេះ។","2.00","0.00","5.0","https://nomadsunveiled.com/wp-content/uploads/2023/12/steamed-rice-cake.jpg","1","0","1");
INSERT INTO foods VALUES("23","5","នំកង","នំកង គឺជាប្រភេទនំដូណាត់ ដែលមនុស្សជាច្រើនជ្រើសរើសទិញសម្រាប់អាហារពេលព្រឹក។ មាន​លក់​នៅ​ទីផ្សារ​កម្ពុជា នំ​ប្រភេទ​នេះ​ធ្វើ​ឡើង​ពី​ម្សៅ​អង្ករ​ដំណើប ផ្អែម​ល្ហែម និង​ប្រោះ​ដោយ​គ្រាប់​ល្ង។ ថ្វីត្បិតតែនំដូណាត់ត្រូវបានគេរកឃើញទូទាំងពិភពលោកក៏ដោយ ក៏នំបញ្ចុកហាក់ដូចជាត្រូវបានបង្កើតឡើងដោយគ្មានឥទ្ធិពលពីខាងក្រៅ ដូច្នេះហើយវានៅតែរក្សាចរិតលក្ខណៈរបស់វានៅក្នុងវប្បធម៌ធ្វើម្ហូបរបស់កម្ពុជា។","3.00","5.00","3.0","https://i.ytimg.com/vi/HLfLIqfkCwQ/hq720.jpg?sqp=-oaymwEhCK4FEIIDSFryq4qpAxMIARUAAAAAGAElAADIQj0AgKJD&rs=AOn4CLDLzMpFq-ZEqR9UAJ8PFfiUZf6IWw","1","0","1");
INSERT INTO foods VALUES("24","4","ភ្លាសាច់គោរ","មុខម្ហូបនេះ យកសាច់គោឆៅ មកហាន់ជាបន្ទះស្តើងៗ ប្រឡាក់ក្នុងទឹកកំបោរ ខ្ទឹមក្រហម ទឹកត្រី ស្លឹកខ្ទឹម ម្ទេស និងម្ទេស។ បន្ទាប់​មក​ត្រូវ​ដាក់​ម្ទេស​ជា​ច្រើន​មុខ។","1.20","0.00","2.0","https://static.wixstatic.com/media/c79735_55688d6df5ba4b3d974ded75391d7d65~mv2.jpg/v1/fill/w_568,h_378,al_c,q_80,usm_0.66_1.00_0.01,enc_avif,quality_auto/c79735_55688d6df5ba4b3d974ded75391d7d65~mv2.jpg","1","0","1");
INSERT INTO foods VALUES("25","4","ក្តាមម្រេចកំពត","នេះ​ជា​មុខម្ហូប​ខ្មែរ​ដ៏​ពេញនិយម​មួយ ហើយ​ត្រូវបាន​គេ​ចាត់ទុកថា​ជា​ម្ហូប​ខ្មែរ​ដែល​ត្រូវតែ​សាកល្បង ជាពិសេស​ប្រសិនបើ​អ្នក​នៅក្នុង​ក្រុង​កែប ឬ​កំពត​។","1.50","0.00","2.0","../uploads/foods/food_1779423969_5285.jpg","1","0","1");
INSERT INTO foods VALUES("26","4","អាម៉ុក","ត្រីអាម៉ុកត្រូវបានចាត់ទុកថាជាមុខម្ហូបជាតិខ្មែរ ហើយមានប្រជាប្រិយភាពខ្លាំងនៅក្នុងតំបន់។ មុខម្ហូបនេះផ្សំឡើងពីការីដែលសំបូរបែប និងក្រែមដូចទឹកជ្រលក់ ដែលជាតុល្យភាពដ៏ល្អឥតខ្ចោះនៃខ្ញី ស្លឹកគ្រៃ រមៀត និងទឹកដោះគោដូង។ ពេល​ចម្អិន​បាន​ត្រឹមត្រូវ ត្រី​មាន​សភាព​រលោង ស្ទើរតែ​រលាយ​ក្នុង​មាត់​ជាមួយ​នឹង​ការ​ខាំ​នីមួយៗ។","0.75","10.00","5.0","https://khmernote.com.kh/wp-content/uploads/2022/08/sp44-2.jpg","1","0","1");
INSERT INTO foods VALUES("27","4","សម្លម្រះ","ប្រធាន​ផ្នែក​សម្ភព និង​រោគ​ស្ត្រី​នៃ​មន្ទីរពេទ្យ​បង្អែក​មិត្តភាព​កម្ពុជា-ចិន សែន​សុខ​បន្ត​ទៀត​ថា កន្លង​មក​លោក​ក៏​ធ្លាប់​ឮ​គេ​និយាយ​ថា ម្រះ​អាច​បណ្ដាល​ឲ្យ​ស្បូន​កន្ត្រាក់ ចេញ​ឈាម និង​អាច​​ប៉ះពាល់​ដល់​​​​គភ៌​ក្នុង​ផ្ទៃ​ផង​ដែរ។ ស្ត្រី​ដែល​កំពុង​ពពោះ​ញ៉ាំ​វា​ច្រើន​ពេក នឹង​ធ្វើ​ឲ្យ​ស្បូន​រោល​រលាក ឬ​បង្ក​​ឲ្យ​កូន​កើត​មិន​គ្រប់​ខែ​ជា​ដើម ហើយ​ចំណែក​ម្ដាយ​បំបៅ​ដោះ​កូន​វិញ មិន​គួរ​ញ៉ាំ​ម្រះ​ឡើយ​ដោយសារ​វា​មាន​សារធាតុ​មិន​ល្អ​​មួយ​ចំនួន អាច​បញ្ជូន​តាម​រយៈ​ទឹក​ដោះ​ម្ដាយ​ទៅ​កាន់​​កូន​ៗ។","2.50","5.00","5.0","https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRdv3PxCVE9uxgxiFdpWsEHtm2RuZ3XstiZ-A&s","1","0","1");
INSERT INTO foods VALUES("28","4","ឆាក្តៅមាន់","សម្រាប់ខ្លែម ត្រូវណាស់","2.50","5.00","0.0","../uploads/foods/food_1779427148_7527.jpg","1","0","1");

DROP TABLE IF EXISTS order_items;
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int DEFAULT NULL,
  `food_id` int DEFAULT NULL,
  `size_id` int DEFAULT NULL,
  `size_name` varchar(50) DEFAULT NULL,
  `sugar_id` int DEFAULT NULL,
  `sugar_name` varchar(50) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT '0.00',
  `total` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `food_id` (`food_id`),
  KEY `idx_order_items_size_id` (`size_id`),
  KEY `idx_order_items_sugar_id` (`sugar_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=161 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO order_items VALUES("151","77","17","84","កែវធម្មតា","90","50","1","4.50","10.00","4.50","2026-06-04 16:44:14");
INSERT INTO order_items VALUES("152","77","17","85","កែវមធ្យម","92","100","1","5.50","10.00","5.50","2026-06-04 16:44:14");
INSERT INTO order_items VALUES("153","77","17","86","កែវធំ","91","75","1","6.50","10.00","6.50","2026-06-04 16:44:14");
INSERT INTO order_items VALUES("154","78","17","0","","0","","1","4.50","10.00","4.50","2026-06-06 15:43:51");
INSERT INTO order_items VALUES("155","78","17","85","កែវមធ្យម","90","50","1","5.50","10.00","5.50","2026-06-06 15:43:51");
INSERT INTO order_items VALUES("156","78","27","0","","0","","1","2.38","5.00","2.38","2026-06-06 15:43:51");

DROP TABLE IF EXISTS orders;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `delivery_fee` decimal(10,2) DEFAULT '0.00',
  `final_total` decimal(10,2) DEFAULT NULL,
  `address` text,
  `notes` text,
  `payment_method` varchar(50) DEFAULT 'Cash',
  `status` varchar(50) DEFAULT 'Pending',
  `transaction_image` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO orders VALUES("77","1","16.50","0.00","16.50","ឃ៉ុបន្ទាយដែក ស្រុកគៀនស្វាយ ខេត្តកណ្តាល","Hurry please!!","KHQR","Pending","transaction_77_1780566254.jpg","2026-06-04 16:44:14");
INSERT INTO orders VALUES("78","1","12.38","0.01","12.39","ឃ៉ុបន្ទាយដែក ស្រុកគៀនស្វាយ ខេត្តកណ្តាល","","KHQR","Pending","transaction_78_1780735431.jpg","2026-06-06 15:43:51");

DROP TABLE IF EXISTS ratings;
CREATE TABLE `ratings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `food_id` int NOT NULL,
  `rating` int NOT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_food_rating` (`user_id`,`food_id`),
  KEY `food_id` (`food_id`),
  CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_chk_1` CHECK (((`rating` >= 1) and (`rating` <= 5)))
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO ratings VALUES("1","1","1","5","Delicious cheese burger! Best I\'ve had.","2026-04-01 10:30:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("2","4","1","5","Very tasty, will order again.","2026-04-02 14:20:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("3","6","1","5","Amazing burger!","2026-04-03 18:45:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("4","1","7","2","Too spicy for me.","2026-04-01 12:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("5","4","7","1","Not good quality.","2026-04-02 16:30:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("6","1","11","5","Perfect matcha latte!","2026-04-05 09:15:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("7","4","11","5","Very refreshing.","2026-04-06 11:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("8","6","11","5","My favorite drink!","2026-04-07 15:30:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("9","1","12","5","Strong and delicious ice coffee.","2026-04-08 08:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("10","4","12","5","Best ice coffee in town.","2026-04-09 10:30:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("11","1","17","4","Good but a bit expensive.","2026-04-10 14:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("12","4","17","5","Love Starbucks!","2026-04-11 09:45:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("13","7","17","3","Average taste.","2026-04-12 17:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("14","1","19","5","Excellent dessert!","2026-04-13 20:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("15","4","19","5","Perfect strawberry panna cotta.","2026-04-14 19:30:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("16","1","20","4","Beautiful presentation.","2026-04-15 18:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("17","1","21","4","Traditional Khmer dessert, very good.","2026-04-16 16:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("18","1","22","5","Love Nom AKor!","2026-04-17 15:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("19","1","23","3","Good but a bit too sweet.","2026-04-17 14:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("20","1","24","2","Too raw for my taste.","2026-04-16 13:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("21","1","25","2","Not fresh enough.","2026-04-15 12:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("22","1","26","5","Authentic Cambodian Fish Amok! Delicious!","2026-04-14 11:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("23","4","26","5","Best Fish Amok ever!","2026-04-13 10:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("24","6","26","5","Perfect balance of flavors.","2026-04-12 09:00:00","2026-04-25 10:45:00");
INSERT INTO ratings VALUES("25","7","20","4","","2026-04-25 10:49:00","2026-04-25 10:49:00");
INSERT INTO ratings VALUES("26","7","8","5","","2026-04-25 10:56:09","2026-04-25 10:56:09");
INSERT INTO ratings VALUES("27","7","5","3","","2026-04-25 10:57:17","2026-04-25 10:57:17");
INSERT INTO ratings VALUES("28","1","5","2","","2026-04-25 10:58:45","2026-04-25 10:58:45");
INSERT INTO ratings VALUES("29","1","6","3","","2026-04-25 10:59:53","2026-04-25 10:59:53");
INSERT INTO ratings VALUES("30","1","3","2","","2026-04-25 11:07:53","2026-04-25 11:07:53");
INSERT INTO ratings VALUES("31","1","2","3","damn, I like it!","2026-04-25 11:15:32","2026-04-25 11:15:32");
INSERT INTO ratings VALUES("32","4","2","2","It so yummy!","2026-04-25 11:17:36","2026-04-25 11:17:36");
INSERT INTO ratings VALUES("33","1","27","5","ចង់ប្រាប់ថាឆ្ងាញ់ខ្លាំងហា 10/10","2026-04-30 16:23:55","2026-04-30 16:23:55");
INSERT INTO ratings VALUES("34","6","27","5","Favorite food! Its so yummy.","2026-04-30 16:25:12","2026-04-30 16:25:12");

DROP TABLE IF EXISTS size;
CREATE TABLE `size` (
  `id` int NOT NULL AUTO_INCREMENT,
  `food_id` int DEFAULT NULL,
  `name` varchar(50) DEFAULT NULL COMMENT 'Size name (e.g., Small, Medium, Large)',
  `price_adjustment` decimal(10,2) DEFAULT '0.00' COMMENT 'Additional price for this size',
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `food_id` (`food_id`),
  CONSTRAINT `size_ibfk_1` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO size VALUES("5","7","Regular","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("6","7","Large","2.50","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("7","24","Regular","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("8","24","Large","0.50","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("9","25","Regular","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("10","25","Large","0.75","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("13","27","Regular","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("14","27","Large","1.00","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("15","28","Regular","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("16","28","Large","1.00","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("17","8","Single Scoop","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("18","8","Double Scoop","1.50","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("21","20","Small (4-6 people)","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("22","20","Large (8-10 people)","5.00","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("23","21","Small (3 pcs)","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("24","21","Large (6 pcs)","1.50","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("25","22","Small (3 pcs)","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("26","22","Large (6 pcs)","1.00","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("27","23","Small (2 pcs)","0.00","1","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("28","23","Large (4 pcs)","2.00","2","2026-05-23 09:15:16","2026-05-23 09:15:16");
INSERT INTO size VALUES("45","19","Normal","0.00","0","2026-05-23 10:30:30","2026-05-23 10:30:30");
INSERT INTO size VALUES("46","19","Large","3.00","1","2026-05-23 10:30:30","2026-05-23 10:30:30");
INSERT INTO size VALUES("84","17","កែវធម្មតា","0.00","0","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO size VALUES("85","17","កែវមធ្យម","1.00","1","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO size VALUES("86","17","កែវធំ","2.00","2","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO size VALUES("87","12","កែវធម្មតា","0.00","0","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO size VALUES("88","12","កែវធម្យម","1.00","1","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO size VALUES("89","12","កែវធំ","2.00","2","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO size VALUES("90","11","កែវធម្មតា","0.00","0","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO size VALUES("91","11","កែវមធ្យម","1.00","1","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO size VALUES("92","11","កែវធំ","2.00","2","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO size VALUES("93","26","Regular","0.00","0","2026-06-02 12:57:11","2026-06-02 12:57:11");
INSERT INTO size VALUES("94","26","Large","1.50","1","2026-06-02 12:57:11","2026-06-02 12:57:11");

DROP TABLE IF EXISTS sliders;
CREATE TABLE `sliders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` text COLLATE utf8mb4_unicode_ci,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `button_text` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'ស្វែងយល់បន្ថែម',
  `button_link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'menu.php',
  `sort_order` int DEFAULT '0',
  `status` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO sliders VALUES("1","សូមស្វាគមន៍មកកាន់ហ៊ាងយើងខ្ញ៉ំ","ប្រព័ន្ធបញ្ជាទិញអាហារតាមអនឡាញទំនើប ងាយស្រួលប្រើប្រាស់ និងរហ័ស","https://t4.ftcdn.net/jpg/04/26/77/65/360_F_426776511_4DNUnOSEzVKbtqTe8HJ4ROX664x6Q5OL.jpg","ចាប់ផ្តើមបញ្ជាទិញ","menu.php","1","1","2026-05-22 09:21:29","2026-06-03 18:17:41");
INSERT INTO sliders VALUES("2","មុខម្ហូបឆ្ងាញ់ៗ ជាច្រើនមុខ","ជ្រើសរើសមុខម្ហូបដែលអ្នកចូលចិត្តពីភោជនីយដ្ឋានល្បីៗ","https://t4.ftcdn.net/jpg/03/53/68/47/360_F_353684779_sXaY7PHyX6Xb9okW7qjVfARj96YIJMZ1.jpg","មើលម៉ឺនុយទាំងអស់","menu.php","2","1","2026-05-22 09:21:29","2026-06-03 18:17:39");
INSERT INTO sliders VALUES("3","ដឹកជញ្ជូនលឿន ទាន់ចិត្ត","ទទួលបានអាហារក្នុងរយៈពេល 30-45 នាទី ជាមួយសេវាកម្មដឹកជញ្ជូនដែលអាចទុកចិត្តបាន","https://static.vecteezy.com/system/resources/thumbnails/053/190/352/small/delicious-burger-meal-with-fries-and-a-drink-on-a-fiery-background-free-photo.jpg","បញ្ជាទិញឥឡូវនេះ","menu.php","3","1","2026-05-22 09:21:29","2026-05-22 11:53:52");
INSERT INTO sliders VALUES("6","តើអ្នកឃ្លានហើយមែនទែ?","អស់លុយហើយមែនទែ បានមិនទិញ?","https://t4.ftcdn.net/jpg/16/75/34/35/360_F_1675343590_akhM4Zvl8gEx0RBd2gHLGDpzJGsSa6za.jpg","ទិញភ្លាមទៅ","menu.php","4","1","2026-05-22 13:22:42","2026-05-22 13:25:05");

DROP TABLE IF EXISTS sugar_levels;
CREATE TABLE `sugar_levels` (
  `id` int NOT NULL AUTO_INCREMENT,
  `food_id` int DEFAULT NULL,
  `name` varchar(50) DEFAULT NULL COMMENT 'Sugar level name (e.g., 0%, 25%, 50%, 75%, 100%, Less Sugar, Normal, Extra Sweet)',
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `food_id` (`food_id`),
  CONSTRAINT `sugar_levels_ibfk_1` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO sugar_levels VALUES("88","17","0%","0","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO sugar_levels VALUES("89","17","25%","1","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO sugar_levels VALUES("90","17","50%","2","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO sugar_levels VALUES("91","17","75%","3","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO sugar_levels VALUES("92","17","100%","4","2026-05-23 12:39:16","2026-05-23 12:39:16");
INSERT INTO sugar_levels VALUES("93","12","0%","0","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO sugar_levels VALUES("94","12","25%","1","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO sugar_levels VALUES("95","12","50%","2","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO sugar_levels VALUES("96","12","75%","3","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO sugar_levels VALUES("97","12","100%","4","2026-05-23 12:41:45","2026-05-23 12:41:45");
INSERT INTO sugar_levels VALUES("98","11","0%","0","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO sugar_levels VALUES("99","11","25%","1","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO sugar_levels VALUES("100","11","50%","2","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO sugar_levels VALUES("101","11","75%","3","2026-05-23 12:43:51","2026-05-23 12:43:51");
INSERT INTO sugar_levels VALUES("102","11","100%","4","2026-05-23 12:43:51","2026-05-23 12:43:51");

DROP TABLE IF EXISTS users;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO users VALUES("1","Yeun Veta","Yeunveta@gmail.com","$2y$10$QFk8u4/TDxhmhU3nMH/3Aeqf0WJPtZ0QYGf0hgfg9QD2PdAQB3gCW","0962440903","ឃ៉ុបន្ទាយដែក ស្រុកគៀនស្វាយ ខេត្តកណ្តាល","uploads/profiles/user_1_1779515653.png","2026-03-27 17:30:59","2026-06-01 19:00:17");
INSERT INTO users VALUES("3","Morn Meta","Mornmeta@gmail.com","$2y$10$2oC7GM4MwhOsY0.6k9jk1eYfCexuMmPxzAoAUjeVB0WWC3UHEUTVq","09612345678","Kandal, Cambodia","","2026-03-28 10:12:58","2026-04-09 16:50:25");
INSERT INTO users VALUES("4","Yeun Veha","Yeunveha@gmail.com","$2y$10$JciC17.oY6E8H.LQ3n6SFOkvdyTQtImoKxax9LWEpO4SpEAyWKAOy","09612345678","Kandal","uploads/profiles/user_4_1779430584.png","2026-03-29 10:59:10","2026-05-22 13:16:24");
INSERT INTO users VALUES("5","Yeun Rothana","Rothana@gmail.com","$2y$10$9qKmfmqBc/llN0Pfa9O8LOVnKKg00eH2Uz9TBXJVxqC2w.KSXYNaW","09687654321","Kandal, Cambodia","uploads/profiles/user_5_1779430554.png","2026-03-29 11:00:53","2026-05-22 13:15:54");
INSERT INTO users VALUES("6","Van Sreyvy","Sreyvy@gmail.com","$2y$10$45JTVvHrR1H14Zf/J2oL2.FYcVMFjNVi5rce0sqJ9RD31rTVyyNAq","0971234567","btk, Cambodia","uploads/profiles/user_6_1779430510.png","2026-03-29 11:16:42","2026-05-22 13:15:10");
INSERT INTO users VALUES("7","Jayay Toch","Jayaytoch@gmail.com","$2y$10$i4cqlTEWToaOHkKa.4C8rOrCH.0SNIdEpfQHpxdR6J1jd7CMjFlWW","09612345678","Kandal, Cambodia","uploads/profiles/user_7_1779430386.png","2026-04-03 16:04:35","2026-05-22 13:13:06");
INSERT INTO users VALUES("8","Seb Chisin","Omsin@gmail.com","$2y$10$QZtsBlbcvhcuzQnMY3Bebe2W99MKz4tiz/vbwD4XgJzHf3DANRnvC","096246810","Kandal, Cambodia","uploads/profiles/user_8_1780477238.png","2026-04-12 21:09:57","2026-06-03 16:00:38");

DROP TABLE IF EXISTS users_admin;
CREATE TABLE `users_admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO users_admin VALUES("1","Yeun Veta","Yeunveta@gmail.com","$2y$10$BbE1GnPDW5AFcW1ePxm7h.zyIiWp/7wDKATIfLoKkThB0vSBJCo8S","admin","0962440903","Kandal","uploads/profiles/admin_1_1780888717.png","2026-03-27 11:23:27","2026-06-08 11:02:49");
INSERT INTO users_admin VALUES("3","Cashier","Cashier@gmail.com","$2y$10$VEJu2wU71AfJnN7Ltivb8e7cQ7lEdom1ufyOveo/fU2WP1jjCrc86","cashier","09612345678","Phnom Penh","uploads/profiles/cashier_3_1779445112.png","2026-04-04 11:17:31","2026-05-22 17:18:32");

