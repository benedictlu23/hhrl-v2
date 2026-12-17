<?php

use App\Livewire\User\Profile;
use Illuminate\Support\Facades\Route;
use App\Livewire\Users\Index;
use App\Livewire\Home\Dashboard;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('welcome');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/users', Index::class)->name('users.index');
    Route::get('/user/profile', Profile::class)->name('user.profile');

    // AI Assistant
    Volt::route('/ai/ai-assistant', 'ai.ai-assistant-page')->name('ai.assistant');
    //Room Booking
    Volt::route('/room-booking/summary', 'suites.rooms.rooms-list')->name('rooms.list');
    Volt::route('/room-booking/create', 'suites.rooms.room-create')->name('room.create');
    Volt::route('/room-booking/edit/{id}', 'suites.rooms.room-edit')->name('room.edit');
    Volt::route('/room-booking/show/{id}', 'suites.rooms.room-show')->name('room.show');

    Volt::route('/bookings/summary', 'suites.booking.booking-list')->name('room-booking.list');
    Volt::route('/bookings/show/{id}', 'suites.booking.booking-show')->name('room-booking.show');
    Volt::route('/bookings/create-walkin', 'suites.booking.booking-walkin')->name('room-booking.create');
    Volt::route('/bookings/reservation-matrix', 'suites.matrix')->name('reservation.matrix');
    Volt::route('/bookings/suite-dashboard', 'suites.dashboard')->name('suite.dashboard');
    // housekeeping
    Volt::route('/bookings/housekeeping-dashboard', 'suites.housekeeping.housekeeping-dashboard')->name('suite.housekeeping.dashboard');
    // customer history
    Volt::route('/bookings/customer-history', 'suites.customer.customer-history')->name('suite.customer.history');
    Volt::route('/bookings/customer-show/{user}', 'suites.customer.customer-history-show')->name('suite.customer.history-show');
    // Discounts
    Volt::route('/bookings/discounts/list', 'suites.discount.discounts-list')->name('suite.discounts.list');
    //carousel
    Volt::route('/bookings/carousel/list', 'suites.carousel.suite-carousel-list')->name('suite.carousel-list');
    // settings
    Volt::route('/bookings/settings', 'suites.suite-settings')->name('suite.settings');
    // generate qr
    Volt::route('/bookings/generate-qr', 'suites.qr-generator')->name('generate-qr');






    // RESTAURANT
    // RECIPE
    Volt::route('/restaurant/recipe-summary', 'restaurant.recipe.recipe-summary')->name('restaurant.recipe-summary');
    Volt::route('/restaurant/recipe-create', 'restaurant.recipe.recipe-create')->name('restaurant.recipe-create');
    Volt::route('/restaurant/recipe-edit/{id}', 'restaurant.recipe.recipe-edit')->name('restaurant.recipe-edit');
    Volt::route('/restaurant/recipe-view/{id}', 'restaurant.recipe.recipe-view')->name('restaurant.recipe-view');
    // menu controller
    Volt::route('/restaurant/menu-summary', 'restaurant.menu-controller.menu-controller-summary')->name('restaurant.menu-controller-summary');
    Volt::route('/restaurant/menu-create', 'restaurant.menu-controller.menu-controller-create')->name('restaurant.menu-controller-create');
    Volt::route('/restaurant/menu-edit/{id}', 'restaurant.menu-controller.menu-controller-edit')->name('restaurant.menu-controller-edit');
    Volt::route('/restaurant/menu-view/{id}', 'restaurant.menu-controller.menu-controller-view')->name('restaurant.menu-controller-view');
    //Production order
    Volt::route('/restaurant/production-order/summary', 'restaurant.production.production-order-summary')->name('restaurant.production-order.summary');
    Volt::route('/restaurant/production-order/create', 'restaurant.production.production-order-create')->name('restaurant.production-order.create');
    Volt::route('/restaurant/production-order/edit/{id}', 'restaurant.production.production-order-edit')->name('restaurant.production-order.edit');
    Volt::route('/restaurant/production-order/view/{id}', 'restaurant.production.production-order-view')->name('restaurant.production-order.view');

    //EVENTS

    //EVENT BOOKING
    Volt::route('/events/booking-summary', 'events.event-booking.event-booking-summary')->name('event-booking-summary');
    Volt::route('/events/booking-create', 'events.event-booking.event-booking-create')->name('event-booking-create');
    Volt::route('/events/booking-edit/{id}', 'events.event-booking.event-booking-edit')->name('event-booking-edit');
    Volt::route('/events/booking-view/{id}', 'events.event-booking.event-booking-view')->name('event-booking-view');

    //EVENT LIQUIDATION
    Volt::route('/events/summary', 'events.event-liquidation.event-liquidation-summary')->name('event-liquidation-summary');
    Volt::route('/events/create', 'events.event-liquidation.event-liquidation-create')->name('event-liquidation-create');
    Volt::route('/events/edit/{id}', 'events.event-liquidation.event-liquidation-edit')->name('event-liquidation-edit');
    Volt::route('/events/view/{id}', 'events.event-liquidation.event-liquidation-view')->name('event-liquidation-view');
    Volt::route('/events/validation-summary', 'events.event-liquidation.event-liquidation-validation-summary-tab')->name('event-liquidation.validation-summary');
    Volt::route('/events/validation/review-show/{id}', 'events.event-liquidation.event-liquidation-validation-review-show')->name('event-liquidation.validation.review-show');
    Volt::route('/events/validation/approval-show/{id}', 'events.event-liquidation.event-liquidation-validation-approval-show')->name('event-liquidation.validation.approval-show');

    // EVENT BUDGET
    Volt::route('/events-budget/summary', 'events.event-budget.event-budget-summary')->name('event-budget-summary');
    Volt::route('/events-budget/create', 'events.event-budget.event-budget-create')->name('event-budget-create');
    Volt::route('/events-budget/edit/{id}', 'events.event-budget.event-budget-edit')->name('event-budget-edit');
    Volt::route('/events-budget/view/{id}', 'events.event-budget.event-budget-view')->name('event-budget-view');


    // INVENTORY SELECTION
    //Purchase Order
    Volt::route('/purchase-order/summary', 'inventory.purchase-order.purchase-order-summary')->name('purchase-order-summary');
    Volt::route('/purcahse-order/create', 'inventory.purchase-order.purchase-order-create')->name('purchase-order-create');
    Volt::route('/purcahse-order/edit/{id}', 'inventory.purchase-order.purchase-order-edit')->name('purchase-order-edit');
    Volt::route('/purcahse-order/view/{id}', 'inventory.purchase-order.purchase-order-view')->name('purchase-order-view');
    Volt::route('/purchase-order-validation-tab', 'inventory.purchase-order.purchase-order-validation-tabs')->name('purchase-order.validation-tabs');
    Volt::route('/purchase-order-validation-review-show/{id}', 'inventory.purchase-order.purchase-order-validation-review-show')->name('purchase-order.validation.review-show');
    Volt::route('/purchase-order-validation-approval-show/{id}', 'inventory.purchase-order.purchase-order-validation-approval-show')->name('purchase-order.validation.approval-show');

    //Receiving Order
    Volt::route('/receiving-order/summary', 'inventory.receiving-order.receiving-purchase-order-summary')->name('receiving-summary');
    Volt::route('/receiving-order/create', 'inventory.receiving-order.receiving-purchase-order-create')->name('receiving.create');
    Volt::route('/receiving-order/edit/{id}', 'inventory.receiving-order.receiving-purchase-order-edit')->name('receiving.edit');
    Volt::route('/receiving-order/view/{id}', 'inventory.receiving-order.receiving-purchase-order-view')->name('receiving.view');

    //Item Withdrawal
    Volt::route('/item-withdrawal/summary', 'inventory.withdrawal.withdrawal-summary')->name('withdrawal-summary');
    Volt::route('/item-withdrawal/create', 'inventory.withdrawal.withdrawal-create')->name('withdrawal.create');
    Volt::route('/item-withdrawal/edit/{id}', 'inventory.withdrawal.withdrawal-edit')->name('withdrawal.edit');
    Volt::route('/item-withdrawal/view/{id}', 'inventory.withdrawal.withdrawal-view')->name('withdrawal.view');

    //BACKORDER
    Volt::route('/backorder/summary', 'inventory.backorder.backorder-summary')->name('backorder-summary');

    //Merchandise Inventory
    Volt::route('/merchandise-inventory/summary', 'inventory.merchandise-inventory.merchandise-inventory-summary')->name('merchandise-inventory-summary');


    // Fixed Asset
    Volt::route('/fixed-asset-menu', 'inventory.fixed-asset.fixed-asset-menu')->name('fixed-asset.menu');
    Volt::route('/fixed-asset-registration', 'inventory.fixed-asset.fixed-asset-registration')->name('fixed-asset.registration');
    Volt::route('/fixed-asset-batch-view/{id}', 'inventory.fixed-asset.fixed-asset-batch-view')->name('fixed-asset.batch-view');


    // TRANSACTION
    // ADVANCES FOR LIQUIDATION
    Volt::route('/advances-for-liquidation/summary', 'transactions.advances-for-liquidation.advances-for-liquidation-summary')->name('afl.summary');
    Volt::route('/advances-for-liquidation/create', 'transactions.advances-for-liquidation.advances-for-liquidation-create')->name('afl.create');
    Volt::route('/advances-for-liquidation/view/{id}', 'transactions.advances-for-liquidation.advances-for-liquidation-view')->name('afl.view');
    Volt::route('/advances-for-liquidation/edit/{id}', 'transactions.advances-for-liquidation.advances-for-liquidation-edit')->name('afl.edit');

    //EMPLOYEES ADVANCES
    Volt::route('/employees-advances-summary', 'transactions.employees-advances.employees-advances-summary')->name('employees-advances.summary');
    Volt::route('/employees-advances-create', 'transactions.employees-advances.employees-advances-create')->name('employees-advances.create');
    Volt::route('/employees-advances-show/{id}', 'transactions.employees-advances.employees-advances-view')->name('employees-advances.view');
    Volt::route('/employees-advances-edit/{id}', 'transactions.employees-advances.employees-advances-edit')->name('employees-advances.edit');

    // SALARY FUND
    Volt::route('/salary-fund/overview', 'transactions.salary-fund.salary-fund-overview')->name('salary-fund.overview');

    //Acknowledgement Receipt
    Volt::route('/acknowledgement-receipt/summary', 'transactions.acknowledgement-receipt.acknowledgement-receipt-summary')->name('acknowledgement-receipt.summary');
    Volt::route('acknowledgement-receipt/create', 'transactions.acknowledgement-receipt.acknowledgement-receipt-create')->name('acknowledgement-receipt.create');
    Volt::route('acknowledgement-receipt/view/{id}', 'transactions.acknowledgement-receipt.acknowledgement-receipt-view')->name('acknowledgement-receipt.view');
    Volt::route('acknowledgement-receipt/edit/{id}', 'transactions.acknowledgement-receipt.acknowledgement-receipt-edit')->name('acknowledgement-receipt.edit');

    //Petty Cash Voucher
    Volt::route('/petty-cash-voucher/summary', 'transactions.petty-cash-voucher.petty-cash-voucher-summary')->name('petty-cash-voucher.summary');
    Volt::route('/petty-cash-voucher/create', 'transactions.petty-cash-voucher.petty-cash-voucher-create')->name('petty-cash-voucher.create');
    Volt::route('/petty-cash-voucher/view/{id}', 'transactions.petty-cash-voucher.petty-cash-voucher-view')->name('petty-cash-voucher.view');
    Volt::route('/petty-cash-voucher/edit/{id}', 'transactions.petty-cash-voucher.petty-cash-voucher-edit')->name('petty-cash-voucher.edit');


    //CASH RETURN
    Volt::route('/cash-return/summary-tabs', 'transactions.cash-return.cash-return-summary-tab')->name('cash-return.summary-tab');
    //CRS PCV
    Volt::route('/cash-return/pcv-crs-create', 'transactions.cash-return.cash-return-pcv.cash-return-pcv-create')->name('cash-return.pcv-crs.create');
    Volt::route('/cash-return/pcv-view/{id}', 'transactions.cash-return.cash-return-pcv.cash-return-pcv-view')->name('cash-return.pcv-crs.view');
    Volt::route('/cash-return/pcv-edit/{id}', 'transactions.cash-return.cash-return-pcv.cash-return-pcv-edit')->name('cash-return.pcv-crs.edit');


    //EVENT
    Volt::route('/cash-return/event-crs-create', 'transactions.cash-return.cash-return-event.cash-return-event-create')->name('cash-return.event-crs.create');
    Volt::route('/cash-return/event-crs-edit/{id}', 'transactions.cash-return.cash-return-event.cash-return-event-edit')->name('cash-return.event-crs.edit');
    Volt::route('/cash-return/event-crs-view/{id}', 'transactions.cash-return.cash-return-event.cash-return-event-view')->name('cash-return.event-crs.view');
    //CRS AFL
    Volt::route('/cash-return/advances-for-liquidation-crs-create', 'transactions.cash-return.cash-return-afl.cash-return-afl-create')->name('cash-return.afl-crs.create');
    Volt::route('/cash-return/advances-for-liquidation-crs-view/{id}', 'transactions.cash-return.cash-return-afl.cash-return-afl-view')->name('cash-return.afl-crs.view');
    Volt::route('/cash-return/advances-for-liquidation-crs-edit/{id}', 'transactions.cash-return.cash-return-afl.cash-return-afl-edit')->name('cash-return.afl-crs.edit');
    //CRS FOR EMPLOYEE CASH ADVANCES
    Volt::route('/cash-return/employee-advance-create', 'transactions.cash-return.cash-return-employee-advances.cash-return-employee-advances-create')->name('cash-return.employee-advances.create');
    Volt::route('/cash-return/employee-advance-edit/{id}', 'transactions.cash-return.cash-return-employee-advances.cash-return-employee-advances-edit')->name('cash-return.employee-advances.edit');
    Volt::route('/cash-return/employee-advance-view/{id}', 'transactions.cash-return.cash-return-employee-advances.cash-return-employee-advances-view')->name('cash-return.employee-advances.view');



    // REIMBURSEMENT
    Volt::route('/reimbursement/summary', 'transactions.reimbursement.reimbursement-summary')->name('reimbursement.summary');
    Volt::route('/reimbursement/create', 'transactions.reimbursement.reimbursement-create')->name('reimbursement.create');
    Volt::route('/reimbursement/view/{id}', 'transactions.reimbursement.reimbursement-view')->name('reimbursement.view');
    Volt::route('/reimbursement/edit/{id}', 'transactions.reimbursement.reimbursement-edit')->name('reimbursement.edit');
    Volt::route('/reimbursement/validation-summary', 'transactions.reimbursement.reimbursement-validation-approval-summary')->name('reimbursement.validation-summary');
    Volt::route('/reimbursement/validation-review-show/{id}', 'transactions.reimbursement.reimbursement-validation-approval-view')->name('reimbursement.validation.approval-view');



    // REVOLVING FUND
    Volt::route('/revolving-fund/overview', 'transactions.revolving-fund.revolving-fund-overview')->name('revolving-fund.overview');

    // ACESS MANAGEMENT
    Volt::route('/access-management', 'access-management.access-management')->name('access-management');


    // VALIDATION

    //Fixed Asset
    Volt::route('/fixed-asset/validation-summary', 'inventory.fixed-asset.fixed-asset-validation-summary')->name('fixed-asset.validation-summary');
    volt::route('/fixed-asset/validation-review-view/{id}', 'inventory.fixed-asset.fixed-asset-validation-review-view')->name('fixed-asset.validation.review-view');
    volt::route('/fixed-asset/validation-approval-view/{id}', 'inventory.fixed-asset.fixed-asset-validation-approval-view')->name('fixed-asset.validation.approval-view');

    //CASH ADVANCES
    volt::route('/cash-advances/approval-summary', 'transactions.employees-advances.employees-advances-validation-approval-summary')->name('cash-advances.validation.approval-summary');
    volt::route('/cash-advances/approval-view/{id}', 'transactions.employees-advances.employees-advances-validation-approval-view')->name('cash-advances.validation.approval-view');

    //WITHDRAWAL
    volt::route('/withdrawal/validation-summary', 'inventory.withdrawal.withdrawal-validation-summary')->name('withdrawal.validation-summary');
    volt::route('/withdrawal/validation-review-view/{id}', 'inventory.withdrawal.withdrawal-validation-review-show')->name('withdrawal.validation.review-show');
    volt::route('/withdrawal/validation-approval-view/{id}', 'inventory.withdrawal.withdrawal-validation-approval-show')->name('withdrawal.validation.approval-show');

    //EVENT BUDGET
    volt::route('/event-budget/validation-summary', 'events.event-budget.event-budget-validation-summary')->name('event-budget.validation-summary');
    volt::route('/event-budget/validation-approval-view/{id}', 'events.event-budget.event-budget-validation-approval-view')->name('event-budget-validation-approval-view');

    // ACCOUNTING
    volt::route('/accounting/coa-management', 'accounting.coa-management.chart-of-account')->name('accounting.coa-management');
    volt::route('/accounting/template-create/{id?}', 'accounting.coa-management.template-create')->name('accounting.template-create');
    volt::route('/accounting/template-edit/{id}', 'accounting.coa-management.template-create')->name('accounting.template-edit');

    // BUSINESS
    volt::route('/business/employees/list', 'business.employee.employees-summary')->name('employees.list');

    // DATA MANAGEMENT
    volt::route('/data-management/data-management-tab', 'data-management.data-management-tab')->name('data-management.tab');
});

