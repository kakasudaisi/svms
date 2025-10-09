-- ===========================================================================================
-- STUDENT VOTES MANAGEMENT SYSTEM (SVMS) - MASTER MySQL SCHEMA
-- Purpose: Manages multi-level student elections with secure authentication and single-vote integrity.
-- Organization: Grouped by module function (Hierarchy, Users, Elections, Votes, Audit, Config).
-- SECURITY NOTE: All user passwords MUST be hashed by the application (e.g., using bcrypt) 
-- before being stored in the `Users.password_hash` column.
-- ===========================================================================================

-- 1. HIERARCHY TABLES (IHM - Institutional Hierarchy Module)
-- These tables define the structural levels of the institution, crucial for scoping elections.

-- Campuses (Top Level)
CREATE TABLE Campuses (
    campus_id INT PRIMARY KEY AUTO_INCREMENT,
    campus_name VARCHAR(100) NOT NULL UNIQUE,
    location VARCHAR(255),
    description TEXT COMMENT 'Detailed description of the campus',
    contact_email VARCHAR(150) COMMENT 'Primary contact email for the campus',
    contact_phone VARCHAR(20) COMMENT 'Primary contact phone for the campus',
    address TEXT COMMENT 'Full physical address of the campus',
    established_date DATE COMMENT 'Date when the campus was established',
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Whether the campus is currently active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When the campus record was created',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'When the campus record was last updated',
    deleted_at TIMESTAMP NULL COMMENT 'Soft delete timestamp - NULL means not deleted',
    deleted_by VARCHAR(50) COMMENT 'User ID who performed the soft delete',
    created_by VARCHAR(50) COMMENT 'User ID who created the campus',
    updated_by VARCHAR(50) COMMENT 'User ID who last updated the campus'
) COMMENT='Top-level organizational unit with soft delete support.';

-- Faculties/Colleges (Linked to a Campus)
CREATE TABLE Faculties (
    faculty_id INT PRIMARY KEY AUTO_INCREMENT,
    campus_id INT NOT NULL,
    faculty_name VARCHAR(150) NOT NULL,
    FOREIGN KEY (campus_id) REFERENCES Campuses(campus_id)
) COMMENT='Second-level unit under a Campus.';

-- Departments (Linked to a Faculty)
CREATE TABLE Departments (
    dept_id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    dept_name VARCHAR(150) NOT NULL,
    FOREIGN KEY (faculty_id) REFERENCES Faculties(faculty_id)
) COMMENT='Third-level unit under a Faculty.';

-- Courses (Units/Subjects linked to a Department)
CREATE TABLE Courses (
    course_id INT PRIMARY KEY AUTO_INCREMENT,
    dept_id INT NOT NULL,
    course_code VARCHAR(15) NOT NULL UNIQUE,
    course_title VARCHAR(255) NOT NULL,
    course_coordinator_user_id VARCHAR(50) COMMENT 'ID for the coordinator staff member, if applicable.',
    FOREIGN KEY (dept_id) REFERENCES Departments(dept_id)
) COMMENT='Academic program; lowest structural unit.';

-- Intakes (Specific admission cohort linked to a Course)
CREATE TABLE Intakes (
    intake_id INT PRIMARY KEY AUTO_INCREMENT,
    cycle_name ENUM('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December', 'Spring', 'Summer', 'Fall') NOT NULL COMMENT 'The recurring intake cycle name (e.g., March, August, or Fall).',
    intake_year INT NOT NULL COMMENT 'The calendar year of this specific intake instance (e.g., 2025).',
    start_date DATE NOT NULL COMMENT 'The official start date of the cohort.',
    
    -- Ensures only one specific intake cycle exists per year across the whole institution.
    UNIQUE KEY (cycle_name, intake_year) 
) COMMENT='Global academic intake cycles (e.g., Fall 2024, Spring 2025), not tied to a specific course.';

-- -------------------------------------------------------------------------------------------
-- 2. USER AND ROLES TABLES (URMM - User and Role Management Module)
-- Centralized authentication and role management for all system actors.

