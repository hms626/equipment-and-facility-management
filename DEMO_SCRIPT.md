# EFMS System Demonstration Script

## Overview
**System Name:** Equipment and Facility Management System (EFMS)  
**Institution:** FEU Roosevelt Marikina  
**Purpose:** Comprehensive booking and management system for equipment, facilities, and events

---

## Pre-Demo Checklist

### Technical Setup
- [ ] System is running and accessible
- [ ] Database is populated with sample data
- [ ] Test accounts are ready for all roles (Admin, Faculty, Student)
- [ ] Email service is configured (for OTP and notifications)
- [ ] Sample equipment and facilities are added
- [ ] Sample bookings exist (pending, approved, completed)
- [ ] Browser is ready with multiple tabs for role switching

### Test Accounts (Prepare beforehand)
- **Admin:** `A2023029003@feuroosevelt.edu.ph` / [password]
- **Faculty:** [faculty account] / [password]
- **Student:** [student account] / [password]

### Demo Data
- At least 5-10 equipment items (mix of Basic and Advanced types)
- At least 3-5 facilities
- 2-3 upcoming events
- Sample bookings in various states

---

## Demo Flow (Total Time: 30-45 minutes)

### 1. INTRODUCTION & SYSTEM OVERVIEW (2 minutes)

**Talking Points:**
- "Welcome to the EFMS demonstration. This system streamlines equipment and facility management for FEU Roosevelt Marikina."
- "The system serves three main user roles: Administrators, Faculty, and Students."
- "Key features include: Equipment booking, Facility reservation, Event management, Walk-in bookings, Automated notifications, and Comprehensive reporting."

**What to Show:**
- Landing page (if available)
- System logo and branding
- Brief mention of security features

---
a
### 2. LOGIN & SECURITY FEATURES (3-4 minutes)

**Talking Points:**
- "The system implements multi-layered security including OTP verification, account lockout protection, and role-based access control."

**Steps to Demonstrate:**

1. **Navigate to Login Page**
   - Show login interface
   - Highlight username format: `AccessID@feuroosevelt.edu.ph`

2. **Login Attempt with Wrong Password**
   - Show error handling
   - Mention: "System tracks failed attempts and locks accounts after multiple failures"

3. **Successful Login with OTP Verification**
   - Enter correct credentials
   - Show OTP email notification
   - Enter OTP code
   - **Highlight:** "Two-factor authentication ensures account security"

4. **Show Security Features**
   - Mention: Account lockout after failed attempts
   - IP tracking and login history
   - Session management

**Key Features to Highlight:**
- ✅ OTP email verification
- ✅ Failed login attempt tracking
- ✅ Account lockout protection
- ✅ Secure session management

---

### 3. ADMIN DASHBOARD (5-6 minutes)

**Talking Points:**
- "Administrators have full system oversight and management capabilities."

**Steps to Demonstrate:**

1. **Dashboard Overview**
   - Show statistics cards:
     - Total Equipment
     - Total Facilities
     - Pending Bookings
     - Active Bookings
     - Upcoming Events
   - **Highlight:** "Real-time dashboard provides instant system overview"

2. **Navigation Menu**
   - Show sidebar navigation:
     - Dashboard
     - Bookings (Walk-in, Equipment, Facility)
     - Facilities Management
     - Equipment Management
     - Maintenance
     - Events
     - Users
     - Reports
     - Logs

3. **Quick Stats**
   - Point out pending approvals count
   - Show recent activity feed (if available)

**Key Features to Highlight:**
- ✅ Comprehensive dashboard with key metrics
- ✅ Quick access to all system modules
- ✅ Real-time status updates

---

### 4. EQUIPMENT MANAGEMENT (4-5 minutes)

**Talking Points:**
- "Admins can manage the entire equipment inventory, including adding, editing, and tracking equipment status."

**Steps to Demonstrate:**

1. **Navigate to Equipment Page**
   - Show equipment list/grid view
   - Show filters (if available): Type, Status, Category

2. **View Equipment Details**
   - Click on an equipment item
   - Show details:
     - Name, Description
     - Equipment Type (Basic/Advanced)
     - Quantity/Stock
     - Status
     - Images
   - **Highlight:** "Equipment can be categorized as Basic (auto-approved) or Advanced (requires faculty approval)"

