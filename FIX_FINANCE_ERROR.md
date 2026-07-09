
# Fix: Finance Section Server Connection Error

## Issue
The user reported "Erro de conexão com o servidor" (Connection error with server) when accessing the finance section.

## Cause
A standard PHP method `DatePeriod::create` was used, which is only available in very recent PHP versions or might be a hallucinated static alias depending on the context. The standard, cross-version compatible way to instantiate `DatePeriod` is using `new DatePeriod()`. This likely caused a "Fatal Error" on the server (status 500), which the frontend interpreted as a connection error.

## Resolution
Changed the instantiation of `DatePeriod` in `api_financeiro.php`.

**Before:**
```php
$interval = DatePeriod::create($startInterval, new DateInterval('P1D'), $endInterval);
```

**After:**
```php
$interval = new DatePeriod($startInterval, new DateInterval('P1D'), $endInterval);
```

## Files Modified
- `api_financeiro.php`

## Status
- Fix applied.
- Deployed via `_deploy_financeiro.php`.