-- 2a. USER ACCOUNT TABLE (Central hub for all logins: Student, Candidate, Admin, Agent)
CREATE TABLE Users (
    user_id VARCHAR(50) PRIMARY KEY COMMENT 'Unique login identifier (Student ID or Staff ID)',
    password_hash VARCHAR(255) NOT NULL COMMENT 'CRITICAL SECURITY: Stores the hashed password (e.g., using bcrypt). NEVER store plain text.',
    user_role ENUM('STUDENT', 'CANDIDATE', 'ADMIN', 'VOTER_AGENT', 'AUDITOR') NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indicates if the user account is enabled for login.'
) COMMENT='Master table for all system users and their login credentials.';

-- 2b. STAFF TABLE (Profiles for non-student users like Admins and Voter Agents)
CREATE TABLE Staff (
    staff_id VARCHAR(50) PRIMARY KEY COMMENT 'Matches user_id in the Users table for staff logins',
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    profile_picture_path VARCHAR(255) COMMENT 'URL or storage path for the staff member''s profile photo.',
    
    FOREIGN KEY (staff_id) REFERENCES Users(user_id) ON DELETE CASCADE
) COMMENT='Profile details for administrative and support staff.';

-- 2c. STUDENT TABLE (Contains student-specific demographic and enrollment data)
CREATE TABLE Students (
    student_id VARCHAR(50) PRIMARY KEY COMMENT 'Matches user_id in the Users table for student logins',
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    profile_picture_path VARCHAR(255) COMMENT 'URL or storage path for the student/candidate profile photo.',
    
    -- Data Fields for detailed student tracking
    phone_number VARCHAR(20) COMMENT 'For bulk SMS notifications and alerts.',
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other', 'Prefer Not to Say') COMMENT 'Standard demographic field.',
    enrollment_status ENUM('Active', 'On Leave', 'Graduated', 'Suspended') NOT NULL DEFAULT 'Active' COMMENT 'Academic status affecting overall eligibility.',
    is_active_voter BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Flag must be set to FALSE if enrollment_status is Graduated or Suspended, preventing all voting access.',
    general_cgpa DECIMAL(3, 2) COMMENT 'General Cumulative Grade Point Average for candidate eligibility checks.',

    -- Current enrollment context for eligibility checks
    current_year_level INT NOT NULL COMMENT 'e.g., 1, 2, 3, 4. Derived from admission date and intake.',
    intake_id INT COMMENT 'Links student to their specific admission cohort (NEW HIERARCHY LEVEL).',
    
    -- Links to their organizational structure
    campus_id INT,
    faculty_id INT,
    dept_id INT,
    current_course_id INT COMMENT 'Links student to their primary course/program.',

    FOREIGN KEY (student_id) REFERENCES Users(user_id) ON DELETE CASCADE, -- Link to User login
    FOREIGN KEY (intake_id) REFERENCES Intakes(intake_id), -- Link to Intake
    FOREIGN KEY (campus_id) REFERENCES Campuses(campus_id),
    FOREIGN KEY (faculty_id) REFERENCES Faculties(faculty_id),
    FOREIGN KEY (dept_id) REFERENCES Departments(dept_id),
    FOREIGN KEY (current_course_id) REFERENCES Courses(course_id)
) COMMENT='Comprehensive profile for all student voters and candidates.';

-- 2d. LOGIN AUTHORIZATION (OTP for System Login 2FA)
CREATE TABLE LoginAuthorizations (
    auth_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id VARCHAR(50) NOT NULL COMMENT 'The user ID (student or staff) attempting to log in.',
    auth_code VARCHAR(100) NOT NULL COMMENT 'The unique OTP code.',
    delivery_method ENUM('EMAIL', 'SMS') NOT NULL COMMENT 'The channel used to send the OTP.',
    generated_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Set to TRUE after successful 2FA login verification.',
    
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) COMMENT='Stores temporary OTP codes for system-wide two-factor authentication (2FA) login.';


-- -------------------------------------------------------------------------------------------
-- 3. ELECTION SETUP TABLES (ECM - Election Configuration Module)

