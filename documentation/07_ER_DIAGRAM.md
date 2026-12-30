# ER Diagram

```mermaid
erDiagram
  USERS ||--o{ BOOKINGS : places
  BOOKINGS ||--o{ PAYMENTS : has
  BOOKINGS ||--o{ BOOKING_ADDONS : includes
  USERS ||--o{ PASSWORD_RESET_TOKENS : owns
  USERS ||--o{ NOTIFICATIONS : receives
  VENDORS ||--o{ VENDOR_AVAILABILITY : has
  VENDORS ||--o{ VENDOR_ASSIGNMENTS : receives
  BOOKINGS ||--o{ VENDOR_ASSIGNMENTS : assigned
```
