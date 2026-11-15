<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Master\GuestController;
use App\Http\Controllers\Master\OperationalCategoryController;
use App\Http\Controllers\Master\PaymentMethodController;
use App\Http\Controllers\Master\RoomController;
use App\Http\Controllers\Master\RoomTypeController;
use App\Http\Controllers\Master\ServiceCategoryController;
use App\Http\Controllers\Master\ServiceController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\MealAllowanceController;
use App\Http\Controllers\OperationalTransactionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ServiceTransactionController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'showLoginForm'])->name('signin');
    Route::post('/signin', [AuthController::class, 'login'])->name('signin.submit');
    Route::get('/login', fn () => redirect()->route('signin'))->name('login');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected Homestay Management Application
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Homestay Reservations
    Route::prefix('reservations')->name('reservations.')->group(function () {
        Route::get('/', [ReservationController::class, 'index'])->name('index');
        Route::get('/create', [ReservationController::class, 'create'])->name('create');
        Route::post('/', [ReservationController::class, 'store'])->name('store');
        Route::get('/availability/check', [ReservationController::class, 'checkAvailability'])->name('availability.check');
        Route::get('/{reservation}', [ReservationController::class, 'show'])->name('show');
        Route::post('/{reservation}/check-in', [ReservationController::class, 'checkIn'])->name('check-in');
        Route::post('/{reservation}/check-out', [ReservationController::class, 'checkOut'])->name('check-out');
        Route::post('/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('cancel');
        Route::post('/{reservation}/reschedule', [ReservationController::class, 'reschedule'])->name('reschedule');
        Route::get('/{reservation}/reschedule/available-rooms', [ReservationController::class, 'getRescheduleAvailableRooms'])->name('reschedule.available-rooms');
        Route::post('/{reservation}/vehicle-rentals', [ReservationController::class, 'addVehicleRental'])->name('vehicle-rentals.store');
        Route::post('/{reservation}/vehicle-rentals/{vehicleRental}/cancel', [ReservationController::class, 'cancelVehicleRental'])->name('vehicle-rentals.cancel');
    });

    // Service Transactions & Room Service Orders
    Route::prefix('service-transactions')->name('service-transactions.')->group(function () {
        Route::post('/', [ServiceTransactionController::class, 'store'])->name('store');
        Route::post('/{transaction}/cancel', [ServiceTransactionController::class, 'cancel'])->name('cancel');
        Route::get('/catalog', [ServiceTransactionController::class, 'getCatalog'])->name('catalog');
    });

    // Meal Allowances & Daily Tracking (Jatah Makan)
    Route::prefix('meal-allowances')->name('meal-allowances.')->group(function () {
        Route::get('/', [MealAllowanceController::class, 'index'])->name('index');
        Route::post('/orders', [MealAllowanceController::class, 'storeOrder'])->name('store-order');
    });

    // Billing & Invoices
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::post('/generate/{reservation}', [InvoiceController::class, 'generate'])->name('generate');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->name('print');
        Route::post('/{invoice}/void', [InvoiceController::class, 'void'])->name('void');
        Route::post('/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
    });

    // Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/{payment}/receipt', [PaymentController::class, 'receipt'])->name('receipt');
        Route::post('/{payment}/void', [PaymentController::class, 'void'])->name('void');
    });

    // Operational Cash Transactions (Kas Operasional)
    Route::prefix('operations/cash')->name('operations.cash.')->group(function () {
        Route::get('/', [OperationalTransactionController::class, 'index'])->name('index');
        Route::post('/', [OperationalTransactionController::class, 'store'])->name('store');
        Route::post('/{transaction}/void', [OperationalTransactionController::class, 'void'])->name('void');
    });

    // Reports & Analytics (Phase 7 - FR-RPT)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/occupancy', [ReportController::class, 'occupancy'])->name('occupancy');
        Route::get('/financial', [ReportController::class, 'financial'])->name('financial');
        Route::get('/invoices', [ReportController::class, 'invoices'])->name('invoices');
        Route::get('/operations', [ReportController::class, 'operations'])->name('operations');
    });

    // Master Data
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
        Route::post('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.update-status');
        Route::get('/room-types', [RoomTypeController::class, 'index'])->name('room-types.index');
        Route::post('/room-types', [RoomTypeController::class, 'store'])->name('room-types.store');
        Route::put('/room-types/{roomType}', [RoomTypeController::class, 'update'])->name('room-types.update');
        Route::delete('/room-types/{roomType}', [RoomTypeController::class, 'destroy'])->name('room-types.destroy');
        Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
        Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
        Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
        Route::get('/service-categories', [ServiceCategoryController::class, 'index'])->name('service-categories.index');
        Route::post('/service-categories', [ServiceCategoryController::class, 'store'])->name('service-categories.store');
        Route::put('/service-categories/{serviceCategory}', [ServiceCategoryController::class, 'update'])->name('service-categories.update');
        Route::delete('/service-categories/{serviceCategory}', [ServiceCategoryController::class, 'destroy'])->name('service-categories.destroy');

        Route::get('/operational-categories', [OperationalCategoryController::class, 'index'])->name('operational-categories.index');
        Route::post('/operational-categories', [OperationalCategoryController::class, 'store'])->name('operational-categories.store');
        Route::put('/operational-categories/{operationalCategory}', [OperationalCategoryController::class, 'update'])->name('operational-categories.update');
        Route::delete('/operational-categories/{operationalCategory}', [OperationalCategoryController::class, 'destroy'])->name('operational-categories.destroy');

        Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
        Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Guest Select2 AJAX Endpoint
    Route::get('/api/guests/select2', [GuestController::class, 'select2'])->name('guests.select2');
    Route::post('/api/guests/quick-store', [GuestController::class, 'store'])->name('guests.quick-store');

    // Profile page
    Route::get('/profile', function () {
        return view('pages.profile', ['title' => 'Profile']);
    })->name('profile');
});

