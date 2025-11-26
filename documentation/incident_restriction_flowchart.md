# Incident and Restriction Management Flowchart

## System Overview
This document outlines the complete workflow for incident creation, management, settlement, and restriction handling in the EFMS system.

---

## 1. Incident Creation Flow

```
┌─────────────────────────────────────────────────────────────┐
│                    RETURN PROCESS                           │
│         (Admin processes equipment/facility return)          │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ▼
         ┌───────────────────────┐
         │  Item Status Check    │
         └───────────┬───────────┘
                     │
         ┌───────────┴───────────┐
         │                       │
         ▼                       ▼
    ┌─────────┐            ┌──────────┐
    │ Returned│            │ Lost/    │
    │ (OK)    │            │ Damaged  │
    └─────────┘            └────┬─────┘
                                │
                                ▼
                    ┌───────────────────────┐
                    │  Create Incident      │
                    │  - Type: lost/damaged │
                    │  - Severity: minor/    │
                    │    moderate/major/    │
                    │    critical           │
                    │  - Status: pending    │
                    └───────────┬───────────┘
                                │
                                ▼
                    ┌───────────────────────┐
                    │  Send Notification    │
                    │  to User              │
                    └───────────────────────┘
```

---

## 2. Incident Status Flow

```
                    ┌──────────────┐
                    │   PENDING    │
                    │  (Initial)   │
                    └──────┬───────┘
                           │
        ┌───────────────────┼───────────────────┐
        │                   │                   │
        ▼                   ▼                   ▼
┌──────────────┐   ┌──────────────────┐  ┌─────────────────┐
│  ESCALATED   │   │ PENDING_SETTLEMENT│  │  SETTLEMENT_    │
│              │   │                  │  │  REJECTED       │
│ (Admin       │   │ (User submitted  │  │                 │
│  escalates)  │   │  settlement      │  │ (Admin rejected │
│              │   │  request)         │  │  settlement)    │
└──────┬───────┘   └────────┬─────────┘  └────────┬────────┘
       │                    │                      │
       │                    │                      │
       │                    ▼                      │
       │         ┌──────────────────────┐          │
       │         │ Admin Reviews        │          │
       │         │ Settlement Request   │          │
       │         └──────────┬────────────┘          │
       │                    │                      │
       │         ┌──────────┴──────────┐          │
       │         │                     │          │
       │         ▼                     ▼          │
       │    ┌──────────┐        ┌─────────────┐  │
       │    │ APPROVE   │        │   REJECT    │  │
       │    └────┬──────┘        └──────┬──────┘  │
       │         │                       │         │
       │         │                       └─────────┘
       │         │
       └─────────┼───────────────────────────┐
                 │                           │
                 ▼                           ▼
         ┌──────────────┐            ┌──────────────┐
         │   SETTLED    │            │    WAIVED    │
         │              │            │              │
         │ (User paid)  │            │ (Admin      │
         │              │            │  waived)     │
         └──────────────┘            └──────────────┘
```

---

## 3. Restriction Application Flow

```
┌─────────────────────────────────────────────────────────────┐
│              INCIDENT STATUS: ESCALATED                      │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Admin Escalates       │
            │ Incident              │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Select Escalation      │
            │ Target:                │
            │ - Student Affairs      │
            │ - Department Head      │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Apply Restriction?     │
            │ (Yes/No)               │
            └───────────┬────────────┘
                        │
            ┌───────────┴───────────┐
            │                       │
            ▼                       ▼
    ┌───────────────┐      ┌──────────────┐
    │   YES         │      │     NO        │
    │               │      │               │
    │ Apply         │      │ Only Escalate │
    │ Restriction   │      │ (No           │
    │               │      │  Restriction)  │
    └───────┬───────┘      └───────────────┘
            │
            ▼
    ┌────────────────────────┐
    │ Create User            │
    │ Restriction            │
    │ - Active: 1           │
    │ - Reason: [from form] │
    │ - Source: incident    │
    └───────────┬────────────┘
                │
                ▼
    ┌────────────────────────┐
    │ Update Incident        │
    │ - restrictions_applied:│
    │   1                    │
    │ - escalated_to:        │
    │   [target]             │
    └───────────┬────────────┘
                │
                ▼
    ┌────────────────────────┐
    │ Send Notification      │
    │ to User                │
    └────────────────────────┘
```

---

