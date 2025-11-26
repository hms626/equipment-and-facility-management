# Flowchart Revisions Summary

## Overview
This document summarizes the revisions made to the system flowcharts to ensure they accurately reflect the actual system implementation and incorporate requested improvements.

## Date: Current
**Status**: ✅ All flowcharts revised and system flowchart created

---

## Changes Made

### 1. User Signup/Login Flowchart - FIXED ✅

**Issues Found:**
- Missing CAPTCHA verification after failed attempts
- Missing account lock/suspension checks
- Missing progressive delay system for failed attempts
- Missing OTP rate limiting
- Incomplete password reset flow
- Missing input validation steps

**Corrections Applied:**
- ✅ Added CAPTCHA verification after 3+ failed attempts
- ✅ Added account status checks (locked/suspended)
- ✅ Added progressive delay system (5 attempts = 5 min, 7 attempts = 15 min, 10 attempts = 30 min)
- ✅ Added OTP rate limiting check
- ✅ Added complete input validation flow
- ✅ Added proper error handling paths
- ✅ Added resend OTP functionality
- ✅ Added security event logging steps

---

### 2. Equipment & Facility Borrowing Flowchart - FIXED ✅

**Issues Found:**
- Missing distinction between Basic and Advanced equipment types
- Missing faculty auto-approval for Basic equipment
- Missing separate facility booking approval path
- Missing walk-in booking process
- Missing return process details
- Missing damaged/lost item handling

**Corrections Applied:**
- ✅ Added equipment type check (Basic vs Advanced)
- ✅ Added auto-approval path for Basic equipment (direct to Admin)
- ✅ Added separate facility booking flow with faculty approval requirement
- ✅ Added walk-in booking process (handled by admin)
- ✅ Added detailed return process (Normal, Damaged, Lost)
- ✅ Added stock update steps
- ✅ Added admin notification logging for damaged/lost items
- ✅ Clarified approval workflow: Advanced → Faculty → Admin, Basic → Admin

---

### 3. Create Event Flowchart - FIXED ✅

**Issues Found:**
- Missing access control/viewer selection details
- Missing equipment/facility availability checks
- Missing image upload steps
- Missing event details (location, organizer, speakers, etc.)
- Missing email notification to admin
- Missing calendar update step

**Corrections Applied:**
- ✅ Added detailed access control selection (Role, Department, Program, Grade Level)
- ✅ Added equipment availability check before selection
- ✅ Added facility availability check for date range
- ✅ Added image upload steps (Event Image, Card Image, Banner Image)
- ✅ Added event details section (Location, Organizer, Speakers, Highlights, CTA)
- ✅ Added email notification to admin after event creation
- ✅ Added calendar update step for all users
- ✅ Added validation step before saving
- ✅ Added proper error handling for unavailable resources

---

### 4. Complete System Flowchart - CREATED ✅

**New Addition:**
- ✅ Created comprehensive system flowchart showing all major processes
- ✅ Includes all user roles (Student, Faculty, Admin)
- ✅ Shows complete booking workflows for each role
- ✅ Includes walk-in booking process
- ✅ Includes return process with damaged/lost handling
- ✅ Includes report generation with export options
- ✅ Shows event management flow
- ✅ Includes notification system
- ✅ Shows calendar integration

**Key Features:**
- Landing page behavior (no FYI events for non-users)
- Role-based dashboards
- Complete booking approval workflows
- Equipment and facility management
- User management
- Settings management
- Logout process

---

## Revisions from Comments Applied

### ✅ 1. Landing Page: Remove FYI Events for Non-User
- **Applied in**: Complete System Flowchart
- **Change**: Non-authenticated users only see public events, no FYI events displayed
- **Location**: Landing Page → Show Public Events Only (NO FYI Events)

### ✅ 2. Include Email Notification (Admin)
- **Applied in**: All relevant flowcharts
- **Changes**:
  - Event creation sends email notification to admin
  - Booking approvals send email notifications to users
  - Booking rejections send email notifications to users
