<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentManagementController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\OrderDocumentController;

Route::get('/', [PageController::class, 'index'])->name('home');
Route::get('/mainPage', [PageController::class, 'index']);
Route::get('/login', [LoginController::class, 'index']);
Route::post('/login', [LoginController::class, 'check'])->middleware('throttle:20,1,winsoft-login-route');
Route::get('/register', [RegisterController::class, 'index']);
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1,winsoft-register-route');
Route::post('/logout',[LogoutController::class,'logout'])->name('logout');
Route::get('/customerHomePage',[HomePageController::class,'index'])->middleware('winsoft.role:customer');
Route::get('/superadminHomePage',[HomePageController::class,'index'])->middleware('winsoft.role:superadmin');
Route::get('/staffHomePage',[HomePageController::class,'index'])->middleware('winsoft.role:staff');
Route::get('/technicianHomePage',[HomePageController::class,'index'])->middleware('winsoft.role:technician');
Route::get('/shop',[VisitorController::class, 'shop']); 
Route::get('/contactUs', [VisitorController::class, 'contactUs']);
Route::post('/contactUs', [VisitorController::class, 'storeContactMessage'])->middleware('throttle:5,1')->name('visitor.contact.store');
Route::get('/storeLocation',[VisitorController::class, 'storeLocation']); 
Route::get('/product/{id}', [VisitorController::class, 'productDetail'])->name('visitor.product.detail');
Route::middleware('winsoft.role:customer')->group(function () {
    Route::get('/customer/shop',[CustomerController::class,'shop']);
    Route::get('/customer/service',[CustomerController::class,'bookService'])->name('customer.book.service');
    Route::post('/customer/service',[CustomerController::class, 'storeService'])->middleware('throttle:10,1'); 
    Route::get('/customer/serviceRequests', [CustomerController::class, 'serviceRequests'])->name('customer.serviceRequests');
    Route::post('/customer/serviceRequests/cancel/{id}', [CustomerController::class, 'cancelServiceRequest'])
        ->whereNumber('id')
        ->name('customer.cancelServiceRequest');
    Route::get('/customer/contactUs', [CustomerController::class, 'contactUs']);
    Route::post('/customer/contactUs', [CustomerController::class, 'storeContactMessage'])->middleware('throttle:5,1');
    Route::get('/customer/storeLocation', [CustomerController::class, 'storeLocation']);
    Route::get('/customer/product/{id}', [CustomerController::class, 'productDetail'])->name('customer.product.detail');
    Route::post('/customer/cart/add', [CustomerController::class, 'addToCart']);
    Route::get('/customer/cart', [CustomerController::class, 'viewCart']);
    Route::post('/customer/cart/update', [CustomerController::class, 'updateCart']);
    Route::post('/customer/cart/remove/{id}', [CustomerController::class, 'removeFromCart'])->whereNumber('id')->name('customer.cart.remove');
    Route::post('/customer/checkout', [CustomerController::class, 'checkout']);
    Route::post('/customer/placeOrder', [CustomerController::class, 'placeOrder'])->middleware('throttle:5,1,winsoft-checkout:');
    Route::get('/customer/profile', [CustomerController::class, 'viewProfile']);
    Route::post('/customer/profile/update', [CustomerController::class, 'updateProfile']);
    Route::get('/customer/order', [CustomerController::class, 'order'])->name('customer.order');
    Route::post('/customer/order/updateOrderStatus', [CustomerController::class, 'updateOrderStatus'])->name('customer.updateOrderStatus');
});
Route::middleware('winsoft.role:superadmin')->group(function () {
    Route::get('/superadmin/staffList', [SuperAdminController::class, 'staffList'])->name('superadmin.staffList');
    Route::get('/superadmin/staffList/addStaff', [SuperAdminController::class, 'addStaff'])->name('superadmin.addStaff');
    Route::post('/superadmin/staffList/store', [SuperAdminController::class, 'storeStaff'])->name('superadmin.storeStaff');
    Route::get('/superadmin/staffList/edit/{id}', [SuperAdminController::class, 'editStaff'])->whereNumber('id')->name('superadmin.editStaff');
    Route::post('/superadmin/staffList/update/{id}', [SuperAdminController::class, 'updateStaff'])->whereNumber('id')->name('superadmin.updateStaff');
    Route::post('/superadmin/staffList/status/{id}', [SuperAdminController::class, 'updateStaffStatus'])->whereNumber('id')->name('superadmin.updateStaffStatus');
    Route::get('/superadmin/productList', [SuperAdminController::class, 'productList'])->name('superadmin.productList');
    Route::get('/superadmin/productList/addProduct', [SuperAdminController::class, 'addProduct'])->name('superadmin.addProduct');
    Route::post('/superadmin/productList/store', [SuperAdminController::class, 'storeProduct'])->name('superadmin.storeProduct');
    Route::post('/superadmin/productList/status/{id}', [SuperAdminController::class, 'updateProductStatus'])->whereNumber('id')->name('superadmin.updateProductStatus');
    Route::get('/superadmin/productList/edit/{id}', [SuperAdminController::class, 'editProduct'])->whereNumber('id')->name('superadmin.editProduct');
    Route::post('/superadmin/productList/update/{id}', [SuperAdminController::class, 'updateProduct'])->whereNumber('id')->name('superadmin.updateProduct');
    Route::get('/superadmin/categoryList', [SuperAdminController::class, 'categoryList'])->name('superadmin.categoryList');
    Route::get('/superadmin/categoryList/addCategory', [SuperAdminController::class, 'addCategory'])->name('superadmin.addCategory');
    Route::post('/superadmin/categoryList/store', [SuperAdminController::class, 'storeCategory'])->name('superadmin.storeCategory');
    Route::get('/superadmin/categoryList/edit/{id}', [SuperAdminController::class, 'editCategory'])->whereNumber('id')->name('superadmin.editCategory');
    Route::post('/superadmin/categoryList/update/{id}', [SuperAdminController::class, 'updateCategory'])->whereNumber('id')->name('superadmin.updateCategory');
    Route::post('/superadmin/categoryList/status/{id}', [SuperAdminController::class, 'updateCategoryStatus'])->whereNumber('id')->name('superadmin.updateCategoryStatus');
    Route::delete('/superadmin/categoryList/{categoryId}/removeProduct/{productId}', [SuperAdminController::class, 'removeProductFromCategory'])->whereNumber(['categoryId', 'productId'])->name('superadmin.removeProductFromCategory');
    Route::post('/superadmin/categoryList/{id}/assignProducts', [SuperAdminController::class, 'assignProductsToCategory'])->whereNumber('id')->name('superadmin.assignProductsToCategory');
    Route::get('/superadmin/pageList', [SuperAdminController::class, 'pageList'])->name('superadmin.pageList');
    Route::get('/superadmin/serviceRequestList', [SuperAdminController::class, 'serviceRequestList'])->name('superadmin.serviceRequestList');
    Route::post('/superadmin/serviceRequestList/assign/{id}', [SuperAdminController::class, 'assignTechnician'])
        ->whereNumber('id');
    Route::post('/superadmin/serviceRequestList/cancel/{id}',[SuperAdminController::class, 'cancelServiceRequest'])
        ->whereNumber('id')
        ->name('superadmin.cancelServiceRequest');
    Route::get('/superadmin/orderList', [SuperAdminController::class, 'orderList'])->name('superadmin.orderList');
    Route::post('/superadmin/orderList/updateOrderStatus/{id}', [SuperAdminController::class, 'updateOrderStatus'])->name('superadmin.updateOrderStatus');
    Route::get('/superadmin/pageBuilder/{id}', [SuperAdminController::class, 'webEditor'])->name('superadmin.pageBuilder');
    Route::get('/superadmin/pageBuilder/{id}/preview/{theme}', [SuperAdminController::class, 'previewHomepage'])->whereNumber('id')->where('theme', 'classic_tech|corporate|minimalist')->name('superadmin.previewHomepage');
    Route::post('/superadmin/page/{pageId}/addSection', [SuperAdminController::class, 'addSection'])->name('superadmin.addSection');
    Route::post('/superadmin/section/{sectionId}/update', [SuperAdminController::class, 'updateSection'])->name('superadmin.updateSection');
    Route::post('/superadmin/section/{sectionId}/additional-settings', [SuperAdminController::class, 'updateAdditionalSettings'])->whereNumber('sectionId')->name('superadmin.updateAdditionalSettings');
    Route::post('/superadmin/section/{sectionId}/inline', [SuperAdminController::class, 'updateInlineSection'])->whereNumber('sectionId')->name('superadmin.updateInlineSection');
    Route::post('/superadmin/section/{sectionId}/inline-image', [SuperAdminController::class, 'updateInlineImage'])->whereNumber('sectionId')->name('superadmin.updateInlineImage');
    Route::post('/superadmin/section/{sectionId}/hero-carousel', [SuperAdminController::class, 'updateHeroCarousel'])->whereNumber('sectionId')->name('superadmin.updateHeroCarousel');
    Route::post('/superadmin/sections/reorder', [SuperAdminController::class, 'reorderSections'])->name('superadmin.reorderSections');
    Route::delete('/superadmin/section/{sectionId}/delete', [SuperAdminController::class, 'deleteSection'])->name('superadmin.deleteSection');
    Route::get('/superadmin/section/{sectionId}/edit', [SuperAdminController::class, 'getSectionEditor'])->name('superadmin.getSectionEditor');
    Route::post('/superadmin/section/{sectionId}/toggle', [SuperAdminController::class, 'toggleSection'])->name('superadmin.toggleSection');
    Route::get('/superadmin/websiteSettings', [SuperAdminController::class, 'websiteSettings'])->name('superadmin.websiteSettings');
    Route::post('/superadmin/websiteSettings/update', [SuperAdminController::class, 'updateWebsiteSettings']);
    Route::post('/superadmin/websiteSettings/reset/{type}', [SuperAdminController::class, 'resetWebsiteSettings']);
    Route::post('/superadmin/websiteSettings/footer', [SuperAdminController::class, 'updateFooterSettings'])->name('superadmin.websiteSettings.footer');
    Route::post('/superadmin/websiteSettings/contact', [SuperAdminController::class, 'updateContactSettings'])->name('superadmin.websiteSettings.contact');
    Route::get('/superadmin/themeManagement', [SuperAdminController::class, 'themeManagement'])->name('superadmin.themeManagement');
    Route::post('/superadmin/themeManagement/update', [SuperAdminController::class, 'updateTheme'])->name('superadmin.updateTheme');
    Route::get('/superadmin/storeList', [SuperAdminController::class, 'storeList'])->name('superadmin.storeList');
    Route::get('/superadmin/storeList/add', [SuperAdminController::class, 'addStore'])->name('superadmin.addStore');
    Route::post('/superadmin/storeList/add', [SuperAdminController::class, 'saveStore']);
    Route::get('/superadmin/storeList/edit/{id}', [SuperAdminController::class, 'editStore'])->name('superadmin.editStore');
    Route::post('/superadmin/storeList/edit/{id}', [SuperAdminController::class, 'updateStore']);
    Route::post('/superadmin/storeList/status/{id}', [SuperAdminController::class, 'updateStoreStatus']);
});
Route::middleware('winsoft.role:technician')->group(function () {
    Route::post('/technician/updateStatus/{id}', [TechnicianController::class, 'updateStatus'])
        ->whereNumber('id');
    Route::get('/technician/jobHistory', [TechnicianController::class, 'jobHistory']);
});
Route::middleware('winsoft.role:staff')->group(function () {
    Route::post('/staff/updateOrderStatus/{id}', [StaffController::class, 'updateOrderStatus']);
    Route::get('/staff/productList', [StaffController::class, 'productList'])->name('staff.productList');
    Route::get('/staff/productList/addProduct', [StaffController::class, 'addProduct'])->name('staff.addProduct');
    Route::post('/staff/productList/store', [StaffController::class, 'storeProduct'])->name('staff.storeProduct');
    Route::post('/staff/productList/status/{id}', [StaffController::class, 'updateProductStatus'])->whereNumber('id')->name('staff.updateProductStatus');
    Route::get('/staff/productList/edit/{id}', [StaffController::class, 'editProduct'])->whereNumber('id')->name('staff.editProduct');
    Route::post('/staff/productList/update/{id}', [StaffController::class, 'updateProduct'])->whereNumber('id')->name('staff.updateProduct');
    Route::get('/staff/categoryList', [StaffController::class, 'categoryList'])->name('staff.categoryList');
    Route::get('/staff/categoryList/addCategory', [StaffController::class, 'addCategory'])->name('staff.addCategory');
    Route::post('/staff/categoryList/store', [StaffController::class, 'storeCategory'])->name('staff.storeCategory');
    Route::get('/staff/categoryList/edit/{id}', [StaffController::class, 'editCategory'])->whereNumber('id')->name('staff.editCategory');
    Route::post('/staff/categoryList/update/{id}', [StaffController::class, 'updateCategory'])->whereNumber('id')->name('staff.updateCategory');
    Route::post('/staff/categoryList/status/{id}', [StaffController::class, 'updateCategoryStatus'])->whereNumber('id')->name('staff.updateCategoryStatus');
    Route::delete('/staff/categoryList/{categoryId}/removeProduct/{productId}', [StaffController::class, 'removeProductFromCategory'])->whereNumber(['categoryId', 'productId'])->name('staff.removeProductFromCategory');
    Route::post('/staff/categoryList/{id}/assignProducts', [StaffController::class, 'assignProductsToCategory'])->whereNumber('id')->name('staff.assignProductsToCategory');
});
Route::prefix('{role}/customerMessages')->where(['role' => 'staff|superadmin'])->middleware('winsoft.role:route')->group(function () {
    Route::get('/', [ContactMessageController::class, 'index'])->name('customerMessages.index');
    Route::get('/{id}', [ContactMessageController::class, 'show'])->whereNumber('id');
    Route::post('/{id}/read', [ContactMessageController::class, 'markRead'])->whereNumber('id');
    Route::post('/{id}/update', [ContactMessageController::class, 'update'])->whereNumber('id');
});
// Billplz Payment Gateway
Route::post('/payment/billplz/callback', [PaymentController::class, 'callback'])->name('payment.billplz.callback');
Route::get('/payment/billplz/redirect', [PaymentController::class, 'redirect'])
    ->middleware([
        'winsoft.role:customer',
        'throttle:15,1,winsoft-payment-redirect:'
    ])->name('payment.billplz.redirect');