## 4. Settlement Request Flow

```
┌─────────────────────────────────────────────────────────────┐
│                    USER DASHBOARD                           │
│         (Incidents and Restrictions Page)                  │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ User Views Incident    │
            │ Status: PENDING        │
            │ or SETTLEMENT_REJECTED │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Click "Request          │
            │ Settlement" Button     │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Settlement Modal Opens  │
            │ - Upload Receipt        │
            │ - Add Notes (optional)  │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Submit Form            │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Backend Processing:    │
            │ - Validate File        │
            │ - Save Receipt         │
            │ - Update Incident       │
            │   Status:              │
            │   pending_settlement   │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Create Admin            │
            │ Notification           │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Admin Reviews in        │
            │ Incidents Page          │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Admin Clicks "Manage"  │
            │ Button                 │
            └───────────┬────────────┘
                        │
        ┌───────────────┴───────────────┐
        │                               │
        ▼                               ▼
┌───────────────┐              ┌───────────────┐
│   APPROVE     │              │    REJECT    │
│               │              │               │
│ - Status:     │              │ - Status:     │
│   settled     │              │   settlement_ │
│ - Clear       │              │   rejected    │
│   receipt     │              │ - Clear       │
│ - Send        │              │   receipt     │
│   notification│              │ - Add reason  │
│   to user     │              │   to notes    │
│               │              │ - Send        │
│               │              │   notification│
│               │              │   to user     │
└───────────────┘              └───────┬───────┘
                                       │
                                       ▼
                            ┌──────────────────┐
                            │ User Can Submit  │
                            │ New Request      │
                            └──────────────────┘
```

---

## 5. Restriction Lifting Flow

```
┌─────────────────────────────────────────────────────────────┐
│              ADMIN INCIDENTS PAGE                           │
│         (Managing Escalated Incidents)                      │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Admin Views Incident   │
            │ with Active            │
            │ Restriction            │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Admin Clicks "Lift      │
            │ Restriction" Button     │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Update Restriction:     │
            │ - active: 0            │
            │ - lifted_at: NOW()     │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Update Incident:       │
            │ - restrictions_applied:│
            │   0                    │
            └───────────┬────────────┘
                        │
                        ▼
            ┌────────────────────────┐
            │ Send Notification      │
            │ to User                │
            └────────────────────────┘
```

---

## 6. Complete System State Diagram

```
                    ┌─────────────────┐
                    │   NO INCIDENT   │
                    │   (Normal)       │
                    └────────┬────────┘
                             │
                             │ Item Lost/Damaged
                             ▼
                    ┌─────────────────┐
                    │  INCIDENT       │
                    │  CREATED        │
                    │  Status: PENDING│
                    └────────┬────────┘
                             │
        ┌────────────────────┼────────────────────┐
        │                    │                    │
        │ User Requests      │ Admin Escalates    │ Admin Waives
        │ Settlement         │                    │
        │                    │                    │
        ▼                    ▼                    ▼
┌──────────────┐    ┌──────────────┐    ┌──────────────┐
│ PENDING_     │    │  ESCALATED   │    │   WAIVED     │
│ SETTLEMENT   │    │              │    │              │
│              │    │ + Restriction│    │              │
│              │    │   (Optional) │    │              │
└──────┬───────┘    └──────┬───────┘    └──────────────┘
       │                   │
       │                   │ Restriction Lifted
       │                   │
       │                   ▼
       │          ┌──────────────┐
       │          │ ESCALATED   │
       │          │ (No          │
       │          │  Restriction) │
       │          └──────────────┘
       │
       │ Admin Reviews
       │
       ┌───────────┴───────────┐
       │                       │
       ▼                       ▼
┌──────────────┐      ┌──────────────┐
│   SETTLED    │      │ SETTLEMENT_  │
│              │      │ REJECTED     │
│              │      │              │
│              │      │ User Can     │
│              │      │ Resubmit     │
└──────────────┘      └──────┬───────┘
                             │
                             │ User Resubmits
                             │
                             ▼
                    ┌──────────────┐
                    │ PENDING_     │
                    │ SETTLEMENT   │
                    │ (Again)      │
                    └──────────────┘
```

---

## 7. User Dashboard View Flow

