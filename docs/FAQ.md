# FAQ

Maintained by Platform team. Add a question every time a team gets stuck on something another team could hit too.

## Setup

**`could not find driver` when migrating**
Enable `pdo_sqlite` (or `pdo_mysql`) in `php.ini`. In XAMPP: open `php.ini`, remove the `;` before `extension=pdo_sqlite`, restart.

**`No application encryption key has been specified`**
Run `php artisan key:generate`.

**`Database file at path ... does not exist` when migrating**
Create the SQLite file first: `New-Item database\database.sqlite -ItemType File` (PowerShell) or `touch database/database.sqlite` (macOS/Linux), then run `php artisan migrate:fresh --seed`.

**Composer install fails: `The zip extension and unzip/7z commands are both missing`**
Enable `zip` in `php.ini` (XAMPP: remove the `;` before `extension=zip`, then restart the terminal). Or run Composer with the extension for one command: `php -d extension=zip C:\ProgramData\ComposerSetup\bin\composer.phar install`.

**`php artisan test` shows 1 skipped test**
`CancelOrderFlowTest` is skipped until the Orders cancel feature and Inventory stock restore are merged; Platform enables it in its Must 2 PR. All other tests should pass.

**My new route returns 404**
Check that it is in your module's `routes.php`, then run `php artisan route:clear` and `php artisan route:list --path=<your-uri>`.

## Git

**I committed to `develop` by mistake**
Don't push. Run `git branch feature/<module>-<task>` (saves your work), then `git reset --hard origin/develop`, then `git checkout feature/<module>-<task>`.

**My PR has conflicts**
`git checkout develop && git pull && git checkout <your-branch> && git merge develop`, fix the marked files, then commit and push. Ask Platform team if the conflict is in another team's files.

**My commits are attributed to a different GitHub account / pushes use someone else's login**
Set your identity in the repo: `git config --local user.name "<you>"` and `git config --local user.email "<your GitHub email>"`. Windows stores push credentials in Credential Manager: if `cmdkey /list` shows `git:https://github.com` under another user, remove it (`cmdkey /delete:git:https://github.com`) and sign in with your own account on the next push.

## Modules

**How do I call another team's code?**
Type-hint its interface from `app/Contracts` in your constructor or controller method. Laravel passes in the implementation.

**I need another team's method that isn't built yet**
Code against the interface anyway; the starter returns safe placeholder data. Tell that team directly or through their liaison.
