# User Guide - Campus Lost & Found

Campus Lost & Found is a web application for reporting lost and found items on campus, and returning them to their rightful owners through a verified claim process. This guide explains how to install the application, how to use each feature, and the security countermeasures implemented throughout the system.

## About the Application

This application connects people who have lost an item with those who found it, without exposing personal data to the public. All pages require authentication and can only be accessed after logging in, as the content is intended strictly for the campus community.

**Main Workflow:**

1. The finder posts a found item and records a secret trait that is never shown to the public.

2. The owner searches for their item and submits a claim by describing traits that only the true owner would know.

3. The finder compares the claimant's answer against the secret trait, then accepts or rejects the claim.

4. Once accepted, the post is automatically marked as resolved, and both parties arrange the handover via direct messages.

| Role | Capabilities |
| ----- | ----- |
| **User** | Register and log in, create/edit/delete their own posts, search, comment, send messages, submit and decide on claims, edit profile, and change password |
| **Admin** | All user capabilities, plus viewing the dashboard summary, deactivating or reactivating accounts, changing roles, deleting or restoring any post and comment, and reading activity logs |

## System Requirements and Installation

The application runs on XAMPP without modifying Apache's configuration, and a single installer script sets up the database, database user, configuration file, and initial accounts. Tested on XAMPP with PHP 8.2 and MariaDB 10.4.

**Requirements:**

* XAMPP with PHP 8.0 or newer, Apache, and MySQL/MariaDB.

* PHP extensions `pdo_mysql`, `mbstring`, and `fileinfo` (enabled by default in XAMPP), as well as `gd` (must be enabled manually, used for image processing).

* Modern web browser (Chrome, Edge, or Firefox).

**Installation Steps:**

1. Extract `lost-found-grup3-a8ec7cd.zip` into `C:\xampp\htdocs\`, creating the folder `C:\xampp\htdocs\lost-found`.

2. Open `C:\xampp\php\php.ini`, change `;extension=gd` to `extension=gd`, and save the file.

3. Start (or restart) Apache and MySQL in the XAMPP Control Panel.

4. Open Command Prompt and run the installer:

   ```
   cd C:\xampp\htdocs\lost-found
   C:\xampp\php\php.exe setup\install.php
   ```

5. Press Enter at each prompt to use the default values. The installer checks required PHP extensions, creates the `lostfound` database, creates a dedicated database user with a random password, writes the `.env` file, and creates the admin and demo accounts.

6. Record the passwords displayed at the end of the installation. Passwords are stored strictly as hashes and cannot be viewed again.

7. Open `https://localhost/lost-found` in your browser. Because XAMPP uses a self-signed certificate, your browser will show a warning once: choose **Advanced**, then proceed to the site.

> If the `https` address cannot be opened at all (for example, if port 443 is used by another application), change `APP_URL` in the `.env` file to `http://localhost/lost-found`. To reinstall, drop the `lostfound` database via phpMyAdmin, delete the `.env` file, and run the installer again.

## Demo Accounts

The installer creates three accounts. Passwords are randomly generated and shown only once at the end of installation. New accounts can also be created through the Register page.

| Username | Role | Demo Data |
| ----- | ----- | ----- |
| `admin` | Admin | Access to the Admin Panel |
| `andi` | User (finder) | Posted "Dompet kulit cokelat" (found) and "Botol minum biru", and received a pending wallet claim from Sinta |
| `sinta` | User (owner) | Posted "Kunci motor Honda" and "Kalkulator Casio" (lost), and submitted a wallet claim to Andi |

To test the end-to-end claim workflow, log in as `andi`, open **Messages**, and accept or reject the claim from Sinta.

## User Guide

### Register and Log In

1. Open `https://localhost/lost-found`. Unauthenticated users are automatically redirected to the Login page.

2. **New user:** click **Register**, then fill in your username (3–30 characters: letters, numbers, or underscores), display name, email, and a password of at least 8 characters. Once registered, you are automatically logged in.

3. **Existing user:** enter your username and password, then click **Log In**.

4. **To log out:** click your name in the top right corner and select **Log Out**.

### Searching for Items

The **Search Items** (home) page displays active posts, sorted newest first, 12 per page. A red badge indicates a lost item, and a green badge indicates a found item.

1. Type keywords to search by title, description, or location (e.g., "wallet" or "Building A").

2. Select **Type** (Lost or Found), **Category**, and **Status** (Active, Resolved, or All).

3. Click **Search**.

4. Click any card to open its detail page.

### Creating a Post

1. Click **Create Post** in the top navigation bar.

2. Choose the type: **I lost an item** or **I found an item**.