```
┌─────────────────────────────────────────────────────────────┐
│              USER DASHBOARD                                  │
│         (Incidents and Restrictions Page)                    │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
        ┌───────────────────────────────┐
        │   SIDE-BY-SIDE LAYOUT         │
        └───────┬───────────────┬───────┘
                │               │
                ▼               ▼
    ┌──────────────────┐  ┌──────────────────┐
    │  MY INCIDENTS     │  │ MY RESTRICTIONS  │
    │                   │  │                  │
    │  ┌──────┬──────┐ │  │  ┌──────┬──────┐ │
    │  │Current│Recent│ │  │  │Current│Recent│ │
    │  └───┬──┴───┬──┘ │  │  └───┬──┴───┬──┘ │
    │      │      │    │  │      │      │    │
    │      ▼      ▼    │  │      ▼      ▼    │
    │  ┌────────────┐ │  │  ┌────────────┐ │
    │  │ Pending    │ │  │  │ Active     │ │
    │  │ Escalated   │ │  │  │ Restrictions│ │
    │  │ Pending_   │ │  │  │            │ │
    │  │ Settlement │ │  │  │            │ │
    │  │ Settlement_│ │  │  │            │ │
    │  │ Rejected   │ │  │  │            │ │
    │  └────────────┘ │  │  └────────────┘ │
    │                 │  │                  │
    │  ┌────────────┐ │  │  ┌────────────┐ │
    │  │ Settled    │ │  │  │ Lifted     │ │
    │  │ Waived     │ │  │  │ Restrictions│ │
    │  └────────────┘ │  │  └────────────┘ │
    └──────────────────┘  └──────────────────┘
```

---

## 8. Key Status Definitions

### Incident Statuses:
- **PENDING**: Initial status when incident is created
- **ESCALATED**: Incident has been escalated to Student Affairs or Department Head
- **PENDING_SETTLEMENT**: User has submitted a settlement request with receipt
- **SETTLEMENT_REJECTED**: Admin rejected the settlement request (user can resubmit)
- **SETTLED**: Settlement approved and incident resolved
- **WAIVED**: Admin waived the incident without requiring settlement

### Restriction Statuses:
- **ACTIVE (active = 1)**: User cannot make new bookings
- **LIFTED (active = 0)**: Restriction has been removed, user can book again

### Severity Levels:
- **MINOR**: Small damage, low cost
- **MODERATE**: Moderate damage, medium cost
- **MAJOR**: Significant damage, high cost
- **CRITICAL**: Severe damage, very high cost

---

## 9. Notification Triggers

```
Incident Created
    ↓
User Notification: "An incident has been recorded..."

Incident Escalated
    ↓
User Notification: "Your incident has been escalated..."

Restriction Applied
    ↓
User Notification: "A borrowing restriction has been applied..."

Settlement Request Submitted
    ↓
Admin Notification: "User submitted a settlement request..."

Settlement Approved
    ↓
User Notification: "Your settlement request has been approved..."

Settlement Rejected
    ↓
User Notification: "Your settlement request has been rejected. Reason: ..."

Restriction Lifted
    ↓
User Notification: "Your borrowing restriction has been lifted..."
```

---

## 10. Database Relationships

```
borrowing_incidents
    ├── id (PK)
    ├── user_id (FK → users)
    ├── item_id (FK → equipment/facilities)
    ├── status (ENUM)
    ├── severity (ENUM)
    ├── restrictions_applied (BOOLEAN)
    ├── escalated_to (VARCHAR)
    └── settlement_receipt (VARCHAR)

user_restrictions
    ├── id (PK)
    ├── user_id (FK → users)
    ├── incident_id (FK → borrowing_incidents)
    ├── active (BOOLEAN)
    ├── reason (TEXT)
    └── lifted_at (TIMESTAMP)

user_notifications
    ├── id (PK)
    ├── user_id (FK → users)
    ├── type (ENUM)
    ├── source_id (FK → borrowing_incidents/user_restrictions)
    └── is_read (BOOLEAN)
```

---

## Summary

The incident and restriction system follows a structured workflow:

1. **Incidents are created** when items are lost or damaged during returns
2. **Users can request settlement** for pending incidents
3. **Admins can escalate** incidents and optionally apply restrictions
4. **Restrictions prevent** users from making new bookings
5. **Settlements can be approved or rejected** by admins
6. **Restrictions can be lifted** when appropriate
7. **Notifications keep** users and admins informed at each step

The system ensures accountability while providing a clear path for resolution.

