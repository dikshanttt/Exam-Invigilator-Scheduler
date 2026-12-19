-- Sample seed data for Examination Invigilator Scheduling System
-- Execute this manually after running schema.sql.

INSERT INTO teachers (name, email, phone, department, subject, status) VALUES
('Dr. Asha Nair', 'asha.nair@college.edu', '9876543210', 'Computer Science', 'Data Structures', 'Active'),
('Prof. Rajesh Sharma', 'rajesh.sharma@college.edu', '9876543211', 'Computer Science', 'Database Management Systems', 'Active'),
('Prof. Meera Iyer', 'meera.iyer@college.edu', '9876543212', 'Mathematics', 'Discrete Mathematics', 'Active'),
('Dr. Vikram Patel', 'vikram.patel@college.edu', '9876543213', 'Commerce', 'Financial Accounting', 'Active'),
('Prof. Kavita Menon', 'kavita.menon@college.edu', '9876543214', 'English', 'Business Communication', 'Active'),
('Prof. Suresh Rao', 'suresh.rao@college.edu', '9876543215', 'Computer Science', 'Operating Systems', 'Inactive');

INSERT INTO exam_halls (hall_name, capacity, location, status) VALUES
('Hall A-101', 40, 'Main Academic Block, 1st Floor', 'Active'),
('Hall A-102', 40, 'Main Academic Block, 1st Floor', 'Active'),
('Hall B-201', 60, 'Science & IT Block, 2nd Floor', 'Active'),
('Seminar Hall C', 30, 'Administrative Block, Ground Floor', 'Inactive');

INSERT INTO exam_schedule (subject, exam_date, start_time, end_time, hall_id, status) VALUES
('Data Structures', CURRENT_DATE + 2, '09:30:00', '12:30:00', 1, 'Scheduled'),
('Database Management Systems', CURRENT_DATE + 2, '09:30:00', '12:30:00', 2, 'Scheduled'),
('Discrete Mathematics', CURRENT_DATE + 3, '14:00:00', '17:00:00', 3, 'Scheduled'),
('Financial Accounting', CURRENT_DATE + 4, '09:30:00', '12:30:00', 1, 'Scheduled'),
('Business Communication', CURRENT_DATE + 5, '09:30:00', '12:30:00', 3, 'Cancelled');

INSERT INTO duty_assignments (teacher_id, exam_id, assigned_date, status) VALUES
(3, 1, CURRENT_DATE, 'Assigned'),
(4, 2, CURRENT_DATE, 'Assigned'),
(1, 3, CURRENT_DATE, 'Assigned'),
(2, 4, CURRENT_DATE, 'Assigned'),
(5, 1, CURRENT_DATE, 'Cancelled');