// Customer Payment Verification
Route::middleware('winsoft.role:customer')->group(function () {
    Route::post('/customer/payment/check/{orderId}', [PaymentController::class, 'checkStatus'])->whereNumber('orderId')->middleware('throttle:10,1')->name('customer.payment.check');
    Route::post('/customer/payment/cancel/{orderId}', [PaymentController::class, 'cancelOrder'])->whereNumber('orderId')->middleware('throttle:5,1')->name('customer.payment.cancel');
    Route::post('/customer/payment/processCancellation/{orderId}', [PaymentController::class, 'processCancellation'])->whereNumber('orderId')->middleware('throttle:5,1')->name('customer.payment.processCancellation');
    Route::post('/customer/payment/confirmCancellation/{orderId}', [PaymentController::class, 'confirmCancellation'])->whereNumber('orderId')->middleware('throttle:5,1')->name('customer.payment.confirmCancellation');
});
// Order Payment Verification
Route::post(
    '/{role}/orderPayment/{id}/verify',
    [PaymentManagementController::class, 'verify']
)
    ->where('role', 'superadmin|staff')
    ->whereNumber('id')
    ->middleware(['winsoft.role:route', 'throttle:10,1'])
    ->name('orderPayment.verify');

Route::get(
    '/{role}/orderPayment/{id}/transactions',
    [PaymentManagementController::class, 'transactions']
)
    ->where('role', 'superadmin|staff')
    ->whereNumber('id')
    ->middleware(['winsoft.role:route', 'throttle:15,1'])
    ->name('orderPayment.transactions');
