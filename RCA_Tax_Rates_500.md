# Root Cause Analysis: /tax-rates HTTP 500 Error

## 1. Issue Description
Users experienced an HTTP 500 Internal Server Error when accessing the `/tax-rates` endpoint.

## 2. Root Cause
The error was caused by a missing route definition for `GroupTaxController`.
- The view `resources/views/tax_rate/index.blade.php` calls `action('GroupTaxController@create')` to generate a URL for the "Add Tax Group" button.
- Laravel's `action()` helper requires the controller action to be registered in the routing system.
- The `GroupTaxController` routes were missing from `routes/web.php`, causing the helper to throw an "Action not defined" exception during view rendering.

## 3. Secondary Findings
During the investigation, a secondary error was discovered that prevented route verification:
- `Call to undefined method App\Utils\ProductUtil::barcode_types()`
- The `ProductController` (instantiated during route listing) tried to call this method, which was missing from the `ProductUtil` class.

## 4. Resolution
### 4.1. Route Registration
Added the following line to `routes/web.php`:
```php
Route::resource('group-taxes', 'GroupTaxController');
```

### 4.2. Code Fix
Implemented the missing `barcode_types()` method in `App\Utils\ProductUtil.php` to return the supported barcode types array.

### 4.3. Cache Clearing
Executed:
- `php artisan route:clear`
- `php artisan view:clear`

## 5. Verification
- **Automated Test:** Created `tests/Feature/TaxRateTest.php` which confirms that `group-taxes.create` and `tax-rates.index` routes are now correctly registered.
- **Route List:** Verified via `php artisan route:list` that `group-taxes` routes are present and mapped to the correct controller actions.
