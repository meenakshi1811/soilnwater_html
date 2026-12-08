<?php

use App\Http\Controllers\BookSeller\BookSellerDashboardController;
use App\Http\Controllers\BookSeller\BookSellerProfileController;
use App\Http\Controllers\Institute\InstituteEnquiryController;
use App\Http\Controllers\Institute\InstituteMaterialController;
use Illuminate\Support\Facades\Route;

// A book seller's portal: /book-seller/... (route names book-seller.*). Its account is an
// institutes row like a school's, so the enquiries and Books & Uniforms pages are the schools' ones.
Route::prefix('book-seller')->name('book-seller.')->middleware(['book_seller.account'])->group(function (): void {
    Route::get('/dashboard', [BookSellerDashboardController::class, 'dashboard'])->middleware('book_seller')->name('dashboard');
    Route::get('/profile', [BookSellerProfileController::class, 'edit'])->middleware('book_seller')->name('profile.edit');
    Route::put('/profile', [BookSellerProfileController::class, 'update'])->middleware('book_seller')->name('profile.update');
    Route::get('/enquiries', [InstituteEnquiryController::class, 'index'])->middleware('book_seller')->name('enquiries.index');
    Route::get('/materials', [InstituteMaterialController::class, 'index'])->middleware('book_seller')->name('materials.index');
    Route::post('/materials', [InstituteMaterialController::class, 'store'])->middleware('book_seller')->name('materials.store');
    Route::put('/materials/{material}', [InstituteMaterialController::class, 'update'])->middleware('book_seller')->name('materials.update');
    Route::delete('/materials/{material}', [InstituteMaterialController::class, 'destroy'])->middleware('book_seller')->name('materials.destroy');
});