-- Elections (Defines a specific election instance)
CREATE TABLE Elections (
    election_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    position VARCHAR(150) NOT NULL,
    
    -- Candidate Eligibility Requirements
    min_cgpa_required DECIMAL(3, 2) COMMENT 'The minimum GCGPA needed to be eligible for this specific position (0.00 if none).',
    
    -- Defines the scope of the election (All possible mixups)
    scope_type ENUM('CAMPUS', 'FACULTY', 'DEPARTMENT', 'COURSE', 'INTAKE', 'YEAR', 'INSTITUTION_WIDE') NOT NULL,
    scope_id INT COMMENT 'References ID from the relevant hierarchy table (e.g., faculty_id, course_id, or intake_id).',
    
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('PENDING', 'ACTIVE', 'CLOSED', 'CANCELED') NOT NULL DEFAULT 'PENDING',
    
    CHECK (end_time > start_time)
) COMMENT='Defines the core parameters and scope for every vote conducted (maximum mixup flexibility).';

-- Candidates (Students running in a specific election)
CREATE TABLE Candidates (
    candidate_id INT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    student_id VARCHAR(50) NOT NULL COMMENT 'The student who is running (must be in the Students table).',
    manifesto_url TEXT COMMENT 'Link to the candidate''s platform document.',
    
    -- Candidate Application Workflow Fields
    application_source ENUM('STUDENT_SELF_APPLY', 'ADMIN_MANUAL') NOT NULL COMMENT 'How the application was entered into the system.',
    evaluation_status ENUM('PENDING', 'GCGPA_FAIL', 'APPROVED', 'DISQUALIFIED') NOT NULL DEFAULT 'PENDING' COMMENT 'The outcome of the GCGPA and administrative review.',
    is_approved BOOLEAN GENERATED ALWAYS AS (CASE WHEN evaluation_status = 'APPROVED' THEN TRUE ELSE FALSE END) STORED COMMENT 'Computed flag: TRUE only if evaluation_status is APPROVED.',
    
    FOREIGN KEY (election_id) REFERENCES Elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE RESTRICT,
    
    -- Constraint: Ensures a student can only run once per election
    UNIQUE KEY (election_id, student_id)
) COMMENT='List of students approved to contest a specific election, including GCGPA evaluation status.';

-- CandidateAgents (Students designated by a candidate to monitor)
CREATE TABLE CandidateAgents (
    candidate_agent_id INT PRIMARY KEY AUTO_INCREMENT,
    candidate_id INT NOT NULL COMMENT 'The candidate who nominated this agent (Max 5 allowed per candidate - enforced by application logic).',
    agent_student_id VARCHAR(50) NOT NULL COMMENT 'The student ID acting as the agent. APPLICATION LOGIC MUST ENSURE this student is NOT a candidate in the same election.',
    election_id INT NOT NULL COMMENT 'The election the agent is monitoring.',
    status ENUM('PENDING', 'APPROVED', 'REVOKED') NOT NULL DEFAULT 'PENDING' COMMENT 'Administrative approval status for the agent role.',
    
    FOREIGN KEY (candidate_id) REFERENCES Candidates(candidate_id) ON DELETE CASCADE,
    FOREIGN KEY (agent_student_id) REFERENCES Students(student_id) ON DELETE RESTRICT,
    FOREIGN KEY (election_id) REFERENCES Elections(election_id) ON DELETE CASCADE,
    
    -- Constraint: An agent can only be nominated once by a specific candidate.
    UNIQUE KEY (candidate_id, agent_student_id)
) COMMENT='Links candidates to their maximum of five appointed student agents for monitoring purposes. Agents cannot be candidates in the same election (enforced by application).';

-- -------------------------------------------------------------------------------------------
-- 4. VOTES TABLES (VISM/VTRM - Voting Interface, Security, & Tallying)

