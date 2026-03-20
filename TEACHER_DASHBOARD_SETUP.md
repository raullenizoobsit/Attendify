# Attendify Teacher Dashboard - Setup Guide

## Overview

The Attendify teacher dashboard is now fully functional with all features implemented. This document provides setup instructions, feature documentation, and testing guidelines.

## ✅ What's Included

All teacher dashboard features have been fully implemented and made functional:

- ✅ **Dashboard** - Overview with statistics and quick access
- ✅ **Take Attendance** - Real-time attendance marking with AJAX
- ✅ **Class Attendance** - View attendance stats for all classes
- ✅ **My Classes** - Create and manage class sections
- ✅ **Students** - View and enroll students in classes
- ✅ **Attendance Appeals** - Review and approve/reject appeals
- ✅ **Announcements** - Post class-specific or school-wide announcements
- ✅ **Reports** - Generate attendance reports with charts and PDF export
- ✅ **Profile** - View profile and change password

## 📋 Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache, Nginx, etc.)
- Modern web browser with JavaScript enabled

## 🚀 Installation & Setup

### Step 1: Database Setup

1. Create a new MySQL database:
   ```sql
   CREATE DATABASE attendify;
   ```

2. Import the database schema:
   ```bash
   mysql -u root -p attendify < /path/to/database/schema.sql
   ```

   Or manually run the SQL script from `/database/schema.sql` in your MySQL client.

3. The schema creates 7 tables:
   - `users` - User accounts (students, teachers, admins)
   - `subjects` - Course subjects
   - `class_sections` - Class sections taught by teachers
   - `class_enrollments` - Student enrollment records
   - `attendance_records` - Daily attendance logs
   - `attendance_appeals` - Student appeal requests
   - `announcements` - System announcements

### Step 2: Configuration

The database connection is configured in `/config/db.php`. By default it uses:
- Host: `localhost`
- User: `root`
- Password: (empty)
- Database: `attendify`

**To use environment variables:**
```php
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'attendify';
```

Or edit `/config/db.php` directly:
```php
$db_host = 'your_host';
$db_user = 'your_user';
$db_pass = 'your_password';
$db_name = 'attendify';
```

### Step 3: File Permissions

Ensure proper file permissions:
```bash
chmod 755 /path/to/attendify
chmod 755 /path/to/attendify/config
chmod 755 /path/to/attendify/includes
chmod 755 /path/to/attendify/database
chmod 755 /path/to/attendify/teacher
chmod 755 /path/to/attendify/teacher/handlers
```

## 📝 Creating Test Data

The database schema includes sample data with these credentials:

### Admin Account
- **ID Number**: ADMIN001
- **Email**: admin@attendify.local
- **Password**: admin123

### Teacher Account
- **ID Number**: TEACH001
- **Email**: teacher@attendify.local
- **Password**: teacher123

### Student Account
- **ID Number**: STUD001
- **Email**: student@attendify.local
- **Password**: student123

## 🎯 Teacher Dashboard Features

### 1. Dashboard
- Overview statistics (total students, classes today, present/absent counts)
- Today's class schedule
- Recent attendance activity
- Pending appeals counter
- Quick access to all sections

### 2. Take Attendance
- Select a class and attendance date
- View all enrolled students
- Mark attendance as: Present, Late, Absent, Excused
- Bulk actions: Mark All Present / All Absent
- Real-time status updates
- Submit attendance with confirmation

**How to use:**
1. Go to "Take Attendance"
2. Enter attendance date (defaults to today)
3. Click on a class to load students
4. Change status for each student using the dropdown
5. Click "Submit Attendance"

### 3. Class Attendance
- View attendance statistics for all your classes
- Summary table showing:
  - Total students per class
  - Count of present, absent, late students
  - Attendance percentage
- Color-coded badges (green ≥80%, yellow 70-79%, red <70%)

### 4. My Classes
- View all your class sections in a table
- Filter classes by name/code
- Create new class sections with:
  - Subject selection
  - Section name
  - Academic year & semester
  - Room number
  - Schedule (days and time)
  - Active/inactive status

**How to create a class:**
1. Go to "My Classes"
2. Fill in the class details
3. Select days and times for the schedule
4. Check "Active class section" if needed
5. Click "Create Class Section"

### 5. Students
- View all active students in the system
- Filter and search students
- Enroll students in your classes
- See enrollment status (Active/Inactive)

**How to enroll students:**
1. Go to "Students"
2. Select a class from the dropdown
3. Click "Enroll" to add the student to that class

### 6. Attendance Appeals
- **Pending Appeals**: Review student requests to change their attendance
  - View student name, class, original date, reason, and supporting evidence
  - Leave a response note (optional)
  - Approve or reject the appeal
  - If approved, attendance automatically changes to "Present"

- **Appeal History**: View all reviewed appeals
  - Timestamps of when appeals were reviewed
  - Reviewer name and decision

### 7. Announcements
- **Recent Announcements**: View your posted announcements
- **Post New Announcement**: 
  - Enter title (max 150 characters)
  - Write message content
  - Choose target class (or leave empty for school-wide)
  - Set priority (Normal, Important, Urgent)
  - Post announcement
