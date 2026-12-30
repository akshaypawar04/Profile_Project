# DFD Level 0

```mermaid
flowchart LR
  Customer -->|Booking and payment| System[Classic Events]
  Admin -->|Catalogue and management| System
  Vendor -->|Assignment status| System
  System -->|Receipt and notifications| Customer
```
