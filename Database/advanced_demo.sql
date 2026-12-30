-- Fictional QA/demo data only. Never use in production without review.
INSERT IGNORE INTO catering_packages(name,menu_type,description,price_per_plate,min_guests,max_guests,image,active) VALUES
('QA Garden Vegetarian','Vegetarian','Fictional vegetarian menu for isolated testing.',450.00,20,500,'light.jpg',1),
('QA Royal Mixed','Mixed','Fictional mixed menu for isolated testing.',650.00,30,500,'light.jpg',1);

INSERT IGNORE INTO catering_menu_items(package_id,name,dietary_type,description,active)
SELECT id,'QA Paneer Starter','Vegetarian','Fictional menu item.',1 FROM catering_packages WHERE name='QA Garden Vegetarian';

INSERT IGNORE INTO photography_packages(name,package_type,description,price,coverage_hours,image,active) VALUES
('QA Candid Stories','Candid','Fictional candid package for isolated testing.',25000.00,8,'light.jpg',1),
('QA Complete Film','Combined','Fictional traditional and video package.',45000.00,12,'light.jpg',1);