3. Fill in the title, category, location, date of incident, and description.

4. Fill in **Secret Trait**, which is a detail only the true owner would know (e.g., wallet contents or a sticker inside). Only you can see this field, so do not write it in the public description.

5. **Optional:** attach a JPG or PNG photo, up to 2 MB. Photo metadata, including GPS location, is stripped automatically.

6. Click **Publish Post**.

Posts can be edited or deleted from their detail page. Once the item has been returned to its owner, open **Edit** and change the status to **Resolved**.

### Post Details and Comments

The detail page displays the photo, location, date, author, description, and comments.

* Any user can comment, for example to share tips on where an item was spotted. Comments are visible to everyone, so do not post personal data or secret traits here.

* You can delete your own comments using the **Delete** button.

* The right-hand panel shows **Submit Claim** for found items, or **Contact Owner** for lost items. If you have already reached out, the button changes to **Open Conversation** along with the claim status.

* The post author sees the secret trait, **Edit** and **Delete** buttons, and the list of incoming claims.

### Submitting a Claim or Contacting the Owner

If your item is listed under a Found post:

1. Open the post and click **Submit Claim**.

2. Provide proof of ownership by describing details not mentioned in the post (e.g., bag contents, stickers, or name on a card).

3. Click **Send Claim**. The claim appears in **Messages** with the status *Pending decision*.

If you found an item listed under a Lost post, click **Contact Owner** and explain where you found it and where it is currently kept. Each user can only have one conversation per post; subsequent messages are sent in the same thread.

### Verifying a Claim as the Finder

1. Open the **Messages** menu. A red badge indicates the number of unread messages.

2. Open the claim conversation. At the top, you will see the secret trait you recorded—visible only to you.

3. Compare the secret trait with the claimant's proof. If needed, ask for additional details via message replies.

4. Click **Accept Claim** if it matches, or **Reject** if it does not. Accepting a claim automatically marks the post as *Resolved* and rejects any other pending claims for the same item.

5. Coordinate the handover time and location via messages.

### Profile and Change Password

Access the profile menu by clicking your name in the top right corner.

* **My Profile:** displays your name, bio, count of lost, found, and resolved posts, and your post list. Email addresses are not shown to other users.

* **Edit Profile:** update your display name and bio. Usernames cannot be changed.

* **Change Password:** enter your current password, followed by your new password twice. Once changed, all active sessions on other devices are automatically logged out.

### Admin Panel

The **Admin Panel** menu only appears for admin accounts. Regular users who attempt to access the URL directly are denied, and the attempt is logged.

* **Summary:** total users, active posts, pending claims, failed logins in the last 24 hours, and recent security events.

* **Users:** search users, deactivate or reactivate accounts, and change roles between admin and user. Deactivated users are immediately logged out of all sessions. Admins cannot modify their own account.

* **Posts:** view all posts, including soft-deleted ones, and delete or restore them.

* **Activity Logs:** view all important events, filterable by category (login, security, posts, claims, conversations, admin actions, profile).

* Admins can also delete any user's comment directly from the post detail page.

## Security Countermeasures

Every feature implements custom security controls built without external frameworks, with global protections centralized in a single initialization file. Every page and action loads this initialization file on the first line, which hides errors, sets security headers, restricts PHP file access (`open_basedir`), redirects HTTP to HTTPS, starts a hardened session, and validates CSRF tokens on every POST request. As a result, new pages are automatically protected.

