# Welcome to XNova !
Hi! XNova is an Open Source project clone of the original space game, OGame.

This project is an old project, which is currently being updated and gradually rewritten. The main goal is to correct bugs, optimize the game and make it more reliable.

Game development is slow, as I do this in my spare time.

Feel free to contribute and comment :)

## Prerequisites

 - A server running Linux or Windows
 - PHP 8.5.13 or a later PHP 8.5 patch release (with bcmath, gd, mbstring and pdo_mysql enabled)
 - MySQL or MariaDB
 - Apache2 or ngix webserver
 ... and that's all !

## Local development/setup
To setup a local development environment follow the next steps:
1. Create database and user and grant database access rights for the user. Remind the credentials as they are needed with for the game installation
2. Install dependencies using composer by running ``composer install``
3. Run a local webserver from CLI: ``php -S 127.0.0.1:8000 -t .``
4. Open a webbrowser and visit `127.0.0.1:8000`
5. Follow the game installation steps
6. Login and enjoy

## Upgrade an existing database to Unicode

New installations create XNova tables with `utf8mb4` and `utf8mb4_unicode_ci`.
For an existing installation, stop web requests and scheduled jobs, then back up the database including its triggers.
From the project root, run `php install/migrate-utf8.php` to preview the changes for the tables configured in `config.php`.
Run `php install/migrate-utf8.php --apply` to convert those tables, then run the preview again to verify that nothing remains.

For an existing installation, run `php install/migrate-authentication.php` before using the updated site. PHP must support Argon2id. Existing MD5 password hashes are upgraded after a successful sign-in. Existing sessions and legacy remember-me cookies require users to sign in again. Password recovery requires working PHP mail delivery.

The conversion uses each column's declared source encoding and may widen `TEXT` columns to preserve capacity. Review any text that was already stored with corrupted characters separately.

 ## Project status
 **UNSTABLE** - may contain bugs, may be slow... W.I.P !
 
 ## Next project steps
 - Rewrite of the Galaxy view
 - Rewriting of alliances
 - Rewrite of the management of points and their calculation
 And many more ! 

 ## Used projects
  - [Mustache Template Engine](https://github.com/bobthecow/mustache.php) by [bobthecow](https://github.com/bobthecow)
  - [jenstornell](https://github.com/jenstornell)'s [Tiny HTML Minifier](https://github.com/jenstornell/tiny-html-minifier)
  - OGame [classic skin](https://github.com/Caffe1neAdd1ct/ogame-origin-epic-blue) hosted by [Caffe1neAdd1ct](https://github.com/Caffe1neAdd1ct/)
  
**Thank you guys !** 