-- 4a. VOTE AUTHORIZATION CODES (OTP/Voucher mechanism for vote security)
CREATE TABLE VoteAuthorizations (
    auth_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    voter_id VARCHAR(50) NOT NULL COMMENT 'The student ID needing authorization.',
    auth_code VARCHAR(100) NOT NULL COMMENT 'The unique OTP or Voter Agent issued Voucher Code.',
    delivery_method ENUM('EMAIL_OTP', 'SMS_OTP', 'AGENT_VOUCHER') NOT NULL,
    generated_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Set to TRUE immediately after successful vote submission.',
    used_at DATETIME,
    
    FOREIGN KEY (election_id) REFERENCES Elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (voter_id) REFERENCES Students(student_id) ON DELETE CASCADE,
    
    -- Constraint: Ensures only one active authorization code is required per voter per election
    UNIQUE KEY (election_id, voter_id, auth_code)
) COMMENT='Stores temporary codes used for two-factor authorization before a vote is cast.';

-- 4b. Votes (The final, critical ballot record)
CREATE TABLE Votes (
    vote_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    voter_id VARCHAR(50) NOT NULL COMMENT 'Student who cast the vote.',
    candidate_id INT COMMENT 'The candidate receiving the vote.',
    vote_timestamp DATETIME NOT NULL,
    
    FOREIGN KEY (election_id) REFERENCES Elections(election_id) ON DELETE RESTRICT,
    FOREIGN KEY (voter_id) REFERENCES Students(student_id) ON DELETE RESTRICT,
    FOREIGN KEY (candidate_id) REFERENCES Candidates(candidate_id) ON DELETE RESTRICT,
    
    -- CRITICAL SECURITY CONSTRAINT: Ensures a student votes only ONCE in any given election.
    UNIQUE KEY (election_id, voter_id)
) COMMENT='Immutable record of all votes cast; core table for tallying.';

-- -------------------------------------------------------------------------------------------
-- 5. AUDIT & TRANSPARENCY (ACM - Audit and Compliance Module)

-- Voter Eligibility Snapshots
-- Stores a fixed list of who was eligible at election start time for audit purposes.
CREATE TABLE VoterEligibilitySnapshots (
    snapshot_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    is_eligible BOOLEAN NOT NULL DEFAULT TRUE,
    
    FOREIGN KEY (election_id) REFERENCES Elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE RESTRICT,
    
    -- Constraint: Ensures a student's eligibility is only recorded once per election snapshot
    UNIQUE KEY (election_id, student_id)
) COMMENT='Fixed, auditable list of eligible voters for each election.';

-- System Audit Log
CREATE TABLE AuditLog (
    log_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    log_timestamp DATETIME NOT NULL,
    user_id VARCHAR(50) COMMENT 'User who performed the action (student, admin, or agent).',
    action_type VARCHAR(50) NOT NULL COMMENT 'e.g., ELECTION_CREATED, CANDIDATE_APPROVED, VOTE_CAST, VOUCHER_ISSUED.',
    details TEXT COMMENT 'Detailed JSON/text description of the action and outcome.'
) COMMENT='Tamper-proof log of all critical system actions.';

-- -------------------------------------------------------------------------------------------
-- 6. CONFIGURATION TABLES (Settings and Project Info)

-- School Settings Page Data and System Credentials
CREATE TABLE SchoolSettings (
    setting_id INT PRIMARY KEY DEFAULT 1,
    school_name VARCHAR(255) NOT NULL,
    school_motto VARCHAR(255) COMMENT 'The official school motto or mission statement.',
    academic_year INT NOT NULL COMMENT 'The current academic year (e.g., 2025).',
    contact_email VARCHAR(150),
    
    -- Application Branding
    logo_storage_path VARCHAR(255) COMMENT 'The file path or URL for the application''s logo, uploaded on first use by admin.',
    
    -- System Operational Settings
    default_timezone VARCHAR(100) NOT NULL DEFAULT 'UTC' COMMENT 'Server timezone for consistent logging/scheduling.',
    maintenance_mode_enabled BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Locks out non-admin users when true.',

    -- SMTP (Email Server) Configuration for notifications
    smtp_server VARCHAR(255) COMMENT 'e.g., smtp.example.com.',
    smtp_port INT COMMENT 'e.g., 587 or 465.',
    smtp_username VARCHAR(150),
    smtp_password_hash VARCHAR(255) COMMENT 'Security: Must store a secure hash, not plain text password.',
    
    -- Bulk SMS Service Configuration (for critical alerts/reminders)
    sms_api_url VARCHAR(255) COMMENT 'The endpoint URL for the SMS gateway API.',
    sms_username VARCHAR(150),
    sms_password_hash VARCHAR(255) COMMENT 'Security: Must store a secure hash, not plain text password.',

    CONSTRAINT CHK_Singleton CHECK (setting_id = 1) -- Enforces only one row for global settings
) COMMENT='Global system configurations and credentials for external services.';

