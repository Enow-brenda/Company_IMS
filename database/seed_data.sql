-- Seed data for testing the Internship Management System
-- This file contains sample data to populate the database for testing purposes

-- Insert demo users with hashed passwords (password: 'password123')
INSERT INTO `users` (`name`, `email`, `pwd_hash`, `role`) VALUES
('Admin User', 'admin@stevodigital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Supervisor', 'supervisor@stevodigital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor'),
('Jane Supervisor', 'jane.supervisor@stevodigital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor'),
('Alice Intern', 'intern@stevodigital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'intern'),
('Bob Student', 'bob.student@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'intern'),
('Carol Johnson', 'carol.johnson@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'intern'),
('David Wilson', 'david.wilson@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'intern');

-- Insert supervisor details
INSERT INTO `supervisors` (`user_id`, `department_id`, `title`, `phone`) VALUES
(2, 3, 'Senior Software Developer', '+237-677-123-456'),
(3, 1, 'HR Manager', '+237-677-123-457');

-- Insert intern details
INSERT INTO `interns` (`user_id`, `university`, `phone`, `bio`) VALUES
(4, 'University of Buea', '+237-677-123-458', 'Computer Science student passionate about software development and technology.'),
(5, 'University of Yaounde I', '+237-677-123-459', 'Information Technology student with interest in web development and databases.'),
(6, 'University of Douala', '+237-677-123-460', 'Business Administration student focusing on digital marketing and project management.'),
(7, 'University of Bamenda', '+237-677-123-461', 'Computer Engineering student with experience in mobile app development.');

-- Insert internships
INSERT INTO `internships` (`intern_id`, `department_id`, `position`, `type`, `supervisor_id`, `start_date`, `end_date`) VALUES
(4, 3, 'Junior Software Developer', 'academic', 2, '2025-01-15', '2025-07-15'),
(5, 3, 'Web Development Intern', 'academic', 2, '2025-02-01', '2025-08-01'),
(6, 7, 'Digital Marketing Assistant', 'professional', 3, '2025-01-20', '2025-06-20'),
(7, 3, 'Mobile App Developer', 'academic', 2, '2025-03-01', '2025-09-01');

-- Insert sample tasks
INSERT INTO `tasks` (`internship_id`, `title`, `description`, `due_date`, `status`) VALUES
(1, 'Setup Development Environment', 'Install and configure development tools including IDE, version control, and testing frameworks.', '2025-01-20 17:00:00', 'done'),
(1, 'Learn Company Coding Standards', 'Review and understand the company coding standards and best practices documentation.', '2025-01-25 17:00:00', 'done'),
(1, 'Build Simple CRUD Application', 'Create a basic CRUD application using PHP and MySQL to demonstrate understanding of web development concepts.', '2025-02-15 17:00:00', 'in_progress'),
(2, 'HTML/CSS Fundamentals Review', 'Complete online course on modern HTML5 and CSS3 techniques.', '2025-02-10 17:00:00', 'done'),
(2, 'JavaScript ES6+ Features', 'Study and practice modern JavaScript features including arrow functions, promises, and async/await.', '2025-02-20 17:00:00', 'pending'),
(3, 'Market Research Analysis', 'Conduct research on current digital marketing trends in the technology sector.', '2025-02-05 17:00:00', 'done'),
(3, 'Social Media Content Calendar', 'Create a monthly content calendar for company social media platforms.', '2025-02-15 17:00:00', 'in_progress'),
(4, 'Mobile UI/UX Design Study', 'Research and analyze current mobile app design trends and user experience principles.', '2025-03-10 17:00:00', 'pending');

-- Insert sample attendance records
INSERT INTO `attendance` (`intern_id`, `date`, `check_in`, `check_out`, `supervisor_approved`) VALUES
(4, '2025-01-15', '08:30:00', '17:00:00', 1),
(4, '2025-01-16', '08:45:00', '17:15:00', 1),
(4, '2025-01-17', '08:30:00', '17:00:00', 1),
(5, '2025-02-01', '09:00:00', '17:30:00', 1),
(5, '2025-02-02', '08:45:00', '17:00:00', 1),
(6, '2025-01-20', '08:30:00', '16:45:00', 1),
(6, '2025-01-21', '08:30:00', '17:00:00', 0),
(7, '2025-03-01', '09:00:00', '17:30:00', 0);

-- Insert sample reports
INSERT INTO `reports` (`internship_id`, `name`, `description`, `period_start`, `period_end`, `approved`) VALUES
(1, 'Week 1 Progress Report', 'Initial setup and orientation activities completed. Development environment configured successfully.', '2025-01-15', '2025-01-19', 1),
(1, 'Week 2 Progress Report', 'Completed coding standards review and started working on first development task.', '2025-01-22', '2025-01-26', 0),
(2, 'February Week 1 Report', 'Completed HTML/CSS fundamentals review and started JavaScript studies.', '2025-02-01', '2025-02-07', 1),
(3, 'Market Research Report', 'Comprehensive analysis of digital marketing trends in the technology sector.', '2025-01-20', '2025-02-05', 1);

-- Update some internships with feedback and ratings
UPDATE `internships` SET 
    `supervisor_feedback` = 'Excellent progress so far. Shows great enthusiasm and quick learning ability.',
    `overall_rating` = 4.5
WHERE `id` = 1;

UPDATE `internships` SET 
    `supervisor_feedback` = 'Good technical skills and attention to detail. Needs to improve time management.',
    `overall_rating` = 4.0
WHERE `id` = 2;

UPDATE `internships` SET 
    `supervisor_feedback` = 'Outstanding creativity and marketing insights. Great team player.',
    `overall_rating` = 4.8
WHERE `id` = 3;