3. **Add New Equipment** (Optional - if time permits)
   - Click "Add Equipment"
   - Fill form:
     - Name, Description
     - Equipment Type
     - Quantity
     - Upload image
   - **Highlight:** "Easy equipment registration with image upload"

4. **Edit Equipment**
   - Show edit functionality
   - Update quantity or status
   - **Highlight:** "Real-time stock tracking"

**Key Features to Highlight:**
- ✅ Equipment categorization (Basic/Advanced)
- ✅ Stock quantity management
- ✅ Image upload support
- ✅ Status tracking (Available, Maintenance, etc.)

---

### 5. FACILITY MANAGEMENT (3-4 minutes)

**Talking Points:**
- "Facilities can be managed similarly to equipment, with availability tracking and booking management."

**Steps to Demonstrate:**

1. **Navigate to Facilities Page**
   - Show facilities list
   - Show facility cards with images

2. **View Facility Details**
   - Show facility information:
     - Name, Description
     - Capacity
     - Amenities
     - Availability status
   - **Highlight:** "Facilities support both single-day and multi-day bookings"

3. **Facility Calendar/Booking View** (if available)
   - Show booking calendar
   - Point out booked dates

**Key Features to Highlight:**
- ✅ Facility availability tracking
- ✅ Multi-day booking support
- ✅ Visual calendar representation

---

### 6. BOOKING MANAGEMENT - ADMIN VIEW (5-6 minutes)

**Talking Points:**
- "Admins can view, approve, reject, and manage all bookings across the system."

**Steps to Demonstrate:**

1. **Navigate to Equipment Bookings**
   - Show booking list with filters:
     - Status (Pending, Approved, Rejected, Completed)
     - Date range
     - Equipment type
   - **Highlight:** "Comprehensive filtering for easy management"

2. **View Booking Details**
   - Click on a pending booking
   - Show booking information:
     - User details
     - Equipment/Facility
     - Date and time
     - Purpose
     - Quantity
     - Status
   - **Highlight:** "Complete booking context for informed decisions"

3. **Approve a Booking**
   - Select a pending booking
   - Click "Approve"
   - Show status change
   - **Mention:** "Approval triggers email notification to user"

4. **Reject a Booking**
   - Show rejection option
   - **Mention:** "Rejection includes reason tracking"

5. **Walk-in Bookings Tab**
   - Navigate to Walk-in Bookings
   - Show active walk-in bookings
   - **Highlight:** "Walk-in bookings are processed in real-time at the counter"
   - Show: Status tracking (Walk-in, Borrowed, Returned)

**Key Features to Highlight:**
- ✅ Bulk approval/rejection
- ✅ Email notifications on status change
- ✅ Booking history tracking
- ✅ Walk-in booking support

---

### 7. STUDENT PERSPECTIVE - BOOKING FLOW (6-7 minutes)

**Talking Points:**
- "Students can easily browse and book equipment and facilities with an intuitive interface."

**Steps to Demonstrate:**

1. **Switch to Student Account**
   - Logout from admin
   - Login as student
   - Show student dashboard

2. **Student Dashboard**
   - Show student-specific view:
     - My Bookings summary
     - Upcoming events (filtered by department/program)
     - Quick stats
   - **Highlight:** "Personalized dashboard for each user"

3. **Browse Equipment**
   - Navigate to Equipment page
   - Show equipment browsing:
     - Grid/list view
     - Search functionality
     - Filter by type
   - **Highlight:** "Easy discovery of available equipment"

4. **Make Equipment Booking**
   - Click on an equipment item
   - Show booking modal/form:
     - Select booking type (Single-day or Range)
     - Select date(s)
     - Select time range
     - Enter quantity
     - Enter purpose
     - For Advanced equipment: Select faculty for approval
   - **Highlight:** "Intuitive booking interface with real-time availability"
   - Submit booking
   - Show confirmation message
   - **Mention:** "Confirmation email sent automatically"

5. **View My Bookings**
   - Navigate to "My Bookings"
   - Show booking list:
     - Status badges (Pending, Approved, Rejected)
     - Booking details
     - Actions (View, Cancel if allowed)
   - **Highlight:** "Students can track all their bookings in one place"