// Authenticated Admin & Court Manager Routes
Route::middleware(['auth'])->group(function () {
    Volt::route('/pickle/dashboard', 'pickle-court.dashboard')->name('admin.dashboard');
    Volt::route('/pickle/courts', 'pickle-court.courts')->name('admin.courts');
    Volt::route('/pickle/operating-hours', 'pickle-court.operating-hours')->name('admin.operating-hours');
    Volt::route('/pickle/pricing-rules', 'pickle-court.pricing-rules')->name('admin.pricing-rules');
    Volt::route('/pickle/bookings', 'pickle-court.bookings')->name('admin.bookings');
    Volt::route('/pickle/carousel/index', 'pickle-court.carousel.index')->name('admin.carousel');
    Volt::route('/booking/receipt/{referenceCode}', 'pickle-court.booking.receipt')->name('booking.receipt');
    Volt::route('/find-booking', 'pickle-court.booking.find-booking')->name('find-booking');

    Route::get('/carousel/image/{slide}', function (int $slide) {
        $slide = \App\Models\CarouselSlide::findOrFail($slide);
        // If the image_path is already an external URL, redirect directly
        if (str_starts_with($slide->image_path, 'http://') || str_starts_with($slide->image_path, 'https://')) {
            return redirect($slide->image_path);
        }
        // If the image_path points to a public asset, redirect to that asset
        if (str_starts_with($slide->image_path, 'assets/') || str_starts_with($slide->image_path, '/assets/')) {
            return redirect('/' . ltrim($slide->image_path, '/'));
        }
        // Otherwise treat it as a storage path
        $path = storage_path('app/public/' . $slide->image_path);
        if (!file_exists($path)) {
            abort(404, 'Image not found');
        }
        return response()->file($path);
    })->name('carousel.image');
});

require __DIR__ . '/auth.php';
