<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AdminBlogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BackendWebhookController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\BusinessTypeController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\ContentDesignController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\OccasionController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PublicEnquiryController;
use App\Http\Controllers\Api\PublicFeedbackController;
use App\Http\Controllers\Api\PublicSiteController;
use App\Http\Controllers\Api\ResultsController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SitemapController;
use App\Http\Controllers\Api\SitePlaceController;
use App\Http\Controllers\Api\TodayController;
use App\Http\Controllers\Api\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    Route::get('packages', [ShopController::class, 'packages'])->name('packages');

    Route::middleware('throttle:auth-code')->post('auth/request-code', [AuthController::class, 'requestCode'])->name('auth.request-code');
    Route::middleware('throttle:auth-verify')->post('auth/verify', [AuthController::class, 'verify'])->name('auth.verify');
    Route::middleware('throttle:backend-hooks')->post('hooks/backend', BackendWebhookController::class)->name('hooks.backend');

    Route::get('business-types', [BusinessTypeController::class, 'index'])->name('business-types');

    // The public blog: guides for business owners, open to everyone.
    Route::middleware('throttle:public-site')->group(function () {
        Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get('blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]{1,120}')->name('blog.show');
        Route::get('public/sitemap', SitemapController::class)->name('public.sitemap');
    });

    // Business websites: open to everyone, no token.
    Route::prefix('public/sites/{slug}')->where(['slug' => '[a-z0-9-]{1,120}'])->name('public.sites.')->group(function () {
        Route::middleware('throttle:public-site')->group(function () {
            Route::get('/', [PublicSiteController::class, 'show'])->name('show');
            Route::post('tap', [PublicSiteController::class, 'tap'])->name('tap');
            Route::get('feedback', [PublicFeedbackController::class, 'show'])->name('feedback.page');
        });
        Route::middleware('throttle:public-forms')->group(function () {
            Route::post('enquiries', [PublicEnquiryController::class, 'store'])->name('enquiries');
            Route::post('feedback', [PublicFeedbackController::class, 'store'])->name('feedback');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');

        // Dikho admins write the blog.
        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('blog-posts', [AdminBlogController::class, 'index'])->name('blog.index');
            Route::post('blog-posts', [AdminBlogController::class, 'store'])->name('blog.store');
            Route::post('blog-posts/preview', [AdminBlogController::class, 'preview'])->name('blog.preview');
            Route::get('blog-posts/{id}', [AdminBlogController::class, 'show'])->whereNumber('id')->name('blog.show');
            Route::patch('blog-posts/{id}', [AdminBlogController::class, 'update'])->whereNumber('id')->name('blog.update');
            Route::delete('blog-posts/{id}', [AdminBlogController::class, 'destroy'])->whereNumber('id')->name('blog.destroy');
        });

        // The business menu: list, add and switch businesses (an account can run several).
        Route::get('businesses', [BusinessController::class, 'index'])->name('businesses.index');
        Route::post('businesses', [BusinessController::class, 'store'])->name('businesses.store');
        Route::post('businesses/{id}/switch', [BusinessController::class, 'switch'])->whereNumber('id')->name('businesses.switch');

        // Setup and business details: the business exists but may not be finished. Open on every plan.
        Route::middleware('shop')->group(function () {
            Route::get('shop', [ShopController::class, 'show'])->name('shop.show');
            Route::get('media', [MediaController::class, 'index'])->name('media.index');
            Route::get('products', [ProductController::class, 'index'])->name('products.index');

            Route::middleware('can.shop:business')->group(function () {
                Route::patch('shop', [ShopController::class, 'update'])->name('shop.update');
                Route::post('shop/setup/complete', [ShopController::class, 'completeSetup'])->name('shop.setup.complete');
                Route::post('shop/setup/{step}', [ShopController::class, 'setupStep'])->whereNumber('step')->name('shop.setup.step');
                Route::post('shop/classify', [BusinessTypeController::class, 'classify'])->name('shop.classify');

                Route::post('media', [MediaController::class, 'store'])->name('media.store');
                Route::patch('media/{id}', [MediaController::class, 'update'])->whereNumber('id')->name('media.update');
                Route::delete('media/{id}', [MediaController::class, 'destroy'])->whereNumber('id')->name('media.destroy');

                Route::post('products', [ProductController::class, 'store'])->name('products.store');
                Route::patch('products/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('products.update');
                Route::delete('products/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
            });
        });

        Route::middleware('shop:ready')->group(function () {
            // Everyone in the business can see everything except billing.
            Route::get('dashboard', DashboardController::class)->name('dashboard');
            Route::get('today', TodayController::class)->name('today');
            Route::get('site', [SiteController::class, 'show'])->name('site.show');
            Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
            Route::get('feedback/links', [FeedbackController::class, 'links'])->name('feedback.links');
            Route::get('studio', [AccountController::class, 'studio'])->name('studio');
            Route::get('content', [ContentController::class, 'index'])->name('content.index');
            Route::get('content/{id}', [ContentController::class, 'show'])->whereNumber('id')->name('content.show');
            Route::get('plans/{month}', [PlanController::class, 'show'])->where('month', '\d{4}-\d{2}')->name('plans.month');
            Route::get('plans/id/{id}', [PlanController::class, 'find'])->whereNumber('id')->name('plans.find');
            Route::get('occasions', [OccasionController::class, 'index'])->name('occasions');
            Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::get('campaigns/{id}', [CampaignController::class, 'show'])->whereNumber('id')->name('campaigns.show');
            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{id}', [CustomerController::class, 'show'])->whereNumber('id')->name('customers.show');
            Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
            Route::get('workflows', [WorkflowController::class, 'index'])->name('workflows.index');
            Route::get('results', ResultsController::class)->name('results');
            Route::get('team', [AccountController::class, 'team'])->name('team.index');
            Route::get('connections', [AccountController::class, 'connections'])->name('connections.index');
            Route::get('notifications', [AccountController::class, 'notifications'])->name('notifications.index');
            Route::post('notifications/read', [AccountController::class, 'readNotifications'])->name('notifications.read');

            // Posts: open on the Free plan, paid with its 7 free posts.
            Route::middleware('can.shop:posts')->group(function () {
                Route::post('content', [ContentController::class, 'store'])->name('content.store');
                Route::post('content/approve-batch', [ContentController::class, 'approveBatch'])->name('content.approve-batch');
                Route::patch('content/{id}', [ContentController::class, 'update'])->whereNumber('id')->name('content.update');
                foreach (['approve', 'schedule', 'publish', 'unpublish', 'skip'] as $action) {
                    Route::post("content/{id}/{$action}", [ContentController::class, $action])->whereNumber('id')->name("content.{$action}");
                }
                Route::post('content/{id}/design', [ContentDesignController::class, 'store'])->whereNumber('id')->name('content.design');
                Route::post('content/{id}/design/edit', [ContentDesignController::class, 'edit'])->whereNumber('id')->name('content.design.edit');
                Route::post('content/{id}/design/select', [ContentDesignController::class, 'select'])->whereNumber('id')->name('content.design.select');
                Route::get('content/{id}/design/fields', [ContentDesignController::class, 'fields'])->whereNumber('id')->name('content.design.fields');
                Route::post('content/{id}/design/change', [ContentDesignController::class, 'change'])->whereNumber('id')->name('content.design.change');
                Route::post('content/{id}/design/words', [ContentDesignController::class, 'words'])->whereNumber('id')->name('content.design.words');
                Route::post('content/{id}/design/restore', [ContentDesignController::class, 'restore'])->whereNumber('id')->name('content.design.restore');
                Route::get('content/{id}/design/looks', [ContentDesignController::class, 'looks'])->whereNumber('id')->name('content.design.looks');
                Route::post('content/{id}/design/look', [ContentDesignController::class, 'look'])->whereNumber('id')->name('content.design.look');
                Route::get('content/{id}/design/template/{template}', [ContentDesignController::class, 'template'])->whereNumber('id')->where('template', '[A-Za-z0-9_.\-]{1,120}')->name('content.design.template');
                Route::get('content/{id}/design/progress', [ContentDesignController::class, 'progress'])->whereNumber('id')->name('content.design.progress');
                Route::post('content/{id}/design/canvas', [ContentDesignController::class, 'canvas'])->whereNumber('id')->name('content.design.canvas');
                Route::post('content/{id}/design/sync', [ContentDesignController::class, 'sync'])->whereNumber('id')->name('content.design.sync');
                Route::post('content/{id}/design/finalize', [ContentDesignController::class, 'finalize'])->whereNumber('id')->name('content.design.finalize');
            });

            // Billing: the owner only, on every plan (Free owners upgrade from here).
            Route::middleware('can.shop:billing')->group(function () {
                Route::get('billing', [BillingController::class, 'show'])->name('billing');
                Route::post('billing/package', [BillingController::class, 'changePackage'])->name('billing.package');
                Route::post('credits/topup', [BillingController::class, 'topUpCredits'])->name('credits.topup');
            });

            // Everything else changes things that the Free plan only shows.
            Route::middleware('paid')->group(function () {
                Route::middleware('can.shop:posts')->group(function () {
                    Route::post('plans', [PlanController::class, 'store'])->name('plans.store');
                    Route::post('plans/{id}/approve', [PlanController::class, 'approve'])->whereNumber('id')->name('plans.approve');
                });

                Route::middleware('can.shop:website')->group(function () {
                    Route::patch('site', [SiteController::class, 'update'])->name('site.update');
                    Route::post('site/publish', [SiteController::class, 'publish'])->name('site.publish');
                    Route::post('site/unpublish', [SiteController::class, 'unpublish'])->name('site.unpublish');
                    Route::get('site/address/check', [SiteController::class, 'checkAddress'])->name('site.address.check');
                    Route::put('site/address', [SiteController::class, 'changeAddress'])->name('site.address');
                    Route::middleware('throttle:places')->group(function () {
                        Route::get('site/places', [SitePlaceController::class, 'index'])->name('site.places');
                        Route::get('site/places/near', [SitePlaceController::class, 'near'])->name('site.places.near');
                    });
                });

                Route::middleware('can.shop:customers')->group(function () {
                    Route::patch('enquiries/{id}', [EnquiryController::class, 'update'])->whereNumber('id')->name('enquiries.update');
                    Route::patch('feedback/{id}', [FeedbackController::class, 'update'])->whereNumber('id')->name('feedback.update');
                    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
                    Route::post('customers/import', [CustomerController::class, 'import'])->name('customers.import');
                    Route::post('customers/{id}/contacted', [CustomerController::class, 'contacted'])->whereNumber('id')->name('customers.contacted');
                    Route::patch('customers/{id}', [CustomerController::class, 'update'])->whereNumber('id')->name('customers.update');
                });

                Route::middleware('can.shop:messages')->group(function () {
                    Route::post('customers/win-back', [CustomerController::class, 'winBack'])->name('customers.win-back');
                    Route::post('messages', [MessageController::class, 'store'])->name('messages.store');
                    Route::patch('messages/{id}', [MessageController::class, 'update'])->whereNumber('id')->name('messages.update');
                    Route::post('messages/{id}/schedule', [MessageController::class, 'schedule'])->whereNumber('id')->name('messages.schedule');
                    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
                    Route::patch('campaigns/{id}', [CampaignController::class, 'update'])->whereNumber('id')->name('campaigns.update');
                    Route::patch('workflows/{id}', [WorkflowController::class, 'update'])->whereNumber('id')->name('workflows.update');
                });

                Route::middleware('can.shop:business')->group(function () {
                    Route::patch('connections/{provider}', [AccountController::class, 'updateConnection'])->name('connections.update');
                });

                Route::middleware('can.shop:team')->group(function () {
                    Route::post('team', [AccountController::class, 'invite'])->name('team.invite');
                    Route::patch('team/{id}', [AccountController::class, 'updateMember'])->whereNumber('id')->name('team.update');
                    Route::delete('team/{id}', [AccountController::class, 'removeMember'])->whereNumber('id')->name('team.destroy');
                });
            });
        });
    });
});
