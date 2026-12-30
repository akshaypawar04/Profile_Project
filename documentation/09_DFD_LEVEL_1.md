# DFD Level 1

```mermaid
flowchart LR
  Customer --> Auth
  Customer --> Booking
  Booking --> Database
  Payment --> Provider
  NotificationQueue --> NotificationProviders
  Admin --> AdminServices
  Vendor --> AssignmentService
```