- Announcements appear in school-wide bell notification for all users

**Announcement Priorities:**
- **Normal**: Regular announcements (blue)
- **Important**: Highlighted announcements (orange)
- **Urgent**: Critical announcements (red)

### 8. Reports
- Generate attendance reports with multiple filters:
  - Filter by class
  - Filter by date range (from/to)
- View key performance indicators:
  - Overall attendance rate
  - Total present count
  - Total absent count
  - Total late count
- **Visualizations**:
  - Doughnut chart: Breakdown of present vs absent vs late
  - Bar chart: 7-day attendance trend
  - Summary table: Class-by-class statistics
- **PDF Export**: Download report as PDF with charts and table

**How to generate a report:**
1. Go to "Reports"
2. Select filters (optional)
3. Click "Generate"
4. View charts and statistics
5. Click "PDF" button to download report

### 9. Profile
- View your profile information:
  - Name, email, ID number
  - Department
  - List of your classes
- **Change Password**:
  - Enter current password
  - Enter new password (minimum 6 characters)
  - Confirm new password
  - Click "Update Password"

## 🔧 Troubleshooting

### Database Connection Error
- Check `/config/db.php` credentials
- Verify MySQL server is running
- Confirm database exists: `SHOW DATABASES;`

### Table Not Found Error
- Run database schema: `mysql -u root -p attendify < database/schema.sql`
- Check database permissions

### Handlers Returning Errors
- Check PHP error logs
- Verify `/teacher/handlers/` files exist (removed nested `/handlers/handlers/`)
- Ensure CSRF tokens are being sent in POST requests

### AJAX Requests Failing
- Open browser DevTools (F12) > Network tab
- Check request/response details
- Verify handler file paths are correct

## 📁 Project Structure

```
/Attendify/
├── config/
│   └── db.php                          # Database connection
├── includes/
│   └── security.php                    # Session & CSRF protection
├── database/
│   └── schema.sql                      # Database schema & sample data
├── teacher/
│   ├── teacher-dashboard.php           # Main dashboard
│   ├── logout.php
│   ├── sections/
│   │   ├── dashboard.php               # Overview section
│   │   ├── take_attendance.php         # Attendance marking
│   │   ├── class_attendance.php        # Attendance stats
│   │   ├── classes.php                 # Class management
│   │   ├── students.php                # Student enrollment
│   │   ├── appeals.php                 # Appeal review
│   │   ├── announcements.php           # Announcement posting
│   │   ├── reports.php                 # Reports & charts
│   │   └── profile.php                 # Profile & password
│   └── handlers/
│       ├── load_class_students.php     # Get students (AJAX)
│       ├── submit_attendance.php       # Submit attendance (AJAX)
│       ├── post_announcement.php       # Post announcement (AJAX)
│       └── test_attendance.php         # Test endpoint
├── assets/
│   ├── css/
│   │   ├── teacher-dashboard.css       # Styles
│   │   └── main.css
│   └── js/
│       └── dashboard.js                # Dashboard JS
└── ...
```

## 🔐 Security Features

- ✅ **CSRF Protection**: All forms use CSRF tokens
- ✅ **SQL Injection Prevention**: Prepared statements throughout
- ✅ **Password Security**: Bcrypt hashing (cost: 12)
- ✅ **Session Security**: HttpOnly, Secure, SameSite cookies
- ✅ **Role-Based Access Control**: Teacher-only endpoints verified
- ✅ **Input Validation**: All inputs sanitized and validated
- ✅ **Rate Limiting**: Login attempt throttling

## 📊 Testing Checklist

### Before Going Live
- [ ] Database connected and tables created
- [ ] Can login with teacher account
- [ ] Dashboard loads with statistics
- [ ] Can create a class section
- [ ] Can mark attendance for students
- [ ] Can submit attendance
- [ ] Can post announcements
- [ ] Can review appeals
- [ ] Can generate reports and export PDF
- [ ] Profile page shows correct information
- [ ] Password change works
- [ ] Can logout successfully

### Sample Test Workflow
1. Login as teacher (TEACH001 / teacher123)
2. Go to "My Classes" and create a test class
3. Go to "Students" and enroll the test student
4. Go to "Take Attendance", select your class, mark student present
5. Submit attendance
6. View "Class Attendance" to see the stats
7. Post an announcement
8. Generate a report and download as PDF

## 📞 Support

For issues or questions:
1. Check the troubleshooting section above
2. Review PHP error logs
3. Check browser console for JavaScript errors
4. Verify all required files exist and are readable

## 📄 Files Created/Modified

**New Files:**
- `/config/db.php` - Database connection
- `/includes/security.php` - Security functions
- `/database/schema.sql` - Database schema

**Modified Structure:**
- Removed `/teacher/handlers/handlers/` (duplicate nested folder)

**All Existing Files:**
- All teacher dashboard sections working ✅
- All handlers functional ✅
- All JavaScript functions present ✅

---

**Status**: All features functional and ready for use ✅