-- Development Team Information (For Project Presentation)
CREATE TABLE DevelopmentTeam (
    developer_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    role VARCHAR(100) NOT NULL COMMENT 'e.g., Lead Developer, Database Engineer, UI Designer.',
    student_id VARCHAR(50) COMMENT 'Optional: Links to the Students table if the developer is a registered student.',
    contact_info VARCHAR(255) COMMENT 'Email or portfolio link for presentation.',
    project_contribution TEXT COMMENT 'A short description of the developer''s work.',

    FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE SET NULL
) COMMENT='Metadata about the student development team for project attribution.';

-- ===========================================================================================
-- SAMPLE DATA FOR TESTING
-- ===========================================================================================

-- Insert sample campuses
INSERT INTO Campuses (campus_name, location) VALUES 
('Main Campus', 'Kampala, Uganda'),
('North Campus', 'Gulu, Uganda'),
('West Campus', 'Mbarara, Uganda');

-- Insert sample faculties
INSERT INTO Faculties (campus_id, faculty_name) VALUES 
(1, 'Faculty of Engineering'),
(1, 'Faculty of Business'),
(1, 'Faculty of Medicine'),
(2, 'Faculty of Agriculture'),
(3, 'Faculty of Education');

-- Insert sample departments
INSERT INTO Departments (faculty_id, dept_name) VALUES 
(1, 'Computer Science'),
(1, 'Civil Engineering'),
(1, 'Electrical Engineering'),
(2, 'Business Administration'),
(2, 'Accounting'),
(3, 'Medicine'),
(3, 'Nursing');

-- Insert sample courses
INSERT INTO Courses (dept_id, course_code, course_title) VALUES 
(1, 'CS101', 'Bachelor of Computer Science'),
(1, 'CS102', 'Master of Computer Science'),
(2, 'CE101', 'Bachelor of Civil Engineering'),
(4, 'BA101', 'Bachelor of Business Administration'),
(5, 'ACC101', 'Bachelor of Accounting');

-- Insert sample intakes
INSERT INTO Intakes (cycle_name, intake_year, start_date) VALUES 
('August', 2024, '2024-08-01'),
('January', 2025, '2025-01-01'),
('August', 2025, '2025-08-01');

-- Insert sample admin user
INSERT INTO Users (user_id, password_hash, user_role) VALUES 
('ADMIN001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN');

INSERT INTO Staff (staff_id, first_name, last_name, email) VALUES 
('ADMIN001', 'System', 'Administrator', 'admin@school.edu');

-- Insert sample students
INSERT INTO Users (user_id, password_hash, user_role) VALUES 
('ST001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'STUDENT'),
('ST002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'STUDENT'),
('ST003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'STUDENT');

INSERT INTO Students (student_id, first_name, last_name, email, phone_number, general_cgpa, current_year_level, intake_id, campus_id, faculty_id, dept_id, current_course_id) VALUES 
('ST001', 'John', 'Doe', 'john.doe@student.edu', '256701234567', 3.50, 2, 1, 1, 1, 1, 1),
('ST002', 'Jane', 'Smith', 'jane.smith@student.edu', '256701234568', 3.75, 3, 1, 1, 1, 1, 1),
('ST003', 'Mike', 'Johnson', 'mike.johnson@student.edu', '256701234569', 3.25, 2, 1, 1, 2, 4, 4);

-- Insert sample school settings
INSERT INTO SchoolSettings (school_name, school_motto, academic_year, contact_email) VALUES 
('Uganda University', 'Excellence in Education', 2025, 'info@university.edu');

-- Insert sample development team
INSERT INTO DevelopmentTeam (name, role, contact_info, project_contribution) VALUES 
('Development Team', 'Full Stack Developers', 'team@university.edu', 'Complete Student Vote Management System development');