6. **Facility Booking** (Similar flow)
   - Navigate to Facilities
   - Show facility booking process
   - **Highlight:** "Same intuitive process for facilities"

**Key Features to Highlight:**
- ✅ User-friendly booking interface
- ✅ Real-time availability checking
- ✅ Single-day and multi-day booking options
- ✅ Automatic email confirmations
- ✅ Booking status tracking

**Restrictions to Mention:**
- Students: 1-hour advance notice, 10-hour max per day, 7-day advance booking
- Advanced equipment requires faculty approval

---

### 8. FACULTY PERSPECTIVE - APPROVAL & BOOKING (5-6 minutes)

**Talking Points:**
- "Faculty members can approve student requests and make their own bookings with priority."

**Steps to Demonstrate:**

1. **Switch to Faculty Account**
   - Logout from student
   - Login as faculty
   - Show faculty dashboard

2. **Faculty Dashboard**
   - Show faculty-specific view:
     - Pending approval requests
     - My bookings
     - Quick stats
   - **Highlight:** "Faculty dashboard highlights approval requests"

3. **Approval Requests**
   - Navigate to "Approval Requests"
   - Show list of pending student requests
   - Click on a request:
     - Show student details
     - Show equipment/facility details
     - Show booking details
     - Show purpose
   - **Actions:**
     - Approve request
     - Reject request (with reason)
   - **Highlight:** "Streamlined approval workflow"

4. **Faculty Equipment Booking**
   - Navigate to Equipment
   - Make a booking
   - **Highlight:** "Faculty bookings are auto-approved and prioritized"
   - Show: 30-minute advance notice, 7-day advance booking limit

**Key Features to Highlight:**
- ✅ Dedicated approval interface
- ✅ Auto-approved faculty bookings
- ✅ Priority booking for faculty
- ✅ Shorter advance notice (30 minutes vs 1 hour for students)

---

### 9. EVENTS MANAGEMENT (3-4 minutes)

**Talking Points:**
- "The system supports event management with equipment allocation and scheduling."

**Steps to Demonstrate:**

1. **Navigate to Events (Admin)**
   - Show events list
   - Show event types: Academic, Non-Academic

2. **View/Create Event**
   - Show event creation form (or view existing):
     - Event name, description
     - Date(s) and time
     - Event type
     - Grade level, Department, Program filters
     - Image upload
     - Equipment allocation
   - **Highlight:** "Events can allocate equipment automatically"

3. **Event Equipment Allocation**
   - Show equipment assignment for events
   - **Highlight:** "Equipment allocated to events is reserved and unavailable for regular bookings"

4. **Student/Faculty Event View**
   - Switch to student view
   - Show events visible to students
   - **Highlight:** "Events are filtered by department/program/grade level"

**Key Features to Highlight:**
- ✅ Event scheduling
- ✅ Equipment allocation for events
- ✅ Access control (department/program/grade level)
- ✅ Event visibility filtering

---

### 10. WALK-IN BOOKINGS (3-4 minutes)

**Talking Points:**
- "For immediate needs, the system supports walk-in bookings processed at the counter."

**Steps to Demonstrate:**

1. **Navigate to Walk-in Bookings (Admin)**
   - Show walk-in booking interface
   - Show active walk-in bookings

2. **Create Walk-in Booking**
   - Click "New Walk-in Booking"
   - Fill form:
     - Select user (or enter walk-in details)
     - Select equipment/facility
     - Select date and time
     - Enter quantity
   - **Highlight:** "Instant booking for immediate needs"
   - Save booking
   - Show status: "Walk-in" → "Borrowed" → "Returned"

3. **Process Return**
   - Show return functionality
   - Update status to "Returned"
   - **Highlight:** "Complete lifecycle tracking"

**Key Features to Highlight:**
- ✅ Real-time walk-in booking
- ✅ Status tracking (Walk-in → Borrowed → Returned)
- ✅ Counter-friendly interface

---

### 11. REPORTS & ANALYTICS (3-4 minutes)

**Talking Points:**
- "The system provides comprehensive reporting and analytics for data-driven decisions."

**Steps to Demonstrate:**

1. **Navigate to Reports**
   - Show reports dashboard
   - Show available report types:
     - Booking reports
     - Equipment utilization
     - Facility usage
     - User activity
     - Maintenance reports

