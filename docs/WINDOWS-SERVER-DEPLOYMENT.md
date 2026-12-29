# Windows Server Deployment

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for the existing XAMPP server. Not yet tested on a server |
| Last updated | 2026-12-29 |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [Security](SECURITY.md) |

This guide adds the LMS as a site to the **existing XAMPP** on the production Windows Server. It does not replace XAMPP or upgrade PHP. Rehearse it on a staging server with the same XAMPP version first.

XAMPP may also serve other applications. Agree every change to its configuration, services or database with the infrastructure team, and keep a copy of each file before changing it.

All names here are placeholders: `lms.example.com`, `D:\apps\lms`, `lms_app`. The paths assume XAMPP in `C:\xampp`. This repository is public, so keep real values in private operations notes.

## 1. Target environment

| Component | Version | Notes |
| --- | --- | --- |
| Windows Server | To be confirmed | Fully patched |
| XAMPP | To be confirmed | Already installed. Stays in place |
| Apache | 2.4, as included in XAMPP | – |
| PHP | **8.2**, 64-bit, Thread Safe, as included in XAMPP | Community security support ends on **31 December 2026** |
| Laravel | **12** | Security support ends on **24 February 2027** |
| Database | **MariaDB 10.11.20**, already installed | Confirmed on 2026-12-29. Same version in development and tests. Community support ends on 16 February 2028 |

