<?php

use App\Http\Controllers\Admin\AdReportController as AdminAdReportController;
use App\Http\Controllers\Admin\AdSizeController;
use App\Http\Controllers\Admin\AdSubmissionController;
use App\Http\Controllers\Admin\AdTemplateController;
use App\Http\Controllers\Admin\ApprovalCenterController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommunityChatController;
use App\Http\Controllers\Admin\CommunityPostApprovalController;
use App\Http\Controllers\Admin\CommunityPostReportController;
use App\Http\Controllers\Admin\ConsultantController;
use App\Http\Controllers\Admin\ConsultantServiceApprovalController;
use App\Http\Controllers\Admin\ChildProfileController as AdminChildProfileController;
use App\Http\Controllers\Admin\EducatorController;
use App\Http\Controllers\Admin\InstituteController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\CollegeController;
use App\Http\Controllers\Admin\BookSellerController;
use App\Http\Controllers\Admin\EduDonationController as AdminEduDonationController;
use App\Http\Controllers\Admin\EduDonationCampaignController as AdminEduDonationCampaignController;
use App\Http\Controllers\Admin\EduListingReportController;
use App\Http\Controllers\Admin\ParentProfileController as AdminParentProfileController;
use App\Http\Controllers\Admin\StudyMaterialApprovalController;
use App\Http\Controllers\Admin\TeacherPayoutController;
use App\Http\Controllers\Admin\ContactSupportController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\FoulWordController;
use App\Http\Controllers\Admin\HomepageSettingController;
use App\Http\Controllers\Admin\HomepageSectionOrderController;
use App\Http\Controllers\Admin\HomepageStudyMaterialCardController;
use App\Http\Controllers\Admin\CategoryHomepageImageController;
use App\Http\Controllers\Admin\HomepageSectionHeroImageController;
use App\Http\Controllers\Admin\HomepageShowcaseItemController;
use App\Http\Controllers\Admin\ListingPaymentSubmissionController;
use App\Http\Controllers\Admin\OfferReportController as AdminOfferReportController;
use App\Http\Controllers\Admin\OfferPriceController;
use App\Http\Controllers\Admin\PostOfferController;
use App\Http\Controllers\Admin\PremiumPaymentSubmissionController;
use App\Http\Controllers\Admin\PremiumPriceController;
use App\Http\Controllers\Admin\ProfileReportController as AdminProfileReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ServiceProviderController;
use App\Http\Controllers\Admin\ServiceProviderServiceApprovalController;
use App\Http\Controllers\Admin\TermsAndConditionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorProductApprovalController;
use App\Http\Controllers\Admin\VendorPublicPageController as AdminVendorPublicPageController;
use App\Http\Controllers\Admin\ConsultantPublicPageController as AdminConsultantPublicPageController;
use App\Http\Controllers\Admin\ServiceProviderPublicPageController as AdminServiceProviderPublicPageController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\EmployeeLoginController;
use App\Http\Controllers\Auth\EmployeeRegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Employee\EmployeeDashboardController;
use App\Http\Controllers\Community\CommunityAstroConsultancyEngagementController;
use App\Http\Controllers\Community\CommunityAuthorQuestionController;
use App\Http\Controllers\Community\CommunityAwarenessEngagementController;
use App\Http\Controllers\Community\CommunityBusinessEngagementController;
use App\Http\Controllers\Community\CommunityCommunityIssuesController;
use App\Http\Controllers\Community\CommunityEngagementController;
use App\Http\Controllers\Community\CommunityEnvironmentEngagementController;
use App\Http\Controllers\Community\CommunityLocalVoiceEngagementController;
use App\Http\Controllers\Community\CommunityPostController;
use App\Http\Controllers\Community\CommunityPostParticipationController;
use App\Http\Controllers\Community\CommunityReportEngagementController;
use App\Http\Controllers\Consultant\ConsultantBranchController;
use App\Http\Controllers\Consultant\ConsultantDashboardController;
use App\Http\Controllers\Consultant\ConsultantInquiryController;
use App\Http\Controllers\Consultant\ConsultantPendingController;
use App\Http\Controllers\Consultant\ConsultantProfileController;
use App\Http\Controllers\Consultant\ConsultantPublicPageController;
use App\Http\Controllers\Consultant\ConsultantServiceController;
use App\Http\Controllers\Educator\EducatorDashboardController;
use App\Http\Controllers\Child\ChildPortalController;
use App\Http\Controllers\Parent\ParentProfileController;
use App\Http\Controllers\Educator\EducatorEnquiryController;
use App\Http\Controllers\Educator\EducatorPendingController;
use App\Http\Controllers\Institute\InstituteDashboardController;
use App\Http\Controllers\Institute\InstituteEnquiryController;
use App\Http\Controllers\Institute\InstituteNoticeController;
use App\Http\Controllers\Institute\InstitutePendingController;
use App\Http\Controllers\Institute\InstitutePublicContentController;
use App\Http\Controllers\Institute\InstitutePublicPageController;
use App\Http\Controllers\Institute\InstituteProfileController as PortalInstituteProfileController;
use App\Http\Controllers\Educator\EducatorNoticeController;
use App\Http\Controllers\Educator\EducatorTuitionController;
use App\Http\Controllers\Educator\EducatorProfileController;
use App\Http\Controllers\Educator\StudyMaterialController;
use App\Http\Controllers\Discussion\DiscussionGroupInvitationController;
use App\Http\Controllers\Discussion\DiscussionMemberController;
use App\Http\Controllers\Discussion\DiscussionPresenceController;
use App\Http\Controllers\Discussion\DiscussionReactionController;
use App\Http\Controllers\Discussion\DiscussionReplyController;
use App\Http\Controllers\Discussion\DiscussionReadController;
use App\Http\Controllers\Discussion\DiscussionTopicController;
use App\Http\Controllers\Frontend\AdReportController;
use App\Http\Controllers\Frontend\AdsMarketController;
use App\Http\Controllers\Frontend\ConsultantStoreController;
use App\Http\Controllers\Frontend\EducatorProfileController as FrontendEducatorProfileController;
use App\Http\Controllers\Frontend\EducationHubController;
use App\Http\Controllers\Frontend\EduCampaignController;
use App\Http\Controllers\Frontend\EduDonationController;
use App\Http\Controllers\Frontend\EduExchangeController;
use App\Http\Controllers\Frontend\EduListingController;
use App\Http\Controllers\Frontend\EduListingChatController;
use App\Http\Controllers\Frontend\EduSellerFeeController;
use App\Http\Controllers\Frontend\EducatorListingController;
use App\Http\Controllers\Frontend\EducatorInlineEditController;
use App\Http\Controllers\Frontend\InstituteInlineEditController;
use App\Http\Controllers\Frontend\InstituteListingController;
use App\Http\Controllers\Frontend\InstituteEngagementController;
use App\Http\Controllers\Frontend\InstituteProfileController;
use App\Http\Controllers\Frontend\FrontendSearchController;
use App\Http\Controllers\Frontend\StudyMaterialLibraryController;
use App\Http\Controllers\Frontend\OfferPageController;
use App\Http\Controllers\Frontend\OfferReportController;
use App\Http\Controllers\Frontend\PremiumPageController;
use App\Http\Controllers\Frontend\PremiumPaymentController;
use App\Http\Controllers\Frontend\ProfileReportController;
use App\Http\Controllers\Frontend\ServiceProviderStoreController;
use App\Http\Controllers\Frontend\TermsAndConditionPageController;
use App\Http\Controllers\Frontend\VendorStoreController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingPaymentController;
use App\Http\Controllers\ModuleAccessController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ServiceProvider\ServiceProviderBranchController;
use App\Http\Controllers\ServiceProvider\ServiceProviderDashboardController;
use App\Http\Controllers\ServiceProvider\ServiceProviderInquiryController;
use App\Http\Controllers\ServiceProvider\ServiceProviderPendingController;
use App\Http\Controllers\ServiceProvider\ServiceProviderProfileController;
use App\Http\Controllers\ServiceProvider\ServiceProviderPublicPageController;
use App\Http\Controllers\ServiceProvider\ServiceProviderServiceController;
use App\Http\Controllers\User\EduDonationController as UserEduDonationController;
use App\Http\Controllers\User\UserAdController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\Vendor\VendorBranchController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorInquiryController;
use App\Http\Controllers\Vendor\VendorPendingController;
use App\Http\Controllers\Vendor\VendorProductController;
use App\Http\Controllers\Vendor\VendorProfileController;
use App\Http\Controllers\Vendor\VendorPublicPageController;
use App\Http\Middleware\ResolveManagedEducator;
use App\Http\Middleware\ResolveManagedInstitute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [OfferPageController::class, 'home'])->name('frontend.index');
// The XML sitemap: static files written by php artisan sitemap:generate (these only run while one is missing)
Route::get('/sitemap.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemaps/{file}.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'section'])->where('file', '[a-z0-9-]+')->name('sitemap.section');
Route::get('/offers-market', [OfferPageController::class, 'index'])->name('frontend.offers.index');
Route::get('/offers-market/{offer}', [OfferPageController::class, 'show'])->name('frontend.offers.show');
Route::post('/offers-market/{offer}/report', [OfferReportController::class, 'store'])->middleware(['auth', 'verified'])->name('frontend.offers.report');
Route::get('/vendors/categories', [OfferPageController::class, 'vendorCategories'])->name('frontend.vendors.categories');
Route::get('/vendors/premium', [OfferPageController::class, 'premiumVendors'])->name('frontend.vendors.premium');
Route::get('/vendors/listings', [OfferPageController::class, 'vendorListings'])->name('frontend.vendors.listings');
Route::get('/businesses', [OfferPageController::class, 'businessesHub'])->name('frontend.businesses.hub');
Route::get('/offers-and-ads', [OfferPageController::class, 'offersAdsHub'])->name('frontend.offers_ads.hub');
Route::get('/vendors', [OfferPageController::class, 'vendors'])->name('frontend.vendors.index');
Route::get('/consultants/categories', [OfferPageController::class, 'consultantCategories'])->name('frontend.consultants.categories');
Route::get('/consultants/premium', [OfferPageController::class, 'premiumConsultants'])->name('frontend.consultants.premium');
Route::get('/consultants/listings', [OfferPageController::class, 'consultantListings'])->name('frontend.consultants.listings');
Route::get('/consultants', [OfferPageController::class, 'consultants'])->name('frontend.consultants.index');
Route::get('/services/categories', [OfferPageController::class, 'serviceProviderCategories'])->name('frontend.service_providers.categories');
Route::get('/services/premium', [OfferPageController::class, 'premiumServiceProviders'])->name('frontend.service_providers.premium');
Route::get('/services/listings', [OfferPageController::class, 'serviceProviderListings'])->name('frontend.service_providers.listings');
Route::get('/services', [OfferPageController::class, 'serviceProviders'])->name('frontend.service_providers.index');
Route::get('/ads-market', [AdsMarketController::class, 'index'])->name('frontend.ads.index');
Route::get('/ads-market/{ad}', [AdsMarketController::class, 'show'])->name('frontend.ads.show');
Route::post('/ads-market/{ad}/report', [AdReportController::class, 'store'])->middleware(['auth', 'verified'])->name('frontend.ads.report');
Route::post('/consultant/{consultant:slug}/report', [ProfileReportController::class, 'consultant'])->middleware(['auth', 'verified'])->name('consultant.report');
Route::post('/service/{service_provider:slug}/report', [ProfileReportController::class, 'serviceProvider'])->middleware(['auth', 'verified'])->name('service_provider.report');
Route::get('/search', [FrontendSearchController::class, 'index'])->name('frontend.search');
Route::get('/get-premium/{type}', [PremiumPageController::class, 'show'])
    ->whereIn('type', ['vendor', 'consultant', 'service'])
    ->name('frontend.premium.show');
Route::post('/get-premium/{type}/payment-confirmation', [PremiumPaymentController::class, 'store'])
    ->whereIn('type', ['vendor', 'consultant', 'service'])
    ->middleware(['auth', 'verified'])
    ->name('frontend.premium.payment.submit');
Route::view('/about-us', 'frontend.about')->name('frontend.about-us');
Route::view('/refund-policy', 'frontend.refund-policy')->name('frontend.refund-policy');
Route::view('/community-posting-policy', 'frontend.community-posting-policy')->name('frontend.community-posting-policy');

// Public community pages: employees with Community access are recognised as signed in here too
Route::middleware('community.actor:optional')->group(function () {
    Route::get('/community', [CommunityPostController::class, 'index'])->name('community.index');
    Route::get('/community/all', [CommunityPostController::class, 'index'])->name('community.all');
    Route::redirect('/community/my-area', '/community?type=local-voices')->name('community.my-area.index');
    Route::get('/community/community-issues', [CommunityCommunityIssuesController::class, 'index'])->name('community.community-issues.index');
    Route::get('/community/community-issues/heat-map', [CommunityCommunityIssuesController::class, 'heatMapData'])->name('community.community-issues.heat-map');
    Route::get('/auther/{uniqueName}', [CommunityPostController::class, 'author'])->name('community.authors.show');
    Route::get('/community/{post:slug}', [CommunityPostController::class, 'show'])->name('community.show');
    Route::post('/community/{post:slug}/share', [CommunityEngagementController::class, 'trackShare'])->name('community.share.track');
    Route::post('/community/{post:slug}/awareness-engagement/volunteer', [CommunityAwarenessEngagementController::class, 'volunteer'])->name('community.awareness-engagement.volunteer');
    Route::post('/community/{post:slug}/environment-engagement/volunteer', [CommunityEnvironmentEngagementController::class, 'volunteer'])->name('community.environment-engagement.volunteer');
    Route::post('/community/{post:slug}/business-engagement/query', [CommunityBusinessEngagementController::class, 'submitQuery'])->name('community.business-engagement.query');
    Route::post('/community/{post:slug}/astro-consultancy-engagement/private-query', [CommunityAstroConsultancyEngagementController::class, 'submitPrivateQuery'])->name('community.astro-consultancy-engagement.private-query');
});

Route::post('/frontend/location', function (Request $request) {
    $data = $request->validate([
        'lat' => ['required', 'numeric', 'between:-90,90'],
        'lng' => ['required', 'numeric', 'between:-180,180'],
    ]);

    session(['frontend_lat' => (float) $data['lat'], 'frontend_lng' => (float) $data['lng']]);

    return response()->json(['ok' => true]);
})->name('frontend.location.store');

Route::get('/terms-and-condition/{moduleKey}', [TermsAndConditionPageController::class, 'show'])->name('frontend.terms.show');
Route::get('/privacy-policy', [TermsAndConditionPageController::class, 'privacyPolicy'])->name('frontend.privacy-policy');
Route::get('/cookie-policy', [TermsAndConditionPageController::class, 'cookiePolicy'])->name('frontend.cookie-policy');
Route::get('/store/{slug}', [VendorStoreController::class, 'show'])->name('store.show');
Route::get('/store/{slug}/products', [VendorStoreController::class, 'products'])->name('store.products.index');
Route::get('/store/{slug}/products/category/{category}', [VendorStoreController::class, 'categoryProducts'])->name('store.products.category');
Route::get('/store/{slug}/products/category/{category}/subcategory/{subcategory}', [VendorStoreController::class, 'subcategoryProducts'])->name('store.products.subcategory');
Route::get('/store/{slug}/products/{product}', [VendorStoreController::class, 'productShow'])->name('store.products.show');
Route::get('/store/{slug}/about', [VendorStoreController::class, 'about'])->name('store.about');
Route::get('/store/{slug}/contact', [VendorStoreController::class, 'contact'])->name('store.contact');
Route::post('/store/{slug}/enquiry', [VendorStoreController::class, 'sendGeneralInquiry'])->name('store.enquiry');
Route::post('/store/{slug}/products/{product}/enquiry', [VendorStoreController::class, 'sendInquiry'])->name('store.products.enquiry');
Route::post('/vendor-enquiry', [UserAdController::class, 'vendorEnquiry'])->name('frontend.vendor-enquiry');
Route::post('/consultant-enquiry', [UserAdController::class, 'consultantEnquiry'])->name('frontend.consultant-enquiry');
Route::post('/service-enquiry', [UserAdController::class, 'serviceProviderEnquiry'])->name('frontend.service-provider-enquiry');
Route::post('/consultant/{slug}/services/{service}/enquiry', [ConsultantStoreController::class, 'sendServiceInquiry'])->name('consultant.services.enquiry');
Route::post('/consultant/{slug}/enquiry', [ConsultantStoreController::class, 'sendGeneralInquiry'])->name('consultant.enquiry');
Route::post('/service/{slug}/services/{service}/enquiry', [ServiceProviderStoreController::class, 'sendServiceInquiry'])->name('service_provider.services.enquiry');
Route::post('/service/{slug}/enquiry', [ServiceProviderStoreController::class, 'sendGeneralInquiry'])->name('service_provider.enquiry');

// Every educational institution together (schools, colleges and institutes): the Education Hub's "View All"
Route::get('/educational-institutions', [InstituteListingController::class, 'allIndex'])->name('institutions.index');
Route::get('/schools', [InstituteListingController::class, 'schoolIndex'])->name('schools.index');
Route::get('/schools/listings', [InstituteListingController::class, 'schoolListings'])->name('schools.listings');
// (before /schools/{slug}, which would take "compare" for a school's address)
Route::get('/schools/compare', [InstituteEngagementController::class, 'schoolComparePage'])->middleware('auth')->name('schools.compare');
Route::get('/schools/{slug}/diary', [InstituteProfileController::class, 'schoolDiary'])->name('schools.diary');
Route::get('/schools/{slug}/fee-structure', [InstituteProfileController::class, 'schoolFeeStructure'])->name('schools.fee-structure');
Route::get('/schools/{slug}/{section}', [InstituteProfileController::class, 'schoolSection'])
    ->where('section', 'notices|courses|facilities|faculty|gallery|achievements|results|books|notes-materials|question-papers|news|articles|events|reviews|jobs|scholarships|books-uniforms')
    ->name('schools.section');
Route::get('/schools/{slug}', [InstituteProfileController::class, 'schoolShow'])->name('schools.show');
Route::post('/schools/{slug}/enquiry', [InstituteProfileController::class, 'schoolEnquiry'])->middleware('auth')->name('schools.enquiry');
Route::post('/schools/{slug}/review', [InstituteProfileController::class, 'schoolReview'])->middleware('auth')->name('schools.review');
Route::post('/schools/{slug}/jobs/{job}/apply', [InstituteProfileController::class, 'schoolJobApply'])->middleware('auth')->name('schools.jobs.apply');
Route::post('/schools/{slug}/follow', [InstituteEngagementController::class, 'schoolFollow'])->middleware('auth')->name('schools.follow');
Route::post('/schools/{slug}/bookmark', [InstituteEngagementController::class, 'schoolBookmark'])->middleware('auth')->name('schools.bookmark');
Route::post('/schools/{slug}/compare', [InstituteEngagementController::class, 'schoolCompare'])->middleware('auth')->name('schools.compare.toggle');
Route::post('/schools/{slug}/brochure', [InstituteEngagementController::class, 'schoolBrochure'])->middleware('auth')->name('schools.brochure');
Route::post('/schools/{slug}/helpful', [InstituteEngagementController::class, 'schoolHelpful'])->middleware('auth')->name('schools.helpful');
Route::post('/schools/{slug}/report', [ProfileReportController::class, 'school'])->middleware(['auth', 'verified'])->name('schools.report');

// Owner-only inline editing of the public page (AJAX form + section re-render)
Route::middleware('auth')->group(function () {
    Route::put('/schools/{slug}/inline-edit/basics', [InstituteInlineEditController::class, 'updateBasics'])->defaults('ownerRole', 'school')->name('schools.inline.basics.update');
    Route::put('/schools/{slug}/inline-edit/admission', [InstituteInlineEditController::class, 'updateAdmission'])->defaults('ownerRole', 'school')->name('schools.inline.admission.update');
    Route::put('/institutes/{slug}/inline-edit/admission', [InstituteInlineEditController::class, 'updateAdmission'])->defaults('ownerRole', 'institute')->name('institutes.inline.admission.update');
    Route::put('/colleges/{slug}/inline-edit/admission', [InstituteInlineEditController::class, 'updateAdmission'])->defaults('ownerRole', 'college')->name('colleges.inline.admission.update');
    Route::put('/institutes/{slug}/inline-edit/basics', [InstituteInlineEditController::class, 'updateBasics'])->defaults('ownerRole', 'institute')->name('institutes.inline.basics.update');
    Route::post('/schools/{slug}/inline-edit/facilities/add', [InstituteInlineEditController::class, 'addFacility'])->defaults('ownerRole', 'school')->name('schools.inline.facilities.add');
    Route::delete('/schools/{slug}/inline-edit/facilities', [InstituteInlineEditController::class, 'removeFacility'])->defaults('ownerRole', 'school')->name('schools.inline.facilities.remove');
    Route::post('/institutes/{slug}/inline-edit/facilities/add', [InstituteInlineEditController::class, 'addFacility'])->defaults('ownerRole', 'institute')->name('institutes.inline.facilities.add');
    Route::delete('/institutes/{slug}/inline-edit/facilities', [InstituteInlineEditController::class, 'removeFacility'])->defaults('ownerRole', 'institute')->name('institutes.inline.facilities.remove');
    Route::post('/schools/{slug}/inline-edit/gallery/add', [InstituteInlineEditController::class, 'addGalleryItems'])->defaults('ownerRole', 'school')->name('schools.inline.gallery.add');
    Route::delete('/schools/{slug}/inline-edit/gallery', [InstituteInlineEditController::class, 'removeGalleryItem'])->defaults('ownerRole', 'school')->name('schools.inline.gallery.remove');
    Route::post('/institutes/{slug}/inline-edit/gallery/add', [InstituteInlineEditController::class, 'addGalleryItems'])->defaults('ownerRole', 'institute')->name('institutes.inline.gallery.add');
    Route::delete('/institutes/{slug}/inline-edit/gallery', [InstituteInlineEditController::class, 'removeGalleryItem'])->defaults('ownerRole', 'institute')->name('institutes.inline.gallery.remove');
    Route::post('/schools/{slug}/inline-edit/courses/add', [InstituteInlineEditController::class, 'addCourseWing'])->defaults('ownerRole', 'school')->name('schools.inline.courses.add');
    Route::delete('/schools/{slug}/inline-edit/courses', [InstituteInlineEditController::class, 'removeCourseWing'])->defaults('ownerRole', 'school')->name('schools.inline.courses.remove');
    Route::post('/institutes/{slug}/inline-edit/courses/add', [InstituteInlineEditController::class, 'addCourseWing'])->defaults('ownerRole', 'institute')->name('institutes.inline.courses.add');
    Route::delete('/institutes/{slug}/inline-edit/courses', [InstituteInlineEditController::class, 'removeCourseWing'])->defaults('ownerRole', 'institute')->name('institutes.inline.courses.remove');
    Route::put('/schools/{slug}/inline-edit/fee', [InstituteInlineEditController::class, 'updateFee'])->defaults('ownerRole', 'school')->name('schools.inline.fee.update');
    Route::put('/institutes/{slug}/inline-edit/fee', [InstituteInlineEditController::class, 'updateFee'])->defaults('ownerRole', 'institute')->name('institutes.inline.fee.update');
    Route::get('/schools/{slug}/inline-edit/{section}/form', [InstituteInlineEditController::class, 'form'])->defaults('ownerRole', 'school')->name('schools.inline.form');
    Route::get('/schools/{slug}/inline-edit/{section}', [InstituteInlineEditController::class, 'section'])->defaults('ownerRole', 'school')->name('schools.inline.section');
    Route::get('/institutes/{slug}/inline-edit/{section}/form', [InstituteInlineEditController::class, 'form'])->defaults('ownerRole', 'institute')->name('institutes.inline.form');
    Route::get('/institutes/{slug}/inline-edit/{section}', [InstituteInlineEditController::class, 'section'])->defaults('ownerRole', 'institute')->name('institutes.inline.section');
    Route::put('/colleges/{slug}/inline-edit/basics', [InstituteInlineEditController::class, 'updateBasics'])->defaults('ownerRole', 'college')->name('colleges.inline.basics.update');
    Route::post('/colleges/{slug}/inline-edit/facilities/add', [InstituteInlineEditController::class, 'addFacility'])->defaults('ownerRole', 'college')->name('colleges.inline.facilities.add');
    Route::delete('/colleges/{slug}/inline-edit/facilities', [InstituteInlineEditController::class, 'removeFacility'])->defaults('ownerRole', 'college')->name('colleges.inline.facilities.remove');
    Route::post('/colleges/{slug}/inline-edit/gallery/add', [InstituteInlineEditController::class, 'addGalleryItems'])->defaults('ownerRole', 'college')->name('colleges.inline.gallery.add');
    Route::delete('/colleges/{slug}/inline-edit/gallery', [InstituteInlineEditController::class, 'removeGalleryItem'])->defaults('ownerRole', 'college')->name('colleges.inline.gallery.remove');
    Route::post('/colleges/{slug}/inline-edit/courses/add', [InstituteInlineEditController::class, 'addCourseWing'])->defaults('ownerRole', 'college')->name('colleges.inline.courses.add');
    Route::delete('/colleges/{slug}/inline-edit/courses', [InstituteInlineEditController::class, 'removeCourseWing'])->defaults('ownerRole', 'college')->name('colleges.inline.courses.remove');
    Route::put('/colleges/{slug}/inline-edit/fee', [InstituteInlineEditController::class, 'updateFee'])->defaults('ownerRole', 'college')->name('colleges.inline.fee.update');
    Route::get('/colleges/{slug}/inline-edit/{section}/form', [InstituteInlineEditController::class, 'form'])->defaults('ownerRole', 'college')->name('colleges.inline.form');
    Route::get('/colleges/{slug}/inline-edit/{section}', [InstituteInlineEditController::class, 'section'])->defaults('ownerRole', 'college')->name('colleges.inline.section');
});

Route::get('/institutes', [InstituteListingController::class, 'instituteIndex'])->name('institutes.index');
Route::get('/institutes/listings', [InstituteListingController::class, 'instituteListings'])->name('institutes.listings');
// (before /institutes/{slug}, which would take "compare" for a institute's address)
Route::get('/institutes/compare', [InstituteEngagementController::class, 'instituteComparePage'])->middleware('auth')->name('institutes.compare');
Route::get('/institutes/{slug}/diary', [InstituteProfileController::class, 'instituteDiary'])->name('institutes.diary');
Route::get('/institutes/{slug}/fee-structure', [InstituteProfileController::class, 'instituteFeeStructure'])->name('institutes.fee-structure');
Route::get('/institutes/{slug}/{section}', [InstituteProfileController::class, 'instituteSection'])
    ->where('section', 'notices|courses|facilities|faculty|gallery|achievements|results|books|notes-materials|question-papers|news|articles|events|reviews|jobs|scholarships|books-uniforms')
    ->name('institutes.section');
Route::get('/institutes/{slug}', [InstituteProfileController::class, 'instituteShow'])->name('institutes.show');
Route::post('/institutes/{slug}/enquiry', [InstituteProfileController::class, 'instituteEnquiry'])->middleware('auth')->name('institutes.enquiry');
Route::post('/institutes/{slug}/review', [InstituteProfileController::class, 'instituteReview'])->middleware('auth')->name('institutes.review');
Route::post('/institutes/{slug}/jobs/{job}/apply', [InstituteProfileController::class, 'instituteJobApply'])->middleware('auth')->name('institutes.jobs.apply');
Route::post('/institutes/{slug}/follow', [InstituteEngagementController::class, 'instituteFollow'])->middleware('auth')->name('institutes.follow');
Route::post('/institutes/{slug}/bookmark', [InstituteEngagementController::class, 'instituteBookmark'])->middleware('auth')->name('institutes.bookmark');
Route::post('/institutes/{slug}/compare', [InstituteEngagementController::class, 'instituteCompare'])->middleware('auth')->name('institutes.compare.toggle');
Route::post('/institutes/{slug}/brochure', [InstituteEngagementController::class, 'instituteBrochure'])->middleware('auth')->name('institutes.brochure');
Route::post('/institutes/{slug}/helpful', [InstituteEngagementController::class, 'instituteHelpful'])->middleware('auth')->name('institutes.helpful');
Route::post('/institutes/{slug}/report', [ProfileReportController::class, 'institute'])->middleware(['auth', 'verified'])->name('institutes.report');

Route::get('/colleges', [InstituteListingController::class, 'collegeIndex'])->name('colleges.index');
Route::get('/colleges/listings', [InstituteListingController::class, 'collegeListings'])->name('colleges.listings');
// (before /colleges/{slug}, which would take "compare" for a college's address)
Route::get('/colleges/compare', [InstituteEngagementController::class, 'collegeComparePage'])->middleware('auth')->name('colleges.compare');
Route::get('/colleges/{slug}/diary', [InstituteProfileController::class, 'collegeDiary'])->name('colleges.diary');
Route::get('/colleges/{slug}/fee-structure', [InstituteProfileController::class, 'collegeFeeStructure'])->name('colleges.fee-structure');
Route::get('/colleges/{slug}/{section}', [InstituteProfileController::class, 'collegeSection'])
    ->where('section', 'notices|courses|facilities|faculty|gallery|achievements|results|books|notes-materials|question-papers|news|articles|events|reviews|jobs|scholarships|books-uniforms')
    ->name('colleges.section');
Route::get('/colleges/{slug}', [InstituteProfileController::class, 'collegeShow'])->name('colleges.show');
Route::post('/colleges/{slug}/enquiry', [InstituteProfileController::class, 'collegeEnquiry'])->middleware('auth')->name('colleges.enquiry');
Route::post('/colleges/{slug}/review', [InstituteProfileController::class, 'collegeReview'])->middleware('auth')->name('colleges.review');
Route::post('/colleges/{slug}/jobs/{job}/apply', [InstituteProfileController::class, 'collegeJobApply'])->middleware('auth')->name('colleges.jobs.apply');
Route::post('/colleges/{slug}/follow', [InstituteEngagementController::class, 'collegeFollow'])->middleware('auth')->name('colleges.follow');
Route::post('/colleges/{slug}/bookmark', [InstituteEngagementController::class, 'collegeBookmark'])->middleware('auth')->name('colleges.bookmark');
Route::post('/colleges/{slug}/compare', [InstituteEngagementController::class, 'collegeCompare'])->middleware('auth')->name('colleges.compare.toggle');
Route::post('/colleges/{slug}/brochure', [InstituteEngagementController::class, 'collegeBrochure'])->middleware('auth')->name('colleges.brochure');
Route::post('/colleges/{slug}/helpful', [InstituteEngagementController::class, 'collegeHelpful'])->middleware('auth')->name('colleges.helpful');
Route::post('/colleges/{slug}/report', [ProfileReportController::class, 'college'])->middleware(['auth', 'verified'])->name('colleges.report');

Route::get('/education-hub', [EducationHubController::class, 'index'])->name('education.hub');
Route::get('/education-hub/notices', [EducationHubController::class, 'notices'])->name('education.notices');
Route::get('/education-hub/jobs', [EducationHubController::class, 'jobs'])->name('education.jobs');
Route::get('/education-hub/courses', [EducationHubController::class, 'courses'])->name('education.courses');
Route::get('/education-hub/scholarships', [EducationHubController::class, 'scholarships'])->name('education.scholarships');
Route::get('/education-hub/search', [EducationHubController::class, 'search'])->name('education.search');
// The hub's "Who are you?" pages: for students & parents, teachers & tutors, and institutions
Route::get('/education-hub/students', [EducationHubController::class, 'audience'])->defaults('audience', 'students')->name('education.for-students');
Route::get('/education-hub/teachers', [EducationHubController::class, 'audience'])->defaults('audience', 'teachers')->name('education.for-teachers');
Route::get('/education-hub/institutions', [EducationHubController::class, 'audience'])->defaults('audience', 'institutions')->name('education.for-institutions');

// Edu Exchange: books, uniforms and other items schools, colleges and institutes sell or donate
// (the Give Back, Post a Listing and donation forms are still static pages)
Route::get('/edu-exchange', [EduExchangeController::class, 'index'])->name('edu-exchange.index');
Route::get('/edu-exchange/items/{material}', [EduExchangeController::class, 'show'])->whereNumber('material')->name('edu-exchange.items.show');
Route::post('/edu-exchange/items/{material}/enquiry', [EduExchangeController::class, 'enquiry'])->whereNumber('material')->middleware(['auth', 'throttle:10,1'])->name('edu-exchange.items.enquiry');
// Platform Chat with the school or book seller about an item
Route::post('/edu-exchange/items/{material}/chat', [EduListingChatController::class, 'startForMaterial'])->whereNumber('material')->middleware(['auth', 'verified', 'chat.not_blocked', 'throttle:20,1'])->name('edu-exchange.items.chat');
Route::get('/edu-exchange/give-back', [EduExchangeController::class, 'giveBack'])->name('edu-exchange.give-back');
// Give Back's own list: the free items, or the donation requests (?show=requests)
Route::get('/edu-exchange/give-back/items', [EduExchangeController::class, 'giveBackItems'])->name('edu-exchange.give-back.items');
Route::get('/edu-exchange/post-listing', [EduExchangeController::class, 'postListing'])->name('edu-exchange.post');
// Members' listings from Post a Listing (Sell, Donate, Exchange, Wanted): signed in, reviewed by an admin
Route::post('/edu-exchange/post-listing', [EduListingController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('edu-exchange.post.store');
// Save (favourite) and Report on any listing; Success Stories
// Selling fee (For Sale listings): payment proof for an admin to verify, like a premium payment
Route::post('/edu-exchange/selling-fee', [EduSellerFeeController::class, 'store'])->middleware(['auth', 'throttle:5,1'])->name('edu-exchange.selling-fee.submit');
Route::post('/edu-exchange/saved', [EduListingController::class, 'toggleFavourite'])->middleware(['auth', 'throttle:60,1'])->name('edu-exchange.saved.toggle');
Route::post('/edu-exchange/report', [EduListingController::class, 'report'])->middleware(['auth', 'throttle:10,1'])->name('edu-exchange.report');
Route::get('/edu-exchange/campaigns', [EduCampaignController::class, 'index'])->name('edu-exchange.campaigns.index');
Route::get('/edu-exchange/campaigns/{campaign}', [EduCampaignController::class, 'show'])->name('edu-exchange.campaigns.show');
Route::get('/edu-exchange/success-stories', [EduListingController::class, 'stories'])->name('edu-exchange.stories');
Route::get('/edu-exchange/donate', [EduExchangeController::class, 'donateForm'])->name('edu-exchange.donate');
// Members' donations and requests: sent signed in (a visitor gets a "Sign in first" popup), shown once approved
Route::post('/edu-exchange/donate', [EduDonationController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('edu-exchange.donate.store');
Route::get('/edu-exchange/wanted', [EduDonationController::class, 'wanted'])->name('edu-exchange.wanted');
Route::get('/edu-exchange/listings/{donation}', [EduDonationController::class, 'show'])->whereNumber('donation')->name('edu-exchange.listings.show');
Route::post('/edu-exchange/listings/{donation}/enquiry', [EduDonationController::class, 'enquiry'])->whereNumber('donation')->middleware(['auth', 'throttle:10,1'])->name('edu-exchange.listings.enquiry');
// Platform Chat: the member's private chat with the lister, in the Community Chat widget
Route::post('/edu-exchange/listings/{donation}/chat', [EduListingChatController::class, 'start'])->whereNumber('donation')->middleware(['auth', 'verified', 'chat.not_blocked', 'throttle:20,1'])->name('edu-exchange.listings.chat');
// (the first donation pages' address)
Route::permanentRedirect('/edu-exchange/donations/{donation}', '/edu-exchange/listings/{donation}');
Route::middleware('auth')->prefix('dashboard/edu-donations')->name('user.edu-donations.')->group(function () {
    Route::get('/', [UserEduDonationController::class, 'index'])->name('index');
    Route::post('/{donation}/status', [UserEduDonationController::class, 'status'])->whereNumber('donation')->name('status');
    Route::post('/{donation}/renew', [UserEduDonationController::class, 'renew'])->whereNumber('donation')->name('renew');
    Route::post('/{donation}/repost', [UserEduDonationController::class, 'repost'])->whereNumber('donation')->middleware('throttle:10,1')->name('repost');
    Route::delete('/saved/{favourite}', [UserEduDonationController::class, 'unsave'])->whereNumber('favourite')->name('unsave');
    Route::delete('/{donation}', [UserEduDonationController::class, 'destroy'])->whereNumber('donation')->name('destroy');
});

Route::get('/teachers-tutors', [EducatorListingController::class, 'index'])->name('educator.index');
Route::get('/teachers-tutors/listings', [EducatorListingController::class, 'listings'])->name('educator.listings');
Route::get('/teachers-tutors/{slug}/courses', [FrontendEducatorProfileController::class, 'courses'])->name('educator.courses');
Route::get('/teachers-tutors/{slug}/study-materials', [FrontendEducatorProfileController::class, 'studyMaterials'])->name('educator.study-materials');
Route::get('/teachers-tutors/{slug}/notices', [FrontendEducatorProfileController::class, 'notices'])->name('educator.notices');
Route::get('/teachers-tutors/{slug}/notes', [FrontendEducatorProfileController::class, 'notes'])->name('educator.notes');
Route::get('/teachers-tutors/{slug}/question-papers', [FrontendEducatorProfileController::class, 'questionPapers'])->name('educator.question-papers');
Route::get('/teachers-tutors/{slug}/reviews', [FrontendEducatorProfileController::class, 'reviews'])->name('educator.reviews');
Route::get('/teachers-tutors/{slug}', [FrontendEducatorProfileController::class, 'show'])->name('educator.show');
Route::post('/teachers-tutors/{slug}/enquiry', [FrontendEducatorProfileController::class, 'enquiry'])->middleware('auth')->name('educator.enquiry');
Route::post('/teachers-tutors/{slug}/follow', [FrontendEducatorProfileController::class, 'follow'])->middleware('auth')->name('educator.follow');
Route::post('/teachers-tutors/{slug}/review', [FrontendEducatorProfileController::class, 'review'])->middleware('auth')->name('educator.review');
// The owner's inline editing of their public page (popup forms; each section saved on its own)
Route::middleware('auth')->group(function () {
    Route::get('/teachers-tutors/{slug}/inline-edit/{section}/form', [EducatorInlineEditController::class, 'form'])->name('educator.inline.form');
    Route::put('/teachers-tutors/{slug}/inline-edit/{section}', [EducatorInlineEditController::class, 'update'])->name('educator.inline.update');
});

Route::get('/study-materials', [StudyMaterialLibraryController::class, 'index'])->name('study-materials.library');
Route::get('/study-materials/notes', [StudyMaterialLibraryController::class, 'notes'])->name('study-materials.notes');
Route::get('/study-materials/my-purchases', [StudyMaterialLibraryController::class, 'purchases'])->middleware('auth')->name('study-materials.purchases');
Route::get('/study-materials/{slug}', [StudyMaterialLibraryController::class, 'show'])->name('study-materials.show');
Route::get('/study-materials/{slug}/file/{which}', [StudyMaterialLibraryController::class, 'file'])->whereIn('which', ['file', 'solution', 'solved-worksheet'])->name('study-materials.file');
Route::get('/study-materials/{slug}/download', [StudyMaterialLibraryController::class, 'download'])->middleware('auth')->name('study-materials.download');
Route::get('/study-materials/{slug}/solution-download', [StudyMaterialLibraryController::class, 'downloadSolution'])->middleware('auth')->name('study-materials.solution-download');
Route::get('/study-materials/{slug}/solved-worksheet-download', [StudyMaterialLibraryController::class, 'downloadSolvedWorksheet'])->middleware('auth')->name('study-materials.solved-worksheet-download');
Route::post('/study-materials/{slug}/bookmark', [StudyMaterialLibraryController::class, 'bookmark'])->middleware('auth')->name('study-materials.bookmark');
Route::post('/study-materials/{slug}/review', [StudyMaterialLibraryController::class, 'review'])->middleware('auth')->name('study-materials.review');
Route::post('/study-materials/payment-confirmation', [\App\Http\Controllers\Frontend\StudyMaterialPaymentController::class, 'store'])->middleware('auth')->name('study-materials.payment.submit');

Auth::routes(['verify' => true]);

Route::middleware('guest:employee')->group(function () {
    Route::get('/employee/login', [EmployeeLoginController::class, 'showLoginForm'])->name('employee.login');
    Route::post('/employee/login', [EmployeeLoginController::class, 'login']);
    Route::get('/employee/register', [EmployeeRegisterController::class, 'showRegistrationForm'])->name('employee.register');
    Route::post('/employee/register', [EmployeeRegisterController::class, 'register']);
});

Route::post('/employee/logout', [EmployeeLoginController::class, 'logout'])
    ->middleware('auth:employee')
    ->name('employee.logout');

Route::middleware(['auth:employee', 'employee.active'])->prefix('employee')->name('employee.')->group(function () {
    Route::get('/', [EmployeeDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [EmployeeDashboardController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [EmployeeDashboardController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware('employee.or.admin')->group(function () {
    Route::get('/modules/{module}', [ModuleAccessController::class, 'show'])
        ->where('module', 'ecommerce|vendors|services|properties|builders|consultants|service_providers|enquiry|products|offers|ads|user_enquiry')
        ->name('modules.show');
});

Route::middleware('guest')->group(function () {
    Route::post('/login/otp/send', [LoginController::class, 'sendOtp'])->middleware('throttle:otp-send')->name('login.otp.send');
    Route::get('/login/otp', [LoginController::class, 'showOtpForm'])->name('login.otp.form');
    Route::post('/login/otp/verify', [LoginController::class, 'verifyOtp'])->middleware('throttle:otp-verify')->name('login.otp.verify');
    Route::post('/login/verification/resend', [LoginController::class, 'resendVerification'])->middleware('throttle:otp-send')->name('login.verification.resend');
    Route::get('/auth/google/login', [LoginController::class, 'googleLogin'])->name('login.google');
    Route::get('/auth/google/register', [LoginController::class, 'googleRegister'])->name('register.google');
    Route::get('/auth/google/callback', [LoginController::class, 'googleCallback'])->name('google.callback');
    Route::get('/auth/google/complete-profile', [LoginController::class, 'showGoogleCompleteProfile'])->name('register.google.complete');
    Route::post('/auth/google/complete-profile', [LoginController::class, 'storeGoogleCompleteProfile'])->name('register.google.complete.store');

    Route::get('/verification/contact', [RegisterController::class, 'showContactVerificationForm'])->name('register.contact.verify.form');
    Route::post('/verification/contact', [RegisterController::class, 'verifyContactOtp'])->middleware('throttle:otp-verify')->name('register.contact.verify');
    Route::post('/verification/contact/resend', [RegisterController::class, 'resendContactOtp'])->middleware('throttle:otp-send')->name('register.contact.verify.resend');
    Route::get('/verification/contact/start', [RegisterController::class, 'startContactVerificationFromLogin'])->middleware('throttle:otp-send')->name('register.contact.verify.start');
    Route::get('/verification/phone/start', [RegisterController::class, 'startPhoneVerification'])->name('register.phone.verify.start');
    Route::get('/verification/phone', [RegisterController::class, 'showPhoneVerificationForm'])->name('register.phone.verify.form');
    Route::post('/verification/phone/send', [RegisterController::class, 'sendPhoneVerificationOtp'])->middleware('throttle:otp-send')->name('register.phone.verify.send');
    Route::post('/verification/phone/verify', [RegisterController::class, 'verifyPhoneOtp'])->middleware('throttle:otp-verify')->name('register.phone.verify');
});

Route::get('/g/{token}', [DiscussionGroupInvitationController::class, 'join'])
    ->name('discussions.invitations.short-join');

Route::get('/discussions/invitations/join/{token}', [DiscussionGroupInvitationController::class, 'join'])
    ->name('discussions.invitations.join');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::prefix('discussions')->name('discussions.')->middleware('chat.not_blocked')->group(function () {
        Route::get('/users/search', [DiscussionMemberController::class, 'searchUsers'])->name('users.search');
        Route::get('/', [DiscussionTopicController::class, 'index'])->name('index');
        Route::get('/messenger/{topic?}', [DiscussionTopicController::class, 'messenger'])->name('messenger');
        Route::get('/unread-summary', [DiscussionReadController::class, 'summary'])->name('unread-summary');
        Route::get('/invitations', [DiscussionGroupInvitationController::class, 'index'])->name('invitations.index');
        Route::get('/invitations/{invitation}', [DiscussionGroupInvitationController::class, 'show'])->name('invitations.show');
        Route::post('/invitations/{invitation}/accept', [DiscussionGroupInvitationController::class, 'accept'])->name('invitations.accept');
        Route::post('/invitations/{invitation}/reject', [DiscussionGroupInvitationController::class, 'reject'])->name('invitations.reject');
        Route::post('/', [DiscussionTopicController::class, 'store'])->name('store');
        Route::get('/{topic}', [DiscussionTopicController::class, 'show'])->name('show');
        Route::get('/{topic}/online', [DiscussionPresenceController::class, 'show'])->name('online');
        Route::get('/{topic}/members', [DiscussionMemberController::class, 'index'])->name('members.index');
        Route::post('/{topic}/members', [DiscussionMemberController::class, 'store'])->name('members.store');
        Route::delete('/{topic}/members/{member}', [DiscussionMemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/{topic}/group-image', [DiscussionTopicController::class, 'updateGroupImage'])->name('group-image.update');
        Route::delete('/{topic}/group-image', [DiscussionTopicController::class, 'destroyGroupImage'])->name('group-image.destroy');
        Route::patch('/{topic}/group-settings', [DiscussionTopicController::class, 'updateGroupSettings'])->name('group-settings.update');
        Route::delete('/{topic}/group', [DiscussionTopicController::class, 'destroyGroup'])->name('group.destroy');
        Route::post('/{topic}/leave', [DiscussionMemberController::class, 'leave'])->name('leave');
        Route::post('/{topic}/read', [DiscussionReadController::class, 'markRead'])->name('read');
        Route::post('/{topic}/replies', [DiscussionReplyController::class, 'store'])->name('replies.store');
        Route::post('/{topic}/pin', [DiscussionTopicController::class, 'pin'])->name('pin');
        Route::post('/{topic}/react', [DiscussionReactionController::class, 'reactToTopic'])->name('react');
        Route::post('/replies/{reply}/react', [DiscussionReactionController::class, 'reactToReply'])->name('replies.react');
    });
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::post('/dashboard/listing-payment', [ListingPaymentController::class, 'store'])
        ->middleware('marketplace.approved')
        ->name('listing.payment.submit');


    Route::get('/parent/pending', [\App\Http\Controllers\Parent\ParentPendingController::class, 'show'])->name('parent.pending');

    Route::prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [ParentProfileController::class, 'dashboard'])->name('dashboard');
        Route::put('/profile', [ParentProfileController::class, 'update'])->name('profile.update');
        Route::post('/children', [ParentProfileController::class, 'storeChild'])->name('children.store');
        Route::delete('/children/{childProfile}', [ParentProfileController::class, 'destroyChild'])->name('children.destroy');
        Route::post('/children/{childProfile}/switch', [ParentProfileController::class, 'switchToChild'])->name('children.switch');
        Route::post('/children/switch-back', [ParentProfileController::class, 'switchBack'])->name('children.switch-back');
        Route::get('/children/{childProfile}/dashboard', [ChildPortalController::class, 'parentView'])->name('children.dashboard');
        Route::get('/materials/data', [StudyMaterialController::class, 'data'])->middleware('study_material.publisher')->name('materials.data');
        Route::get('/materials/type-config/{type}', [StudyMaterialController::class, 'typeConfig'])->middleware('study_material.publisher')->name('materials.type-config');
        Route::get('/materials/{material}/download', [StudyMaterialController::class, 'download'])->middleware('study_material.publisher')->name('materials.download');
        Route::get('/materials/{material}/solution-download', [StudyMaterialController::class, 'downloadSolution'])->middleware('study_material.publisher')->name('materials.solution-download');
        Route::get('/materials/{material}/solved-worksheet-download', [StudyMaterialController::class, 'downloadSolvedWorksheet'])->middleware('study_material.publisher')->name('materials.solved-worksheet-download');
        Route::resource('materials', StudyMaterialController::class)->middleware('study_material.publisher');
    });

    Route::prefix('child')->name('child.')->middleware(['child.portal'])->group(function () {
        Route::get('/dashboard', [ChildPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/materials/data', [StudyMaterialController::class, 'data'])->middleware('study_material.publisher')->name('materials.data');
        Route::get('/materials/type-config/{type}', [StudyMaterialController::class, 'typeConfig'])->middleware('study_material.publisher')->name('materials.type-config');
        Route::get('/materials/{material}/download', [StudyMaterialController::class, 'download'])->middleware('study_material.publisher')->name('materials.download');
        Route::get('/materials/{material}/solution-download', [StudyMaterialController::class, 'downloadSolution'])->middleware('study_material.publisher')->name('materials.solution-download');
        Route::get('/materials/{material}/solved-worksheet-download', [StudyMaterialController::class, 'downloadSolvedWorksheet'])->middleware('study_material.publisher')->name('materials.solved-worksheet-download');
        Route::resource('materials', StudyMaterialController::class)->middleware('study_material.publisher');
    });

    Route::get('/vendor/pending', [VendorPendingController::class, 'show'])->name('vendor.pending');

    Route::prefix('vendor')->name('vendor.')->middleware(['vendor.account'])->group(function () {
        Route::get('/dashboard', [VendorDashboardController::class, 'dashboard'])->middleware('vendor')->name('dashboard');
        Route::get('/branches', [VendorBranchController::class, 'index'])->middleware('vendor')->name('branches.index');
        Route::get('/branches/create', [VendorBranchController::class, 'create'])->middleware('vendor')->name('branches.create');
        Route::post('/branches', [VendorBranchController::class, 'store'])->middleware('vendor')->name('branches.store');
        Route::get('/branches/{branch}/edit', [VendorBranchController::class, 'edit'])->middleware('vendor')->name('branches.edit');
        Route::put('/branches/{branch}', [VendorBranchController::class, 'update'])->middleware('vendor')->name('branches.update');
        Route::delete('/branches/{branch}', [VendorBranchController::class, 'destroy'])->middleware('vendor')->name('branches.destroy');
        Route::get('/public-page', [VendorPublicPageController::class, 'edit'])->middleware('vendor')->name('public-page.edit');
        Route::put('/public-page', [VendorPublicPageController::class, 'update'])->middleware('vendor')->name('public-page.update');
        Route::get('/public-page/preview', [VendorPublicPageController::class, 'preview'])->middleware('vendor')->name('public-page.preview');
        Route::delete('/banner-slides/{slide}', [VendorPublicPageController::class, 'deleteBannerSlide'])->middleware('vendor')->name('banner-slides.destroy');
        Route::resource('products', VendorProductController::class)->middleware('vendor');
        Route::get('/inquiries', [VendorInquiryController::class, 'index'])->middleware('vendor')->name('inquiries.index');
        Route::get('/profile', [VendorProfileController::class, 'edit'])->middleware('vendor')->name('profile.edit');
        Route::put('/profile', [VendorProfileController::class, 'update'])->middleware('vendor')->name('profile.update');
    });

    Route::get('/consultant/pending', [ConsultantPendingController::class, 'show'])->name('consultant.pending');

    Route::prefix('consultant')->name('consultant.')->middleware(['consultant.account'])->group(function () {
        Route::get('/dashboard', [ConsultantDashboardController::class, 'dashboard'])->middleware('consultant')->name('dashboard');
        Route::get('/branches', [ConsultantBranchController::class, 'index'])->middleware('consultant')->name('branches.index');
        Route::get('/branches/create', [ConsultantBranchController::class, 'create'])->middleware('consultant')->name('branches.create');
        Route::post('/branches', [ConsultantBranchController::class, 'store'])->middleware('consultant')->name('branches.store');
        Route::get('/branches/{branch}/edit', [ConsultantBranchController::class, 'edit'])->middleware('consultant')->name('branches.edit');
        Route::put('/branches/{branch}', [ConsultantBranchController::class, 'update'])->middleware('consultant')->name('branches.update');
        Route::delete('/branches/{branch}', [ConsultantBranchController::class, 'destroy'])->middleware('consultant')->name('branches.destroy');
        Route::get('/public-page', [ConsultantPublicPageController::class, 'edit'])->middleware('consultant')->name('public-page.edit');
        Route::put('/public-page', [ConsultantPublicPageController::class, 'update'])->middleware('consultant')->name('public-page.update');
        Route::get('/public-page/preview', [ConsultantPublicPageController::class, 'preview'])->middleware('consultant')->name('public-page.preview');
        Route::delete('/banner-slides/{slide}', [ConsultantPublicPageController::class, 'deleteBannerSlide'])->middleware('consultant')->name('banner-slides.destroy');
        Route::resource('services', ConsultantServiceController::class)->middleware('consultant');
        Route::get('/inquiries', [ConsultantInquiryController::class, 'index'])->middleware('consultant')->name('inquiries.index');
        Route::get('/profile', [ConsultantProfileController::class, 'edit'])->middleware('consultant')->name('profile.edit');
        Route::put('/profile', [ConsultantProfileController::class, 'update'])->middleware('consultant')->name('profile.update');
    });

    Route::get('/educator/pending', [EducatorPendingController::class, 'show'])->name('educator.pending');

    Route::get('/school/pending', [InstitutePendingController::class, 'show'])->name('school.pending');
    Route::get('/college/pending', [InstitutePendingController::class, 'show'])->name('college.pending');
    Route::get('/institute/pending', [InstitutePendingController::class, 'show'])->name('institute.pending');
    Route::get('/book-seller/pending', [InstitutePendingController::class, 'show'])->name('book-seller.pending');

    require __DIR__.'/includes/school_institute_portal.php';
    require __DIR__.'/includes/book_seller_portal.php';

    Route::prefix('educator')->name('educator.')->middleware(['educator.account'])->group(function () {
        Route::get('/dashboard', [EducatorDashboardController::class, 'dashboard'])->middleware('educator')->name('dashboard');
        Route::get('/profile', [EducatorProfileController::class, 'edit'])->middleware('educator')->name('profile.edit');
        Route::put('/profile', [EducatorProfileController::class, 'update'])->middleware('educator')->name('profile.update');
        Route::put('/bank-details', [\App\Http\Controllers\Educator\EducatorBankAccountController::class, 'update'])->middleware('educator')->name('bank-details.update');
        Route::get('/earnings', [\App\Http\Controllers\Educator\EducatorEarningsController::class, 'index'])->middleware('educator')->name('earnings.index');
        Route::get('/tuition', [EducatorTuitionController::class, 'edit'])->middleware('educator')->name('tuition.edit');
        Route::put('/tuition', [EducatorTuitionController::class, 'update'])->middleware('educator')->name('tuition.update');
        Route::get('/materials/data', [StudyMaterialController::class, 'data'])->middleware('educator')->name('materials.data');
        Route::get('/materials/type-config/{type}', [StudyMaterialController::class, 'typeConfig'])->middleware('educator')->name('materials.type-config');
        Route::get('/materials/{material}/download', [StudyMaterialController::class, 'download'])->middleware('educator')->name('materials.download');
        Route::get('/materials/{material}/solution-download', [StudyMaterialController::class, 'downloadSolution'])->middleware('educator')->name('materials.solution-download');
        Route::get('/materials/{material}/solved-worksheet-download', [StudyMaterialController::class, 'downloadSolvedWorksheet'])->middleware('educator')->name('materials.solved-worksheet-download');
        Route::resource('materials', StudyMaterialController::class)->middleware('educator');
        Route::get('/enquiries', [EducatorEnquiryController::class, 'index'])->middleware('educator')->name('enquiries.index');
        Route::post('/enquiries/{enquiry}/answer', [EducatorEnquiryController::class, 'answer'])->middleware('educator')->name('enquiries.answer');
        Route::get('/notices', [EducatorNoticeController::class, 'index'])->middleware('educator')->name('notices.index');
        Route::post('/notices', [EducatorNoticeController::class, 'store'])->middleware('educator')->name('notices.store');
        Route::delete('/notices/{notice}', [EducatorNoticeController::class, 'destroy'])->middleware('educator')->name('notices.destroy');
        Route::get('/affiliations/search', [\App\Http\Controllers\Educator\EducatorInstituteAffiliationController::class, 'search'])->middleware('educator')->name('affiliations.search');
        Route::post('/affiliations', [\App\Http\Controllers\Educator\EducatorInstituteAffiliationController::class, 'store'])->middleware('educator')->name('affiliations.store');
        Route::delete('/affiliations/{affiliation}', [\App\Http\Controllers\Educator\EducatorInstituteAffiliationController::class, 'destroy'])->middleware('educator')->name('affiliations.destroy');
    });

    Route::get('/service/pending', [ServiceProviderPendingController::class, 'show'])->name('service_provider.pending');

    Route::prefix('service')->name('service_provider.')->middleware(['service_provider.account'])->group(function () {
        Route::get('/dashboard', [ServiceProviderDashboardController::class, 'dashboard'])->middleware('service_provider')->name('dashboard');
        Route::get('/branches', [ServiceProviderBranchController::class, 'index'])->middleware('service_provider')->name('branches.index');
        Route::get('/branches/create', [ServiceProviderBranchController::class, 'create'])->middleware('service_provider')->name('branches.create');
        Route::post('/branches', [ServiceProviderBranchController::class, 'store'])->middleware('service_provider')->name('branches.store');
        Route::get('/branches/{branch}/edit', [ServiceProviderBranchController::class, 'edit'])->middleware('service_provider')->name('branches.edit');
        Route::put('/branches/{branch}', [ServiceProviderBranchController::class, 'update'])->middleware('service_provider')->name('branches.update');
        Route::delete('/branches/{branch}', [ServiceProviderBranchController::class, 'destroy'])->middleware('service_provider')->name('branches.destroy');
        Route::get('/public-page', [ServiceProviderPublicPageController::class, 'edit'])->middleware('service_provider')->name('public-page.edit');
        Route::put('/public-page', [ServiceProviderPublicPageController::class, 'update'])->middleware('service_provider')->name('public-page.update');
        Route::get('/public-page/preview', [ServiceProviderPublicPageController::class, 'preview'])->middleware('service_provider')->name('public-page.preview');
        Route::delete('/banner-slides/{slide}', [ServiceProviderPublicPageController::class, 'deleteBannerSlide'])->middleware('service_provider')->name('banner-slides.destroy');
        Route::resource('services', ServiceProviderServiceController::class)->middleware('service_provider');
        Route::get('/inquiries', [ServiceProviderInquiryController::class, 'index'])->middleware('service_provider')->name('inquiries.index');
        Route::get('/profile', [ServiceProviderProfileController::class, 'edit'])->middleware('service_provider')->name('profile.edit');
        Route::put('/profile', [ServiceProviderProfileController::class, 'update'])->middleware('service_provider')->name('profile.update');
    });

    Route::prefix('user')->name('user.')->group(function () {
        Route::middleware('user.profile')->group(function () {
            Route::get('/profile', [UserDashboardController::class, 'editProfile'])->name('profile.edit');
            Route::put('/profile', [UserDashboardController::class, 'updateProfile'])->name('profile.update');
        });

        Route::middleware('user')->group(function () {
        Route::get('/dashboard', [UserDashboardController::class, 'dashboard'])->name('dashboard');
        Route::post('/convert-to-vendor', [UserDashboardController::class, 'convertToVendor'])->name('convert-to-vendor');
        Route::post('/convert-to-consultant', [UserDashboardController::class, 'convertToConsultant'])->name('convert-to-consultant');
        Route::post('/convert-to-service-provider', [UserDashboardController::class, 'convertToServiceProvider'])->name('convert-to-service-provider');
        Route::post('/convert-to-parent', [UserDashboardController::class, 'convertToParent'])->name('convert-to-parent');
        Route::get('/post-ad', function () {
            return redirect()->to(route('frontend.index').'#post-ad');
        })->name('post-ad');
        });
    });
});

// Community actions and author dashboard: signed-in (verified) users, and employees with Community access
Route::middleware('community.actor')->group(function () {
    Route::post('/community/{post:slug}/react', [CommunityPostController::class, 'react'])->name('community.react');
    Route::post('/community/{post:slug}/rate', [CommunityPostController::class, 'rateStory'])->name('community.story.rate');
    Route::post('/community/{post:slug}/poll', [CommunityPostController::class, 'votePoll'])->name('community.poll.vote');
    Route::post('/community/{post:slug}/comments', [CommunityPostController::class, 'comment'])->name('community.comments.store');
    Route::post('/community/{post:slug}/comments/{comment}/approve', [CommunityPostController::class, 'approveComment'])->name('community.comments.approve');
    Route::post('/community/{post:slug}/save', [CommunityEngagementController::class, 'toggleSave'])->name('community.save.toggle');
    Route::post('/community/{post:slug}/participation/suggestion', [CommunityPostParticipationController::class, 'storeSuggestion'])->name('community.participation.suggestion');
    Route::post('/community/{post:slug}/participation/feedback', [CommunityPostParticipationController::class, 'storeFeedback'])->name('community.participation.feedback');
    Route::post('/community/{post:slug}/participation/evidence', [CommunityPostParticipationController::class, 'storeEvidence'])->name('community.participation.evidence');
    Route::post('/community/{post:slug}/report-engagement/support', [CommunityReportEngagementController::class, 'toggleSupport'])->name('community.report-engagement.support');
    Route::post('/community/{post:slug}/report-engagement/agree', [CommunityReportEngagementController::class, 'toggleAgree'])->name('community.report-engagement.agree');
    Route::post('/community/{post:slug}/report-engagement/follow', [CommunityReportEngagementController::class, 'toggleFollow'])->name('community.report-engagement.follow');
    Route::post('/community/{post:slug}/local-voice-engagement/support', [CommunityLocalVoiceEngagementController::class, 'toggleSupport'])->name('community.local-voice-engagement.support');
    Route::post('/community/{post:slug}/local-voice-engagement/follow', [CommunityLocalVoiceEngagementController::class, 'toggleFollow'])->name('community.local-voice-engagement.follow');
    Route::post('/community/{post:slug}/awareness-engagement/support', [CommunityAwarenessEngagementController::class, 'toggleSupport'])->name('community.awareness-engagement.support');
    Route::post('/community/{post:slug}/awareness-engagement/pledge', [CommunityAwarenessEngagementController::class, 'pledge'])->name('community.awareness-engagement.pledge');
    Route::post('/community/{post:slug}/environment-engagement/support', [CommunityEnvironmentEngagementController::class, 'toggleSupport'])->name('community.environment-engagement.support');
    Route::post('/community/{post:slug}/environment-engagement/follow', [CommunityEnvironmentEngagementController::class, 'toggleFollow'])->name('community.environment-engagement.follow');
    Route::post('/community/{post:slug}/report', [CommunityEngagementController::class, 'report'])->name('community.report');
    Route::post('/community/subscriptions/category', [CommunityEngagementController::class, 'toggleCategorySubscription'])->name('community.subscriptions.category.toggle');
    Route::post('/community/subscriptions/topic', [CommunityEngagementController::class, 'toggleTopicFollow'])->name('community.subscriptions.topic.toggle');
    Route::post('/community/{post:slug}/questions', [CommunityAuthorQuestionController::class, 'storeForPost'])->name('community.author-questions.store.post');
    Route::post('/community/authors/{author}/follow', [CommunityPostController::class, 'followAuthor'])->name('community.authors.follow');
    Route::post('/community/authors/{author}/questions', [CommunityAuthorQuestionController::class, 'storeForAuthor'])->name('community.author-questions.store.author');

    Route::prefix('dashboard/community-author-questions')->name('community.author-questions.')->group(function () {
        Route::get('/', [CommunityAuthorQuestionController::class, 'index'])->name('index');
        Route::post('/{question}/answer', [CommunityAuthorQuestionController::class, 'answer'])->name('answer');
    });

    Route::prefix('dashboard/community-posts')->name('community.posts.')->group(function () {
        Route::get('/', [CommunityPostController::class, 'myPosts'])->name('index');
        Route::get('/data', [CommunityPostController::class, 'myPostsData'])->name('data');
        Route::get('/create', [CommunityPostController::class, 'create'])->name('create');
        Route::patch('/author-url', [CommunityPostController::class, 'updateAuthorUrl'])->name('author-url.update');
        Route::post('/uploads/image', [CommunityPostController::class, 'uploadInlineImage'])->name('uploads.image');
        Route::post('/uploads/attachment', [CommunityPostController::class, 'uploadInlineAttachment'])->name('uploads.attachment');
        Route::post('/', [CommunityPostController::class, 'store'])->name('store');
        Route::get('/{post:slug}/manage', [CommunityPostController::class, 'authorShow'])->name('manage');
        Route::get('/{post:slug}', [CommunityPostController::class, 'show'])->name('show');
        Route::get('/{post:slug}/edit', [CommunityPostController::class, 'edit'])->name('edit');
        Route::put('/{post:slug}', [CommunityPostController::class, 'update'])->name('update');
        Route::delete('/{post:slug}', [CommunityPostController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('dashboard/community-saved')->name('community.saved.')->group(function () {
        Route::get('/', [CommunityEngagementController::class, 'savedPosts'])->name('index');
        Route::get('/data', [CommunityEngagementController::class, 'savedPostsData'])->name('data');
    });

    Route::get('/dashboard/community-subscriptions', [CommunityEngagementController::class, 'subscriptions'])->name('community.subscriptions.index');
});

Route::middleware(['auth.web_or_employee'])->group(function () {
    // Offer form and its subcategory lookup: users and employees (with Offers → Add permission)
    Route::get('/post-offer', [PostOfferController::class, 'index'])->middleware('marketplace.approved')->name('post-offer');

    Route::prefix('dashboard/offers')->name('offers.')->group(function () {
        Route::get('/categories/{category}/subcategories', [PostOfferController::class, 'subcategories'])
            ->middleware('marketplace.approved')
            ->name('categories.subcategories');
        Route::get('/', [PostOfferController::class, 'offersIndex'])->name('index');
        Route::get('/data', [PostOfferController::class, 'offersData'])->name('data');
        Route::get('/{offer}/edit', [PostOfferController::class, 'edit'])->middleware('marketplace.approved')->name('edit');
        Route::get('/{offer}', [PostOfferController::class, 'show'])->name('show');
        Route::put('/{offer}/update-offer-status', [PostOfferController::class, 'updateOfferStatus'])->middleware('marketplace.approved')->name('update-offer-status');
        Route::post('/', [PostOfferController::class, 'store'])->middleware('marketplace.approved')->name('store');
        Route::put('/{offer}', [PostOfferController::class, 'update'])->middleware('marketplace.approved')->name('update');
        Route::delete('/{offer}', [PostOfferController::class, 'destroy'])->middleware('marketplace.approved')->name('destroy');
    });

    Route::prefix('dashboard/ads')->name('ads.')->group(function () {
        Route::get('/', [UserAdController::class, 'index'])->name('index');
        Route::get('/data', [UserAdController::class, 'data'])->name('data');
        Route::get('/categories/{category}/subcategories', [UserAdController::class, 'subcategories'])->middleware('marketplace.approved')->name('categories.subcategories');
        Route::get('/categories/by-modules/filter', [UserAdController::class, 'categoriesByModules'])->middleware('marketplace.approved')->name('categories.by-modules');
        Route::get('/create', [UserAdController::class, 'selectSize'])->middleware('marketplace.approved')->name('create.size');
        Route::post('/request-customization', [UserAdController::class, 'requestCustomization'])->middleware('marketplace.approved')->name('request-customization');
        Route::post('/contact-support', [UserAdController::class, 'contactSupport'])->middleware('marketplace.approved')->name('contact-support');
        Route::get('/create/{sizeType}/customize', [UserAdController::class, 'customizeFromSize'])->middleware('marketplace.approved')->name('create.customize.default');
        Route::post('/create/{sizeType}/pay', [UserAdController::class, 'markSizeAsPaid'])->middleware('marketplace.approved')->name('create.size.pay');
        Route::get('/create/{sizeType}', [UserAdController::class, 'selectTemplate'])->middleware('marketplace.approved')->name('create.template');
        Route::get('/create/{sizeType}/template/{template}', [UserAdController::class, 'customize'])->middleware('marketplace.approved')->name('create.customize');
        Route::post('/create/{sizeType}', [UserAdController::class, 'store'])->middleware('marketplace.approved')->name('store');
        Route::get('/view/{ad}', [UserAdController::class, 'show'])->name('show');
        Route::get('/{ad}/edit', [UserAdController::class, 'edit'])->middleware('marketplace.approved')->name('edit');
        Route::put('/{ad}', [UserAdController::class, 'update'])->middleware('marketplace.approved')->name('update');
        Route::delete('/{ad}', [UserAdController::class, 'destroy'])->middleware('marketplace.approved')->name('destroy');
        Route::get('/{ad}', [UserAdController::class, 'show'])->name('legacy.show');
    });
});

Route::prefix('admin')->name('admin.')->middleware('admin.or.module')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [AdminController::class, 'editProfile'])->name('profile.edit');
        Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');

        Route::prefix('approvals')->name('approvals.')->group(function () {
            Route::get('/', [ApprovalCenterController::class, 'index'])->name('index');
            Route::get('/data', [ApprovalCenterController::class, 'data'])->name('data');
            Route::post('/{type}/{id}/approve', [ApprovalCenterController::class, 'approve'])->name('approve');
            Route::post('/{type}/{id}/decline', [ApprovalCenterController::class, 'decline'])->name('decline');
        });

        Route::prefix('premium-payments')->name('premium-payments.')->group(function () {
            Route::get('/', [PremiumPaymentSubmissionController::class, 'index'])->name('index');
            Route::get('/data', [PremiumPaymentSubmissionController::class, 'data'])->name('data');
            Route::get('/{submission}', [PremiumPaymentSubmissionController::class, 'show'])->name('show');
            Route::post('/{submission}/approve', [PremiumPaymentSubmissionController::class, 'approve'])->name('approve');
            Route::post('/{submission}/reject', [PremiumPaymentSubmissionController::class, 'reject'])->name('reject');
        });

        Route::prefix('premium-prices')->name('premium-prices.')->group(function () {
            Route::get('/', [PremiumPriceController::class, 'index'])->name('index');
            Route::put('/{premiumPrice}', [PremiumPriceController::class, 'update'])->name('update');
        });

        Route::prefix('listing-payments')->name('listing-payments.')->group(function () {
            Route::get('/', [ListingPaymentSubmissionController::class, 'index'])->name('index');
            Route::get('/data', [ListingPaymentSubmissionController::class, 'data'])->name('data');
            Route::get('/{submission}', [ListingPaymentSubmissionController::class, 'show'])->name('show');
            Route::post('/{submission}/approve', [ListingPaymentSubmissionController::class, 'approve'])->name('approve');
            Route::post('/{submission}/reject', [ListingPaymentSubmissionController::class, 'reject'])->name('reject');
        });

        Route::prefix('teacher-payouts')->name('teacher-payouts.')->group(function () {
            Route::get('/', [TeacherPayoutController::class, 'index'])->name('index');
            Route::put('/commission', [TeacherPayoutController::class, 'updateCommission'])->name('commission');
            Route::post('/records/{payout}/cancel', [TeacherPayoutController::class, 'cancel'])->name('cancel');
            Route::get('/{educator}', [TeacherPayoutController::class, 'show'])->name('show');
            Route::post('/{educator}', [TeacherPayoutController::class, 'store'])->name('store');
        });

        Route::prefix('community-posts')->name('community-posts.')->group(function () {
            Route::get('/', [CommunityPostApprovalController::class, 'index'])->name('index');
            Route::get('/data', [CommunityPostApprovalController::class, 'data'])->name('data');
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [CommunityPostReportController::class, 'index'])->name('index');
                Route::get('/data', [CommunityPostReportController::class, 'data'])->name('data');
                Route::delete('/post/{post}', [CommunityPostReportController::class, 'deletePost'])->name('delete-post');
            });
            Route::get('/all', [CommunityPostApprovalController::class, 'allIndex'])->name('all.index');
            Route::get('/all/data', [CommunityPostApprovalController::class, 'allData'])->name('all.data');
            Route::delete('/{post}', [CommunityPostController::class, 'destroy'])->middleware('community.actor')->name('destroy');
            Route::get('/{post}/preview', [CommunityPostApprovalController::class, 'preview'])->name('preview');
            Route::get('/{post}', [CommunityPostApprovalController::class, 'show'])->name('show');
            Route::post('/{post}/approve', [CommunityPostApprovalController::class, 'approve'])->name('approve');
            Route::post('/{post}/reject', [CommunityPostApprovalController::class, 'reject'])->name('reject');
            Route::post('/{post}/decline', [CommunityPostApprovalController::class, 'decline'])->name('decline');
            Route::post('/{post}/draft', [CommunityPostApprovalController::class, 'moveToDraft'])->name('draft');
            Route::post('/{post}/archive', [CommunityPostApprovalController::class, 'archive'])->name('archive');
            Route::post('/{post}/feature', [CommunityPostApprovalController::class, 'feature'])->name('feature');
            Route::post('/{post}/sponsor', [CommunityPostApprovalController::class, 'sponsor'])->name('sponsor');
            Route::post('/{post}/highlight', [CommunityPostApprovalController::class, 'highlight'])->name('highlight');
            Route::post('/{post}/quality-score', [CommunityPostApprovalController::class, 'updateQualityScore'])->name('quality-score');
            Route::post('/{post}/recalculate-score', [CommunityPostApprovalController::class, 'recalculateScore'])->name('recalculate-score');
            Route::post('/{post}/article-badge', [CommunityPostApprovalController::class, 'toggleArticleBadge'])->name('article-badge');
        });

        Route::prefix('offers')->name('offers.')->group(function () {
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [AdminOfferReportController::class, 'index'])->name('index');
                Route::get('/data', [AdminOfferReportController::class, 'data'])->name('data');
                Route::delete('/offer/{offer}', [AdminOfferReportController::class, 'deleteOffer'])->name('delete-offer');
            });
        });

        Route::prefix('offer-prices')->name('offer-prices.')->group(function () {
            Route::get('/', [OfferPriceController::class, 'index'])->name('index');
            Route::post('/apply-all', [OfferPriceController::class, 'applyToAll'])->name('apply-all');
            Route::put('/{category}', [OfferPriceController::class, 'update'])->name('update');
        });

        Route::prefix('ads')->name('ads.')->group(function () {
            Route::prefix('templates')->name('templates.')->group(function () {
                Route::get('/', [AdTemplateController::class, 'index'])->name('index');
                Route::get('/data', [AdTemplateController::class, 'data'])->name('data');
                Route::get('/create', [AdTemplateController::class, 'create'])->name('create');
                Route::post('/', [AdTemplateController::class, 'store'])->name('store');
                Route::get('/{template}/edit', [AdTemplateController::class, 'edit'])->name('edit');
                Route::put('/{template}', [AdTemplateController::class, 'update'])->name('update');
            });

            Route::prefix('submissions')->name('submissions.')->group(function () {
                Route::get('/', [AdSubmissionController::class, 'index'])->name('index');
                Route::get('/data', [AdSubmissionController::class, 'data'])->name('data');
                Route::get('/{ad}', [AdSubmissionController::class, 'show'])->name('show');
                Route::post('/{ad}/approve', [AdSubmissionController::class, 'approve'])->name('approve');
                Route::post('/{ad}/reject', [AdSubmissionController::class, 'reject'])->name('reject');
                Route::delete('/{ad}', [AdSubmissionController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [AdminAdReportController::class, 'index'])->name('index');
                Route::get('/data', [AdminAdReportController::class, 'data'])->name('data');
                Route::delete('/ad/{ad}', [AdminAdReportController::class, 'deleteAd'])->name('delete-ad');
            });

            Route::get('/contact-support', [ContactSupportController::class, 'index'])->name('contact-support.index');

            Route::prefix('sizes')->name('sizes.')->group(function () {
                Route::get('/', [AdSizeController::class, 'index'])->name('index');
                Route::get('/data', [AdSizeController::class, 'data'])->name('data');
                Route::get('/{size}', [AdSizeController::class, 'show'])->name('show');
                Route::post('/', [AdSizeController::class, 'store'])->name('store');
                Route::put('/{size}', [AdSizeController::class, 'update'])->name('update');
                Route::post('/{size}/status', [AdSizeController::class, 'updateStatus'])->name('status');
                Route::delete('/{size}', [AdSizeController::class, 'destroy'])->name('destroy');
            });
        });

        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::get('/data', [RoleController::class, 'data'])->name('data');
            Route::get('/options', [RoleController::class, 'listForSelect'])->name('options');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::get('/{role}', [RoleController::class, 'show'])->name('show');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/', [EmployeeController::class, 'index'])->name('index');
            Route::get('/data', [EmployeeController::class, 'data'])->name('data');
            Route::post('/', [EmployeeController::class, 'store'])->name('store');
            Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show');
            Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update');
            Route::delete('/{employee}', [EmployeeController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/data', [UserController::class, 'data'])->name('data');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->name('show');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::put('/{user}/password', [UserController::class, 'updatePassword'])->name('password');
            Route::patch('/{user}/toggle-block', [UserController::class, 'toggleBlock'])->name('toggle-block');
            Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
            Route::patch('/{user}/toggle-verification/{type}', [UserController::class, 'toggleVerification'])
                ->whereIn('type', ['email', 'phone'])
                ->name('toggle-verification');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::get('/data', [CategoryController::class, 'data'])->name('data');
            Route::get('/parents/options', [CategoryController::class, 'parentOptions'])->name('parents.options');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::get('/{category}', [CategoryController::class, 'show'])->name('show');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
        });

        Route::get('/homepage-settings', [HomepageSettingController::class, 'edit'])->name('homepage-settings.edit');
        Route::put('/homepage-settings', [HomepageSettingController::class, 'update'])->name('homepage-settings.update');

        // The Education Hub's "Who are you?" pages (students, teachers, institutions), their hub cards
        // and contact window: everything on them (admins only: no module maps to these routes)
        Route::prefix('education-hub-pages')->name('education-hub-pages.')->group(function () {
            $pages = \App\Http\Controllers\Admin\EducationHubPageController::keys();
            Route::get('/{page?}', [\App\Http\Controllers\Admin\EducationHubPageController::class, 'edit'])->whereIn('page', $pages)->name('edit');
            Route::put('/{page}', [\App\Http\Controllers\Admin\EducationHubPageController::class, 'update'])->whereIn('page', $pages)->name('update');
            Route::delete('/{page}', [\App\Http\Controllers\Admin\EducationHubPageController::class, 'reset'])->whereIn('page', $pages)->name('reset');
        });

        Route::prefix('homepage-section-order')->name('homepage-section-order.')->group(function () {
            Route::get('/', [HomepageSectionOrderController::class, 'index'])->name('index');
            Route::get('/data', [HomepageSectionOrderController::class, 'data'])->name('data');
            Route::put('/', [HomepageSectionOrderController::class, 'update'])->name('update');
            Route::delete('/', [HomepageSectionOrderController::class, 'reset'])->name('reset');
        });

        Route::prefix('homepage-study-material-cards')->name('homepage-study-material-cards.')->group(function () {
            Route::get('/', [HomepageStudyMaterialCardController::class, 'index'])->name('index');
            Route::get('/data', [HomepageStudyMaterialCardController::class, 'data'])->name('data');
            Route::put('/order', [HomepageStudyMaterialCardController::class, 'reorder'])->name('reorder');
            Route::post('/', [HomepageStudyMaterialCardController::class, 'store'])->name('store');
            Route::get('/{homepageStudyMaterialCard}', [HomepageStudyMaterialCardController::class, 'show'])->name('show');
            Route::match(['put', 'patch'], '/{homepageStudyMaterialCard}', [HomepageStudyMaterialCardController::class, 'update'])->name('update');
            Route::delete('/{homepageStudyMaterialCard}', [HomepageStudyMaterialCardController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('homepage-showcase')->name('homepage-showcase.')->group(function () {
            Route::get('/', [HomepageShowcaseItemController::class, 'index'])->name('index');
            Route::get('/data', [HomepageShowcaseItemController::class, 'data'])->name('data');
            Route::post('/', [HomepageShowcaseItemController::class, 'store'])->name('store');
            Route::get('/{homepageShowcaseItem}', [HomepageShowcaseItemController::class, 'show'])->name('show');
            Route::match(['put', 'patch'], '/{homepageShowcaseItem}', [HomepageShowcaseItemController::class, 'update'])->name('update');
            Route::delete('/{homepageShowcaseItem}', [HomepageShowcaseItemController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('homepage-section-heroes')->name('homepage-section-heroes.')->group(function () {
            Route::get('/', [HomepageSectionHeroImageController::class, 'index'])->name('index');
            Route::post('/{sectionKey}', [HomepageSectionHeroImageController::class, 'update'])->name('update');
            Route::delete('/{sectionKey}', [HomepageSectionHeroImageController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('category-homepage-images')->name('category-homepage-images.')->group(function () {
            Route::get('/', [CategoryHomepageImageController::class, 'index'])->name('index');
            Route::get('/data', [CategoryHomepageImageController::class, 'data'])->name('data');
            Route::get('/categories/options', [CategoryHomepageImageController::class, 'categoryOptions'])->name('categories.options');
            Route::post('/', [CategoryHomepageImageController::class, 'store'])->name('store');
            Route::get('/{categoryHomepageImage}', [CategoryHomepageImageController::class, 'show'])->name('show');
            Route::match(['put', 'patch'], '/{categoryHomepageImage}', [CategoryHomepageImageController::class, 'update'])->name('update');
            Route::delete('/{categoryHomepageImage}', [CategoryHomepageImageController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('vendor-products')->name('vendor-products.')->group(function () {
            Route::get('/', [VendorProductApprovalController::class, 'index'])->name('index');
            Route::get('/data', [VendorProductApprovalController::class, 'data'])->name('data');
            Route::get('/create', [VendorProductApprovalController::class, 'create'])->name('create');
            Route::post('/store', [VendorProductApprovalController::class, 'store'])->name('store');
            Route::get('/all-products', [VendorProductApprovalController::class, 'allProductsIndex'])->name('all.index');
            Route::get('/all-products/data', [VendorProductApprovalController::class, 'allProductsData'])->name('all.data');
            Route::get('/{product}', [VendorProductApprovalController::class, 'show'])->name('show');
            Route::post('/{product}/approve', [VendorProductApprovalController::class, 'approve'])->name('approve');
            Route::post('/{product}/reject', [VendorProductApprovalController::class, 'reject'])->name('reject');
            Route::delete('/{product}', [VendorProductApprovalController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('vendors')->name('vendors.')->group(function () {
            Route::get('/', [VendorController::class, 'index'])->name('index');
            Route::get('/data', [VendorController::class, 'data'])->name('data');
            Route::get('/categories/{category}/subcategories', [VendorController::class, 'businessSubcategories'])->name('categories.subcategories');
            Route::get('/{vendor}', [VendorController::class, 'show'])->name('show');
            Route::get('/{vendor}/edit', [VendorController::class, 'edit'])->name('edit');
            Route::put('/{vendor}', [VendorController::class, 'update'])->name('update');
            Route::post('/{vendor}/approve', [VendorController::class, 'approve'])->name('approve');
            Route::get('/{vendor}/store-preview', [VendorController::class, 'storePreview'])->name('store-preview');
            Route::get('/{vendor}/public-page/edit', [AdminVendorPublicPageController::class, 'edit'])->name('public-page.edit');
            Route::put('/{vendor}/public-page', [AdminVendorPublicPageController::class, 'update'])->name('public-page.update');
            Route::get('/{vendor}/public-page/editor-preview', [AdminVendorPublicPageController::class, 'preview'])->name('public-page.editor-preview');
            Route::delete('/{vendor}/banner-slides/{slide}', [AdminVendorPublicPageController::class, 'destroyBannerSlide'])->name('banner-slides.destroy');
            Route::get('/{vendor}/public-page-review', [VendorController::class, 'reviewPublicPage'])->name('public-page.review');
            Route::get('/{vendor}/public-page-preview', [VendorController::class, 'previewPublicPage'])->name('public-page.preview');
            Route::post('/{vendor}/approve-public-page', [VendorController::class, 'approvePublicPage'])->name('approve-public-page');
            Route::post('/{vendor}/decline-public-page', [VendorController::class, 'declinePublicPage'])->name('decline-public-page');
            Route::post('/{vendor}/reject', [VendorController::class, 'reject'])->name('reject');
            Route::post('/{vendor}/toggle-premium', [VendorController::class, 'togglePremium'])->name('toggle-premium');
            Route::delete('/{vendor}', [VendorController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('consultant-services')->name('consultant-services.')->group(function () {
            Route::get('/', [ConsultantServiceApprovalController::class, 'index'])->name('index');
            Route::get('/data', [ConsultantServiceApprovalController::class, 'data'])->name('data');
            Route::get('/create', [ConsultantServiceApprovalController::class, 'create'])->name('create');
            Route::post('/store', [ConsultantServiceApprovalController::class, 'store'])->name('store');
            Route::get('/all-services', [ConsultantServiceApprovalController::class, 'allServicesIndex'])->name('all.index');
            Route::get('/all-services/data', [ConsultantServiceApprovalController::class, 'allServicesData'])->name('all.data');
            Route::get('/{service}', [ConsultantServiceApprovalController::class, 'show'])->name('show');
            Route::post('/{service}/approve', [ConsultantServiceApprovalController::class, 'approve'])->name('approve');
            Route::post('/{service}/reject', [ConsultantServiceApprovalController::class, 'reject'])->name('reject');
            Route::delete('/{service}', [ConsultantServiceApprovalController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('consultants')->name('consultants.')->group(function () {
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [AdminProfileReportController::class, 'consultants'])->name('index');
                Route::get('/data', [AdminProfileReportController::class, 'consultantData'])->name('data');
                Route::delete('/{consultant}', [AdminProfileReportController::class, 'deleteConsultant'])->name('delete-consultant');
            });
            Route::get('/', [ConsultantController::class, 'index'])->name('index');
            Route::get('/data', [ConsultantController::class, 'data'])->name('data');
            Route::get('/{consultant}', [ConsultantController::class, 'show'])->name('show');
            Route::get('/{consultant}/edit', [ConsultantController::class, 'edit'])->name('edit');
            Route::put('/{consultant}', [ConsultantController::class, 'update'])->name('update');
            Route::post('/{consultant}/approve', [ConsultantController::class, 'approve'])->name('approve');
            Route::get('/{consultant}/public-page/edit', [AdminConsultantPublicPageController::class, 'edit'])->name('public-page.edit');
            Route::put('/{consultant}/public-page', [AdminConsultantPublicPageController::class, 'update'])->name('public-page.update');
            Route::get('/{consultant}/public-page/editor-preview', [AdminConsultantPublicPageController::class, 'preview'])->name('public-page.editor-preview');
            Route::delete('/{consultant}/banner-slides/{slide}', [AdminConsultantPublicPageController::class, 'destroyBannerSlide'])->name('banner-slides.destroy');
            Route::get('/{consultant}/public-page-review', [ConsultantController::class, 'reviewPublicPage'])->name('public-page.review');
            Route::get('/{consultant}/public-page-preview', [ConsultantController::class, 'previewPublicPage'])->name('public-page.preview');
            Route::post('/{consultant}/approve-public-page', [ConsultantController::class, 'approvePublicPage'])->name('approve-public-page');
            Route::post('/{consultant}/decline-public-page', [ConsultantController::class, 'declinePublicPage'])->name('decline-public-page');
            Route::post('/{consultant}/reject', [ConsultantController::class, 'reject'])->name('reject');
            Route::post('/{consultant}/toggle-premium', [ConsultantController::class, 'togglePremium'])->name('toggle-premium');
            Route::delete('/{consultant}', [ConsultantController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('educators')->name('educators.')->group(function () {
            Route::get('/', [EducatorController::class, 'index'])->name('index');
            Route::get('/data', [EducatorController::class, 'data'])->name('data');
            Route::get('/{educator}', [EducatorController::class, 'show'])->name('show');
            Route::post('/{educator}/approve', [EducatorController::class, 'approve'])->name('approve');
            Route::post('/{educator}/reject', [EducatorController::class, 'reject'])->name('reject');
            Route::delete('/{educator}', [EducatorController::class, 'destroy'])->name('destroy');
            // The teacher / tutor's own profile and tuition pages, as they edit them
            Route::prefix('/{managedEducator}/manage')->name('manage.')
                ->middleware(ResolveManagedEducator::class)
                ->group(base_path('routes/includes/educator_manage.php'));
        });

        Route::prefix('schools')->name('schools.')->group(function () {
            Route::get('/', [SchoolController::class, 'index'])->name('index');
            Route::get('/data', [SchoolController::class, 'data'])->name('data');
            Route::get('/{institute}', [SchoolController::class, 'show'])->name('show');
            Route::get('/{institute}/edit', [SchoolController::class, 'edit'])->name('edit');
            Route::put('/{institute}', [SchoolController::class, 'update'])->name('update');
            Route::post('/{institute}/approve', [SchoolController::class, 'approve'])->name('approve');
            Route::post('/{institute}/reject', [SchoolController::class, 'reject'])->name('reject');
            Route::delete('/{institute}', [SchoolController::class, 'destroy'])->name('destroy');
            // The school's own profile, public page, diary and jobs pages
            Route::prefix('/{managedInstitute}/manage')->name('manage.')
                ->middleware(ResolveManagedInstitute::class.':school')
                ->group(base_path('routes/includes/institute_manage.php'));
        });

        Route::prefix('institutes')->name('institutes.')->group(function () {
            Route::get('/', [InstituteController::class, 'index'])->name('index');
            Route::get('/data', [InstituteController::class, 'data'])->name('data');
            Route::get('/{institute}', [InstituteController::class, 'show'])->name('show');
            Route::get('/{institute}/edit', [InstituteController::class, 'edit'])->name('edit');
            Route::put('/{institute}', [InstituteController::class, 'update'])->name('update');
            Route::post('/{institute}/approve', [InstituteController::class, 'approve'])->name('approve');
            Route::post('/{institute}/reject', [InstituteController::class, 'reject'])->name('reject');
            Route::delete('/{institute}', [InstituteController::class, 'destroy'])->name('destroy');
            // The institute's own profile, public page, diary and jobs pages
            Route::prefix('/{managedInstitute}/manage')->name('manage.')
                ->middleware(ResolveManagedInstitute::class.':institute')
                ->group(base_path('routes/includes/institute_manage.php'));
        });

        Route::prefix('book-sellers')->name('book-sellers.')->group(function () {
            Route::get('/', [BookSellerController::class, 'index'])->name('index');
            Route::get('/data', [BookSellerController::class, 'data'])->name('data');
            // An associate seller: added by the admin, no login (the admin posts their listings)
            Route::post('/associates', [BookSellerController::class, 'storeAssociate'])->name('associates.store');
            Route::get('/{institute}', [BookSellerController::class, 'show'])->name('show');
            Route::get('/{institute}/edit', [BookSellerController::class, 'edit'])->name('edit');
            Route::put('/{institute}', [BookSellerController::class, 'update'])->name('update');
            Route::post('/{institute}/approve', [BookSellerController::class, 'approve'])->name('approve');
            Route::post('/{institute}/reject', [BookSellerController::class, 'reject'])->name('reject');
            Route::delete('/{institute}', [BookSellerController::class, 'destroy'])->name('destroy');
            // The shop's profile and Books & Uniforms
            Route::prefix('/{managedInstitute}/manage')->name('manage.')
                ->middleware(ResolveManagedInstitute::class.':book_seller')
                ->group(base_path('routes/includes/book_seller_manage.php'));
        });

        // Members' donations and requests from /edu-exchange/donate
        Route::prefix('edu-donations')->name('edu-donations.')->group(function () {
            Route::get('/', [AdminEduDonationController::class, 'index'])->name('index');
            Route::get('/data', [AdminEduDonationController::class, 'data'])->name('data');
            Route::get('/{donation}', [AdminEduDonationController::class, 'show'])->whereNumber('donation')->name('show');
            // A request's verification documents (private files)
            Route::get('/{donation}/documents/{index}', [AdminEduDonationController::class, 'document'])->whereNumber(['donation', 'index'])->name('document');
            Route::post('/{donation}/approve', [AdminEduDonationController::class, 'approve'])->whereNumber('donation')->name('approve');
            Route::post('/{donation}/decline', [AdminEduDonationController::class, 'decline'])->whereNumber('donation')->name('decline');
            Route::delete('/{donation}', [AdminEduDonationController::class, 'destroy'])->whereNumber('donation')->name('destroy');
        });

        // Give Back donation campaigns, shown under /edu-exchange/campaigns
        Route::prefix('edu-campaigns')->name('edu-campaigns.')->group(function () {
            Route::get('/', [AdminEduDonationCampaignController::class, 'index'])->name('index');
            Route::get('/data', [AdminEduDonationCampaignController::class, 'data'])->name('data');
            Route::get('/create', [AdminEduDonationCampaignController::class, 'create'])->name('create');
            Route::post('/', [AdminEduDonationCampaignController::class, 'store'])->name('store');
            Route::get('/{campaign:id}/edit', [AdminEduDonationCampaignController::class, 'edit'])->whereNumber('campaign')->name('edit');
            Route::put('/{campaign:id}', [AdminEduDonationCampaignController::class, 'update'])->whereNumber('campaign')->name('update');
            Route::delete('/{campaign:id}', [AdminEduDonationCampaignController::class, 'destroy'])->whereNumber('campaign')->name('destroy');
        });

        // "Report listing" reports on Edu Exchange items
        // The selling fee for For Sale listings (the "Edu Exchange Seller" premium price)
        Route::prefix('edu-exchange-fee')->name('edu-exchange-fee.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\EduSellingFeeController::class, 'index'])->name('index');
            Route::put('/', [\App\Http\Controllers\Admin\EduSellingFeeController::class, 'update'])->name('update');
            // The seller membership's plans
            Route::post('/plans', [\App\Http\Controllers\Admin\EduSellingFeeController::class, 'storePlan'])->name('plans.store');
            Route::put('/plans/{plan}', [\App\Http\Controllers\Admin\EduSellingFeeController::class, 'updatePlan'])->whereNumber('plan')->name('plans.update');
            Route::delete('/plans/{plan}', [\App\Http\Controllers\Admin\EduSellingFeeController::class, 'destroyPlan'])->whereNumber('plan')->name('plans.destroy');
        });

        Route::prefix('edu-exchange-reports')->name('edu-exchange-reports.')->group(function () {
            Route::get('/', [EduListingReportController::class, 'index'])->name('index');
            Route::get('/data', [EduListingReportController::class, 'data'])->name('data');
            Route::post('/{report}/handle', [EduListingReportController::class, 'handle'])->whereNumber('report')->name('handle');
        });

        Route::prefix('colleges')->name('colleges.')->group(function () {
            Route::get('/', [CollegeController::class, 'index'])->name('index');
            Route::get('/data', [CollegeController::class, 'data'])->name('data');
            Route::get('/{institute}', [CollegeController::class, 'show'])->name('show');
            Route::get('/{institute}/edit', [CollegeController::class, 'edit'])->name('edit');
            Route::put('/{institute}', [CollegeController::class, 'update'])->name('update');
            Route::post('/{institute}/approve', [CollegeController::class, 'approve'])->name('approve');
            Route::post('/{institute}/reject', [CollegeController::class, 'reject'])->name('reject');
            Route::delete('/{institute}', [CollegeController::class, 'destroy'])->name('destroy');
            // The college's own profile, public page, diary and jobs pages
            Route::prefix('/{managedInstitute}/manage')->name('manage.')
                ->middleware(ResolveManagedInstitute::class.':college')
                ->group(base_path('routes/includes/institute_manage.php'));
        });

        Route::prefix('parent-profiles')->name('parent-profiles.')->group(function () {
            Route::get('/', [AdminParentProfileController::class, 'index'])->name('index');
            Route::get('/data', [AdminParentProfileController::class, 'data'])->name('data');
            Route::post('/{parentProfile}/approve', [AdminParentProfileController::class, 'approve'])->name('approve');
            Route::post('/{parentProfile}/reject', [AdminParentProfileController::class, 'reject'])->name('reject');
            Route::delete('/{parentProfile}', [AdminParentProfileController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('child-profiles')->name('child-profiles.')->group(function () {
            Route::get('/', [AdminChildProfileController::class, 'index'])->name('index');
            Route::get('/data', [AdminChildProfileController::class, 'data'])->name('data');
            Route::get('/{childProfile}', [AdminChildProfileController::class, 'show'])->name('show');
            Route::post('/{childProfile}/approve', [AdminChildProfileController::class, 'approve'])->name('approve');
            Route::post('/{childProfile}/reject', [AdminChildProfileController::class, 'reject'])->name('reject');
            Route::delete('/{childProfile}', [AdminChildProfileController::class, 'destroy'])->name('destroy');
        });

        Route::get('/materials/data', [StudyMaterialController::class, 'data'])->middleware('study_material.publisher')->name('materials.data');
        Route::get('/materials/type-config/{type}', [StudyMaterialController::class, 'typeConfig'])->middleware('study_material.publisher')->name('materials.type-config');
        Route::get('/materials/{material}/download', [StudyMaterialController::class, 'download'])->middleware('study_material.publisher')->name('materials.download');
        Route::get('/materials/{material}/solution-download', [StudyMaterialController::class, 'downloadSolution'])->middleware('study_material.publisher')->name('materials.solution-download');
        Route::get('/materials/{material}/solved-worksheet-download', [StudyMaterialController::class, 'downloadSolvedWorksheet'])->middleware('study_material.publisher')->name('materials.solved-worksheet-download');
        Route::resource('materials', StudyMaterialController::class)->middleware('study_material.publisher');

        Route::prefix('study-materials')->name('study-materials.')->group(function () {
            Route::get('/', [StudyMaterialApprovalController::class, 'index'])->name('index');
            Route::get('/data', [StudyMaterialApprovalController::class, 'data'])->name('data');
            Route::get('/{study_material}', [StudyMaterialApprovalController::class, 'show'])->name('show');
            Route::get('/{study_material}/download', [StudyMaterialApprovalController::class, 'download'])->name('download');
            Route::get('/{study_material}/solution-download', [StudyMaterialApprovalController::class, 'downloadSolution'])->name('solution-download');
            Route::get('/{study_material}/solved-worksheet-download', [StudyMaterialApprovalController::class, 'downloadSolvedWorksheet'])->name('solved-worksheet-download');
            Route::post('/{study_material}/approve', [StudyMaterialApprovalController::class, 'approve'])->name('approve');
            Route::post('/{study_material}/reject', [StudyMaterialApprovalController::class, 'reject'])->name('reject');
            Route::delete('/{study_material}', [StudyMaterialApprovalController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('service-approvals')->name('service-provider-services.')->group(function () {
            Route::get('/', [ServiceProviderServiceApprovalController::class, 'index'])->name('index');
            Route::get('/data', [ServiceProviderServiceApprovalController::class, 'data'])->name('data');
            Route::get('/create', [ServiceProviderServiceApprovalController::class, 'create'])->name('create');
            Route::post('/store', [ServiceProviderServiceApprovalController::class, 'store'])->name('store');
            Route::get('/all-services', [ServiceProviderServiceApprovalController::class, 'allServicesIndex'])->name('all.index');
            Route::get('/all-services/data', [ServiceProviderServiceApprovalController::class, 'allServicesData'])->name('all.data');
            Route::get('/{service}', [ServiceProviderServiceApprovalController::class, 'show'])->name('show');
            Route::post('/{service}/approve', [ServiceProviderServiceApprovalController::class, 'approve'])->name('approve');
            Route::post('/{service}/reject', [ServiceProviderServiceApprovalController::class, 'reject'])->name('reject');
            Route::delete('/{service}', [ServiceProviderServiceApprovalController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('services')->name('service_providers.')->group(function () {
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [AdminProfileReportController::class, 'serviceProviders'])->name('index');
                Route::get('/data', [AdminProfileReportController::class, 'serviceProviderData'])->name('data');
                Route::delete('/{service_provider}', [AdminProfileReportController::class, 'deleteServiceProvider'])->name('delete-service-provider');
            });
            Route::get('/', [ServiceProviderController::class, 'index'])->name('index');
            Route::get('/data', [ServiceProviderController::class, 'data'])->name('data');
            Route::get('/{service_provider}', [ServiceProviderController::class, 'show'])->name('show');
            Route::get('/{service_provider}/edit', [ServiceProviderController::class, 'edit'])->name('edit');
            Route::put('/{service_provider}', [ServiceProviderController::class, 'update'])->name('update');
            Route::post('/{service_provider}/approve', [ServiceProviderController::class, 'approve'])->name('approve');
            Route::get('/{service_provider}/public-page/edit', [AdminServiceProviderPublicPageController::class, 'edit'])->name('public-page.edit');
            Route::put('/{service_provider}/public-page', [AdminServiceProviderPublicPageController::class, 'update'])->name('public-page.update');
            Route::get('/{service_provider}/public-page/editor-preview', [AdminServiceProviderPublicPageController::class, 'preview'])->name('public-page.editor-preview');
            Route::delete('/{service_provider}/banner-slides/{slide}', [AdminServiceProviderPublicPageController::class, 'destroyBannerSlide'])->name('banner-slides.destroy');
            Route::get('/{service_provider}/public-page-review', [ServiceProviderController::class, 'reviewPublicPage'])->name('public-page.review');
            Route::get('/{service_provider}/public-page-preview', [ServiceProviderController::class, 'previewPublicPage'])->name('public-page.preview');
            Route::post('/{service_provider}/approve-public-page', [ServiceProviderController::class, 'approvePublicPage'])->name('approve-public-page');
            Route::post('/{service_provider}/decline-public-page', [ServiceProviderController::class, 'declinePublicPage'])->name('decline-public-page');
            Route::post('/{service_provider}/reject', [ServiceProviderController::class, 'reject'])->name('reject');
            Route::post('/{service_provider}/toggle-premium', [ServiceProviderController::class, 'togglePremium'])->name('toggle-premium');
            Route::delete('/{service_provider}', [ServiceProviderController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('terms-and-conditions')->name('terms-and-conditions.')->group(function () {
            Route::get('/', [TermsAndConditionController::class, 'index'])->name('index');
            Route::get('/data', [TermsAndConditionController::class, 'data'])->name('data');
            Route::get('/modules', [TermsAndConditionController::class, 'moduleOptions'])->name('modules');
            Route::post('/', [TermsAndConditionController::class, 'store'])->name('store');
            Route::get('/{termsAndCondition}', [TermsAndConditionController::class, 'show'])->name('show');
            Route::put('/{termsAndCondition}', [TermsAndConditionController::class, 'update'])->name('update');
            Route::delete('/{termsAndCondition}', [TermsAndConditionController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('community-chats')->name('community-chats.')->group(function () {
            Route::get('/', [CommunityChatController::class, 'index'])->name('index');
            Route::get('/data', [CommunityChatController::class, 'data'])->name('data');
            Route::get('/users', [CommunityChatController::class, 'users'])->name('users');
            Route::get('/users/data', [CommunityChatController::class, 'usersData'])->name('users.data');
            Route::patch('/users/{user}/toggle-block', [CommunityChatController::class, 'toggleUserBlock'])->name('users.toggle-block');
            Route::get('/{topic}', [CommunityChatController::class, 'show'])->name('show');
        });

        Route::prefix('foul-words')->name('foul-words.')->group(function () {
            Route::get('/', [FoulWordController::class, 'index'])->name('index');
            Route::get('/data', [FoulWordController::class, 'data'])->name('data');
            Route::post('/', [FoulWordController::class, 'store'])->name('store');
            Route::get('/{foulWord}', [FoulWordController::class, 'show'])->name('show');
            Route::put('/{foulWord}', [FoulWordController::class, 'update'])->name('update');
            Route::patch('/{foulWord}/toggle-status', [FoulWordController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{foulWord}', [FoulWordController::class, 'destroy'])->name('destroy');
        });
});

Route::get('/consultant/{slug}', [ConsultantStoreController::class, 'show'])->name('consultant.show');
Route::get('/consultant/{slug}/services', [ConsultantStoreController::class, 'services'])->name('consultant.public-services.index');
Route::get('/consultant/{slug}/services/category/{category}', [ConsultantStoreController::class, 'categoryServices'])->name('consultant.public-services.category');
Route::get('/consultant/{slug}/services/category/{category}/{subcategory}', [ConsultantStoreController::class, 'subcategoryServices'])->name('consultant.public-services.subcategory');
Route::get('/consultant/{slug}/about', [ConsultantStoreController::class, 'about'])->name('consultant.about');
Route::get('/consultant/{slug}/contact', [ConsultantStoreController::class, 'contact'])->name('consultant.contact');

Route::get('/service/{slug}', [ServiceProviderStoreController::class, 'show'])->name('service_provider.show');
Route::get('/service/{slug}/services', [ServiceProviderStoreController::class, 'services'])->name('service_provider.public-services.index');
Route::get('/service/{slug}/services/category/{category}', [ServiceProviderStoreController::class, 'categoryServices'])->name('service_provider.public-services.category');
Route::get('/service/{slug}/services/category/{category}/{subcategory}', [ServiceProviderStoreController::class, 'subcategoryServices'])->name('service_provider.public-services.subcategory');
Route::get('/service/{slug}/about', [ServiceProviderStoreController::class, 'about'])->name('service_provider.about');
Route::get('/service/{slug}/contact', [ServiceProviderStoreController::class, 'contact'])->name('service_provider.contact');
