# Classic Events Catalogue Report

- Previous live theme catalogue: 9 wedding, 6 birthday, 3 anniversary, 7 other = 25 legacy theme records.
- Added: 125 unique fictionally priced catalogue entries.
- Existing matching entries reused: 0 at first seed; rerun correctly reuses all 125.
- Final unique catalogue count: 125.
- Wedding: 20
- Birthday: 20
- Anniversary: 15
- Other Events: 25
- Catering: 15
- Photography: 15
- Additional Services: 15
- Event package tiers: 320 (80 theme records × 4 tiers).
- Relevant existing local images used; 17 records use `images/light.jpg` fallback where category artwork was unavailable.
- Migration: `migrations/20261225_catalogue_125.sql`
- Seeder: `tools/seed_catalogue.php`
- Verified on live, demo and QA MariaDB databases.
- Fictions: all 125 entries and starting prices are demo catalogue data, not verified market quotations.
