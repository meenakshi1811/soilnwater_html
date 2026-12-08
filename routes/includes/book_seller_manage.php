<?php

// Admin: a book seller's pages (its shop profile and Books & Uniforms), loaded inside
// admin/book-sellers/{managedInstitute}/manage

use App\Http\Controllers\BookSeller\BookSellerProfileController;
use App\Http\Controllers\Institute\InstituteEnquiryController;
use App\Http\Controllers\Institute\InstituteMaterialController;
use Illuminate\Support\Facades\Route;

Route::get('/profile', [BookSellerProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [BookSellerProfileController::class, 'update'])->name('profile.update');
Route::get('/enquiries', [InstituteEnquiryController::class, 'index'])->name('enquiries.index');
Route::get('/materials', [InstituteMaterialController::class, 'index'])->name('materials.index');
Route::post('/materials', [InstituteMaterialController::class, 'store'])->name('materials.store');
Route::put('/materials/{material}', [InstituteMaterialController::class, 'update'])->name('materials.update');
Route::delete('/materials/{material}', [InstituteMaterialController::class, 'destroy'])->name('materials.destroy');
