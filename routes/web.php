<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

include_once('install_r.php');
use App\Models\Transaction;
use App\Models\Test;


use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::middleware(['authh'])->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/logout', 'Auth\LoginController@logout')->name('logout.get');

    Auth::routes();

    Route::get('/business/register', 'BusinessController@getRegister')->name('business.getRegister');
    Route::post('/business/register', 'BusinessController@postRegister')->name('business.postRegister');
    Route::post('/business/register/check-username', 'BusinessController@postCheckUsername')->name('business.postCheckUsername');
    Route::post('/business/register/check-email', 'BusinessController@postCheckEmail')->name('business.postCheckEmail');

    Route::get('/invoice/{token}', 'SellPosController@showInvoice')
    ->name('show_invoice');

});

Route::get('/payment', 'PaymentController@index')->name('payment.index');
Route::post('/paymentPix', 'PaymentController@paymentPix')->name('payment.pix');
Route::post('/paymentBoleto', 'PaymentController@paymentBoleto')->name('payment.boleto');
Route::post('/paymentCartao', 'PaymentController@paymentCartao')->name('payment.cartao');

Route::get('/payment/finish/{transaction_id}', 'PaymentController@finish')->name('payment.finish');

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
})->name('health');


Route::middleware(['auth'])->group(function () {
    Route::post('/mobile-sync/generate', 'MobileSyncController@generateToken')->name('mobile.sync.generate');
    Route::get('/mobile-sync/status', 'MobileSyncController@checkStatus')->name('mobile.sync.status');
});

