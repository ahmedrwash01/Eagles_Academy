# ADR-005: Printable HTML Reports Instead of Server PDF Library

- **Context**: Thermal POS receipts, shift close reports, and financial summaries need reliable Arabic RTL rendering without heavy native binaries (wkhtmltopdf/Chromium).
- **Decision**: Render dedicated print-friendly Blade views (`receipt.blade.php`, `shift/report.blade.php`, `finance/report.blade.php`) using browser print-to-PDF.
- **Consequences**: Zero native PDF dependencies, exact Arabic font/RTL fidelity, and minimal memory overhead.