// Demo & UI Reference Pages (TailAdmin)
Route::get('/ecommerce', function () {
    return view('pages.dashboard.ecommerce', ['title' => 'E-commerce Dashboard']);
})->name('ecommerce');

Route::get('/calendar', function () {
    return view('pages.calendar', ['title' => 'Calendar']);
})->name('calendar');

Route::get('/form-elements', function () {
    return view('pages.forms.form-elements', ['title' => 'Form Elements']);
})->name('form-elements');

Route::get('/basic-tables', function () {
    return view('pages.tables.basic-tables', ['title' => 'Basic Tables']);
})->name('basic-tables');

Route::get('/blank', function () {
    return view('pages.pages.blank', ['title' => 'Blank']);
})->name('blank');

Route::get('/error-404', function () {
    return view('pages.errors.error-404', ['title' => 'Error 404']);
})->name('error-404');

Route::get('/line-chart', function () {
    return view('pages.chart.line-chart', ['title' => 'Line Chart']);
})->name('line-chart');

Route::get('/bar-chart', function () {
    return view('pages.chart.bar-chart', ['title' => 'Bar Chart']);
})->name('bar-chart');

Route::get('/signup', function () {
    return view('pages.auth.signup', ['title' => 'Sign Up']);
})->name('signup');

Route::get('/alerts', function () {
    return view('pages.ui-elements.alerts', ['title' => 'Alerts']);
})->name('alerts');

Route::get('/avatars', function () {
    return view('pages.ui-elements.avatars', ['title' => 'Avatars']);
})->name('avatars');

Route::get('/badge', function () {
    return view('pages.ui-elements.badge', ['title' => 'Badges']);
})->name('badge');

Route::get('/buttons', function () {
    return view('pages.ui-elements.buttons', ['title' => 'Buttons']);
})->name('buttons');

Route::get('/images', function () {
    return view('pages.ui-elements.images', ['title' => 'Images']);
})->name('images');

Route::get('/videos', function () {
    return view('pages.ui-elements.videos', ['title' => 'Videos']);
})->name('videos');

// Legacy URLs
Route::redirect('/badges', '/badge');