The end of support is an accepted risk with measures in [SECURITY.md, section 11](SECURITY.md#11-dependencies-and-supply-chain).

Starting size for the load in the PRD: 4 CPU cores, 16 GB memory, an SSD for the system and database, and a separate volume for files and local backups. Confirm it with a load test.

### Read the existing versions first

These commands only display information. Record the results in private notes, and only the version numbers in the project documents:

```powershell
& "C:\xampp\mysql\bin\mysqld.exe" --version
```

```powershell
& "C:\xampp\php\php.exe" -v
```

```powershell
& "C:\xampp\php\php.exe" -m
```

```powershell
& "C:\xampp\apache\bin\httpd.exe" -v
```

```powershell
Get-Service | Where-Object { $_.Name -match 'apache|mysql|maria' }
```

Continue only if PHP reports version 8.2 and `ZTS`, which means Thread Safe, and the database reports 10.11.20. If the database version has changed, update the baseline first.

### How PHP runs

XAMPP loads PHP as an Apache module. All sites in the same Apache share one PHP version, one `php.ini` and one service account. Settings for the LMS therefore go into its own site file where possible.

## 2. Folder layout

```text
D:\apps\lms\
  releases\
    2027-03-01_1\          one folder for each release
  shared\
    .env                   production settings
    storage\               uploads, logs, sessions, framework files
  current                  junction to the active release
D:\backups\lms\            local copy of backups
C:\xampp\                  existing XAMPP, not part of the LMS
```

Apache serves `D:\apps\lms\current\public`. Nothing else is reachable from the web.

## 3. Prepare XAMPP

### 3.1 PHP

`C:\xampp\php\php.ini` applies to every site. The LMS needs these extensions. A standard XAMPP may have `gd` and `intl` switched off, so ask the infrastructure team to enable what is missing:

```ini
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=zip
```

Together with those built into PHP, they cover everything Laravel 12 requires (Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer and XML).

`zend_extension=opcache` makes PHP much faster. It also affects the other sites, so test them too.

Production values for the whole server, to be agreed: `expose_php = Off`, `display_errors = Off`, `log_errors = On`.

The limits for the LMS are set in its site file (section 3.3) and do not affect other sites. The command line does not read that file, so the queue worker uses the values from `php.ini`.

### 3.2 Harden XAMPP

XAMPP is preconfigured for development. Check these points on the server:

- [ ] Only the Apache and database components run. FileZilla, Mercury and Tomcat are off or not installed.
- [ ] The database account `root` has a password, and there are no anonymous accounts.
- [ ] The database accepts connections only from the server itself.
- [ ] `/phpmyadmin`, `/dashboard`, `/server-status` and `/server-info` cannot be opened from another computer.
- [ ] The sample files in `C:\xampp\htdocs` are removed, if no other site uses them.
- [ ] `ServerTokens Prod`, `ServerSignature Off` and `TraceEnable Off` are set.
- [ ] Ordinary users cannot write to `C:\xampp`.
- [ ] The modules `headers`, `rewrite` and `ssl` are loaded in `C:\xampp\apache\conf\httpd.conf`.

### 3.3 Site configuration

Create `C:\xampp\apache\conf\extra\lms.conf`, and add `Include conf/extra/lms.conf` at the end of `httpd.conf`:

```apache
<VirtualHost *:80>
    ServerName lms.example.com
    Redirect permanent / https://lms.example.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName lms.example.com
    DocumentRoot "D:/apps/lms/current/public"

    SSLEngine on
    SSLProtocol -all +TLSv1.2 +TLSv1.3
    SSLCertificateFile "C:/xampp/apache/conf/ssl/lms-fullchain.pem"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl/lms.key"

    # PHP limits for this site only
    php_admin_value memory_limit 256M
    php_admin_value upload_max_filesize 200M
    php_admin_value post_max_size 210M
    php_admin_value max_input_time 300
    php_admin_value max_execution_time 60
    php_admin_value error_log "D:/apps/lms/shared/storage/logs/php-error.log"
    php_admin_flag display_errors Off

    # Slightly above PHP's post_max_size
    LimitRequestBody 230686720

    <Directory "D:/apps/lms/current/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex index.php
    </Directory>

    # Only the front controller may run as PHP
    <FilesMatch "\.php$">
        Require all denied
    </FilesMatch>
    <Files "index.php">
        Require all granted
        SetHandler application/x-httpd-php
    </Files>

    <FilesMatch "^\.">
        Require all denied
    </FilesMatch>

    Header always set X-Content-Type-Options "nosniff"
    # The application sends Referrer-Policy itself. A value here would weaken the password reset page.
    Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
    # Enable after HTTPS has proved stable:
    # Header always set Strict-Transport-Security "max-age=31536000"

    ErrorLog "|bin/rotatelogs.exe -l logs/lms-error.%Y-%m-%d.log 86400"
    CustomLog "|bin/rotatelogs.exe -l logs/lms-access.%Y-%m-%d.log 86400" combined
</VirtualHost>
```

XAMPP's `httpd-ssl.conf` already contains `Listen 443` and the TLS session cache, so the site file does not repeat them. Laravel's `public/.htaccess` supplies the rewrite rules, which is why `AllowOverride All` is set. The application sends the content security policy.

The first site for a port answers requests with an unknown host name. Check which one that is, so that adding the LMS does not change what other sites show.

In `conf\extra\httpd-mpm.conf`, these values are a starting point. They apply to all sites, so agree on them and adjust after the load test:

```apache
<IfModule mpm_winnt_module>
    ThreadsPerChild 150
    MaxConnectionsPerChild 10000
</IfModule>
```

### 3.4 Apache as a service

Apache must run as a Windows service, so that it starts without anyone signing in. XAMPP's usual service name is `Apache2.4`. Check the real name with the `Get-Service` command above, and test the configuration before each restart:

```powershell
& "C:\xampp\apache\bin\httpd.exe" -t
```

If no service exists yet, the infrastructure team installs it with XAMPP's own `apache_installservice.bat`.

By default the service runs as `LocalSystem`, which has far more rights than it needs. An account with fewer rights is better, such as `LocalService` or a group managed service account in a domain. **This affects every site in XAMPP**, so change it only with the infrastructure team and after testing. The examples below assume `LocalService`.

### 3.5 Database

1. Use the existing MariaDB 10.11.20 and the database that the infrastructure team has configured. Do not upgrade it, replace it or install a second one.
2. Check these settings with the infrastructure team. In XAMPP they are in `C:\xampp\mysql\bin\my.ini` and apply to every database on the server:

| Setting | Wanted | If it cannot be changed |
| --- | --- | --- |
| `bind-address` | `127.0.0.1` | Close port 3306 in the firewall |
| Character set and collation | `utf8mb4`, `utf8mb4_unicode_ci` | Set for the LMS database below, and in Laravel's connection |
| Time zone | Any | Nothing to do. Laravel stores UTC and does not use the database clock |
| `innodb_buffer_pool_size` | As large as the server's memory allows beside the other services | Expect slower reports |
| `max_allowed_packet` | `16M` | Texts and snapshots above about 1 MB fail with XAMPP's default |
| `slow_query_log` | On, 1 second | – |

3. Agree on the database and accounts with the infrastructure team. They choose the real names and passwords. This guide uses `lms`, `lms_app`, `lms_migrate` and `lms_backup` as placeholders:

| Account | Used by | Rights on the LMS database only |
| --- | --- | --- |
| `lms_app` | Website, queue worker, scheduler | `SELECT`, `INSERT`, `UPDATE`, `DELETE` |
| `lms_migrate` | Migrations during a release | `lms_app`'s rights, and `CREATE`, `ALTER`, `DROP`, `INDEX`, `REFERENCES`, `TRIGGER` |
| `lms_backup` | Backup task | `SELECT`, `SHOW VIEW`, `TRIGGER`, `LOCK TABLES` |

Before the first migration, confirm with the infrastructure team:

- [ ] The database is meant for the LMS alone. **If it already contains tables, stop.** Nothing may be migrated into it until everyone knows what they are.
- [ ] It uses `utf8mb4` and `utf8mb4_unicode_ci`.
- [ ] The accounts have no rights on other databases, and none of them is `root`.
- [ ] A backup exists, and a restore has been tried.

If the infrastructure team can provide only one account, the website could also change the table structure and remove the audit triggers. Record that as a risk with the owner.

The website cannot change the table structure, because only `lms_migrate` can do that. For the same reason it cannot remove the triggers that protect the audit log.

If binary logging is switched on, the database may refuse to let `lms_migrate` create triggers. An administrator can then set `log_bin_trust_function_creators=1` for the duration of the migration.

There is no test database or test account on this server, and automated tests are never run here.

## 4. Production settings

Create `D:\apps\lms\shared\.env` on the server:

```ini
APP_NAME="LMS"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://lms.example.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_DISPLAY_TIMEZONE=Asia/Jakarta

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=30

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lms
DB_USERNAME=lms_app
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="${APP_NAME}"
```

- Never set `MAIL_MAILER=log` on the server. Password reset and invitation links would be readable in the log file.
- Set `MAIL_SCHEME=smtps` for port 465. Leave it out for port 587, which switches to TLS by itself. After setting it up, invite an address of your own and check that the email arrives.
- Company logos need the `gd` extension. Without it, only the logo upload is refused.
- Apache's access log contains invitation addresses with their token. A token stops working after use, after revocation or after 7 days at most. Limit who can read the logs.
- Create the first super admin on the server with `php artisan platform:create-super-admin`. It asks for the password without showing it.
- Use the database name, account and port from the infrastructure team. These values stay on the server.
- Generate `APP_KEY` once with `php artisan key:generate --show`, and store a copy in the password manager. Never generate a new key during a release.
- **Always cache the configuration in production.** With PHP as an Apache module, several threads share one process, and reading `.env` during requests is not thread-safe. A cached configuration avoids this.

## 5. Permissions

`S-1-5-19` is the fixed identifier of `LocalService`. Use the service account's name instead if you chose another account.

```powershell
icacls "D:\apps\lms" /inheritance:r /grant "*S-1-5-32-544:(OI)(CI)F" "*S-1-5-18:(OI)(CI)F" "*S-1-5-19:(OI)(CI)RX"
```

```powershell
icacls "D:\apps\lms\shared\storage" /grant "*S-1-5-19:(OI)(CI)M"
```

Each release also needs write access to its `bootstrap\cache` folder, which section 7 covers.

Administrators and the system have full control. The service can read the application and write only where Laravel needs it. Restrict `C:\xampp\apache\conf\ssl` to administrators and the service. The service also needs write access to `C:\xampp\apache\logs`.

If the server's antivirus has real-time scanning, keep it active for `shared\storage\app`. Consider excluding only `storage\framework`, and only if measurements show a problem.

## 6. Build a release

Build on a build machine or CI, not on the server. The server then needs no Git, Composer or Node.js. Use **PHP 8.2**, as on production. A release built with a newer PHP can contain packages that do not run there.

```powershell
composer install --no-dev --optimize-autoloader --no-interaction
```

```powershell
npm ci
```

```powershell
npm run build
```

Package the project without `.git`, `.env`, `node_modules`, `tests`, `.claude`, `storage` and `database\database.sqlite`. Record the commit identifier in the release notes.

## 7. Release procedure

Run these steps in an elevated PowerShell window. Expect a short interruption, because Windows cannot replace files that are in use. **Restarting Apache also interrupts the other sites in XAMPP**, so agree on a time.

**1. Set the release name**

```powershell
$root = "D:\apps\lms"; $release = "$root\releases\2027-03-01_1"
```

**2. Unpack the package into `$release`, then link the shared files**

```powershell
Copy-Item "$root\shared\.env" "$release\.env"
```

```powershell
New-Item -ItemType Junction -Path "$release\storage" -Target "$root\shared\storage"
```

```powershell
icacls "$release\bootstrap\cache" /grant "*S-1-5-19:(OI)(CI)M"
```

On the first release, create the folders `app\private`, `app\public`, `framework\cache\data`, `framework\sessions`, `framework\views` and `logs` in `shared\storage` beforehand.

**3. Back up the database** as described in section 9, and check that the file exists and has a plausible size.

**4. Turn on maintenance mode and stop background work**

Skip this step on the first release.

```powershell
C:\xampp\php\php.exe "$root\current\artisan" down --retry=60
```

```powershell
C:\xampp\php\php.exe "$root\current\artisan" queue:restart
```

```powershell
Disable-ScheduledTask -TaskName "LMS Queue"; Disable-ScheduledTask -TaskName "LMS Scheduler"
```

Disabling a task does not stop a process that is already running. Wait until the worker has finished its current job and its `php.exe` process has ended.

**5. Run migrations with the migration account**

Laravel gives real environment variables priority over `.env`, as long as the configuration is not cached yet:

```powershell
$env:DB_USERNAME = "lms_migrate"; $env:DB_PASSWORD = [Net.NetworkCredential]::new('', (Read-Host "Migration password" -AsSecureString)).Password
```

```powershell
C:\xampp\php\php.exe "$release\artisan" migrate --force
```

```powershell
Remove-Item Env:DB_USERNAME, Env:DB_PASSWORD
```

**6. Switch to the new release**

```powershell
Stop-Service "Apache2.4"
```

```powershell
if (Test-Path "$root\current") { cmd /c rmdir "$root\current" }
```

```powershell
New-Item -ItemType Junction -Path "$root\current" -Target $release
```

```powershell
C:\xampp\php\php.exe "$release\artisan" optimize
```

`rmdir` without `/s` removes only the junction. Never use a recursive delete on `current` or on a release's `storage`, because it could delete shared files.

**7. Start and check**

```powershell
Start-Service "Apache2.4"
```

```powershell
C:\xampp\php\php.exe "$root\current\artisan" up
```

```powershell
Enable-ScheduledTask -TaskName "LMS Queue"; Enable-ScheduledTask -TaskName "LMS Scheduler"
```

Then complete the checks in section 11.

### Rollback

1. Turn on maintenance mode, disable the two tasks and stop Apache.
2. Point `current` at the previous release and run its `artisan optimize`.
3. Start Apache, turn off maintenance mode and enable the tasks.

Write migrations so that the previous release still works with the new structure: add first, and remove in a later release. Restore the database only when data is damaged, because it loses everything entered since the backup.

Keep the last three releases. Before deleting an older one, remove its `storage` junction with `cmd /c rmdir`.

## 8. Queue worker and scheduler

Both run through Windows Task Scheduler, which needs no additional software.

PHP on Windows has no `pcntl` extension. Laravel therefore cannot stop a job that runs too long, and the `--timeout` option has no effect. The worker below exits by itself every hour, and Task Scheduler starts it again within a minute.

```powershell
$principal = New-ScheduledTaskPrincipal -UserId "NT AUTHORITY\LOCAL SERVICE" -LogonType ServiceAccount
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1)

$worker = New-ScheduledTaskAction -Execute "C:\xampp\php\php.exe" `
    -Argument "artisan queue:work --queue=high,default,low --tries=3 --backoff=30 --sleep=3 --max-time=3600 --memory=256" `
    -WorkingDirectory "D:\apps\lms\current"
$workerSettings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero) -StartWhenAvailable
Register-ScheduledTask -TaskName "LMS Queue" -Action $worker -Trigger $trigger -Principal $principal -Settings $workerSettings

$scheduler = New-ScheduledTaskAction -Execute "C:\xampp\php\php.exe" `
    -Argument "artisan schedule:run" -WorkingDirectory "D:\apps\lms\current"
$schedulerSettings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 10) -StartWhenAvailable
Register-ScheduledTask -TaskName "LMS Scheduler" -Action $scheduler -Trigger $trigger -Principal $principal -Settings $schedulerSettings
```

- Without the worker, no password reset, verification or break-glass email is sent. Without the scheduler, the end of expired break-glass access is recorded late, although the access itself stops on time.
- `IgnoreNew` keeps exactly one worker running. For more capacity, register a second task under another name.
- Test after a reboot that both tasks start without anyone signing in.
- Keep `DB_QUEUE_RETRY_AFTER` at 90 or more, and every job under 60 seconds.
- A stuck worker does not end by itself. Alert when the oldest waiting job is older than 10 minutes.

## 9. Backup and recovery

| Item | Frequency | Keep |
| --- | --- | --- |
| Database dump | Daily, and before each release | 30 days, plus 12 monthly |
| `shared\storage\app` | Daily | 30 days |
| `.env`, and the Apache, PHP and database configuration | After each change | Encrypted, apart from the database |
| Audit log export | Daily | 5 years, in a location the service account can add to but not change |

Keep one copy on another device and one offline or in another location. Encrypt copies that leave the server.

Store the backup account's credentials in an option file that only administrators can read, for example `D:\apps\lms-ops\backup.cnf`:

```ini
[client]
host=127.0.0.1
user=lms_backup
password=<backup password>
```

```powershell
$file = "D:\backups\lms\lms-$(Get-Date -Format yyyyMMdd-HHmm).sql"; & "C:\xampp\mysql\bin\mysqldump.exe" --defaults-extra-file="D:\apps\lms-ops\backup.cnf" --single-transaction --routines --triggers --hex-blob --result-file="$file" lms
```

Use `--result-file` and not `>`, because PowerShell can change the text encoding of redirected output.

**Restore into a new, empty database first.** Never load a dump over the live database as a first step:

1. Create `lms_restore` and an account for it.
2. In the database client, select `lms_restore` and run `SOURCE D:/backups/lms/<file>.sql;`.
3. Compare the row counts of `users`, `company_memberships`, `enrollments` and `certificates` with expectations, and check that the audit log triggers exist.
4. Only for a real recovery: turn on maintenance mode, keep a copy of the damaged database, and then point the application at the restored one.

**Restore test, every three months:** restore the latest dump and files to a separate server or database, start the application against it, sign in, open a course file and download a certificate. Record how long it took. The PRD targets are at most 24 hours of lost data and 8 hours to restore.

## 10. Network and server hardening

- Allow inbound 443, and 80 for the redirect. Allow Remote Desktop only through a VPN or from administrator addresses.
- Keep port 3306 closed to the network.
- Allow outbound SMTP and, if the password breach check is used, HTTPS.
- Install Windows updates monthly. Follow security announcements for Apache, PHP, Laravel and the database. After 31 December 2026, PHP 8.2 gets no more community fixes, so assess each new vulnerability and tell the owner.
- Use named administrator accounts with multi-factor sign-in.
- Automate TLS certificate renewal, and alert 21 days before expiry.
- Synchronize the clock. Due dates, quiz deadlines and two-factor codes depend on it.

## 11. Checks after each release

- [ ] `https://lms.example.com/up` returns 200
- [ ] HTTP redirects to HTTPS
- [ ] The other sites in XAMPP still work
- [ ] `/phpmyadmin` cannot be opened from another computer
- [ ] `/.env`, `/composer.json` and `/storage/logs/laravel.log` return 403 or 404
- [ ] Sign-in works, including two-factor
- [ ] The sign-in page is in Indonesian, and switching to English works
- [ ] A test account with two companies can switch, and sees only the active one
- [ ] A Livewire table filters and sorts without console errors
- [ ] A learner can open a PDF and seek within a video
- [ ] A test notification is queued, processed and delivered
- [ ] Both scheduled tasks have run in the last two minutes
- [ ] `php artisan migrate:status` shows nothing pending
- [ ] No new errors in the Laravel, PHP and Apache logs
- [ ] `APP_DEBUG` is off: an unknown address shows the plain error page