2. **Generate a Report**
   - Select report type (e.g., Equipment Utilization)
   - Set date range
   - Apply filters
   - Generate report
   - Show report output (table/chart)
   - **Highlight:** "Exportable reports for analysis"

3. **Show Analytics** (if available)
   - Show charts/graphs
   - Show trends
   - **Highlight:** "Visual analytics for quick insights"

**Key Features to Highlight:**
- ✅ Multiple report types
- ✅ Date range filtering
- ✅ Export capabilities (CSV, PDF if available)
- ✅ Visual analytics

---

### 12. MAINTENANCE MANAGEMENT (2-3 minutes)

**Talking Points:**
- "Equipment maintenance is tracked to ensure availability and prevent issues."

**Steps to Demonstrate:**

1. **Navigate to Maintenance**
   - Show maintenance dashboard
   - Show equipment under maintenance

2. **Add Maintenance Record**
   - Select equipment
   - Enter maintenance details:
     - Type (Preventive, Corrective, etc.)
     - Date
     - Description
     - Status
   - **Highlight:** "Maintenance records keep equipment status updated"

3. **Show Maintenance Impact**
   - Show how maintenance affects availability
   - **Highlight:** "Equipment under maintenance is automatically unavailable for booking"

**Key Features to Highlight:**
- ✅ Maintenance tracking
- ✅ Automatic availability updates
- ✅ Maintenance history

---

### 13. USER MANAGEMENT (2-3 minutes)

**Talking Points:**
- "Admins can manage all system users efficiently."

**Steps to Demonstrate:**

1. **Navigate to Users**
   - Show users list
   - Show filters: Role, Department, Status

2. **User Operations**
   - Show user details view
   - Show: Add user, Edit user, Deactivate user
   - **Highlight:** "Bulk user import via CSV"

3. **User Import** (if time permits)
   - Show import template
   - **Mention:** "CSV import for bulk user creation"

**Key Features to Highlight:**
- ✅ User role management
- ✅ Bulk import capability
- ✅ Account status management

---

### 14. SYSTEM LOGS & AUDIT TRAIL (1-2 minutes)

**Talking Points:**
- "The system maintains comprehensive logs for security and auditing."

**Steps to Demonstrate:**

1. **Navigate to Logs**
   - Show logs interface
   - Show log types:
     - Login attempts
     - Security events
     - System errors
     - Booking actions

2. **View Log Details**
   - Show log entry details:
     - Timestamp
     - User
     - Action
     - IP address
   - **Highlight:** "Complete audit trail for security and compliance"

**Key Features to Highlight:**
- ✅ Comprehensive logging
- ✅ Security event tracking
- ✅ Audit trail

---

### 15. SETTINGS & CONFIGURATION (1-2 minutes)

**Talking Points:**
- "System settings can be configured to meet institutional needs."

**Steps to Demonstrate:**

1. **Navigate to Settings** (Admin or User)
   - Show settings page
   - Show configurable options:
     - Email settings
     - Booking restrictions
     - System preferences
   - **Mention:** "Settings can be customized per institution"

---

## KEY SELLING POINTS TO EMPHASIZE

### 1. User Experience
- ✅ Intuitive, modern interface
- ✅ Mobile-responsive design
- ✅ Real-time availability checking
- ✅ Automated email notifications

### 2. Security
- ✅ OTP two-factor authentication
- ✅ Account lockout protection
- ✅ Role-based access control
- ✅ Comprehensive audit logging

### 3. Efficiency
- ✅ Automated approval workflows
- ✅ Real-time booking management
- ✅ Bulk operations support
- ✅ Quick walk-in booking processing

### 4. Flexibility
- ✅ Multiple booking types (single-day, multi-day)
- ✅ Equipment categorization (Basic/Advanced)
- ✅ Event-based equipment allocation
- ✅ Customizable restrictions

### 5. Reporting & Analytics
- ✅ Comprehensive reporting
- ✅ Data export capabilities
- ✅ Visual analytics
- ✅ Historical data tracking

### 6. Maintenance & Support
- ✅ Equipment maintenance tracking
- ✅ Status management
- ✅ User management tools
- ✅ System logs for troubleshooting

---

## COMMON QUESTIONS & ANSWERS

