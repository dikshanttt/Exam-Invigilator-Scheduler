CREATE TABLE admin (
    admin_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE teachers (
    teacher_id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    department VARCHAR(100),
    subject VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Inactive'))
);

CREATE TABLE exam_halls (
    hall_id SERIAL PRIMARY KEY,
    hall_name VARCHAR(50) UNIQUE NOT NULL,
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    location VARCHAR(100),
    status VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Inactive'))
);

CREATE TABLE exam_schedule (
    exam_id SERIAL PRIMARY KEY,
    subject VARCHAR(100) NOT NULL,
    exam_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    hall_id INTEGER NOT NULL REFERENCES exam_halls(hall_id) ON DELETE RESTRICT,
    status VARCHAR(20) NOT NULL DEFAULT 'Scheduled' CHECK (status IN ('Scheduled', 'Cancelled')),
    CHECK (start_time < end_time)
);

CREATE TABLE duty_assignments (
    assignment_id SERIAL PRIMARY KEY,
    teacher_id INTEGER NOT NULL REFERENCES teachers(teacher_id) ON DELETE RESTRICT,
    exam_id INTEGER NOT NULL REFERENCES exam_schedule(exam_id) ON DELETE RESTRICT,
    assigned_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Assigned' CHECK (status IN ('Assigned', 'Cancelled'))
);

CREATE INDEX exam_hall_date_idx ON exam_schedule(hall_id, exam_date);
CREATE INDEX exam_date_idx ON exam_schedule(exam_date);
CREATE INDEX duty_teacher_idx ON duty_assignments(teacher_id);
CREATE INDEX duty_exam_idx ON duty_assignments(exam_id);
CREATE UNIQUE INDEX duty_active_pair_idx ON duty_assignments(teacher_id, exam_id)
    WHERE status = 'Assigned';