## 12. Monitoring

| Signal | Alert when |
| --- | --- |
| `/up` | Fails twice in a row |
| Oldest waiting job | Older than 10 minutes |
| Failed jobs | More than 0 new in an hour |
| Scheduler | No run for 5 minutes |
| Free disk space | Below 20% |
| Memory and CPU | Above 85% for 15 minutes |
| Last good backup | Older than 26 hours |
| Last audit log export | Older than 26 hours |
| Emergency break-glass access without review | Older than 2 days |
| TLS certificate | Under 21 days left |

## 13. Troubleshooting

| Symptom | Likely cause |
| --- | --- |
| Composer or Laravel reports a PHP version that is too old | The release was built with a newer PHP. Build it again with PHP 8.2 |
| An extension is missing | It is switched off in `C:\xampp\php\php.ini`, or Apache was not restarted |
| Every page except the home page gives 404 | `mod_rewrite` is off or `AllowOverride` is not `All` |
| Old code after a release | Apache was not restarted, or `current` points to the old release |
| Changes to `.env` have no effect | Configuration is cached. Copy the file to the release and run `php artisan optimize` |
| Error 500 with no Laravel log | The service account cannot write to `storage\logs` |
| Uploads fail at a certain size | Compare `upload_max_filesize`, `post_max_size` and `LimitRequestBody` |
| Jobs wait forever | "LMS Queue" is disabled, or its working directory is wrong |

## 14. Information needed before the first deployment

Keep the answers in private notes, not here:

- **Database name, port and accounts, and whether the database is empty and used by the LMS alone**
- Exact PHP 8.2 and XAMPP versions, and the enabled PHP extensions
- Which other sites use the same XAMPP, and who approves changes to it
- Windows Server version, size, and whether it belongs to a domain
- Whether users reach it from the internet or only the internal network
- Host name, DNS and source of the TLS certificate
- Mail server and sender address
- Backup destination and who receives alerts
- Whether a staging server is available