### Q: How does the approval process work?
**A:** Basic equipment is auto-approved. Advanced equipment requires faculty approval. Faculty bookings are auto-approved with priority.

### Q: What happens if equipment is damaged or lost?
**A:** Admins can mark equipment as damaged or lost, which automatically reduces available stock. Maintenance records track equipment status.

### Q: Can students book facilities?
**A:** Yes, students can book facilities but require faculty approval for the booking.

### Q: How far in advance can users book?
**A:** Faculty can book up to 7 days in advance. Students can also book up to 7 days in advance for facilities. Equipment booking advance limits vary by role.

### Q: What is the advance notice requirement?
**A:** Faculty need 30 minutes advance notice. Students need 1 hour advance notice for same-day bookings.

### Q: How does walk-in booking work?
**A:** Admins can create instant bookings at the counter. These are tracked separately and can be marked as borrowed and returned in real-time.

### Q: Can the system handle events?
**A:** Yes, the system supports event management with equipment allocation. Events can reserve equipment for specific dates, making it unavailable for regular bookings.

### Q: What reporting capabilities are available?
**A:** The system provides various reports including booking reports, equipment utilization, facility usage, and user activity reports. Reports can be filtered by date range and exported.

### Q: How secure is the system?
**A:** The system implements OTP verification, account lockout protection, IP tracking, and comprehensive audit logging. All actions are logged for security and compliance.

### Q: Can users import data in bulk?
**A:** Yes, admins can import users via CSV template. Equipment and facilities can also be managed in bulk.

---

## DEMO TIPS

1. **Prepare Test Data:** Ensure you have realistic test data before the demo
2. **Practice Flow:** Rehearse the demo flow to ensure smooth transitions
3. **Have Backup Plans:** Prepare alternative scenarios if something doesn't work
4. **Time Management:** Keep track of time - prioritize core features
5. **Engage Audience:** Ask if they have questions throughout, not just at the end
6. **Highlight Benefits:** Focus on how features solve real problems
7. **Show Restrictions:** Demonstrate that the system enforces booking rules
8. **Email Notifications:** If possible, show actual email notifications
9. **Mobile View:** If time permits, show mobile responsiveness
10. **Real Scenarios:** Use realistic booking scenarios that resonate with the audience

---

## POST-DEMO DISCUSSION POINTS

1. **Customization:** Discuss how the system can be customized for specific needs
2. **Integration:** Discuss potential integrations (calendar systems, student information systems)
3. **Training:** Offer training sessions for administrators and users
4. **Support:** Discuss ongoing support and maintenance
5. **Future Enhancements:** Discuss roadmap and potential feature additions
6. **Deployment:** Discuss deployment options and requirements

---

## DEMO CLOSING

**Talking Points:**
- "Thank you for your time. The EFMS system provides a comprehensive solution for equipment and facility management."
- "Key benefits: Streamlined booking process, Automated workflows, Security and compliance, Comprehensive reporting, User-friendly interface"
- "We're happy to answer any questions and discuss how this system can meet your specific needs."
- "Next steps: [Schedule follow-up, Provide access for testing, Discuss implementation timeline]"

---

## APPENDIX: Quick Reference

### User Roles & Capabilities

| Feature | Admin | Faculty | Student |
|---------|-------|---------|---------|
| View Equipment | ✅ | ✅ | ✅ |
| Book Equipment | ✅ | ✅ | ✅ |
| Approve Bookings | ✅ | ✅ (Student requests) | ❌ |
| Manage Equipment | ✅ | ❌ | ❌ |
| Manage Facilities | ✅ | ❌ | ❌ |
| View Reports | ✅ | Limited | ❌ |
| Manage Users | ✅ | ❌ | ❌ |
| Walk-in Bookings | ✅ | ❌ | ❌ |
| Events Management | ✅ | View | View (filtered) |

### Booking Restrictions Summary

**Faculty:**
- Advance booking: 7 days
- Advance notice: 30 minutes
- Time window: 7:30 AM - 5:30 PM
- Auto-approved

**Students:**
- Advance booking: 7 days (facilities)
- Advance notice: 1 hour
- Time window: 7:30 AM - 5:30 PM
- Max duration: 10 hours/day (equipment)
- Requires approval for Advanced equipment

---

**End of Demo Script**