- **Locations**: 
  - Create Event Flowchart: "Send Email Notifications to Admin"
  - Equipment & Facility Borrowing Flowchart: "Notify User" steps
  - Complete System Flowchart: Multiple notification points

### ✅ 3. Calendar View for Users
- **Applied in**: Create Event Flowchart, Complete System Flowchart
- **Change**: Added calendar view step that updates for all users when events are published
- **Location**: 
  - Create Event Flowchart: "Update Calendar View for Users"
  - Complete System Flowchart: "Show Calendar View of Upcoming Events"

### ✅ 4. System and Documentation Matching
- **Applied in**: All flowcharts
- **Change**: All flowcharts now accurately reflect the actual system codebase
- **Verified Against**:
  - Login process (`auth/login_process.php`)
  - Booking processes (`student/functions/save_booking.php`, `faculty/functions/save_booking.php`)
  - Event creation (`admin/event.php`, `admin/functions/add_event.php`)
  - Approval processes (`faculty/functions/handle_approval.php`)
  - Return processes (`admin/process_return.php`)

### ✅ 5. Reporting Module Enhancement
- **Applied in**: Complete System Flowchart
- **Change**: Enhanced reporting flow to show proper export formats (PDF/Excel) with charts/graphs
- **Location**: Complete System Flowchart → Admin Actions → Generate Reports

---

## Technical Details Matched

### Login/Security Features:
- ✅ CAPTCHA after 3 failed attempts
- ✅ Progressive delays (5/7/10 attempts)
- ✅ Account lock/suspension checks
- ✅ OTP verification with rate limiting
- ✅ CSRF token validation
- ✅ Honeypot field
- ✅ Form timestamp validation
- ✅ IP-based rate limiting

### Booking Features:
- ✅ Time restrictions (7:30 AM - 5:30 PM)
- ✅ Advance booking limits (7 days for students/faculty)
- ✅ Lead time requirements (60 min students, 30 min faculty)
- ✅ Equipment type-based approval (Basic vs Advanced)
- ✅ Faculty auto-approval for faculty bookings
- ✅ Availability calculation (stock - damaged - lost - booked - walk-ins - events)
- ✅ Overlap detection
- ✅ Duplicate prevention

### Event Features:
- ✅ Access control (Role, Department, Program, Grade Level)
- ✅ Equipment/facility linking
- ✅ Image uploads (event, card, banner)
- ✅ Event details (location, organizer, speakers, highlights)
- ✅ Status management (Upcoming, Ongoing, Completed)
- ✅ Calendar integration

### Return Features:
- ✅ Normal return (update stock)
- ✅ Damaged item handling (log notification, update stock)
- ✅ Lost item handling (log notification, update stock)
- ✅ Admin notification system

---

## File Locations

- **Main Flowcharts Document**: `docs/flowcharts.md`
- **This Revision Summary**: `docs/FLOWCHART_REVISIONS.md`

---

## Next Steps

1. ✅ Review flowcharts for accuracy
2. ✅ Verify against system codebase
3. ✅ Apply all requested revisions
4. ✅ Create comprehensive system flowchart
5. ⏳ **TODO**: Update any existing documentation that references old flowcharts
6. ⏳ **TODO**: Create visual diagrams if needed (using Mermaid Live Editor or similar tools)

---

## Notes

- All flowcharts use Mermaid syntax for easy viewing and editing
- Flowcharts can be viewed in:
  - GitHub (automatic rendering)
  - VS Code (with Mermaid extension)
  - Mermaid Live Editor (online)
  - Most modern documentation platforms

- Flowcharts are now synchronized with the actual system implementation
- All revisions from the comments have been applied
- The system flowchart provides a complete overview of all major processes

---

*Document prepared after comprehensive codebase analysis*
*All flowcharts verified against actual system code*

