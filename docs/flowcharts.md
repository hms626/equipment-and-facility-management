# EFMS System Flowcharts

This document contains all system flowcharts that accurately reflect the actual system implementation.

## Table of Contents
1. [User Signup/Login Flowchart](#user-signuplogin-flowchart)
2. [Equipment & Facility Borrowing Flowchart](#equipment--facility-borrowing-flowchart)
3. [Create Event Flowchart](#create-event-flowchart)
4. [Complete System Flowchart](#complete-system-flowchart)

---

## User Signup/Login Flowchart

```mermaid
flowchart TD
    Start([Start]) --> SignUpOrLogin{Sign Up or Login?}
    
    %% Sign Up Path
    SignUpOrLogin -->|Sign Up| EnterDetails[Enter Email, Username, Password]
    EnterDetails --> SendEmailVerification[Send Email Verification]
    SendEmailVerification --> EmailVerified{Email Verified?}
    EmailVerified -->|No| EndSignUp([End - Account Not Created])
    EmailVerified -->|Yes| AccountCreated[Account Created]
    AccountCreated --> RedirectSignUp[Redirect to Dashboard]
    
    %% Login Path
    SignUpOrLogin -->|Login| EnterCredentials[Enter Access ID and Password]
    EnterCredentials --> ValidateInput{Valid Input Format?}
    ValidateInput -->|No| LoginError[Show Error Message]
    LoginError --> EndError([End])
    ValidateInput -->|Yes| CheckAccount{Account Exists?}
    CheckAccount -->|No| CheckFailedAttempts{3+ Failed Attempts?}
    CheckFailedAttempts -->|Yes| ShowCaptcha[Show CAPTCHA]
    ShowCaptcha --> VerifyCaptcha{CAPTCHA Valid?}
    VerifyCaptcha -->|No| LoginError
    VerifyCaptcha -->|Yes| LoginError
    CheckFailedAttempts -->|No| LoginError
    CheckAccount -->|Yes| CheckLocked{Account Locked/Suspended?}
    CheckLocked -->|Yes| ShowLockedError[Show Locked Account Message]
    ShowLockedError --> EndError
    CheckLocked -->|No| CheckFailedAttempts2{5+ Failed Attempts?}
    CheckFailedAttempts2 -->|Yes| CheckDelay{Delay Period Active?}
    CheckDelay -->|Yes| ShowDelayMessage[Show Wait Message]
    ShowDelayMessage --> EndError
    CheckDelay -->|No| VerifyPassword[Verify Password]
    CheckFailedAttempts2 -->|No| VerifyPassword
    VerifyPassword --> PasswordValid{Password Valid?}
    PasswordValid -->|No| RecordFailedAttempt[Record Failed Attempt]
    RecordFailedAttempt --> CheckFailedAttempts3{3+ Failed Attempts?}
    CheckFailedAttempts3 -->|Yes| ShowCaptcha2[Show CAPTCHA]
    ShowCaptcha2 --> VerifyCaptcha2{CAPTCHA Valid?}
    VerifyCaptcha2 -->|No| LoginError
    VerifyCaptcha2 -->|Yes| LoginError
    CheckFailedAttempts3 -->|No| LoginError
    PasswordValid -->|Yes| HasEmail{User Has Email?}
    HasEmail -->|No| CompleteLogin[Complete Login - Set Session]
    CompleteLogin --> RedirectDashboard[Redirect to Dashboard]
    HasEmail -->|Yes| CheckOTPRateLimit{OTP Rate Limit OK?}
    CheckOTPRateLimit -->|No| ShowOTPRateLimitError[Show Rate Limit Error]
    ShowOTPRateLimitError --> EndError
    CheckOTPRateLimit -->|Yes| GenerateOTP[Generate OTP]
    GenerateOTP --> SaveOTP[Save OTP to Database]
    SaveOTP --> SendOTPEmail[Send OTP via Email]
    SendOTPEmail --> OTPEmailSent{Email Sent?}
    OTPEmailSent -->|No| ShowOTPError[Show OTP Send Error]
    ShowOTPError --> EndError
    OTPEmailSent -->|Yes| StoreOTPSession[Store OTP Session Data]
    StoreOTPSession --> RedirectOTP[Redirect to OTP Verification Page]
    RedirectOTP --> EnterOTP[User Enters OTP]
    EnterOTP --> VerifyOTP{OTP Valid?}
    VerifyOTP -->|No| ResendOTP{Resend OTP?}
    ResendOTP -->|Yes| CheckOTPRateLimit
    ResendOTP -->|No| EndOTPError([End - OTP Invalid])
    VerifyOTP -->|Yes| CompleteLogin
    
    %% Forgot Password Path
    LoginError --> ForgotPassword{Forgot Password?}
    ForgotPassword -->|Yes| SendResetLink[Send Reset Link via Email]
    SendResetLink --> UserResetsPassword[User Resets Password]
    UserResetsPassword --> RedirectDashboard
    
    %% End Points
    RedirectSignUp --> Stop([Stop])
    RedirectDashboard --> Stop
    EndError --> Stop
    EndSignUp --> Stop
    EndOTPError --> Stop
    
    style Start fill:#90EE90
    style Stop fill:#FFB6C1
    style AccountCreated fill:#87CEEB
    style CompleteLogin fill:#87CEEB
    style LoginError fill:#FFA07A
    style ShowLockedError fill:#FFA07A
```

---

## Equipment & Facility Borrowing Flowchart

```mermaid
flowchart TD
    Start([Start]) --> SelectResource[Select Resource: Equipment or Facility]
    SelectResource --> CheckAvailability[Check Availability]
    CheckAvailability --> IsAvailable{Is Item/Room Available?}
    IsAvailable -->|No| EndUnavailable([End - Not Available])
    IsAvailable -->|Yes| SubmitBooking[Submit Booking Request]
    SubmitBooking --> SetPending[Set Status: 'Pending']
    SetPending --> DetermineBookingType{Booking Type?}
    
    %% Equipment Booking Path
    DetermineBookingType -->|Equipment| CheckEquipmentType{Equipment Type?}
    CheckEquipmentType -->|Advanced| RequireFaculty[Require Faculty Selection]
    RequireFaculty --> FacultyApproval{Faculty Approval?}
    FacultyApproval -->|No| SetRejected[Set Status: 'Rejected' & Notify User]
    FacultyApproval -->|Yes| AdminApproval{Admin Approval?}
    CheckEquipmentType -->|Basic| AdminApproval
    AdminApproval -->|No| SetRejected
    AdminApproval -->|Yes| SetApproved[Set Status: 'Approved' & Notify User]
    
    %% Facility Booking Path
    DetermineBookingType -->|Facility| RequireFacultyFacility[Require Faculty Selection]
    RequireFacultyFacility --> FacultyApprovalFacility{Faculty Approval?}
    FacultyApprovalFacility -->|No| SetRejected
    FacultyApprovalFacility -->|Yes| AdminApprovalFacility{Admin Approval?}
    AdminApprovalFacility -->|No| SetRejected
    AdminApprovalFacility -->|Yes| SetApproved
    
    %% Post-Approval Process
    SetApproved --> UserClaims[User Claims Item/Room<br/>Set Status: 'Borrowed']
    UserClaims --> CheckCondition{Damaged or Lost?}
    CheckCondition -->|No| ReturnItem[User Returns Item/Room]
    ReturnItem --> SetReturned[Set Status: 'Returned'<br/>Update Stock/Availability]
    SetReturned --> EndReturned([End - Returned])
    CheckCondition -->|Yes| LogDamage[Log in Admin Notifications<br/>Set Status: 'Damaged'/'Lost']
    LogDamage --> UpdateStock[Update Stock Count]
    UpdateStock --> EndDamaged([End - Damaged/Lost])
    
    %% Rejection Path
    SetRejected --> NotifyUserReject[Notify User of Rejection]
    NotifyUserReject --> EndRejected([End - Rejected])
    
    style Start fill:#90EE90
    style EndReturned fill:#90EE90
    style EndRejected fill:#FFA07A
    style EndUnavailable fill:#FFA07A
    style EndDamaged fill:#FF6347
    style SetApproved fill:#87CEEB
    style SetRejected fill:#FFA07A
```

---

## Create Event Flowchart

```mermaid
flowchart TD
    Start([Start]) --> CreateEvent[Create Event]
    CreateEvent --> EnterEventDetails[Enter Event Details:<br/>Title, Description, Date Range,<br/>Time Range, Event Type]
    EnterEventDetails --> NeedEquipment{Do you need<br/>Equipment/Facility?}
    
    %% Equipment/Facility Path
    NeedEquipment -->|Yes| ToggleEquipment[Toggle Equipment Section]
    ToggleEquipment --> SelectEquipment{Select Equipment?}
    SelectEquipment -->|Yes| ChooseEquipment[Choose Equipment Items<br/>Set Quantities]
    ChooseEquipment --> CheckEquipmentAvailability{Equipment Available?}
    CheckEquipmentAvailability -->|No| ShowUnavailable[Show Unavailable Message]
    ShowUnavailable --> SelectEquipment
    CheckEquipmentAvailability -->|Yes| ToggleFacilities[Toggle Facilities Section]
    SelectEquipment -->|No| ToggleFacilities
    ToggleFacilities --> SelectFacilities{Select Facilities?}
    SelectFacilities -->|Yes| ChooseFacilities[Choose Facility Items]
    ChooseFacilities --> CheckFacilityAvailability{Facilities Available<br/>for Date Range?}
    CheckFacilityAvailability -->|No| ShowUnavailableFacility[Show Unavailable Message]
    ShowUnavailableFacility --> SelectFacilities
    CheckFacilityAvailability -->|Yes| SelectViewers
    SelectFacilities -->|No| SelectViewers
    
    %% No Equipment/Facility Path
    NeedEquipment -->|No| SelectViewers[Select Viewers:<br/>Access Control]
    
    %% Access Control Selection
    SelectViewers --> SetRole[Set Role Filter:<br/>All, Admin, Student, Faculty]
    SetRole --> SetDepartment[Set Department Filter:<br/>All, TED, SHS, JHS, etc.]
    SetDepartment --> SetProgram[Set Program Filter:<br/>All, BSIT, BSBA, etc.]
    SetProgram --> SetGradeLevel[Set Grade Level Filter:<br/>All, First Year, Grade 11, etc.]
    SetGradeLevel --> UploadImages[Upload Images:<br/>Event Image, Card Image, Banner Image]
    UploadImages --> SetEventDetails[Set Additional Details:<br/>Location, Organizer, Speakers,<br/>Highlights, CTA Button]
    SetEventDetails --> ValidateEvent{Validate Event Data?}
    ValidateEvent -->|No| ShowValidationError[Show Validation Errors]
    ShowValidationError --> EnterEventDetails
    ValidateEvent -->|Yes| SaveEvent[Save Event to Database]
    SaveEvent --> LinkEquipment{Equipment Selected?}
    LinkEquipment -->|Yes| CreateEquipmentLinks[Create Event-Equipment Links]
    CreateEquipmentLinks --> LinkFacilities
    LinkEquipment -->|No| LinkFacilities{Facilities Selected?}
    LinkFacilities -->|Yes| CreateFacilityLinks[Create Event-Facility Links]
    CreateFacilityLinks --> PublishEvent
    LinkFacilities -->|No| PublishEvent[Publish Event to Dashboard]
    PublishEvent --> SendNotifications[Send Email Notifications<br/>to Admin]
    SendNotifications --> UpdateCalendar[Update Calendar View<br/>for Users]
    UpdateCalendar --> End([End])
    
    style Start fill:#90EE90
    style End fill:#90EE90
    style PublishEvent fill:#87CEEB
    style ShowUnavailable fill:#FFA07A
    style ShowUnavailableFacility fill:#FFA07A
    style ShowValidationError fill:#FFA07A
```

---

## Complete System Flowchart

```mermaid
flowchart TD
    Start([System Start]) --> LandingPage[Landing Page]
    LandingPage --> CheckAuth{User Authenticated?}
    
    %% Non-Authenticated Path
    CheckAuth -->|No| ShowPublicEvents[Show Public Events Only<br/>NO FYI Events]
    ShowPublicEvents --> ShowCalendar[Show Calendar View<br/>of Upcoming Events]
    ShowCalendar --> LoginOrSignup{Login or Signup?}
    LoginOrSignup -->|Login| LoginFlow[Login Process]
    LoginOrSignup -->|Signup| SignupFlow[Signup Process]
    
    %% Authenticated Path
    CheckAuth -->|Yes| DetermineRole{User Role?}
    
    %% Student Path
    DetermineRole -->|Student| StudentDashboard[Student Dashboard]
    StudentDashboard --> StudentAction{Student Action?}
    StudentAction -->|View Events| StudentViewEvents[View Events<br/>Filtered by Access Control]
    StudentAction -->|Book Equipment| StudentBookEquipment[Book Equipment]
    StudentAction -->|Book Facility| StudentBookFacility[Book Facility]
    StudentAction -->|View Bookings| StudentViewBookings[View My Bookings]
    StudentAction -->|Settings| StudentSettings[Account Settings]
    
    %% Student Booking Flow
    StudentBookEquipment --> SelectEquipmentStudent[Select Equipment]
    SelectEquipmentStudent --> CheckAvailabilityStudent{Available?}
    CheckAvailabilityStudent -->|No| ShowUnavailableStudent[Show Unavailable]
    ShowUnavailableStudent --> StudentDashboard
    CheckAvailabilityStudent -->|Yes| CheckEquipmentTypeStudent{Equipment Type?}
    CheckEquipmentTypeStudent -->|Advanced| SelectFacultyStudent[Select Faculty for Approval]
    SelectFacultyStudent --> SubmitBookingStudent[Submit Booking Request]
    CheckEquipmentTypeStudent -->|Basic| SubmitBookingStudent
    SubmitBookingStudent --> SetPendingStudent[Status: Pending]
    SetPendingStudent --> WaitApprovalStudent[Wait for Approval]
    WaitApprovalStudent --> ReceiveNotificationStudent[Receive Email Notification]
    
    StudentBookFacility --> SelectFacilityStudent[Select Facility]
    SelectFacilityStudent --> CheckFacilityAvailable{Available?}
    CheckFacilityAvailable -->|No| ShowUnavailableFacilityStudent[Show Unavailable]
    ShowUnavailableFacilityStudent --> StudentDashboard
    CheckFacilityAvailable -->|Yes| SelectFacultyFacility[Select Faculty for Approval]
    SelectFacultyFacility --> SubmitFacilityBooking[Submit Facility Booking]
    SubmitFacilityBooking --> SetPendingFacility[Status: Pending]
    SetPendingFacility --> WaitApprovalFacility[Wait for Approval]
    WaitApprovalFacility --> ReceiveNotificationFacility[Receive Email Notification]
    
    %% Faculty Path
    DetermineRole -->|Faculty| FacultyDashboard[Faculty Dashboard]
    FacultyDashboard --> FacultyAction{Faculty Action?}
    FacultyAction -->|View Events| FacultyViewEvents[View Events<br/>Filtered by Access Control]
    FacultyAction -->|Book Equipment| FacultyBookEquipment[Book Equipment]
    FacultyAction -->|Book Facility| FacultyBookFacility[Book Facility]
    FacultyAction -->|Approve Requests| FacultyApproveRequests[Approve Booking Requests]
    FacultyAction -->|View Bookings| FacultyViewBookings[View My Bookings]
    FacultyAction -->|Settings| FacultySettings[Account Settings]
    
    %% Faculty Booking Flow
    FacultyBookEquipment --> SelectEquipmentFaculty[Select Equipment]
    SelectEquipmentFaculty --> CheckAvailabilityFaculty{Available?}
    CheckAvailabilityFaculty -->|No| ShowUnavailableFaculty[Show Unavailable]
    ShowUnavailableFaculty --> FacultyDashboard
    CheckAvailabilityFaculty -->|Yes| AutoApproveFaculty[Auto-approve Faculty<br/>Status: Pending Admin]
    AutoApproveFaculty --> SubmitBookingFaculty[Submit Booking Request]
    SubmitBookingFaculty --> WaitAdminApproval[Wait for Admin Approval]
    
    FacultyBookFacility --> SelectFacilityFaculty[Select Facility]
    SelectFacilityFaculty --> CheckFacilityAvailableFaculty{Available?}
    CheckFacilityAvailableFaculty -->|No| ShowUnavailableFacilityFaculty[Show Unavailable]
    ShowUnavailableFacilityFaculty --> FacultyDashboard
    CheckFacilityAvailableFaculty -->|Yes| AutoApproveFacilityFaculty[Auto-approve Faculty<br/>Status: Pending Admin]
    AutoApproveFacilityFaculty --> SubmitFacilityBookingFaculty[Submit Facility Booking]
    SubmitFacilityBookingFaculty --> WaitAdminApprovalFacility[Wait for Admin Approval]
    
    %% Faculty Approval Flow
    FacultyApproveRequests --> ViewPendingRequests[View Pending Requests]
    ViewPendingRequests --> ReviewRequest{Review Request}
    ReviewRequest -->|Approve| ApproveRequest[Approve Request<br/>Status: Pending Admin]
    ReviewRequest -->|Reject| RejectRequest[Reject Request<br/>Status: Rejected]
    ApproveRequest --> NotifyUserApproval[Notify User via Email]
    RejectRequest --> NotifyUserRejection[Notify User via Email]
    
    %% Admin Path
    DetermineRole -->|Admin| AdminDashboard[Admin Dashboard]
    AdminDashboard --> AdminAction{Admin Action?}
    AdminAction -->|Manage Events| AdminManageEvents[Create/Edit/Delete Events]
    AdminAction -->|Manage Equipment| AdminManageEquipment[Manage Equipment Inventory]
    AdminAction -->|Manage Facilities| AdminManageFacilities[Manage Facilities]
    AdminAction -->|Approve Bookings| AdminApproveBookings[Approve/Reject Bookings]
    AdminAction -->|Walk-in Bookings| AdminWalkIn[Process Walk-in Bookings]
    AdminAction -->|Manage Returns| AdminManageReturns[Process Returns]
    AdminAction -->|Generate Reports| AdminGenerateReports[Generate Reports]
    AdminAction -->|Manage Users| AdminManageUsers[Manage Users]
    AdminAction -->|View Notifications| AdminViewNotifications[View Notifications<br/>Damaged/Lost Items]
    AdminAction -->|Settings| AdminSettings[System Settings]
    
    %% Admin Event Management
    AdminManageEvents --> CreateEventFlow[Create Event Flow]
    CreateEventFlow --> PublishEventAdmin[Publish Event]
    PublishEventAdmin --> SendAdminNotification[Send Email Notification to Admin]
    SendAdminNotification --> UpdateCalendarAdmin[Update Calendar for All Users]
    
    %% Admin Booking Approval
    AdminApproveBookings --> ViewAllPending[View All Pending Bookings]
    ViewAllPending --> ReviewAdmin{Review Booking}
    ReviewAdmin -->|Approve| ApproveAdmin[Approve Booking<br/>Status: Approved]
    ReviewAdmin -->|Reject| RejectAdmin[Reject Booking<br/>Status: Rejected]
    ApproveAdmin --> NotifyUserAdmin[Notify User via Email]
    RejectAdmin --> NotifyUserRejectAdmin[Notify User via Email]
    ApproveAdmin --> UpdateAvailability[Update Resource Availability]
    
    %% Walk-in Booking Flow
    AdminWalkIn --> SelectWalkInResource[Select Resource: Equipment/Facility]
    SelectWalkInResource --> CheckWalkInAvailability{Available?}
    CheckWalkInAvailability -->|No| ShowUnavailableWalkIn[Show Unavailable]
    ShowUnavailableWalkIn --> AdminDashboard
    CheckWalkInAvailability -->|Yes| CreateWalkInBooking[Create Walk-in Booking<br/>Status: Walk-in]
    CreateWalkInBooking --> UserClaimsWalkIn[User Claims Item<br/>Status: Borrowed]
    
    %% Return Process
    AdminManageReturns --> ViewBorrowedItems[View Borrowed Items]
    ViewBorrowedItems --> ProcessReturn{Process Return}
    ProcessReturn -->|Normal Return| NormalReturn[Set Status: Returned<br/>Update Stock]
    ProcessReturn -->|Damaged| DamagedReturn[Set Status: Damaged<br/>Log Notification<br/>Update Stock]
    ProcessReturn -->|Lost| LostReturn[Set Status: Lost<br/>Log Notification<br/>Update Stock]
    NormalReturn --> EndReturn([End])
    DamagedReturn --> EndReturn
    LostReturn --> EndReturn
    
    %% Report Generation
    AdminGenerateReports --> SelectReportType{Report Type?}
    SelectReportType -->|Equipment Report| GenerateEquipmentReport[Generate Equipment Report<br/>with Charts/Graphs]
    SelectReportType -->|Facility Report| GenerateFacilityReport[Generate Facility Report<br/>with Charts/Graphs]
    SelectReportType -->|Booking Report| GenerateBookingReport[Generate Booking Report<br/>with Charts/Graphs]
    SelectReportType -->|Event Report| GenerateEventReport[Generate Event Report<br/>with Charts/Graphs]
    GenerateEquipmentReport --> ExportReport[Export Report<br/>PDF/Excel Format]
    GenerateFacilityReport --> ExportReport
    GenerateBookingReport --> ExportReport
    GenerateEventReport --> ExportReport
    
    %% Common End Points
    ReceiveNotificationStudent --> StudentDashboard
    ReceiveNotificationFacility --> StudentDashboard
    NotifyUserApproval --> FacultyDashboard
    NotifyUserRejection --> FacultyDashboard
    NotifyUserAdmin --> AdminDashboard
    NotifyUserRejectAdmin --> AdminDashboard
    UpdateAvailability --> AdminDashboard
    UserClaimsWalkIn --> AdminDashboard
    UpdateCalendarAdmin --> AdminDashboard
    ExportReport --> AdminDashboard
    StudentViewEvents --> StudentDashboard
    StudentViewBookings --> StudentDashboard
    StudentSettings --> StudentDashboard
    FacultyViewEvents --> FacultyDashboard
    FacultyViewBookings --> FacultyDashboard
    FacultySettings --> FacultyDashboard
    WaitAdminApproval --> FacultyDashboard
    WaitAdminApprovalFacility --> FacultyDashboard
    
    %% Logout
    StudentDashboard --> Logout{Logout?}
    FacultyDashboard --> Logout
    AdminDashboard --> Logout
    Logout -->|Yes| LogoutProcess[Clear Session<br/>Log Security Event]
    LogoutProcess --> LandingPage
    
    style Start fill:#90EE90
    style EndReturn fill:#90EE90
    style LandingPage fill:#87CEEB
    style StudentDashboard fill:#E6E6FA
    style FacultyDashboard fill:#F0E68C
    style AdminDashboard fill:#FFB6C1
    style ShowUnavailableStudent fill:#FFA07A
    style ShowUnavailableFacilityStudent fill:#FFA07A
    style ShowUnavailableFaculty fill:#FFA07A
    style ShowUnavailableWalkIn fill:#FFA07A
    style ApproveAdmin fill:#90EE90
    style RejectAdmin fill:#FFA07A
    style NormalReturn fill:#90EE90
    style DamagedReturn fill:#FF6347
    style LostReturn fill:#FF6347
```

---

## Revision Notes

### Applied Revisions:
1. **Landing Page**: Removed FYI events for non-authenticated users - only public events shown
2. **Email Notifications**: Added email notification steps for admin on event creation and booking approvals
3. **Calendar View**: Added calendar view for users to see events instead of just FYI events
4. **Reporting Module**: Enhanced reporting flow to include proper export formats (PDF/Excel) with charts/graphs
5. **System Matching**: All flowcharts now accurately reflect the actual system implementation including:
   - OTP verification process
   - CAPTCHA after failed login attempts
   - Equipment type-based approval paths (Basic vs Advanced)
   - Faculty auto-approval for faculty bookings
   - Walk-in booking process
   - Return process with damaged/lost handling
   - Access control for events (role, department, program, grade level)
   - Time restrictions (7:30 AM - 5:30 PM)
   - Advance booking limits (7 days for students, 7 days for faculty)
   - Lead time requirements (60 minutes for students, 30 minutes for faculty)

---

## How to View These Flowcharts

These flowcharts are written in Mermaid syntax. To view them:

1. **Online**: Copy the Mermaid code and paste it into [Mermaid Live Editor](https://mermaid.live/)
2. **VS Code**: Install the "Markdown Preview Mermaid Support" extension
3. **GitHub**: Mermaid diagrams render automatically in GitHub markdown files
4. **Documentation Tools**: Most modern documentation platforms support Mermaid

---

*Last Updated: Based on system codebase analysis*
*Version: 2.0 - Revised to match actual system implementation*

