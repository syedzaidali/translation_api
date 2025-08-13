# Translation Management Service API

A Laravel-based API for managing translations across multiple locales with tagging, search, and JSON export for frontend applications.  
This was developed as part of a **Senior Laravel Developer code test** with a focus on **clean code**, **performance**, and **scalability**.

---

## 🚀 Features

- **Multi-locale translations** (e.g., `en`, `fr`, `es`) with support for adding new languages.
- **Tagging system** to categorize translations (e.g., `mobile`, `desktop`, `web`).
- **Search by**:
  - Key
  - Content
  - Tags
- **CRUD API endpoints** for translations.
- **JSON export endpoint** for frontend consumption (e.g., Vue.js, React).
- **Token-based authentication** for all API routes.
- **Performance optimized**:
  - Handles 100k+ records efficiently.
  - JSON export returns in under 500ms.
- **Unit & feature tests** included.
- **PSR-12** and **SOLID principles** followed.

---

## 📦 Tech Stack

- Laravel 10.x
- MySQL (or any supported DB)
- Laravel Sanctum (token auth)
- PHPUnit (tests)

---

## ⚙️ Installation

### 1. Clone repository
```bash
git clone https://github.com/your-username/translations-api.git
cd translations-api
