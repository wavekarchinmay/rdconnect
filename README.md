# RDConnect

RDConnect lets users open remote desktops and terminals in a browser. Administrators manage accounts, connections and permissions in one PHP panel. Apache Guacamole handles the remote sessions.

**New here?** Start with [installation](#install-rdconnect). If the panel is already running, go to [your first connection](#your-first-connection).

## Screenshots

These screenshots use fictional accounts and devices. The demo dashboard shows eight users, six connections and two active sessions.

### Dashboard

![Administrator dashboard with connection, session and user counts](screenshots/dashboard.png)

### Remote Devices

![Six demo devices across Engineering, Design and Operations with RDP, VNC and SSH connections](screenshots/remote-devices.png)

### Login Security

![Login settings with five failed attempts, a 15-minute lockout and suspension after three lockouts](screenshots/security.png)

### Theme customization

In **Appearance**, choose a panel theme and preview custom colors for light and dark modes before saving. This example uses Classic with indigo and purple accents.

![Appearance settings showing all 16 themes, the default color mode and custom accent colors](screenshots/branding.png)

### Sign in

![RDConnect sign-in page with username, password and Remember me](screenshots/login.png)

## Features

| Area | What you can do |
| --- | --- |
| Dashboard | See connection counts, active sessions, registered users and your own access. |
| Remote Devices | Search by name or host, filter by group and launch RDP, VNC or SSH in the browser. |
| Viewer | Use the on-screen keyboard, switch to full screen on supported devices and respond to inactivity warnings. |
| Connections | Add, edit, enable, disable and delete connections. Check status, organize groups and sync individual connections or the full list with Guacamole. |
| File transfers | Configure SFTP for a connection and grant viewer file transfer permission per user. |
| Users | Create admin and client accounts, suspend access, reset passwords, require a password change at next login and limit simultaneous connections. |
| Permissions | Assign devices to users and delegate connection management, group management, session disconnection, log access and exports to administrators. |
| Sign-in security | Use Remember me, change your password and manage authenticator-based 2FA. Administrators can enforce 2FA and reset enrollment. |
| Login restrictions | Set failed attempt limits, temporary lockouts and suspension thresholds. Manage IP allowlists and blocklists, clear lockouts and optionally bypass 2FA for allowed IPs. |
| Sessions | Review panel sign-ins and terminate login sessions. Administrators can inspect remote session history and disconnect one or all active sessions. |
| Logs | Review activity and export login, remote session, activity and IP security logs by date range. Choose CSV or PDF, or bundle all logs in a ZIP. |
| Appearance | Choose from 16 themes, including Liquid Glass and Remote Desktop. Set a default light or dark mode and let users choose their own mode. |
| Branding | Customize the application name, logo, icon, wallpapers, blur, opacity and colors for the panel, login and 2FA screens. Control search engine indexing. |
| Guacamole | Configure the API endpoint, WebSocket proxy and protocol defaults. Adjust RDP display quality, resizing and security settings. |
| Setup and recovery | Install with the browser wizard, use environment-based configuration and export or restore selected backup sections. |

## Before you start

| Component | What you need |
| --- | --- |
| Web server | Apache 2.4 with HTTPS and PHP enabled |
| PHP | A supported PHP 8 release with PDO MySQL, cURL, OpenSSL, JSON, fileinfo and sessions |
| Panel database | MySQL or MariaDB with a dedicated empty database and an account that can create tables, indexes and foreign keys |
| Remote access | A working Apache Guacamole installation with database authentication and an integration account that can manage users and connections |

RDConnect and Guacamole use separate databases. The wizard initializes the RDConnect tables. Set up Guacamole separately before connecting to a remote device.

## Install RDConnect

### 1. Get the files

Download a clean release or clone the repository.

```sh
git clone https://github.com/wavekarchinmay/rdconnect.git
cd rdconnect
```

For a **new installation**, check that these generated files are absent before deploying the copy.

- `config/database.php`
- `config/rdconnect.php`
- `config/app_key.php`

The presence of `config/database.php` closes the setup wizard. If a checkout includes generated files, use a clean copy. Never remove configuration from a working installation to reopen setup.

### Configure secrets before setup

For a new installation, run these commands from the project directory if you have no existing `.env` file.

```sh
umask 077
cp -n .env.example .env
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Edit `.env` privately. Allow the PHP service account to read it. Keep it outside the public directory.

- Set `APP_KEY` to the generated value for a new installation. For an upgrade or restore, use the exact original key instead.
- Fill in all five `DB_*` values for the panel database.
- Set `GUAC_URL`, `GUAC_USERNAME` and `GUAC_PASSWORD` for the Guacamole API. To configure it later, remove all three lines and skip integration in the wizard.

Use one value per line. Surround values containing spaces with matching quotes. Values are literal. Put comments on separate lines starting with `#`. Blank or incomplete groups cause an error.

Server environment variables take priority over `.env`. Omitted groups use the legacy PHP configuration or wizard inputs. The wizard hides environment-managed fields. Complete setup even when all groups are configured.

**Existing installations** should back up their database and private files first. Keep the generated PHP files for installation status and other settings. Moving secrets to `.env` does not erase old copies. Verify sign-in and remote access before removing duplicate credentials. A changed `GUAC_URL` requires saving Guacamole Settings again to refresh Apache rules.

### 2. Configure Apache

Point the site’s document root at `public/`. This keeps the database configuration, keys, logs and scripts outside the web root. Restrict access to the installer until setup finishes.

Enable Apache modules `rewrite`, `headers`, `setenvif`, `proxy`, `proxy_http` and `proxy_wstunnel`. For an HTTPS Guacamole server, enable `SSLProxyEngine On` and configure certificate trust.

Add these directives to your existing HTTPS virtual host. Replace the example path with your installation directory.

```apache
DocumentRoot "/srv/rdconnect/public"
ProxyRequests Off

<Directory "/srv/rdconnect/public">
    AllowOverride FileInfo Options
    DirectoryIndex index.php
    Require all granted
</Directory>
```

Check the Apache configuration and reload the service. On Debian or Ubuntu, use `sudo apache2ctl configtest` followed by `sudo systemctl reload apache2` if the check passes.

### 3. Allow setup to write its files

Give the PHP service account temporary write access to `config/`, `config/app.php`, both `.htaccess` files and their parent directories. The wizard needs these permissions to create and replace files. Keep permissions limited to that account.

**Keep both hidden .htaccess files when copying the project.** Start with the generic rules that block the proxy until setup. See [how the rewrite rules work](#apache-rewrite-rules).

### 4. Complete the wizard

Open the setup page in your browser. Replace `panel.example.com` with your hostname.

| How you access RDConnect | Setup URL | Wizard choice |
| --- | --- | --- |
| Apache serves `public/` as the site root | `https://panel.example.com/setup` | Direct Access |
| Your URL includes the public folder | `https://panel.example.com/rdconnect/public/setup` | Subfolder Access |

1. If prompted, enter the panel database host, port, name, username and password. Enter the public hostname under **Application Domain Name**.
2. Choose the URL mode from the table. For a new installation, leave **Restore from backup** unchecked.
3. If prompted, enter the Guacamole base URL, including its context path, and the integration account details. For a local backend, an example is `http://127.0.0.1:8080/guacamole`.
4. Choose a superadmin username and email. Create a unique password with at least 12 characters, including letters and numbers.
5. Select the initial light or dark mode and choose **Complete System Setup**. Sign in with the account you created.

For remote Guacamole servers, use HTTPS with a trusted certificate. The installer checks the certificate and hostname.

If Guacamole is unavailable, select **Skip/Setup integration details later**. The panel can run without remote sessions. See [connecting Guacamole later](#connecting-guacamole-later).

**If the wizard finds existing tables**, stop and confirm the database name. Use an empty database for a fresh installation. Back up existing data before choosing a merge. Overwrite deletes existing data.

The example below shows the full setup form with demo values. The wizard hides database and Guacamole fields when you configure them through `.env`.

![RDConnect setup wizard showing database settings, optional backup restoration, Guacamole integration, superadmin details and initial appearance](screenshots/setup.png)

### 5. Check the installation

- Confirm the login page loads with its styles and that the setup page now returns HTTP 403.
- If you omitted `APP_KEY`, check that `config/app_key.php` exists after the first request following setup. Save a protected copy separately from the database.
- Confirm the browser cannot access configuration or storage files.
- Remove temporary write permissions after setup. Restore them when saving Guacamole settings. Keep the required runtime directories writable by the service account.
- Enable 2FA on your administrator account and test a remote connection with a regular user.

## Apache rewrite rules

The wizard generates both files from the Guacamole URL. You normally only need to configure Apache to read them.

| File | Purpose |
| --- | --- |
| `.htaccess` | Routes requests from the project root to `public/index.php`. |
| `public/.htaccess` | Routes requests to `index.php`. Apache uses this file when the document root is `public/`. |

With proxying enabled, the rules forward HTTP and WebSocket traffic under `rdservice` to Guacamole. With proxying disabled, they block that path. Keep the access restrictions and security headers in the generated files.

If the wizard reports a permission error, correct the permissions and retry. The manual configuration shown by the wizard contains private values. Copying those files alone can close setup before the database is initialized.

### Connecting Guacamole later

1. Configure the three Guacamole variables in `.env`. Environment credentials are excluded from panel backups.
2. Open **Guacamole Settings** and verify the read-only API URL.
3. Enable **Native WebSocket Tunnel Proxying** for Apache and save. This regenerates both rewrite files. Repeat this step when the backend host, port or path changes.
4. Test a connection and restrict write permissions again.

## Your first connection

1. As an administrator, open **Users** and create a **Client** account.
2. Open **Connections** and add a device. Choose RDP, VNC or SSH. Enter its host, port and the credentials required by the device.
3. Select the users who should have access and save. To change access later, edit the connection and update the selected users.
4. Sign in as the client, open **Remote Devices** and select the device. Confirm the user sees only the intended connections.

Use **Groups** to organize devices. Use **Login Sessions** to review panel sign-ins and **Sessions** to review remote connections.

## Login security and appearance

- **Personal 2FA** — Open **2FA Security** in your account, scan the QR code with an authenticator app and enter the six-digit code to confirm. Keep the setup key private.
- **Administrator controls** — Use the administration **2FA Security** page to manage enforcement and resets. Use **Login Security** for failed login limits and IP rules. Leave whitelist 2FA bypass disabled unless you explicitly need it.
- **Color mode** — In **Appearance**, choose the default light or dark mode. A user’s saved choice takes priority. The sun or moon button changes that choice.
- **Verification screen** — Open **Appearance → Chrome customization → 2FA verification**. Select light or dark mode, adjust the colors and save.

## Backup and restore

1. Open **Backup & Restore** as the superadmin. Select the sections you need and export the file.
2. Store the backup securely. Keep the original `APP_KEY` or `config/app_key.php` separately in a protected location. The restore process needs the original key.
3. Before restoring, back up the destination. Restoring selected sections can replace existing accounts and connections.
4. Use **Backup & Restore** on an installed panel or **Restore from backup** during initial setup. Select the file and sections, supply the original key privately and verify access afterward.

Never replace the application key directly on an existing installation. Stored credentials and 2FA secrets depend on it.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| Setup returns 403 | The installer closes when `config/database.php` exists. On a fresh copy, check for accidentally bundled configuration. |
| Login or assets return 404 | Check the URL mode, document root, `mod_rewrite`, `AllowOverride` and the hidden rewrite files. |
| Apache returns 500 | Check the Apache error log and whether the directory permits the directives in `.htaccess`. |
| Setup cannot save files | Check write permissions for the PHP service account and the parent directories. |
| Remote session fails | Verify the Guacamole URL and integration credentials, proxy setting, Apache proxy modules and backend connectivity. |
| A device is missing | Check that the connection is enabled and the user is selected in its permissions. |
| Backup key is rejected | Use the key from the server that created the backup. |

## Publishing or sharing RDConnect

Keep generated configuration, keys, logs, sessions, backups and private server addresses out of Git. Publish generic rewrite rules and sanitized examples only. Review `config/app.php` and deployment scripts before publishing.

The `.gitignore` file protects untracked files. Remove already tracked private files from the index as well. If a credential was published, revoke or rotate it immediately. Follow [GitHub’s history cleanup guide](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/removing-sensitive-data-from-a-repository) for sensitive information in earlier commits.
