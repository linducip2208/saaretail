# SAARETAIL DEPLOYMENT RUNBOOK

Prerequisites: PHP 8.3, Laravel 13, MySQL 8.4, Redis, Node LTS; domain+SMTP+payment secret via env/secret manager.
Urutan: backup central+tenant -> `php artisan saas:migrate-central` -> `saas:tenant-migrate` (pre-backup) ->
`npm run build` -> `php artisan view:cache` -> `saas:launch-check` -> restart PHP-FPM/queue worker/scheduler.
Rollback: restore backup terenkripsi ke DB non-produksi dulu, verifikasi, baru cutover; jangan force push.
Belum terpasang: worker/Supervisor/cron service, restore drill root/scratch DB, off-site backup.
