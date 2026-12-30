# System Architecture

Apache serves PHP pages. PHP communicates with MariaDB using prepared statements or parameterized mysqli operations. External providers are isolated behind configuration and queue adapters. PWA assets use a static-only service worker.
