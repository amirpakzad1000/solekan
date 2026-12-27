# SEO Monitor - Quick Start Guide

## Installation (3 Steps)

### 1. Run Migrations

```bash
php artisan migrate
```

This creates the `seo_monitor_alerts` table.

### 2. Dump Autoload

```bash
composer dump-autoload
```

This ensures the module is properly autoloaded.

### 3. Test the Installation

```bash
php artisan seo-monitor:scan
```

You should see output like:

```
Starting SEO health scan...
Scan completed at: 2026-01-24 15:30:00

=== INDEX HEALTH ===
Properties: 150 indexable, 45 noindex
Sold/Expired: 12
Cities: 20 indexable, 5 noindex
Neighborhoods: 35 indexable, 8 noindex

=== SITEMAP INTEGRITY ===
...

✓ SEO monitoring scan complete
```

## Access the Dashboard

Visit: `http://yourdomain.com/admin/seo-monitor`

## Configuration (Optional)

Add to your `.env` file:

```env
# SEO Monitor Configuration
SEO_MONITOR_EMAIL_ALERTS=false
SEO_MONITOR_CANONICAL_DRIFT_THRESHOLD=30
SEO_MONITOR_SCAN_SAMPLE_SIZE=500
SEO_MONITOR_SCAN_SCHEDULE=daily
SEO_MONITOR_SCAN_SCHEDULE_TIME=03:00
```

## Enable Email Alerts (Optional)

1. Set `SEO_MONITOR_EMAIL_ALERTS=true` in `.env`

2. Edit `config/seo-monitor.php`:

```php
'alert_email_recipients' => [
    'admin@offerhouse.com',
    'seo@offerhouse.com',
],
```

3. Ensure your mail configuration is working

## Scheduler Setup

The scan runs automatically based on your schedule. Ensure Laravel scheduler is running:

Add to crontab:

```bash
* * * * * cd /path-to-offerhouse && php artisan schedule:run >> /dev/null 2>&1
```

## Common Commands

### Manual Scan
```bash
php artisan seo-monitor:scan
```

### Clear Cache
```bash
php artisan cache:forget seo_monitor_last_scan
```

### Run Tests
```bash
vendor/bin/phpunit modules/studiobarg/SeoMonitor/tests
```

## Dashboard Features

- **KPI Cards**: Quick metrics at a glance
- **Recent Alerts**: Top 10 most recent alerts
- **Top Issues**: Canonical fallback pages, sold/expired leaks
- **Refresh Button**: Force new scan (cache cleared)

## Alert Severity Levels

- 🔴 **CRITICAL**: Sold/expired in sitemap (immediate fix required)
- 🟠 **HIGH**: Invalid JSON-LD, thin locations indexed
- 🟡 **MEDIUM**: Canonical drift spike, many missing links
- 🔵 **LOW**: Few missing links

## Troubleshooting

### Memory Issues
Reduce sample size:
```env
SEO_MONITOR_SCAN_SAMPLE_SIZE=200
```

### Scan Takes Too Long
Use sampling instead of 'all':
```env
SEO_MONITOR_SCAN_SAMPLE_SIZE=300
```

### No Alerts Showing
1. Run scan manually: `php artisan seo-monitor:scan`
2. Check logs: `storage/logs/laravel.log`
3. Check database: `SELECT * FROM seo_monitor_alerts`

### Dashboard Shows Old Data
Cache TTL is 1 hour. Either:
- Wait 1 hour
- Click "Refresh Scan" button
- Run `php artisan cache:forget seo_monitor_last_scan`

## Support

For issues or questions, contact the development team.

## Next Steps

1. Review the dashboard metrics
2. Fix any CRITICAL alerts immediately
3. Schedule regular reviews of HIGH/MEDIUM alerts
4. Consider adjusting thresholds based on your site's needs