| Feature | Threat | Controls Implemented | OWASP 2021 |
| ----- | ----- | ----- | ----- |
| **Register & Login** | Brute force, credential stuffing, leaked passwords, account enumeration | Passwords are hashed using bcrypt (cost 12). Password policy: minimum 8 characters, maximum 72 bytes (bcrypt limit), rejects common passwords and those containing the username. Failed login rate limiting per account+IP (5), per IP (20), and per account (30) within 15 minutes; implemented as temporary throttling rather than permanent lockouts so others cannot intentionally lock someone's account. Generic error messages for non-existent usernames and wrong passwords, combined with dummy hash verification to equalize response times. Session ID is regenerated upon login. | A07, A02 |
| **Sessions** | Session hijacking, session fixation | Session cookies use `HttpOnly`, `Secure`, `SameSite=Lax`, scoped to the application path. `use_strict_mode` rejects attacker-supplied session IDs, and session IDs are never passed via URL. Automatic logout after 30 minutes of inactivity and a maximum lifetime of 8 hours. User data is reloaded from the database on every request; changing a password or deactivating an account immediately invalidates all other sessions (`session_version`). | A07 |
| **Posts & Photo Upload** | Web shell, polyglot files, SVG XSS, large file DoS, GPS location leak | Strictly JPG/PNG only; file type is verified from file contents (`finfo` + `getimagesize`), not extension or `Content-Type`. Maximum 2 MB and 5000 px per side (prevents decompression bombs). Images are re-encoded with GD into a fresh JPEG, stripping hidden payloads and EXIF/GPS metadata. Random 128-bit filenames stored outside the webroot, served only through a dedicated script that checks login and post status. | A04, A03 |
| **Edit & Delete Posts** | IDOR, CSRF | Ownership is verified prior to the action and enforced again in the SQL clause `WHERE id = :id AND user_id = :user_id`. Deletion uses soft delete (`deleted_at`). Unauthorized attempts to access another user's post are logged as `security.idor_blocked`. | A01 |
| **Search** | SQL injection | All queries use PDO prepared statements with `ATTR_EMULATE_PREPARES = false`, ensuring data is never interpreted as SQL syntax. Filters for type, category, and status are validated against an allowlist. `%` and `_` characters from user input are escaped to prevent wildcard abuse. | A03 |
| **Comments** | Stored XSS | All dynamic output is escaped through a single helper function (`htmlspecialchars` with `ENT_QUOTES`). `Content-Security-Policy` header sets `script-src 'self'` with no inline scripts, blocking any payload that might bypass escaping. | A03 |
| **Messages & Claims** | Reading or writing others' DMs (IDOR), fake claims | Every conversation query requires the user to be a participant (`starter_id` or `owner_id`). Only the post author can decide on claims. Secret traits are shown exclusively to the post author. One conversation per user per post (`UNIQUE` constraint). | A01, A04 |
| **Profile** | IDOR, mass assignment | The edit page does not accept an ID parameter and always targets the session user. Only display name and bio are read from the form; other fields like role are ignored. Email is hidden from public profiles. Changing a password requires the current password, limited to 5 failed attempts per 15 minutes. | A01 |
| **All Forms** | CSRF | A 256-bit random token per session is validated on every POST request using `hash_equals`, paired with `Origin` header checks. Logout is only allowed via POST. | A01 |
| **Admin Panel** | Forced browsing, privilege escalation | Admin role verification is called at the top of every admin page and action. Roles are fetched fresh from the database on every request. Admins cannot deactivate or demote themselves. Denied access attempts are logged as `security.forced_browsing`. | A01 |
| **Activity Logs** | Undetected attacks, log injection | Failed and successful logins, throttling, IDOR, CSRF, rejected uploads, and admin actions are recorded to both the database and log files. CR/LF and control characters are stripped before writing. Passwords, tokens, and session IDs are never logged. | A09 |
| **Anti-Spam** | Spam, disk exhaustion | Database-backed rate limits: 10 registrations/hour per IP, 10 posts/hour, 10 comments/5 minutes, 5 new claims/hour, 30 messages/5 minutes. Client IP is read exclusively from `REMOTE_ADDR`, never from spoofable headers. | A04 |
| **Server Configuration** | Error leakage, version exposure, sensitive file downloads | Errors are never displayed to users. `X-Powered-By` header is removed. Web server rules only expose the public directory and deny access to sensitive files. Database credentials are generated by the installer with a random password. The database user only has `SELECT`, `INSERT`, `UPDATE`, and `DELETE` privileges. HTTPS redirects use the configured URL, not the `Host` header. Bootstrap is hosted locally with a hash matching the official release. | A05 |

All controls above have been tested against real attacks using `curl` (over 130 test cases, including on a fresh install from the ZIP archive), and all attacks were successfully blocked.

## Known Limitations for Users

Some messages you may encounter while using the application are intentional security features rather than bugs.

| Situation | Cause | What to Do |
| ----- | ----- | ----- |
| "Too many failed login attempts" | 5 wrong passwords for the same account within 15 minutes | Wait 15 minutes and try again |
| "Your session has expired" | Inactive for 30 minutes, or logged in for over 8 hours | Log in again |
| "Form session is no longer valid" | Page left open too long, or session changed in another tab | Refresh the page and resubmit the form |
| "Maximum photo size is 2 MB" or "Photo must be JPG or PNG" | Image file is too large or format is unsupported | Resize/compress the photo or convert it to JPG/PNG |
| "You are performing this action too frequently" | Anti-spam rate limit reached (e.g., more than 10 comments in 5 minutes) | Wait a few minutes |
| Immediately logged out and asked to log in again | Password was changed on another device, or account was deactivated by an admin | Log in with your new password, or contact an admin |

Messages and claims do not update in real time. Refresh the **Messages** page to see the latest replies.