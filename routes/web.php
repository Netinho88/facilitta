<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\HospitalAdminController;
use App\Http\Controllers\Admin\AdminWalletController;
use App\Http\Controllers\Admin\DirectDonationAdminController;
use App\Http\Controllers\Admin\PharmacyAdminController;
use App\Http\Controllers\Admin\MedicineCatalogAdminController;
use App\Http\Controllers\Admin\PharmacyOrderAdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\PharmacyCartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Company\CompanyProductController;
use App\Http\Controllers\Company\MyCompanyController;
use App\Http\Controllers\Dashboard\FeedController;
use App\Http\Controllers\Dashboard\DashboardRedirectController;
use App\Http\Controllers\Dashboard\UserLocationController;
use App\Http\Controllers\Dashboard\SearchController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\FacilitaVida\AppointmentController;
use App\Http\Controllers\FacilitaVida\BloodStockController;
use App\Http\Controllers\FacilitaVida\DonationResponseController;
use App\Http\Controllers\FacilitaVida\DonationRequestController;
use App\Http\Controllers\FacilitaVida\DonorController;
use App\Http\Controllers\FacilitaVida\FacilitaVidaController;
use App\Http\Controllers\FacilitaVida\HospitalDashboardController;
use App\Http\Controllers\FacilitaVida\SpecialistController;
use App\Http\Controllers\FacilitaVida\TeleconsultationController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\NeedyController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PharmacyOperationsController;
use App\Http\Controllers\MedicineCatalogController;
use App\Http\Controllers\AdminSecurityController;
use Illuminate\Support\Facades\Route;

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

Route::view('/', 'welcome')->middleware('guest')->name('welcome');
Route::get('/perfil/{user}', [PublicProfileController::class, 'show'])->name('profile.public');
Route::get('/farmacias/medicamentos', [MedicineCatalogController::class, 'index'])->name('medicines.index');

