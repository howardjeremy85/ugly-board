UGLYBOARD 0.1.0 ALPHA 4
======================
The beginner PHP forum now supports guest topics and replies.
It still uses basic PHP files and HTML tables.

REQUIRES: PHP 8.2+ with PDO SQLite.

FRESH INSTALL
1. Upload the files inside uglyboard/ to the web directory.
2. Ensure data/ is writable and blocked from direct web access.
3. Open install.php and make your admin password.
4. Open admin.php and log in as admin.

UPGRADE FROM ALPHA 2 (OR ALPHA 1)
1. Back up your entire forum, especially data/forum.sqlite.
2. Upload the updated application files. Keep your existing data/forum.sqlite.
3. Log into admin.php and open upgrade.php.
4. Click Run Alpha 3 Update. You may safely run it again if needed.
5. Try creating a topic and replying, and test the topic controls in admin.php.
6. Remove install.php and upgrade.php after installation/upgrading.

NEW
- Create guest topics (name, subject, message).
- Post replies as a guest, with locked-topic checks.
- Administrators can lock, unlock, pin, unpin or delete topics.
- Sticky topics appear first in topic lists.
- Simple post limits, CSRF form tokens and an anti-bot field.
- Database migration for existing Alpha forums.

NOT IN ALPHA 3
- Member registration, private messages, advanced moderation or a full permissions system.

IMPORTANT
Keep this on a PRIVATE TEST SITE. Guest posting is open to visitors; there is
not yet account moderation, CAPTCHA, or an IP-based spam filter. The source is
an educational, evolving hobby project, not production-hardened software.