Route::post(
    '/customer/order/{orderId}/refund',
    [RefundController::class, 'requestRefund']
)
    ->whereNumber('orderId')
    ->middleware(['winsoft.role:customer', 'throttle:5,1'])
    ->name('customer.refund.request');

Route::middleware('winsoft.role:superadmin')->group(function () {
    Route::post(
        '/superadmin/orderRefund/{refundId}/review',
        [RefundController::class, 'reviewRefund']
    )
        ->whereNumber('refundId')
        ->middleware('throttle:10,1')
        ->name('superadmin.refund.review');

    Route::post(
        '/superadmin/orderRefund/{refundId}/resume',
        [RefundController::class, 'resumeRefundSimulation']
    )
        ->whereNumber('refundId')
        ->middleware('throttle:5,1')
        ->name('superadmin.refund.resume');

    Route::get(
        '/superadmin/order/{orderId}/refundReceipt',
        [OrderDocumentController::class, 'superadminRefundReceipt']
    )
        ->whereNumber('orderId')
        ->middleware('throttle:10,1')
        ->name('superadmin.order.refundReceipt');
});
// Customer Order Documents
Route::middleware('winsoft.role:customer')->group(function () {
    Route::get(
        '/customer/order/{orderId}/invoice',
        [OrderDocumentController::class, 'invoice']
    )
        ->whereNumber('orderId')
        ->middleware('throttle:10,1')
        ->name('customer.order.invoice');

    Route::get(
        '/customer/order/{orderId}/receipt',
        [OrderDocumentController::class, 'receipt']
    )
        ->whereNumber('orderId')
        ->middleware('throttle:10,1')
        ->name('customer.order.receipt');

    Route::get(
        '/customer/order/{orderId}/refundReceipt',
        [OrderDocumentController::class, 'refundReceipt']
    )
        ->whereNumber('orderId')
        ->middleware('throttle:10,1')
        ->name('customer.order.refundReceipt');
});