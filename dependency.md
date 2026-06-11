# RDConnect - Project System Dependencies

This document lists all system requirements, PHP extensions, web server modules, and external services required to deploy and run the RDConnect client panel.

---

## 1. PHP Engine Requirements
* **Minimum PHP Version**: `PHP 7.0` or later.
* **Compatibility Notes**: Fully refactored to remove PHP 7.1+ types (e.g., `void`, `mixed`, nullable types `?type`, and typed class properties). Polyfills are automatically loaded for compatibility.

### Required PHP Extensions
Ensure the following extensions are enabled in your `php.ini`:
* **`pdo` / `pdo_mysql`**: Database connectivity for local session logs, users, connections, and group mapping tables.
* **`openssl`**: Encrypts and decrypts remote terminal connection passwords stored in the database using the AES-256-CBC cipher.
* **`curl`**: Executes REST API calls to target Guacamole API interfaces.
* **`session`**: Handles user authentication session state.
* **`json`**: Serializes and decodes API payloads.

---

## 2. Database Requirements
* **Engine**: `MySQL 5.6+` or `MariaDB 10.1+`.
* **Database Driver**: `PDO_MYSQL`.
* **Storage Engine**: `InnoDB` (for foreign key constraint support and transaction integrity).

---

## 3. Web Server Module Dependencies

### Apache Web Server (XAMPP / Linux httpd)
To enable clean routing and secure reverse proxy masking, enable the following modules:
1. **`mod_rewrite`**: Rewrites URLs to point to the front controller (`public/index.php`).
2. **`mod_proxy`**: Core module required to execute internal proxy forwarding.
3. **`mod_proxy_http`**: HTTP/HTTPS protocol handler submodule. Required to proxy static assets, API calls, and HTTP tunnel fallbacks to the internal Guacamole servlet container.
4. **`mod_proxy_wstunnel`**: WebSocket protocol handler submodule. Required to proxy WebSocket tunnel requests for low-latency terminal rendering.

> [!IMPORTANT]
> **Enabling Modules in Apache:**
> In your `httpd.conf` file, locate and uncomment the following lines:
> ```apache
> LoadModule rewrite_module modules/mod_rewrite.so
> LoadModule proxy_module modules/mod_proxy.so
> LoadModule proxy_http_module modules/mod_proxy_http.so
> LoadModule proxy_wstunnel_module modules/mod_proxy_wstunnel.so
> ```
> Restart Apache after saving your changes.

### Nginx Web Server (Linux / LEMP Stack)
If deploying under Nginx, ensure the core HTTP proxy module is active:
* **`ngx_http_proxy_module`**: Standard module used for `proxy_pass` location routing.

---

## 4. Backend Service Dependencies
* **Apache Guacamole Server**: Version `1.3.0` or later (`guacd` daemon + `guacamole.war` client servlet).
* **Guacamole DB Auth**: MySQL/MariaDB schema initialized on the Guacamole database server to synchronize dynamic authentication tokens.