Route::middleware(['auth'])->group(function () {
    Route::post('/perfil/{user}/seguir', [PublicProfileController::class, 'toggleFollow'])->name('profile.follow.toggle');
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::get('/dashboard/pharmacy', [PharmacyController::class, 'dashboard'])->name('pharmacy.dashboard');
    Route::prefix('dashboard/pharmacy')->name('pharmacy.')->middleware('pharmacy.approved')->group(function () {
        Route::get('/inventory', [PharmacyOperationsController::class, 'index'])->name('inventory');
        Route::get('/inventory/batches', [PharmacyOperationsController::class, 'batches'])->name('inventory.batches');
        Route::post('/inventory/alerts/check', [PharmacyOperationsController::class, 'checkAlerts'])->name('inventory.alerts.check');
        Route::patch('/inventory/expiry-window', [PharmacyOperationsController::class, 'setExpiryAlertDays'])->name('inventory.expiry-window');
        Route::post('/offers', [PharmacyOperationsController::class, 'storeOffer'])->name('inventory.offer');
        Route::patch('/offers/{offer}/low-stock', [PharmacyOperationsController::class, 'setLowStockThreshold'])->name('inventory.low-stock');
        Route::patch('/offers/{offer}/toggle', [PharmacyOperationsController::class, 'toggleOffer'])->name('inventory.offer.toggle');
        Route::post('/offers/{offer}/batches', [PharmacyOperationsController::class, 'receiveBatch'])->name('inventory.batches.store');
        Route::patch('/offers/{offer}/batches/{batch}', [PharmacyOperationsController::class, 'adjustBatch'])->name('inventory.batches.adjust');
        Route::post('/offers/{offer}/batches/{batch}/write-off-expired', [PharmacyOperationsController::class, 'writeOffExpired'])->name('inventory.batches.write-off-expired');
        Route::post('/inventory/import', [PharmacyOperationsController::class, 'import'])->name('inventory.import');
    });
    Route::get('/dashboard/home', [FeedController::class, 'home'])->name('home.index');
    Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/dashboard/notifications', [NotificationController::class, 'index'])->name('notifications.dashboard');
    Route::get('/dashboard/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread');
    Route::get('/dashboard/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/dashboard/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::view('/dashboard/company', 'dashboard.company')->name('company.dashboard');
    Route::view('/dashboard/overview', 'dashboard.index')->name('overview.index');

    // Núcleo Saúde + Sangue: manter URLs antigas e organizar os endpoints por domínio.
    Route::prefix('facilita-vida')->group(function () {
        Route::get('/', [FacilitaVidaController::class, 'index'])->name('facilita-vida.index');
        Route::get('/seja-doador', [DonorController::class, 'become'])->name('facilita-vida.become-donor');
        Route::post('/seja-doador', [DonorController::class, 'store'])->name('facilita-vida.become-donor.store');
        Route::get('/ranking', [DonorController::class, 'ranking'])->name('facilita-vida.ranking');
        Route::get('/ranking/{provincia}', [DonorController::class, 'ranking'])->name('facilita-vida.ranking.province');
        Route::post('/emergencies/{donationRequest}/response', [DonationResponseController::class, 'store'])->name('facilita-vida.emergencies.response');
    });

    Route::view('/hospital/pending', 'hospital.pending')->name('hospital.pending');

    Route::get('/dashboard/needy', [NeedyController::class, 'index'])->name('needy.index');
    Route::get('/dashboard/needy/requests', [HelpRequestController::class, 'index'])->name('needy.requests.index');
    Route::get('/dashboard/needy/requests/create', [HelpRequestController::class, 'create'])->name('needy.requests.create');
    Route::post('/dashboard/needy/requests', [HelpRequestController::class, 'store'])->middleware('throttle:10,1')->name('needy.requests.store');
    Route::get('/dashboard/needy/requests/{helpRequest}', [HelpRequestController::class, 'show'])->name('needy.requests.show');
    Route::post('/dashboard/needy/requests/{helpRequest}/respond', [HelpRequestController::class, 'respond'])->name('needy.requests.respond');
    Route::put('/dashboard/needy/requests/{helpRequest}/close', [HelpRequestController::class, 'close'])->name('needy.requests.close');
    Route::post('/dashboard/needy/solidarity-preference', [HelpRequestController::class, 'preference'])->name('needy.preference');
    Route::post('/dashboard/needy/requests/{helpRequest}/financial-help', [HelpRequestController::class, 'financialHelp'])->middleware('throttle:5,1')->name('needy.requests.financial-help');
    Route::post('/dashboard/needy/{user}/donate', [NeedyController::class, 'donate'])->name('needy.donate');
    Route::get('/dashboard/blood', [DonationRequestController::class, 'bloodDashboard'])->name('blood.index');
    Route::get('/dashboard/blood/requests', [DonationRequestController::class, 'browse'])->name('blood.requests.index');
    Route::get('/dashboard/blood/requests/create', [DonationRequestController::class, 'createPersonal'])->name('blood.requests.create');
    Route::post('/dashboard/blood/requests', [DonationRequestController::class, 'storePersonal'])->middleware('throttle:10,1')->name('blood.requests.store');
    Route::get('/dashboard/blood/requests/{donationRequest}', [DonationRequestController::class, 'show'])->name('blood.requests.show');
    Route::get('/dashboard/search', [SearchController::class, 'global'])->name('search.global');
    Route::post('/dashboard/location', [UserLocationController::class, 'update'])->name('location.update');
    Route::get('/dashboard/companies', [FeedController::class, 'companies'])->name('companies.index');
    Route::get('/dashboard/purchases', [OrderHistoryController::class, 'purchases'])->name('orders.purchases');
    Route::get('/dashboard/sales', [OrderHistoryController::class, 'sales'])->name('orders.sales');
    Route::get('/dashboard/cart', [CartController::class, 'index'])->name('cart.index');
    Route::get('/dashboard/cart/count', [CartController::class, 'count'])->name('cart.count');
    Route::post('/dashboard/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::post('/dashboard/cart/pharmacy/{offer}', [PharmacyCartController::class, 'add'])->name('pharmacy-cart.add');
    Route::post('/dashboard/cart/pharmacy/{item}/remove', [PharmacyCartController::class, 'remove'])->name('pharmacy-cart.remove');
    Route::post('/dashboard/cart/buy-now/{product}', [CartController::class, 'buyNow'])->name('cart.buyNow');
    Route::post('/dashboard/cart/remove/{item}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/dashboard/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::post('/dashboard/cart/delivery-estimate', [CartController::class, 'estimateCartDeliveryTotal'])->name('cart.delivery.estimate');
    Route::post('/dashboard/offers/{product}', [OfferController::class, 'create'])->name('offers.create');
    Route::post('/dashboard/offers/{offer}/accept', [OfferController::class, 'accept'])->name('offers.accept');
    Route::post('/dashboard/offers/{offer}/reject', [OfferController::class, 'reject'])->name('offers.reject');
    Route::post('/dashboard/orders/{order}/confirm', [OrderController::class, 'confirmPayment'])->name('orders.confirm');
    Route::post('/dashboard/orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/dashboard/orders/{order}/pharmacy-advance', [OrderController::class, 'advancePharmacyOrder'])->name('orders.pharmacy.advance');
    Route::get('/dashboard/orders-pending-count', [OrderController::class, 'pendingCount'])->name('orders.pendingCount');
    Route::post('/dashboard/orders/{order}/delete-buyer', [OrderController::class, 'destroyBuyer'])->name('orders.deleteBuyer');
    Route::post('/dashboard/orders/{order}/delete-seller', [OrderController::class, 'destroySeller'])->name('orders.deleteSeller');
    Route::get('/dashboard/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/dashboard/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/dashboard/chat/start', [ChatController::class, 'start'])->name('chat.start');
    Route::post('/dashboard/chat/{conversation}/messages', [ChatController::class, 'send'])->name('chat.send');
    Route::get('/dashboard/chat/{conversation}/messages', [ChatController::class, 'poll'])->name('chat.poll');
    Route::delete('/dashboard/chat/messages/{message}', [ChatController::class, 'deleteMessage'])->name('chat.deleteMessage');
    Route::get('/dashboard/chat-unread', [ChatController::class, 'unreadCount'])->name('chat.unread');
    Route::get('/dashboard/my-company', [MyCompanyController::class, 'show'])->name('my-company.index');
    Route::put('/dashboard/my-company', [MyCompanyController::class, 'update'])->name('my-company.update');
    Route::get('/dashboard/my-company/products', [CompanyProductController::class, 'index'])->name('my-company.products.index');
    Route::post('/dashboard/my-company/products', [CompanyProductController::class, 'store'])->name('my-company.products.store');
    Route::get('/dashboard/my-company/products/{product}/edit', [CompanyProductController::class, 'edit'])->name('my-company.products.edit');
    Route::put('/dashboard/my-company/products/{product}', [CompanyProductController::class, 'update'])->name('my-company.products.update');
    Route::delete('/dashboard/my-company/products/{product}', [CompanyProductController::class, 'destroy'])->name('my-company.products.destroy');
    Route::get('/dashboard/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/dashboard/wallet/pin', [WalletController::class, 'updatePin'])->name('wallet.pin');
    Route::post('/dashboard/wallet/send-otp', [WalletController::class, 'sendPinOtp'])->name('wallet.sendOtp');
    Route::post('/dashboard/wallet/pin/verify', [WalletController::class, 'verifyPin'])->name('wallet.pin.verify');
    Route::view('/dashboard/entertainment', 'dashboard.entertainment')->name('entertainment.index');
    Route::get('/dashboard/profile', [ProfileController::class, 'edit'])->name('profile.index');
    Route::put('/dashboard/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/dashboard/profile/needs-mode', [ProfileController::class, 'updateNeedsMode'])->name('profile.needs-mode.update');
    Route::post('/dashboard/profile/company', [ProfileController::class, 'createCompany'])->name('profile.company.create');
    Route::delete('/dashboard/profile/company', [ProfileController::class, 'destroyCompany'])->name('profile.company.destroy');
    Route::get('/lojas/{company}', [MarketplaceController::class, 'companyProfile'])->name('market.company.profile');
    Route::post('/products/{product}/review', [MarketplaceController::class, 'reviewProduct'])->name('market.products.review');
    Route::post('/products/{product}/react', [MarketplaceController::class, 'reactProduct'])->name('market.products.react');

    Route::prefix('hospital')->name('hospital.')->middleware(['hospital.verified'])->group(function () {
        Route::get('/dashboard', [HospitalDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/blood-groups', [HospitalDashboardController::class, 'bloodGroups'])->name('blood-groups');
        Route::get('/settings', [HospitalDashboardController::class, 'settings'])->name('settings');
        Route::put('/settings', [HospitalDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::get('/logs', [HospitalDashboardController::class, 'logs'])->name('logs');

        Route::get('/specialists', [SpecialistController::class, 'index'])->name('specialists.index');
        Route::post('/specialists', [SpecialistController::class, 'store'])->name('specialists.store');
        Route::put('/specialists/{specialist}', [SpecialistController::class, 'update'])->name('specialists.update');
        Route::post('/specialists/{specialist}/toggle', [SpecialistController::class, 'toggle'])->name('specialists.toggle');
        Route::delete('/specialists/{specialist}', [SpecialistController::class, 'destroy'])->name('specialists.destroy');

        Route::get('/blood-stocks', [BloodStockController::class, 'index'])->name('blood-stocks.index');
        Route::post('/blood-stocks', [BloodStockController::class, 'upsert'])->name('blood-stocks.upsert');

        Route::get('/emergencies', [DonationRequestController::class, 'index'])->name('emergencies.index');
        Route::post('/emergencies', [DonationRequestController::class, 'store'])->name('emergencies.store');
        Route::post('/emergencies/{donationRequest}/close', [DonationRequestController::class, 'close'])->name('emergencies.close');
        Route::get('/emergencies/{donationRequest}/match', [DonationRequestController::class, 'match'])->name('emergencies.match');
        Route::put('/emergency-responses/{donationResponse}', [DonationResponseController::class, 'updateStatus'])->name('emergency-responses.status');
        Route::post('/emergency-responses/{donationResponse}/confirm-donation', [DonationResponseController::class, 'confirmDonation'])->name('emergency-responses.confirm-donation');

        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::put('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');

        Route::get('/teleconsultations', [TeleconsultationController::class, 'index'])->name('teleconsultations.index');
        Route::post('/teleconsultations', [TeleconsultationController::class, 'store'])->name('teleconsultations.store');
        Route::put('/teleconsultations/{teleconsultation}', [TeleconsultationController::class, 'updateStatus'])->name('teleconsultations.update');
    });

    Route::put('/dashboard/blood/requests/{donationRequest}/responses/{donationResponse}', [DonationResponseController::class, 'updateStatus'])
        ->name('blood.requests.responses.status');

    Route::get('/hospital/{hospital}/appointments/create', [AppointmentController::class, 'create'])->name('hospital.appointments.create');
    Route::post('/hospital/{hospital}/appointments', [AppointmentController::class, 'store'])->name('hospital.appointments.store');

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/companies', [AdminController::class, 'companies'])->name('companies');
        Route::get('/pharmacies', [PharmacyAdminController::class, 'index'])->name('pharmacies');
        Route::get('/pharmacy-orders', [PharmacyOrderAdminController::class, 'index'])->name('pharmacy-orders.index');
        Route::get('/pharmacy-orders/{order}', [PharmacyOrderAdminController::class, 'show'])->name('pharmacy-orders.show');
        Route::get('/medicines', [MedicineCatalogAdminController::class, 'index'])->name('medicines');
        Route::post('/medicines', [MedicineCatalogAdminController::class, 'store'])->name('medicines.store');
        Route::put('/medicines/{medicine}', [MedicineCatalogAdminController::class, 'update'])->name('medicines.update');
        Route::patch('/medicines/{medicine}/toggle', [MedicineCatalogAdminController::class, 'toggle'])->name('medicines.toggle');
        Route::get('/pharmacies/{pharmacy}/license', [PharmacyAdminController::class, 'document'])->name('pharmacies.document');
        Route::post('/pharmacies/{pharmacy}/decision', [PharmacyAdminController::class, 'decide'])->name('pharmacies.decision');
        Route::get('/hospitals', [HospitalAdminController::class, 'index'])->name('hospitals');
        Route::post('/hospitals/{hospital}/approve', [HospitalAdminController::class, 'approve'])->name('hospitals.approve');
        Route::post('/hospitals/{hospital}/reject', [HospitalAdminController::class, 'reject'])->name('hospitals.reject');
        Route::get('/hospitals/{hospital}/license', [HospitalAdminController::class, 'license'])->name('hospitals.license');
        Route::get('/needy', [AdminController::class, 'needy'])->name('needy');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings/delivery', [AdminController::class, 'updateDeliverySettings'])->name('settings.delivery');
        Route::get('/wallets', [AdminWalletController::class, 'index'])->name('wallets');
        Route::post('/wallets/deposit', [AdminWalletController::class, 'deposit'])->name('wallets.deposit');
        Route::post('/wallets/{user}/reset-pin', [AdminWalletController::class, 'resetPin'])->name('wallets.resetPin');
        Route::get('/direct-donations', [DirectDonationAdminController::class, 'index'])->name('direct-donations');
        Route::get('/direct-donations/{directDonation}', [DirectDonationAdminController::class, 'show'])->name('direct-donations.show');

        // Admin security endpoints for admin key + 2FA protected actions
        Route::post('/security/send-otp', [AdminSecurityController::class, 'sendSetupOtp'])->name('security.sendOtp');
        Route::post('/security/set-key', [AdminSecurityController::class, 'setAdminKey'])->name('security.setKey');
        Route::post('/security/load-wallet', [AdminSecurityController::class, 'loadWallet'])->name('security.loadWallet');
    });
});

Route::get('/facilita-vida/hospitais', [HospitalDashboardController::class, 'publicIndex'])->name('hospitals.index');
Route::get('/hospital/{id}', [HospitalDashboardController::class, 'publicShow'])->name('hospital.public');

require __DIR__.'/auth.php';