//Routes for authenticated users only
Route::middleware(['authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu', 'CheckUserLogin', 'CheckPayment'])->group(function () {

    if (app()->environment('testing')) {
        Route::get('/__smoke/auth', function () {
            return response()->json(['ok' => true]);
        })->name('smoke.auth');
    }

    Route::get('/home', 'HomeController@index')->name('home');
    Route::get('/home/get-totals', 'HomeController@getTotals');
    Route::get('/home/product-stock-alert', 'HomeController@getProductStockAlert');
    Route::get('/home/purchase-payment-dues', 'HomeController@getPurchasePaymentDues');
    Route::get('/home/sales-payment-dues', 'HomeController@getSalesPaymentDues');
    Route::resource('users', 'ManageUserController');
    Route::resource('roles', 'RoleController');

    // Contacts
    Route::get('/contacts/import', 'ContactController@getImportContacts');
    Route::get('/contacts/map', 'ContactController@contactMap');
    Route::get('/contacts/check-contact-id', 'ContactController@checkContactId');
    Route::post('/contacts/import', 'ContactController@postImportContacts');
    Route::post('/contacts/send-ledger', 'ContactController@sendLedger');
    Route::post('/contacts/valida-cnpj-cadastrado', 'ContactController@validaCnpjCadastrado')->name('contacts.valida-cnpj');
    Route::get('/contacts/quick-add', 'ContactController@quickAdd');
    Route::get('/contacts/{id}/status', 'ContactController@updateStatus')->name('contacts.update-status');
    Route::resource('contacts', 'ContactController');

    // Products
    Route::get('/products/get-sub-categories', 'ProductController@getSubCategories');
    Route::get('/products/get-product-variation-form-part', 'ProductController@getProductVariationFormPart');
    Route::get('/products/get-variation-value-row', 'ProductController@getVariationValueRow');
    Route::get('/products/get-product-variation-row', 'ProductController@getProductVariationRow');
    Route::get('/products/get-variation-template', 'ProductController@getVariationTemplate');
    Route::get('/products/get-combo-product-entry-row', 'ProductController@getComboProductEntryRow');
    Route::get('/products/check-product-sku', 'ProductController@checkProductSku');
    Route::get('/products/quick-add', 'ProductController@quickAdd');
    Route::post('/products/save-quick-product', 'ProductController@saveQuickProduct');
    Route::post('/products/mass-destroy', 'ProductController@massDestroy');
    Route::post('/products/save-selling-prices', 'ProductController@saveSellingPrices');
    Route::post('/products/mass-deactivate', 'ProductController@massDeactivate');
    Route::post('/products/bulk-edit', 'ProductController@bulkEdit');
    Route::post('/products/bulk-update', 'ProductController@bulkUpdate');
    Route::get('/products/get-sub-units', 'ProductController@getSubUnits');
    Route::post('/products/update-product-location', 'ProductController@updateProductLocation');
    Route::post('/products/galery-save', 'ProductController@galerySave');
    Route::post('/products/toggle-woocommerce-sync', 'ProductController@toggleWooCommerceSync');
    Route::resource('products', 'ProductController');
    Route::resource('variation-templates', 'VariationTemplateController');
    Route::resource('selling-price-group', 'SellingPriceGroupController');
    Route::resource('units', 'UnitController');
    Route::resource('taxonomies', 'TaxonomyController');
    Route::resource('brands', 'BrandController');
    Route::resource('warranties', 'WarrantyController');
    Route::get('/labels/show', 'LabelsController@show');

    // Purchases
    Route::resource('purchases', 'PurchaseController');
    Route::resource('purchase-return', 'PurchaseReturnController');

    // Sells
    Route::get('/sells/drafts', 'SellController@getDrafts');
    Route::get('/sells/quotations', 'SellController@getQuotations');
    Route::get('/sells/shipments', 'SellController@shipments');
    Route::get('/sells/draft-dt', 'SellController@getDraftDatables');
    Route::get('/sells/duplicate/{id}', 'SellController@duplicateSell');
    Route::get('/sells/edit-shipping/{id}', 'SellController@editShipping');
    Route::put('/sells/update-shipping/{id}', 'SellController@updateShipping');
    Route::get('/sells/edit-fiscal/{id}', 'SellController@editFiscal');
    Route::put('/sells/update-fiscal/{id}', 'SellController@updateFiscal');
    Route::resource('sells', 'SellController');

    // POS
    Route::get('/pos/subscriptions', 'SellPosController@listSubscriptions');
    Route::resource('pos', 'SellPosController');

    // Discounts
    Route::resource('discount', 'DiscountController');


    Route::resource('naturezas', 'NaturezaController');
    Route::resource('veiculos', 'VeiculoController');
    Route::resource('cities', 'CityController');
    Route::resource('ibpt', 'IbptController');
    Route::get('/ibptlist/{id}', 'IbptController@list')->name('ibpt.list');

    Route::get('/update', 'UpdateController@index');
    Route::post('/sql', 'UpdateController@sql');

    Route::resource('inutilizacao', 'InutilController');
    Route::resource('import-xml', 'ImportXmlController');
    Route::post('/import-xml/preview', 'ImportXmlController@preview');

    Route::group(['prefix' => 'nfe'], function () {
        Route::get('/consultaCadastro', 'NfeController@consultaCadastro')->name('nfe.consultaCadastro');
        Route::get('/findCidade', 'NfeController@findCidade')->name('nfe.findCidade');
    });

    Route::get('/inutilizacao/{id}/issue', 'InutilController@issue');
    Route::post('/inutilizacao/issue', 'InutilController@issuePost');


    Route::group(['prefix' => '/ecommerce'], function(){
        Route::get('/config', 'EcommerceController@config');
        Route::post('/save', 'EcommerceController@save');
        
    });


    Route::group(['prefix' => '/carrosselEcommerce'], function(){
        Route::get('/new', 'CarrosselController@create');
        Route::get('/edit/{id}', 'CarrosselController@edit');
        Route::post('/store', 'CarrosselController@store');
        Route::put('/update/{id}', 'CarrosselController@update');
        Route::delete('/delete/{id}', 'CarrosselController@delete');
        
    });

    Route::group(['prefix' => '/clienteEcommerce'], function(){
        Route::get('/', 'ClienteEcommerceController@index');
        Route::get('/new', 'ClienteEcommerceController@create');
        Route::get('/edit/{id}', 'ClienteEcommerceController@edit');
        Route::post('/save', 'ClienteEcommerceController@save');
        Route::put('/update/{id}', 'ClienteEcommerceController@update');
        Route::delete('/delete/{id}', 'ClienteEcommerceController@delete');
        
        Route::get('/pedidos/{id}', 'ClienteEcommerceController@pedidos');

    });

    Route::group(['prefix' => 'enderecosEcommerce'],function(){
        Route::get('/{cliente_id}', 'EnderecoEcommerceController@index');
        Route::get('/edit/{id}', 'EnderecoEcommerceController@edit');
    });

    // ... MISSING ROUTES HERE (101-499) ...


    Route::get('business-location/activate-deactivate/{location_id}', 'BusinessLocationController@activateDeactivateLocation');

    //Business Location Settings...
    Route::prefix('business-location/{location_id}')->name('location.')->group(function () {
        Route::get('settings', 'LocationSettingsController@index')->name('settings');
        Route::get('settingsAjax', 'LocationSettingsController@settingsAjax');
        Route::post('settings', 'LocationSettingsController@updateSettings')->name('settings_update');
        Route::post('updateSettingsCertificado', 'LocationSettingsController@updateSettingsCertificado')->name('settings_update_certificado');
    });

    //Business Locations...
    Route::post('business-location/check-location-id', 'BusinessLocationController@checkLocationId');
    Route::resource('business-location', 'BusinessLocationController');

    //Invoice layouts..
    Route::resource('invoice-layouts', 'InvoiceLayoutController');

    //Expense Categories...
    Route::resource('expense-categories', 'ExpenseCategoryController');

    //Expenses...
    Route::resource('expenses', 'ExpenseController');
    Route::resource('revenues', 'RevenueController');

    Route::get('/revenues/receive/{id}', 'RevenueController@receive')->name('revenue.receive');
    Route::put('/revenues/{id}/receivePut', 'RevenueController@receivePut')->name('revenue.receivePut');

    //Accounts
    Route::get('/account/cash-flow', 'AccountController@cashFlow');
    Route::get('/account/get-fund-transfer/{id}', 'AccountController@getFundTransfer');
    Route::post('/account/post-fund-transfer', 'AccountController@postFundTransfer');
    Route::get('/account/get-deposit/{id}', 'AccountController@getDeposit');
    Route::post('/account/post-deposit', 'AccountController@postDeposit');
    Route::get('/account/close/{id}', 'AccountController@close');
    Route::get('/account/activate/{id}', 'AccountController@activate');
    Route::get('/account/get-account-balance/{id}', 'AccountController@getAccountBalance');
    Route::resource('account', 'AccountController');

    //Account Reports
    Route::get('/account/balance-sheet', 'AccountReportsController@balanceSheet');
    Route::get('/account/trial-balance', 'AccountReportsController@trialBalance');
    Route::get('/account/payment-account-report', 'AccountReportsController@paymentAccountReport');
    Route::get('/account/link-account/{id}', 'AccountReportsController@getLinkAccount');
    Route::post('/account/link-account', 'AccountReportsController@postLinkAccount');

    //Reports
    Route::get('/reports/profit-loss', 'ReportController@getProfitLoss');
    Route::get('/reports/purchase-sell', 'ReportController@getPurchaseSell');
    Route::get('/reports/service-staff-report', 'ReportController@getServiceStaffReport');
    Route::get('/reports/service-staff-line-orders', 'ReportController@serviceStaffLineOrders');
    Route::get('/reports/table-report', 'ReportController@getTableReport');
    Route::get('/reports/stock-expiry', 'ReportController@getStockExpiryReport');
    Route::get('/reports/stock-expiry-edit-modal/{purchase_line_id}', 'ReportController@getStockExpiryReportEditModal');
    Route::post('/reports/stock-expiry-update', 'ReportController@updateStockExpiryReport')->name('updateStockExpiryReport');
    Route::get('/reports/customer-group', 'ReportController@getCustomerGroup');
    Route::get('/reports/product-purchase-report', 'ReportController@getproductPurchaseReport');
    Route::get('/reports/product-sell-report', 'ReportController@getproductSellReport');
    Route::get('/reports/product-sell-report-with-purchase', 'ReportController@getproductSellReportWithPurchase');
    Route::get('/reports/product-sell-grouped-report', 'ReportController@getproductSellGroupedReport');
    Route::get('/reports/lot-report', 'ReportController@getLotReport');
    Route::get('/reports/purchase-payment-report', 'ReportController@purchasePaymentReport');
    Route::get('/reports/sell-payment-report', 'ReportController@sellPaymentReport');
    Route::get('/reports/product-stock-details', 'ReportController@productStockDetails');
    Route::get('/reports/adjust-product-stock', 'ReportController@adjustProductStock');
    Route::get('/reports/get-profit/{by?}', 'ReportController@getProfit');
    Route::get('/reports/items-report', 'ReportController@itemsReport');
    Route::get('/reports/get-stock-value', 'ReportController@getStockValue');
    
    Route::get('/reports/purchase-report', 'ReportController@purchaseReport');
    Route::get('/reports/sale-report', 'ReportController@saleReport');
    Route::get('/reports/expense-report', 'ReportController@getExpenseReport');
    Route::get('/reports/register-report', 'ReportController@getRegisterReport');
    Route::get('/reports/sales-representative-report', 'ReportController@getSalesRepresentativeReport');
    Route::get('/reports/sales-representative-total-expense', 'ReportController@getSalesRepresentativeTotalExpense');
    Route::get('/reports/sales-representative-total-sell', 'ReportController@getSalesRepresentativeTotalSell');
    Route::get('/reports/sales-representative-total-commission', 'ReportController@getSalesRepresentativeTotalCommission');
    Route::get('/reports/stock-adjustment-report', 'ReportController@getStockAdjustmentReport');
    Route::get('/reports/sales-trends', 'ReportController@getSalesTrends');
    Route::get('/reports/tax-report', 'ReportController@getTaxReport');
    Route::get('/reports/trending-products', 'ReportController@getTrendingProducts');
    Route::get('/reports/customer-suppliers', 'ReportController@getCustomerSuppliers');
    Route::get('/reports/stock-report', 'ReportController@getStockReport');

    //Business Settings
    Route::get('/business/settings', 'BusinessController@getBusinessSettings');
    Route::get('/business/download-certificado', 'BusinessController@downloadCertificado')->name('business.download-certificado');
    Route::post('/business/update', 'BusinessController@postBusinessSettings')->name('business.postBusinessSettings');
    Route::post('/business/test-email-configuration', 'BusinessController@testEmailConfiguration')->name('business.test_email_configuration');
    Route::post('/business/test-sms-configuration', 'BusinessController@testSmsConfiguration')->name('business.test_sms_configuration');
    
    //Invoice Settings
    Route::resource('invoice-schemes', 'InvoiceSchemeController');
    
    //Barcode Settings
    Route::resource('barcodes', 'BarcodeController');
    
    //Tax Rates
    Route::resource('tax-rates', 'TaxRateController');
    Route::resource('group-taxes', 'GroupTaxController');
    
    //Types of Service
    Route::resource('types-of-service', 'TypesOfServiceController');
    
    //Restaurant
    Route::group(['prefix' => 'modules'], function () {
        Route::resource('tables', 'Restaurant\TableController');
        Route::resource('modifiers', 'Restaurant\ModifierSetsController');
        Route::get('/import-modifiers', 'Restaurant\ModifierSetsController@importModifiers');
        Route::post('/post-import-modifiers', 'Restaurant\ModifierSetsController@postImportModifiers');
        
        Route::resource('kitchen', 'Restaurant\KitchenController');
        Route::resource('orders', 'Restaurant\OrderController');
    });
    
    Route::resource('bookings', 'Restaurant\BookingController');

    //Backup
    Route::resource('backup', 'BackUpController');
    
    //Notification Templates
    Route::resource('notification-templates', 'NotificationTemplateController');

    Route::get('/boletos/create/{id}', 'BoletoController@create');
    Route::get('/boletos/ver/{id}', 'BoletoController@ver');
    Route::get('/boletos/gerarRemessa/{id}', 'BoletoController@gerarRemessa');
    Route::post('/boletos/store', 'BoletoController@store');
    Route::post('/boletos/storeMulti', 'BoletoController@storeMulti');
    Route::get('/boletos/gerarMultiplos/{ids}', 'BoletoController@gerarMultiplos');


    Route::get('/remessasBoleto', 'RemessaController@index');
    Route::get('/remessasBoleto/download/{id}', 'RemessaController@download');
    Route::delete('/remessasBoleto/{id}/destroy', 'RemessaController@destroy')->name('remessa.destroy');
    Route::get('/remessasBoleto/boletosSemRemessa', 'RemessaController@boletosSemRemessa');
    Route::get('/remessasBoleto/gerarRemessas', 'RemessaController@gerarRemessas');
    Route::get('/remessasBoleto/gerarRemessaMulti/{ids}', 'RemessaController@gerarRemessaMulti');

    //Transaction payments...
    // Route::get('/payments/opening-balance/{contact_id}', 'TransactionPaymentController@getOpeningBalancePayments');
    Route::get('/payments/show-child-payments/{payment_id}', 'TransactionPaymentController@showChildPayments');
    Route::get('/payments/view-payment/{payment_id}', 'TransactionPaymentController@viewPayment');
    Route::get('/payments/add_payment/{transaction_id}', 'TransactionPaymentController@addPayment');
    Route::get('/payments/pay-contact-due/{contact_id}', 'TransactionPaymentController@getPayContactDue');
    Route::post('/payments/pay-contact-due', 'TransactionPaymentController@postPayContactDue');
    Route::resource('payments', 'TransactionPaymentController');

    //Printers...
    Route::resource('printers', 'PrinterController');

    Route::get('/stock-adjustments/remove-expired-stock/{purchase_line_id}', 'StockAdjustmentController@removeExpiredStock');
    Route::post('/stock-adjustments/get_product_row', 'StockAdjustmentController@getProductRow');
    Route::resource('stock-adjustments', 'StockAdjustmentController');

    Route::get('/cash-register/register-details', 'CashRegisterController@getRegisterDetails');
    Route::get('/cash-register/close-register', 'CashRegisterController@getCloseRegister');
    Route::post('/cash-register/close-register', 'CashRegisterController@postCloseRegister');
    Route::get('/cash-register/sangria-suprimento', 'CashRegisterController@getSangriaSuprimento');
    Route::post('/cash-register/store-sangria-suprimento', 'CashRegisterController@storeSangriaSuprimento');
    Route::delete('/cash-register/destroy-sangria-suprimento/{id}', 'CashRegisterController@sangriaSuprimentoDestroy');

    Route::get('/cash-register/print80/{id}', 'CashRegisterController@print80');

    Route::resource('cash-register', 'CashRegisterController');

    //Import products
    Route::get('/import-products', 'ImportProductsController@index');
    Route::post('/import-products/store', 'ImportProductsController@store');

    //Sales Commission Agent
    Route::resource('sales-commission-agents', 'SalesCommissionAgentController');

    //Stock Transfer
    Route::get('stock-transfers/print/{id}', 'StockTransferController@printInvoice');
    Route::resource('stock-transfers', 'StockTransferController');
    
    Route::get('/opening-stock/add/{product_id}', 'OpeningStockController@add');
    Route::post('/opening-stock/save', 'OpeningStockController@save');

    //Customer Groups
    Route::resource('customer-group', 'CustomerGroupController');

    //Import opening stock
    Route::get('/import-opening-stock', 'ImportOpeningStockController@index');
    Route::post('/import-opening-stock/store', 'ImportOpeningStockController@store');

    //Sell return
    Route::resource('sell-return', 'SellReturnController');

    // ... MISSING ROUTES HERE (601-699) ...

    Route::middleware(['EcomApi'])->prefix('api/ecom')->group(function () {
        Route::get('products/{id?}', 'ProductController@getProductsApi');
        // Route::get('categories', 'CategoryController@getCategoriesApi');
        Route::get('brands', 'BrandController@getBrandsApi');
        Route::post('customers', 'ContactController@postCustomersApi');
        Route::get('settings', 'BusinessController@getEcomSettings');
        Route::get('variations', 'ProductController@getVariationsApi');
        Route::post('orders', 'SellPosController@placeOrdersApi');
    });

    //common route
    Route::middleware(['auth'])->group(function () {
        // Route::get('/logout', 'Auth\LoginController@logout')->name('user.logout');
    });

    Route::middleware(['authh', 'auth', 'SetSessionData', 'language', 'timezone'])->group(function () {
        Route::get('/load-more-notifications', 'HomeController@loadMoreNotifications');
        Route::get('/get-total-unread', 'HomeController@getTotalUnreadNotifications');
        Route::get('/purchases/print/{id}', 'PurchaseController@printInvoice');
    Route::get('/purchases/{id}', 'PurchaseController@show');
    Route::get('/sells/{id}', 'SellController@show');
    Route::get('/sells/{transaction_id}/print', 'SellPosController@printInvoice')->name('sell.printInvoice');
    Route::get('/sells/invoice-url/{id}', 'SellPosController@showInvoiceUrl');

    //User Profile
    Route::get('/user/profile', 'UserController@getProfile');
    Route::post('/user/update', 'UserController@updateProfile');
    Route::post('/user/update-password', 'UserController@updatePassword');
    });

    Route::get('/cidades', 'CidadeController@lista');


    Route::get('/source', function () {
        return view('source');
    });
});
