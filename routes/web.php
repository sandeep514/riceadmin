<?php

use Illuminate\Support\Facades\Route;

Route::get('/',function(){
    return redirect()->route('home');
});

Route::get('/debug-path', function () {
    return request()->path();
});


Route::get('sendhtmlemail', 'MailController@html_email');

Route::group(['prefix'=>'administrator'], function(){
    Route::group(['middleware'=>'auth'], function(){
        Route::get('/',['as'=>'home','uses'=>'HomeController@index']);

        Route::get('clone/previous/day/record', ['as' => 'clone.previous.day.record', 'uses' => 'HomeController@clonePreviousDayRecord']);
        Route::post('send/reverb/notification', ['as' => 'send.reverb.notification', 'uses' => 'HomeController@sendReverbNotification']);

        Route::group(['middleware'=>'admin'], function(){
            Route::get('database/backup/download', ['as' => 'database.backup.download', 'uses' => 'DatabaseBackupController@download']);
            Route::get('database/backup/status', ['as' => 'database.backup.status', 'uses' => 'DatabaseBackupController@status']);
            Route::get('server-insights', ['as' => 'server.insights', 'uses' => 'HomeController@serverInsights']);

            Route::get('call/is/active' , ['as' => 'is.active.call' , 'uses' => 'PlanController@isActiveCall']);
            
            //plans
            Route::get('list/plans' ,       ['as' => 'list.plan',           'uses' => 'PlanController@index']);
            Route::get('plan/create' ,      ['as' => 'list.plan.create',    'uses' => 'PlanController@create']);
            Route::post('create/plans' ,    ['as' => 'create.plan',         'uses' => 'PlanController@createPlan']);
            Route::get('edit/plan/{id}' ,   ['as' => 'edit.plan',           'uses' => 'PlanController@editPlan']);
            Route::post('update/plan' ,     ['as' => 'update.plan',         'uses' => 'PlanController@updatePlan']);
            Route::get('delete/plan' ,      ['as' => 'delete.plan',         'uses' => 'PlanController@deletePlan']);              
            
            //gallery
            Route::get('gallery', ['as' => 'gallery', 'uses' => 'GalleryController@index']);
            Route::get('gallery/create',['as'=>'gallery.create','uses'=>'GalleryController@Create']);
            Route::match(['get', 'delete'], 'gallery/delete/{id}', ['as' => 'gallery.delete', 'uses' => 'GalleryController@deleteGallery']);
            Route::post('gallery/save', ['as' => 'save.gallery', 'uses' => 'GalleryController@save']);
            Route::get('gallery/edit/{id}' , ['as' => 'gallery.edit' , 'uses' => 'GalleryController@editGallery']);
            Route::POST('gallery/update' , ['as' => 'gallery.update' , 'uses' => 'GalleryController@galleryUpdate']);
            Route::post('gallery/image/delete', ['as' => 'gallery.image.delete', 'uses' => 'GalleryController@deleteGalleryImage']);
            

            //Users
            //Route::group(['module'=>'users','icon'=>'fa-users'], function(){
                Route::get('get/new/vendor',['as'=>'get.new.vendors','uses'=>'UsersController@getVendors','action'=>'getVendors']);
                // Static user paths MUST be registered before users/{role}, or "view"/"edit" are swallowed as roles.
                Route::post('users/reject',['as'=>'reject.user','uses'=>'UsersController@rejectUser']);
                Route::get('users/view/{id}',['as'=>'view.user','uses'=>'UsersController@view','action'=>'view'])->whereNumber('id');
                Route::post('users/view/{userId}/interests', ['as' => 'save.user.interests', 'uses' => 'UsersController@saveUserInterests'])->whereNumber('userId');
                Route::post('users/view/{userId}/interests/row/delete', ['as' => 'delete.user.interest.row', 'uses' => 'UsersController@deleteUserInterestRow'])->whereNumber('userId');
                Route::post('users/view/{userId}/vendor-profile/recommended', ['as' => 'update.user.vendor.profile.recommended', 'uses' => 'UsersController@updateVendorProfileRecommended'])->whereNumber('userId');
                Route::post('users/view/{userId}/business-details/recommended', ['as' => 'update.user.business.details.recommended', 'uses' => 'UsersController@updateBusinessDetailsRecommended'])->whereNumber('userId');
                Route::post('users/delete-web/{id}', ['as' => 'delete.web.user.with.pin', 'uses' => 'UsersController@deleteWebUserWithPin', 'action' => 'delete'])->whereNumber('id');
                Route::get('users/edit/{id}/{role}',['as'=>'edit.user','uses'=>'UsersController@edit','action'=>'edit'])->whereNumber('id')->whereNumber('role');
                Route::put('users/update/{id}/{role}',['as'=>'update.user','uses'=>'UsersController@update','action'=>'edit'])->whereNumber('id')->whereNumber('role');
                Route::delete('users/delete/{id}/{role}',['as'=>'delete.user','uses'=>'UsersController@delete','action'=>'delete'])->whereNumber('id')->whereNumber('role');
                Route::post('users/save/{role}',['as'=>'save.user','uses'=>'UsersController@save','action'=>'create'])->whereNumber('role');
                Route::get('users/{role}/create',['as'=>'create.user','uses'=>'UsersController@create','action'=>'create'])->whereNumber('role');
                Route::get('users/{role}',['as'=>'users','uses'=>'UsersController@index','action'=>'view'])->whereNumber('role');

                //Analyser (historical price viewer/downloader)
                Route::get('analyser-accounts',['as'=>'analyser-accounts.index','uses'=>'AnalyserController@index','action'=>'view']);
                Route::get('analyser-accounts/create',['as'=>'analyser-accounts.create','uses'=>'AnalyserController@create','action'=>'create']);
                Route::post('analyser-accounts',['as'=>'analyser-accounts.store','uses'=>'AnalyserController@store','action'=>'create']);
                Route::get('analyser-accounts/{id}/edit',['as'=>'analyser-accounts.edit','uses'=>'AnalyserController@edit','action'=>'edit']);
                Route::put('analyser-accounts/{id}',['as'=>'analyser-accounts.update','uses'=>'AnalyserController@update','action'=>'edit']);
                Route::delete('analyser-accounts/{id}',['as'=>'analyser-accounts.destroy','uses'=>'AnalyserController@destroy','action'=>'delete']);


                Route::get('list/web/change/status/user/{userId}', ['as' => 'list.web.change.status.user', 'uses' => 'UsersController@listWebChangeSttausUser']);



                Route::get('get/usd/users',['as'=>'get.usd.users','uses'=>'UsersController@getUsdUsers','action'=>'getUsers']);
                Route::get('get/all/users',['as'=>'get.total.users','uses'=>'UsersController@getTotalUsers','action'=>'getUsers']);
                Route::get('get/total/users/filter',['as'=>'get.total.users.with.date.filter','uses'=>'UsersController@getTotalUsersWithDateFilter','action'=>'getUsersWithFilter']);
            //});

            //Roles
            //Route::group(['module'=>'roles','icon'=>'fa-id-badge'], function() {
                Route::get('roles', ['as' => 'roles', 'uses' => 'RolesController@index','action'=>'view']);
                Route::get('roles/create', ['as' => 'create.role', 'uses' => 'RolesController@create','action'=>'create']);
                Route::post('roles/save', ['as' => 'save.role', 'uses' => 'RolesController@save','action'=>'create']);
                Route::get('roles/edit/{id}', ['as' => 'edit.role', 'uses' => 'RolesController@edit','action'=>'edit']);
                Route::put('roles/update/{id}', ['as' => 'update.role', 'uses' => 'RolesController@update','action'=>'edit']);
                Route::delete('roles/delete/{id}', ['as' => 'delete.role', 'uses' => 'RolesController@delete','action'=>'delete']);
            //});

            //Designations
            //Route::group(['module'=>'designation','icon'=>'fa-users'], function() {
                Route::get('designations', ['as' => 'designations', 'uses' => 'DesignationsController@index','action'=>'view']);
                Route::get('designations/create', ['as' => 'create.designation', 'uses' => 'DesignationsController@create','action'=>'create']);
                Route::post('designations/save', ['as' => 'save.designation', 'uses' => 'DesignationsController@save','action'=>'create']);
                Route::get('designations/edit/{id}', ['as' => 'edit.designation', 'uses' => 'DesignationsController@edit','action'=>'edit']);
                Route::put('designations/update/{id}', ['as' => 'update.designation', 'uses' => 'DesignationsController@update','action'=>'edit']);
                Route::delete('designations/delete/{id}', ['as' => 'delete.designation', 'uses' => 'DesignationsController@delete','action'=>'delete']);
            //});

            // Site policies (terms, privacy, disclaimer, return policy, etc.)
            Route::group(['module' => 'site_policy', 'icon' => 'fa-file-text-o'], function () {
                Route::get('site-policies', ['as' => 'site.policies', 'uses' => 'SitePolicyController@index', 'action' => 'view']);
                Route::get('site-policies/create', ['as' => 'create.site.policy', 'uses' => 'SitePolicyController@create', 'action' => 'create']);
                Route::post('site-policies/save', ['as' => 'save.site.policy', 'uses' => 'SitePolicyController@save', 'action' => 'create']);
                Route::get('site-policies/edit/{id}', ['as' => 'edit.site.policy', 'uses' => 'SitePolicyController@edit', 'action' => 'edit']);
                Route::put('site-policies/update/{id}', ['as' => 'update.site.policy', 'uses' => 'SitePolicyController@update', 'action' => 'edit']);
                Route::delete('site-policies/delete/{id}', ['as' => 'delete.site.policy', 'uses' => 'SitePolicyController@delete', 'action' => 'delete']);
                Route::get('site-policies/change-status/{id}', ['as' => 'site.policy.change-status', 'uses' => 'SitePolicyController@changeStatus', 'action' => 'edit']);
                Route::get('site-policies/regenerate-pdf/{id}', ['as' => 'regenerate.site.policy.pdf', 'uses' => 'SitePolicyController@regeneratePdf', 'action' => 'edit']);
                Route::post('site-policies/update-order', ['as' => 'update.order.site.policy', 'uses' => 'SitePolicyController@updateOrder', 'action' => 'edit']);
            });

            //Modules
            Route::get('modules/{role_id?}',['as'=>'modules','uses'=>'ModulesController@index']);
            Route::post('modules/save',['as'=>'modules.save','uses'=>'ModulesController@saveModule']);
            Route::get('permissions/{module_id?}/{role_id?}',['as'=>'permissions','uses'=>'ModulesController@permissions']);
            Route::post('permissions/save',['as'=>'permissions.save','uses'=>'ModulesController@savePermissions']);

            /*----------------------###########################---------------------------*/

            //Zones
            Route::group(['module'=>'zones','icon'=>'fa-map-o'], function() {
                Route::get('zones', ['as' => 'zones', 'uses' => 'CityZonesController@index','action'=>'view']);
                Route::get('zones/create', ['as' => 'create.zone', 'uses' => 'CityZonesController@create','action'=>'create']);
                Route::post('zones/save', ['as' => 'save.zone', 'uses' => 'CityZonesController@save','action'=>'create']);
                Route::get('zones/edit/{id}', ['as' => 'edit.zone', 'uses' => 'CityZonesController@edit','action'=>'edit']);
                Route::put('zones/update/{id}', ['as' => 'update.zone', 'uses' => 'CityZonesController@update','action'=>'edit']);
                Route::delete('zones/delete/{id}', ['as' => 'delete.zone', 'uses' => 'CityZonesController@delete','action'=>'delete']);
            });

            //Qualities
            Route::group(['module'=>'qualities','icon'=>'fa-tags'], function() {
                Route::get('qualities', ['as' => 'qualities', 'uses' => 'QualitiesController@index','action'=>'view']);
                Route::get('qualities/create', ['as' => 'create.quality', 'uses' => 'QualitiesController@create','action'=>'create']);
                Route::post('qualities/save', ['as' => 'save.quality', 'uses' => 'QualitiesController@save','action'=>'create']);
                Route::get('qualities/edit/{id}', ['as' => 'edit.quality', 'uses' => 'QualitiesController@edit','action'=>'edit']);
                Route::put('qualities/update/{id}', ['as' => 'update.quality', 'uses' => 'QualitiesController@update','action'=>'edit']);
                Route::delete('qualities/delete/{id}', ['as' => 'delete.quality', 'uses' => 'QualitiesController@delete','action'=>'delete']);
                Route::get('qualities/import', ['as' => 'import.quality', 'uses' => 'QualitiesController@importQuality','action'=>'import']);
                Route::post('qualities/import/save', ['as' => 'import.quality.save', 'uses' => 'QualitiesController@saveImportQuality','action'=>'import']);
            });

            //Packings
            Route::group(['module'=>'packing','icon'=>'fa-shopping-bag'], function() {
                Route::get('packings', ['as' => 'packings', 'uses' => 'PackingsController@index','action'=>'view']);
                Route::get('packings/create', ['as' => 'create.packing', 'uses' => 'PackingsController@create','action'=>'create']);
                Route::post('packings/save', ['as' => 'save.packing', 'uses' => 'PackingsController@save','action'=>'create']);
                Route::get('packings/edit/{id}', ['as' => 'edit.packing', 'uses' => 'PackingsController@edit','action'=>'edit']);
                Route::put('packings/update/{id}', ['as' => 'update.packing', 'uses' => 'PackingsController@update','action'=>'edit']);
                Route::delete('packings/delete/{id}', ['as' => 'delete.packing', 'uses' => 'PackingsController@delete','action'=>'delete']);
            });

            //Packing Types
            Route::group(['module'=>'packing_type','icon'=>''], function() {
                Route::get('packing-types', ['as' => 'packing-types', 'uses' => 'PackingTypesController@index','action'=>'view']);
                Route::get('packing-types/create', ['as' => 'create.packing-type', 'uses' => 'PackingTypesController@create','action'=>'create']);
                Route::post('packing-types/save', ['as' => 'save.packing-type', 'uses' => 'PackingTypesController@save','action'=>'create']);
                Route::get('packing-types/edit/{id}', ['as' => 'edit.packing-type', 'uses' => 'PackingTypesController@edit','action'=>'edit']);
                Route::put('packing-types/update/{id}', ['as' => 'update.packing-type', 'uses' => 'PackingTypesController@update','action'=>'edit']);
                Route::delete('packing-types/delete/{id}', ['as' => 'delete.packing-type', 'uses' => 'PackingTypesController@delete','action'=>'delete']);
            });

            //Web Side Menu
            Route::group(['module'=>'web_side_menu','icon'=>'fa-bars'], function() {
                Route::get('web-side-menu', ['as' => 'web-side-menu', 'uses' => 'WebSideMenuController@index','action'=>'view']);
                Route::get('web-side-menu/data', ['as' => 'web-side-menu.data', 'uses' => 'WebSideMenuController@getData']);
                Route::get('web-side-menu/create', ['as' => 'create.web-side-menu', 'uses' => 'WebSideMenuController@create','action'=>'create']);
                Route::post('web-side-menu/save', ['as' => 'save.web-side-menu', 'uses' => 'WebSideMenuController@save','action'=>'create']);
                Route::get('web-side-menu/edit/{id}', ['as' => 'edit.web-side-menu', 'uses' => 'WebSideMenuController@edit','action'=>'edit']);
                Route::put('web-side-menu/update/{id}', ['as' => 'update.web-side-menu', 'uses' => 'WebSideMenuController@update','action'=>'edit']);
                Route::delete('web-side-menu/delete/{id}', ['as' => 'delete.web-side-menu', 'uses' => 'WebSideMenuController@delete','action'=>'delete']);
                Route::post('web-side-menu/update-sort-order', ['as' => 'update.web-side-menu.sort-order', 'uses' => 'WebSideMenuController@updateSortOrder']);
            });

            //SQL Import
            Route::group(['module'=>'sql_import','icon'=>'fa-database'], function() {
                Route::get('sql-import', ['as' => 'sql-import', 'uses' => 'SqlImportController@index','action'=>'view']);
                Route::post('sql-import/import', ['as' => 'sql-import.import', 'uses' => 'SqlImportController@import','action'=>'create']);
            });

            //Web Access
            Route::group(['module'=>'web_access','icon'=>'fa-lock'], function() {
                Route::get('web-access', ['as' => 'web-access', 'uses' => 'WebAccessController@index','action'=>'view']);
                Route::get('web-access/data', ['as' => 'web-access.data', 'uses' => 'WebAccessController@getData']);
                Route::get('web-access/create', ['as' => 'create.web-access', 'uses' => 'WebAccessController@create','action'=>'create']);
                Route::post('web-access/save', ['as' => 'save.web-access', 'uses' => 'WebAccessController@save','action'=>'create']);
                Route::get('web-access/edit/{id}', ['as' => 'edit.web-access', 'uses' => 'WebAccessController@edit','action'=>'edit']);
                Route::put('web-access/update/{id}', ['as' => 'update.web-access', 'uses' => 'WebAccessController@update','action'=>'edit']);
                Route::delete('web-access/delete/{id}', ['as' => 'delete.web-access', 'uses' => 'WebAccessController@delete','action'=>'delete']);
                Route::get('web-access/get-categories', ['as' => 'web-access.get-categories', 'uses' => 'WebAccessController@getCategoriesByRole']);
                Route::get('web-access/get-plan', ['as' => 'web-access.get-plan', 'uses' => 'WebAccessController@getPlanByRoleCategory']);
            });

            // Post a job (master)
            Route::group(['module' => 'post_a_job', 'icon' => 'fa-briefcase'], function () {
                Route::get('post-a-job', ['as' => 'post-a-job', 'uses' => 'PostedJobController@index', 'action' => 'view']);
                Route::get('post-a-job/create', ['as' => 'create.post-a-job', 'uses' => 'PostedJobController@create', 'action' => 'create']);
                Route::post('post-a-job/save', ['as' => 'save.post-a-job', 'uses' => 'PostedJobController@save', 'action' => 'create']);
                Route::get('post-a-job/edit/{id}', ['as' => 'edit.post-a-job', 'uses' => 'PostedJobController@edit', 'action' => 'edit']);
                Route::put('post-a-job/update/{id}', ['as' => 'update.post-a-job', 'uses' => 'PostedJobController@update', 'action' => 'edit']);
                Route::delete('post-a-job/delete/{id}', ['as' => 'delete.post-a-job', 'uses' => 'PostedJobController@delete', 'action' => 'delete']);
                Route::get('post-a-job/change-status/{id}/{status}', ['as' => 'post-a-job.change-status', 'uses' => 'PostedJobController@changeStatus', 'action' => 'edit']);
                Route::get('post-a-job/applications/{id?}', ['as' => 'post-a-job.applications', 'uses' => 'PostedJobController@applications', 'action' => 'view']);
            });

            // Role Category Map
            Route::get('role-category-map', ['as' => 'role-category-map.index', 'uses' => 'RoleCategoryMapController@index']);
            Route::post('role-category-map/save', ['as' => 'role-category-map.save', 'uses' => 'RoleCategoryMapController@save']);

            // Category master (categories mapped on Role Category Map)
            Route::group(['module' => 'category_master', 'icon' => 'fa-tags'], function () {
                Route::get('category-masters', ['as' => 'category-masters', 'uses' => 'CategoryController@index', 'action' => 'view']);
                Route::get('category-masters/create', ['as' => 'create.category-master', 'uses' => 'CategoryController@create', 'action' => 'create']);
                Route::post('category-masters/save', ['as' => 'save.category-master', 'uses' => 'CategoryController@save', 'action' => 'create']);
                Route::get('category-masters/edit/{id}', ['as' => 'edit.category-master', 'uses' => 'CategoryController@edit', 'action' => 'edit']);
                Route::put('category-masters/update/{id}', ['as' => 'update.category-master', 'uses' => 'CategoryController@update', 'action' => 'edit']);
                Route::delete('category-masters/delete/{id}', ['as' => 'delete.category-master', 'uses' => 'CategoryController@delete', 'action' => 'delete']);
                Route::get('category-masters/change-status/{id}', ['as' => 'category-master.change-status', 'uses' => 'CategoryController@changeStatus', 'action' => 'edit']);
            });

            // Avg Length Map
            Route::group(['module'=>'avg_length_map','icon'=>'fa-arrows-h'], function() {
                Route::get('avg-length-map', ['as' => 'avg-length-map', 'uses' => 'AvgLengthMapController@index', 'action' => 'view']);
                Route::get('avg-length-map/create', ['as' => 'create.avg-length-map', 'uses' => 'AvgLengthMapController@create', 'action' => 'create']);
                Route::post('avg-length-map/save', ['as' => 'save.avg-length-map', 'uses' => 'AvgLengthMapController@save', 'action' => 'create']);
                Route::get('avg-length-map/edit/{id}', ['as' => 'edit.avg-length-map', 'uses' => 'AvgLengthMapController@edit', 'action' => 'edit']);
                Route::put('avg-length-map/update/{id}', ['as' => 'update.avg-length-map', 'uses' => 'AvgLengthMapController@update', 'action' => 'edit']);
                Route::delete('avg-length-map/delete/{id}', ['as' => 'delete.avg-length-map', 'uses' => 'AvgLengthMapController@delete', 'action' => 'delete']);
            });

            // Quality Grade Map (quality + form → wand grades)
            Route::group(['module' => 'quality_grade_map', 'icon' => 'fa-random'], function () {
                Route::get('quality-grade-map', ['as' => 'quality-grade-map', 'uses' => 'QualityGradeMapController@index', 'action' => 'view']);
                Route::get('quality-grade-map/create', ['as' => 'create.quality-grade-map', 'uses' => 'QualityGradeMapController@create', 'action' => 'create']);
                Route::post('quality-grade-map/save', ['as' => 'save.quality-grade-map', 'uses' => 'QualityGradeMapController@save', 'action' => 'create']);
                Route::get('quality-grade-map/edit/{id}', ['as' => 'edit.quality-grade-map', 'uses' => 'QualityGradeMapController@edit', 'action' => 'edit']);
                Route::put('quality-grade-map/update/{id}', ['as' => 'update.quality-grade-map', 'uses' => 'QualityGradeMapController@update', 'action' => 'edit']);
                Route::delete('quality-grade-map/delete/{id}', ['as' => 'delete.quality-grade-map', 'uses' => 'QualityGradeMapController@delete', 'action' => 'delete']);
                Route::get('quality-grade-map/ajax/used-wands', ['as' => 'ajax.quality-grade-map.used-wands', 'uses' => 'QualityGradeMapController@usedWands', 'action' => 'view']);
            });


            // Vendor Flow — Spec For master
            Route::group(['module' => 'vendor_spec_for', 'icon' => 'fa-tags'], function () {
                Route::get('vendor-flow/spec-for', ['as' => 'vendor-spec-fors', 'uses' => 'VendorSpecForController@index', 'action' => 'view']);
                Route::get('vendor-flow/spec-for/create', ['as' => 'create.vendor-spec-for', 'uses' => 'VendorSpecForController@create', 'action' => 'create']);
                Route::post('vendor-flow/spec-for/save', ['as' => 'save.vendor-spec-for', 'uses' => 'VendorSpecForController@save', 'action' => 'create']);
                Route::get('vendor-flow/spec-for/edit/{id}', ['as' => 'edit.vendor-spec-for', 'uses' => 'VendorSpecForController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/spec-for/update/{id}', ['as' => 'update.vendor-spec-for', 'uses' => 'VendorSpecForController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/spec-for/delete/{id}', ['as' => 'delete.vendor-spec-for', 'uses' => 'VendorSpecForController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/spec-for/change-status/{id}', ['as' => 'vendor-spec-for.change-status', 'uses' => 'VendorSpecForController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Container Particulars master
            Route::group(['module' => 'vendor_container_particular', 'icon' => 'fa-cube'], function () {
                Route::get('vendor-flow/container-particulars', ['as' => 'vendor-container-particulars', 'uses' => 'VendorContainerParticularController@index', 'action' => 'view']);
                Route::get('vendor-flow/container-particulars/create', ['as' => 'create.vendor-container-particular', 'uses' => 'VendorContainerParticularController@create', 'action' => 'create']);
                Route::post('vendor-flow/container-particulars/save', ['as' => 'save.vendor-container-particular', 'uses' => 'VendorContainerParticularController@save', 'action' => 'create']);
                Route::get('vendor-flow/container-particulars/edit/{id}', ['as' => 'edit.vendor-container-particular', 'uses' => 'VendorContainerParticularController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/container-particulars/update/{id}', ['as' => 'update.vendor-container-particular', 'uses' => 'VendorContainerParticularController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/container-particulars/delete/{id}', ['as' => 'delete.vendor-container-particular', 'uses' => 'VendorContainerParticularController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/container-particulars/change-status/{id}', ['as' => 'vendor-container-particular.change-status', 'uses' => 'VendorContainerParticularController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Port Charges master
            Route::group(['module' => 'vendor_port_charge', 'icon' => 'fa-money'], function () {
                Route::get('vendor-flow/port-charges', ['as' => 'vendor-port-charges', 'uses' => 'VendorPortChargeController@index', 'action' => 'view']);
                Route::get('vendor-flow/port-charges/create', ['as' => 'create.vendor-port-charge', 'uses' => 'VendorPortChargeController@create', 'action' => 'create']);
                Route::post('vendor-flow/port-charges/save', ['as' => 'save.vendor-port-charge', 'uses' => 'VendorPortChargeController@save', 'action' => 'create']);
                Route::get('vendor-flow/port-charges/edit/{id}', ['as' => 'edit.vendor-port-charge', 'uses' => 'VendorPortChargeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/port-charges/update/{id}', ['as' => 'update.vendor-port-charge', 'uses' => 'VendorPortChargeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/port-charges/delete/{id}', ['as' => 'delete.vendor-port-charge', 'uses' => 'VendorPortChargeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/port-charges/change-status/{id}', ['as' => 'vendor-port-charge.change-status', 'uses' => 'VendorPortChargeController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — ICD Locations (clearing agent)
            Route::group(['module' => 'vendor_icd_location', 'icon' => 'fa-map-marker'], function () {
                Route::get('vendor-flow/icd-locations', ['as' => 'vendor-icd-locations', 'uses' => 'VendorIcdLocationController@index', 'action' => 'view']);
                Route::get('vendor-flow/icd-locations/create', ['as' => 'create.vendor-icd-location', 'uses' => 'VendorIcdLocationController@create', 'action' => 'create']);
                Route::post('vendor-flow/icd-locations/save', ['as' => 'save.vendor-icd-location', 'uses' => 'VendorIcdLocationController@save', 'action' => 'create']);
                Route::get('vendor-flow/icd-locations/edit/{id}', ['as' => 'edit.vendor-icd-location', 'uses' => 'VendorIcdLocationController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/icd-locations/update/{id}', ['as' => 'update.vendor-icd-location', 'uses' => 'VendorIcdLocationController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/icd-locations/delete/{id}', ['as' => 'delete.vendor-icd-location', 'uses' => 'VendorIcdLocationController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/icd-locations/change-status/{id}', ['as' => 'vendor-icd-location.change-status', 'uses' => 'VendorIcdLocationController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Indian Ports (clearing agent)
            Route::group(['module' => 'vendor_indian_port', 'icon' => 'fa-ship'], function () {
                Route::get('vendor-flow/indian-ports', ['as' => 'vendor-indian-ports', 'uses' => 'VendorIndianPortController@index', 'action' => 'view']);
                Route::get('vendor-flow/indian-ports/create', ['as' => 'create.vendor-indian-port', 'uses' => 'VendorIndianPortController@create', 'action' => 'create']);
                Route::post('vendor-flow/indian-ports/save', ['as' => 'save.vendor-indian-port', 'uses' => 'VendorIndianPortController@save', 'action' => 'create']);
                Route::get('vendor-flow/indian-ports/edit/{id}', ['as' => 'edit.vendor-indian-port', 'uses' => 'VendorIndianPortController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/indian-ports/update/{id}', ['as' => 'update.vendor-indian-port', 'uses' => 'VendorIndianPortController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/indian-ports/delete/{id}', ['as' => 'delete.vendor-indian-port', 'uses' => 'VendorIndianPortController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/indian-ports/change-status/{id}', ['as' => 'vendor-indian-port.change-status', 'uses' => 'VendorIndianPortController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Destination Regions
            Route::group(['module' => 'vendor_destination_region', 'icon' => 'fa-globe'], function () {
                Route::get('vendor-flow/destination-regions', ['as' => 'vendor-destination-regions', 'uses' => 'VendorDestinationRegionController@index', 'action' => 'view']);
                Route::get('vendor-flow/destination-regions/create', ['as' => 'create.vendor-destination-region', 'uses' => 'VendorDestinationRegionController@create', 'action' => 'create']);
                Route::post('vendor-flow/destination-regions/save', ['as' => 'save.vendor-destination-region', 'uses' => 'VendorDestinationRegionController@save', 'action' => 'create']);
                Route::get('vendor-flow/destination-regions/edit/{id}', ['as' => 'edit.vendor-destination-region', 'uses' => 'VendorDestinationRegionController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/destination-regions/update/{id}', ['as' => 'update.vendor-destination-region', 'uses' => 'VendorDestinationRegionController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/destination-regions/delete/{id}', ['as' => 'delete.vendor-destination-region', 'uses' => 'VendorDestinationRegionController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/destination-regions/change-status/{id}', ['as' => 'vendor-destination-region.change-status', 'uses' => 'VendorDestinationRegionController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Destination Countries
            Route::group(['module' => 'vendor_destination_country', 'icon' => 'fa-flag'], function () {
                Route::get('vendor-flow/destination-countries', ['as' => 'vendor-destination-countries', 'uses' => 'VendorDestinationCountryController@index', 'action' => 'view']);
                Route::get('vendor-flow/destination-countries/create', ['as' => 'create.vendor-destination-country', 'uses' => 'VendorDestinationCountryController@create', 'action' => 'create']);
                Route::post('vendor-flow/destination-countries/save', ['as' => 'save.vendor-destination-country', 'uses' => 'VendorDestinationCountryController@save', 'action' => 'create']);
                Route::get('vendor-flow/destination-countries/edit/{id}', ['as' => 'edit.vendor-destination-country', 'uses' => 'VendorDestinationCountryController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/destination-countries/update/{id}', ['as' => 'update.vendor-destination-country', 'uses' => 'VendorDestinationCountryController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/destination-countries/delete/{id}', ['as' => 'delete.vendor-destination-country', 'uses' => 'VendorDestinationCountryController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/destination-countries/change-status/{id}', ['as' => 'vendor-destination-country.change-status', 'uses' => 'VendorDestinationCountryController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Destination Ports (clearing agent)
            Route::group(['module' => 'vendor_destination_port', 'icon' => 'fa-globe'], function () {
                Route::get('vendor-flow/destination-ports', ['as' => 'vendor-destination-ports', 'uses' => 'VendorDestinationPortController@index', 'action' => 'view']);
                Route::get('vendor-flow/destination-ports/import', ['as' => 'import.vendor-destination-ports', 'uses' => 'VendorDestinationPortController@import', 'action' => 'create']);
                Route::post('vendor-flow/destination-ports/import', ['as' => 'import.save.vendor-destination-ports', 'uses' => 'VendorDestinationPortController@importSave', 'action' => 'create']);
                Route::get('vendor-flow/destination-ports/create', ['as' => 'create.vendor-destination-port', 'uses' => 'VendorDestinationPortController@create', 'action' => 'create']);
                Route::post('vendor-flow/destination-ports/save', ['as' => 'save.vendor-destination-port', 'uses' => 'VendorDestinationPortController@save', 'action' => 'create']);
                Route::get('vendor-flow/destination-ports/edit/{id}', ['as' => 'edit.vendor-destination-port', 'uses' => 'VendorDestinationPortController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/destination-ports/update/{id}', ['as' => 'update.vendor-destination-port', 'uses' => 'VendorDestinationPortController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/destination-ports/delete/{id}', ['as' => 'delete.vendor-destination-port', 'uses' => 'VendorDestinationPortController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/destination-ports/change-status/{id}', ['as' => 'vendor-destination-port.change-status', 'uses' => 'VendorDestinationPortController@changeStatus', 'action' => 'edit']);
            });

            // Service Providers / Clearing Agent — Port Type master (ICD / Sea Port)
            Route::group(['module' => 'vendor_port_type', 'icon' => 'fa-anchor'], function () {
                Route::get('vendor-flow/port-types', ['as' => 'vendor-port-types', 'uses' => 'VendorPortTypeController@index', 'action' => 'view']);
                Route::get('vendor-flow/port-types/create', ['as' => 'create.vendor-port-type', 'uses' => 'VendorPortTypeController@create', 'action' => 'create']);
                Route::post('vendor-flow/port-types/save', ['as' => 'save.vendor-port-type', 'uses' => 'VendorPortTypeController@save', 'action' => 'create']);
                Route::get('vendor-flow/port-types/edit/{id}', ['as' => 'edit.vendor-port-type', 'uses' => 'VendorPortTypeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/port-types/update/{id}', ['as' => 'update.vendor-port-type', 'uses' => 'VendorPortTypeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/port-types/delete/{id}', ['as' => 'delete.vendor-port-type', 'uses' => 'VendorPortTypeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/port-types/change-status/{id}', ['as' => 'vendor-port-type.change-status', 'uses' => 'VendorPortTypeController@changeStatus', 'action' => 'edit']);
            });

            // Service Providers / Clearing Agent — Container Size master
            Route::group(['module' => 'vendor_container_size', 'icon' => 'fa-arrows-h'], function () {
                Route::get('vendor-flow/container-sizes', ['as' => 'vendor-container-sizes', 'uses' => 'VendorContainerSizeController@index', 'action' => 'view']);
                Route::get('vendor-flow/container-sizes/create', ['as' => 'create.vendor-container-size', 'uses' => 'VendorContainerSizeController@create', 'action' => 'create']);
                Route::post('vendor-flow/container-sizes/save', ['as' => 'save.vendor-container-size', 'uses' => 'VendorContainerSizeController@save', 'action' => 'create']);
                Route::get('vendor-flow/container-sizes/edit/{id}', ['as' => 'edit.vendor-container-size', 'uses' => 'VendorContainerSizeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/container-sizes/update/{id}', ['as' => 'update.vendor-container-size', 'uses' => 'VendorContainerSizeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/container-sizes/delete/{id}', ['as' => 'delete.vendor-container-size', 'uses' => 'VendorContainerSizeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/container-sizes/change-status/{id}', ['as' => 'vendor-container-size.change-status', 'uses' => 'VendorContainerSizeController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Currency master (create + active/inactive only)
            Route::group(['module' => 'vendor_currency', 'icon' => 'fa-money'], function () {
                Route::get('vendor-flow/currencies', ['as' => 'vendor-currencies', 'uses' => 'VendorCurrencyController@index', 'action' => 'view']);
                Route::get('vendor-flow/currencies/create', ['as' => 'create.vendor-currency', 'uses' => 'VendorCurrencyController@create', 'action' => 'create']);
                Route::post('vendor-flow/currencies/save', ['as' => 'save.vendor-currency', 'uses' => 'VendorCurrencyController@save', 'action' => 'create']);
                Route::get('vendor-flow/currencies/change-status/{id}', ['as' => 'vendor-currency.change-status', 'uses' => 'VendorCurrencyController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Forwarder Charge Titles
            Route::group(['module' => 'vendor_forwarder_charge_title', 'icon' => 'fa-list'], function () {
                Route::get('vendor-flow/forwarder-charge-titles', ['as' => 'vendor-forwarder-charge-titles', 'uses' => 'VendorForwarderChargeTitleController@index', 'action' => 'view']);
                Route::get('vendor-flow/forwarder-charge-titles/create', ['as' => 'create.vendor-forwarder-charge-title', 'uses' => 'VendorForwarderChargeTitleController@create', 'action' => 'create']);
                Route::post('vendor-flow/forwarder-charge-titles/save', ['as' => 'save.vendor-forwarder-charge-title', 'uses' => 'VendorForwarderChargeTitleController@save', 'action' => 'create']);
                Route::get('vendor-flow/forwarder-charge-titles/edit/{id}', ['as' => 'edit.vendor-forwarder-charge-title', 'uses' => 'VendorForwarderChargeTitleController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/forwarder-charge-titles/update/{id}', ['as' => 'update.vendor-forwarder-charge-title', 'uses' => 'VendorForwarderChargeTitleController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/forwarder-charge-titles/delete/{id}', ['as' => 'delete.vendor-forwarder-charge-title', 'uses' => 'VendorForwarderChargeTitleController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/forwarder-charge-titles/change-status/{id}', ['as' => 'vendor-forwarder-charge-title.change-status', 'uses' => 'VendorForwarderChargeTitleController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Carton Type master
            Route::group(['module' => 'cartoon_type', 'icon' => 'fa-square-o'], function () {
                Route::get('vendor-flow/cartoon-types', ['as' => 'cartoon-types', 'uses' => 'CartoonTypeController@index', 'action' => 'view']);
                Route::get('vendor-flow/cartoon-types/create', ['as' => 'create.cartoon-type', 'uses' => 'CartoonTypeController@create', 'action' => 'create']);
                Route::post('vendor-flow/cartoon-types/save', ['as' => 'save.cartoon-type', 'uses' => 'CartoonTypeController@save', 'action' => 'create']);
                Route::get('vendor-flow/cartoon-types/edit/{id}', ['as' => 'edit.cartoon-type', 'uses' => 'CartoonTypeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/cartoon-types/update/{id}', ['as' => 'update.cartoon-type', 'uses' => 'CartoonTypeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/cartoon-types/delete/{id}', ['as' => 'delete.cartoon-type', 'uses' => 'CartoonTypeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/cartoon-types/change-status/{id}', ['as' => 'cartoon-type.change-status', 'uses' => 'CartoonTypeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/cartoon-types/update-order', ['as' => 'update.order.cartoon-type', 'uses' => 'CartoonTypeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Cylinder Type master
            Route::group(['module' => 'cylinder_type', 'icon' => 'fa-circle-o'], function () {
                Route::get('vendor-flow/cylinder-types', ['as' => 'cylinder-types', 'uses' => 'CylinderTypeController@index', 'action' => 'view']);
                Route::get('vendor-flow/cylinder-types/create', ['as' => 'create.cylinder-type', 'uses' => 'CylinderTypeController@create', 'action' => 'create']);
                Route::post('vendor-flow/cylinder-types/save', ['as' => 'save.cylinder-type', 'uses' => 'CylinderTypeController@save', 'action' => 'create']);
                Route::get('vendor-flow/cylinder-types/edit/{id}', ['as' => 'edit.cylinder-type', 'uses' => 'CylinderTypeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/cylinder-types/update/{id}', ['as' => 'update.cylinder-type', 'uses' => 'CylinderTypeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/cylinder-types/delete/{id}', ['as' => 'delete.cylinder-type', 'uses' => 'CylinderTypeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/cylinder-types/change-status/{id}', ['as' => 'cylinder-type.change-status', 'uses' => 'CylinderTypeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/cylinder-types/update-order', ['as' => 'update.order.cylinder-type', 'uses' => 'CylinderTypeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Bag Type master (vendor_packing_types)
            Route::group(['module' => 'bag_type', 'icon' => 'fa-shopping-bag'], function () {
                Route::get('vendor-flow/bag-types', ['as' => 'vendor-packing-types', 'uses' => 'VendorPackingTypeController@index', 'action' => 'view']);
                Route::get('vendor-flow/bag-types/create', ['as' => 'create.vendor-packing-type', 'uses' => 'VendorPackingTypeController@create', 'action' => 'create']);
                Route::post('vendor-flow/bag-types/save', ['as' => 'save.vendor-packing-type', 'uses' => 'VendorPackingTypeController@save', 'action' => 'create']);
                Route::get('vendor-flow/bag-types/edit/{id}', ['as' => 'edit.vendor-packing-type', 'uses' => 'VendorPackingTypeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/bag-types/update/{id}', ['as' => 'update.vendor-packing-type', 'uses' => 'VendorPackingTypeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/bag-types/delete/{id}', ['as' => 'delete.vendor-packing-type', 'uses' => 'VendorPackingTypeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/bag-types/change-status/{id}', ['as' => 'vendor-packing-type.change-status', 'uses' => 'VendorPackingTypeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/bag-types/update-order', ['as' => 'update.order.vendor-packing-type', 'uses' => 'VendorPackingTypeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Bag Size master
            Route::group(['module' => 'bag_size', 'icon' => 'fa-shopping-bag'], function () {
                Route::get('vendor-flow/bag-sizes', ['as' => 'bag-sizes', 'uses' => 'BagSizeController@index', 'action' => 'view']);
                Route::get('vendor-flow/bag-sizes/create', ['as' => 'create.bag-size', 'uses' => 'BagSizeController@create', 'action' => 'create']);
                Route::post('vendor-flow/bag-sizes/save', ['as' => 'save.bag-size', 'uses' => 'BagSizeController@save', 'action' => 'create']);
                Route::get('vendor-flow/bag-sizes/edit/{id}', ['as' => 'edit.bag-size', 'uses' => 'BagSizeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/bag-sizes/update/{id}', ['as' => 'update.bag-size', 'uses' => 'BagSizeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/bag-sizes/delete/{id}', ['as' => 'delete.bag-size', 'uses' => 'BagSizeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/bag-sizes/change-status/{id}', ['as' => 'bag-size.change-status', 'uses' => 'BagSizeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/bag-sizes/update-order', ['as' => 'update.order.bag-size', 'uses' => 'BagSizeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Carton Size master
            Route::group(['module' => 'carton_size', 'icon' => 'fa-archive'], function () {
                Route::get('vendor-flow/carton-sizes', ['as' => 'carton-sizes', 'uses' => 'CartonSizeController@index', 'action' => 'view']);
                Route::get('vendor-flow/carton-sizes/create', ['as' => 'create.carton-size', 'uses' => 'CartonSizeController@create', 'action' => 'create']);
                Route::post('vendor-flow/carton-sizes/save', ['as' => 'save.carton-size', 'uses' => 'CartonSizeController@save', 'action' => 'create']);
                Route::get('vendor-flow/carton-sizes/edit/{id}', ['as' => 'edit.carton-size', 'uses' => 'CartonSizeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/carton-sizes/update/{id}', ['as' => 'update.carton-size', 'uses' => 'CartonSizeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/carton-sizes/delete/{id}', ['as' => 'delete.carton-size', 'uses' => 'CartonSizeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/carton-sizes/change-status/{id}', ['as' => 'carton-size.change-status', 'uses' => 'CartonSizeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/carton-sizes/update-order', ['as' => 'update.order.carton-size', 'uses' => 'CartonSizeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Cylinder Size master
            Route::group(['module' => 'cylinder_size', 'icon' => 'fa-database'], function () {
                Route::get('vendor-flow/cylinder-sizes', ['as' => 'cylinder-sizes', 'uses' => 'CylinderSizeController@index', 'action' => 'view']);
                Route::get('vendor-flow/cylinder-sizes/create', ['as' => 'create.cylinder-size', 'uses' => 'CylinderSizeController@create', 'action' => 'create']);
                Route::post('vendor-flow/cylinder-sizes/save', ['as' => 'save.cylinder-size', 'uses' => 'CylinderSizeController@save', 'action' => 'create']);
                Route::get('vendor-flow/cylinder-sizes/edit/{id}', ['as' => 'edit.cylinder-size', 'uses' => 'CylinderSizeController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/cylinder-sizes/update/{id}', ['as' => 'update.cylinder-size', 'uses' => 'CylinderSizeController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/cylinder-sizes/delete/{id}', ['as' => 'delete.cylinder-size', 'uses' => 'CylinderSizeController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/cylinder-sizes/change-status/{id}', ['as' => 'cylinder-size.change-status', 'uses' => 'CylinderSizeController@changeStatus', 'action' => 'edit']);
                Route::post('vendor-flow/cylinder-sizes/update-order', ['as' => 'update.order.cylinder-size', 'uses' => 'CylinderSizeController@updateOrder', 'action' => 'edit']);
            });

            // Vendor Flow — Lab Equipment master
            Route::group(['module' => 'lab_equipment', 'icon' => 'fa-flask'], function () {
                Route::get('vendor-flow/lab-equipments', ['as' => 'lab-equipments', 'uses' => 'LabEquipmentController@index', 'action' => 'view']);
                Route::get('vendor-flow/lab-equipments/create', ['as' => 'create.lab-equipment', 'uses' => 'LabEquipmentController@create', 'action' => 'create']);
                Route::post('vendor-flow/lab-equipments/save', ['as' => 'save.lab-equipment', 'uses' => 'LabEquipmentController@save', 'action' => 'create']);
                Route::get('vendor-flow/lab-equipments/edit/{id}', ['as' => 'edit.lab-equipment', 'uses' => 'LabEquipmentController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/lab-equipments/update/{id}', ['as' => 'update.lab-equipment', 'uses' => 'LabEquipmentController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/lab-equipments/delete/{id}', ['as' => 'delete.lab-equipment', 'uses' => 'LabEquipmentController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/lab-equipments/change-status/{id}', ['as' => 'lab-equipment.change-status', 'uses' => 'LabEquipmentController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Machinery Equipment master
            Route::group(['module' => 'machinery_equipment', 'icon' => 'fa-cogs'], function () {
                Route::get('vendor-flow/machinery-equipments', ['as' => 'machinery-equipments', 'uses' => 'MachineryEquipmentController@index', 'action' => 'view']);
                Route::get('vendor-flow/machinery-equipments/create', ['as' => 'create.machinery-equipment', 'uses' => 'MachineryEquipmentController@create', 'action' => 'create']);
                Route::post('vendor-flow/machinery-equipments/save', ['as' => 'save.machinery-equipment', 'uses' => 'MachineryEquipmentController@save', 'action' => 'create']);
                Route::get('vendor-flow/machinery-equipments/edit/{id}', ['as' => 'edit.machinery-equipment', 'uses' => 'MachineryEquipmentController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/machinery-equipments/update/{id}', ['as' => 'update.machinery-equipment', 'uses' => 'MachineryEquipmentController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/machinery-equipments/delete/{id}', ['as' => 'delete.machinery-equipment', 'uses' => 'MachineryEquipmentController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/machinery-equipments/change-status/{id}', ['as' => 'machinery-equipment.change-status', 'uses' => 'MachineryEquipmentController@changeStatus', 'action' => 'edit']);
            });

            // Vendor Flow — Specification master
            Route::group(['module' => 'vendor_specification', 'icon' => 'fa-list-alt'], function () {
                Route::get('vendor-flow/specifications', ['as' => 'vendor-specifications', 'uses' => 'VendorSpecificationController@index', 'action' => 'view']);
                Route::get('vendor-flow/specifications/create', ['as' => 'create.vendor-specification', 'uses' => 'VendorSpecificationController@create', 'action' => 'create']);
                Route::post('vendor-flow/specifications/save', ['as' => 'save.vendor-specification', 'uses' => 'VendorSpecificationController@save', 'action' => 'create']);
                Route::get('vendor-flow/specifications/edit/{id}', ['as' => 'edit.vendor-specification', 'uses' => 'VendorSpecificationController@edit', 'action' => 'edit']);
                Route::put('vendor-flow/specifications/update/{id}', ['as' => 'update.vendor-specification', 'uses' => 'VendorSpecificationController@update', 'action' => 'edit']);
                Route::delete('vendor-flow/specifications/delete/{id}', ['as' => 'delete.vendor-specification', 'uses' => 'VendorSpecificationController@delete', 'action' => 'delete']);
                Route::get('vendor-flow/specifications/change-status/{id}', ['as' => 'vendor-specification.change-status', 'uses' => 'VendorSpecificationController@changeStatus', 'action' => 'edit']);
            });

            // Domestic Vendor — Country master
            Route::group(['module' => 'domestic_vendor_country', 'icon' => 'fa-flag'], function () {
                Route::get('domestic-vendor/countries', ['as' => 'domestic-vendor-countries', 'uses' => 'DomesticVendorCountryController@index', 'action' => 'view']);
                Route::get('domestic-vendor/countries/create', ['as' => 'create.domestic-vendor-country', 'uses' => 'DomesticVendorCountryController@create', 'action' => 'create']);
                Route::post('domestic-vendor/countries/save', ['as' => 'save.domestic-vendor-country', 'uses' => 'DomesticVendorCountryController@save', 'action' => 'create']);
                Route::get('domestic-vendor/countries/edit/{id}', ['as' => 'edit.domestic-vendor-country', 'uses' => 'DomesticVendorCountryController@edit', 'action' => 'edit']);
                Route::put('domestic-vendor/countries/update/{id}', ['as' => 'update.domestic-vendor-country', 'uses' => 'DomesticVendorCountryController@update', 'action' => 'edit']);
                Route::delete('domestic-vendor/countries/delete/{id}', ['as' => 'delete.domestic-vendor-country', 'uses' => 'DomesticVendorCountryController@delete', 'action' => 'delete']);
                Route::get('domestic-vendor/countries/change-status/{id}', ['as' => 'domestic-vendor-country.change-status', 'uses' => 'DomesticVendorCountryController@changeStatus', 'action' => 'edit']);
            });

            // Domestic Vendor — State master
            Route::group(['module' => 'domestic_vendor_state', 'icon' => 'fa-map'], function () {
                Route::get('domestic-vendor/states', ['as' => 'domestic-vendor-states', 'uses' => 'DomesticVendorStateController@index', 'action' => 'view']);
                Route::get('domestic-vendor/states/create', ['as' => 'create.domestic-vendor-state', 'uses' => 'DomesticVendorStateController@create', 'action' => 'create']);
                Route::post('domestic-vendor/states/save', ['as' => 'save.domestic-vendor-state', 'uses' => 'DomesticVendorStateController@save', 'action' => 'create']);
                Route::get('domestic-vendor/states/edit/{id}', ['as' => 'edit.domestic-vendor-state', 'uses' => 'DomesticVendorStateController@edit', 'action' => 'edit']);
                Route::put('domestic-vendor/states/update/{id}', ['as' => 'update.domestic-vendor-state', 'uses' => 'DomesticVendorStateController@update', 'action' => 'edit']);
                Route::delete('domestic-vendor/states/delete/{id}', ['as' => 'delete.domestic-vendor-state', 'uses' => 'DomesticVendorStateController@delete', 'action' => 'delete']);
                Route::get('domestic-vendor/states/change-status/{id}', ['as' => 'domestic-vendor-state.change-status', 'uses' => 'DomesticVendorStateController@changeStatus', 'action' => 'edit']);
            });

            // Domestic Vendor — City master
            Route::group(['module' => 'domestic_vendor_city', 'icon' => 'fa-building'], function () {
                Route::get('domestic-vendor/cities', ['as' => 'domestic-vendor-cities', 'uses' => 'DomesticVendorCityController@index', 'action' => 'view']);
                Route::get('domestic-vendor/cities/create', ['as' => 'create.domestic-vendor-city', 'uses' => 'DomesticVendorCityController@create', 'action' => 'create']);
                Route::post('domestic-vendor/cities/save', ['as' => 'save.domestic-vendor-city', 'uses' => 'DomesticVendorCityController@save', 'action' => 'create']);
                Route::get('domestic-vendor/cities/edit/{id}', ['as' => 'edit.domestic-vendor-city', 'uses' => 'DomesticVendorCityController@edit', 'action' => 'edit']);
                Route::put('domestic-vendor/cities/update/{id}', ['as' => 'update.domestic-vendor-city', 'uses' => 'DomesticVendorCityController@update', 'action' => 'edit']);
                Route::delete('domestic-vendor/cities/delete/{id}', ['as' => 'delete.domestic-vendor-city', 'uses' => 'DomesticVendorCityController@delete', 'action' => 'delete']);
                Route::get('domestic-vendor/cities/change-status/{id}', ['as' => 'domestic-vendor-city.change-status', 'uses' => 'DomesticVendorCityController@changeStatus', 'action' => 'edit']);
            });

            // Domestic Vendor — Destination master
            Route::group(['module' => 'domestic_vendor_destination', 'icon' => 'fa-map-marker'], function () {
                Route::get('domestic-vendor/destinations', ['as' => 'domestic-vendor-destinations', 'uses' => 'DomesticVendorDestinationController@index', 'action' => 'view']);
                Route::get('domestic-vendor/destinations/create', ['as' => 'create.domestic-vendor-destination', 'uses' => 'DomesticVendorDestinationController@create', 'action' => 'create']);
                Route::post('domestic-vendor/destinations/save', ['as' => 'save.domestic-vendor-destination', 'uses' => 'DomesticVendorDestinationController@save', 'action' => 'create']);
                Route::get('domestic-vendor/destinations/edit/{id}', ['as' => 'edit.domestic-vendor-destination', 'uses' => 'DomesticVendorDestinationController@edit', 'action' => 'edit']);
                Route::put('domestic-vendor/destinations/update/{id}', ['as' => 'update.domestic-vendor-destination', 'uses' => 'DomesticVendorDestinationController@update', 'action' => 'edit']);
                Route::delete('domestic-vendor/destinations/delete/{id}', ['as' => 'delete.domestic-vendor-destination', 'uses' => 'DomesticVendorDestinationController@delete', 'action' => 'delete']);
                Route::get('domestic-vendor/destinations/change-status/{id}', ['as' => 'domestic-vendor-destination.change-status', 'uses' => 'DomesticVendorDestinationController@changeStatus', 'action' => 'edit']);
            });

            // Domestic Vendor — Truck Size (per MT)
            Route::group(['module' => 'domestic_vendor_truck_size', 'icon' => 'fa-truck'], function () {
                Route::get('domestic-vendor/truck-sizes', ['as' => 'domestic-vendor-truck-sizes', 'uses' => 'DomesticVendorTruckSizeController@index', 'action' => 'view']);
                Route::get('domestic-vendor/truck-sizes/create', ['as' => 'create.domestic-vendor-truck-size', 'uses' => 'DomesticVendorTruckSizeController@create', 'action' => 'create']);
                Route::post('domestic-vendor/truck-sizes/save', ['as' => 'save.domestic-vendor-truck-size', 'uses' => 'DomesticVendorTruckSizeController@save', 'action' => 'create']);
                Route::get('domestic-vendor/truck-sizes/edit/{id}', ['as' => 'edit.domestic-vendor-truck-size', 'uses' => 'DomesticVendorTruckSizeController@edit', 'action' => 'edit']);
                Route::put('domestic-vendor/truck-sizes/update/{id}', ['as' => 'update.domestic-vendor-truck-size', 'uses' => 'DomesticVendorTruckSizeController@update', 'action' => 'edit']);
                Route::delete('domestic-vendor/truck-sizes/delete/{id}', ['as' => 'delete.domestic-vendor-truck-size', 'uses' => 'DomesticVendorTruckSizeController@delete', 'action' => 'delete']);
                Route::get('domestic-vendor/truck-sizes/change-status/{id}', ['as' => 'domestic-vendor-truck-size.change-status', 'uses' => 'DomesticVendorTruckSizeController@changeStatus', 'action' => 'edit']);
            });

            // Rice Form Parent–Child Map (for interested module)
            Route::group(['module'=>'rice_form_parent_map','icon'=>'fa-code-fork'], function() {
                Route::get('rice-form-parent-map', ['as' => 'rice-form-parent-map', 'uses' => 'RiceFormParentMapController@index', 'action' => 'view']);
                Route::get('rice-form-parent-map/create', ['as' => 'create.rice-form-parent-map', 'uses' => 'RiceFormParentMapController@create', 'action' => 'create']);
                Route::post('rice-form-parent-map/save', ['as' => 'save.rice-form-parent-map', 'uses' => 'RiceFormParentMapController@save', 'action' => 'create']);
                Route::get('rice-form-parent-map/edit/{id}', ['as' => 'edit.rice-form-parent-map', 'uses' => 'RiceFormParentMapController@edit', 'action' => 'edit']);
                Route::put('rice-form-parent-map/update/{id}', ['as' => 'update.rice-form-parent-map', 'uses' => 'RiceFormParentMapController@update', 'action' => 'edit']);
                Route::delete('rice-form-parent-map/delete/{id}', ['as' => 'delete.rice-form-parent-map', 'uses' => 'RiceFormParentMapController@delete', 'action' => 'delete']);
            });

            // Rice Form Map
            Route::group(['module'=>'rice_form_map','icon'=>'fa-sitemap'], function() {
                Route::get('rice-form-map', ['as' => 'rice-form-map', 'uses' => 'WebRiceFormMapController@index','action'=>'view']);
                Route::get('rice-form-map/create', ['as' => 'create.rice-form-map', 'uses' => 'WebRiceFormMapController@create','action'=>'create']);
                Route::post('rice-form-map/save', ['as' => 'save.rice-form-map', 'uses' => 'WebRiceFormMapController@save','action'=>'create']);
                Route::get('rice-form-map/edit/{id}', ['as' => 'edit.rice-form-map', 'uses' => 'WebRiceFormMapController@edit','action'=>'edit']);
                Route::put('rice-form-map/update/{id}', ['as' => 'update.rice-form-map', 'uses' => 'WebRiceFormMapController@update','action'=>'edit']);
                Route::delete('rice-form-map/delete/{id}', ['as' => 'delete.rice-form-map', 'uses' => 'WebRiceFormMapController@delete','action'=>'delete']);
                Route::get('rice-form-map/ajax/rice-names/{type}', ['as' => 'ajax.rice-form-map.rice-names', 'uses' => 'WebRiceFormMapController@getRiceNamesByType']);
                Route::get('rice-form-map/ajax/forms/{type}', ['as' => 'ajax.rice-form-map.forms', 'uses' => 'WebRiceFormMapController@getFormsByType']);
                Route::get('rice-form-map/ajax/wands/{riceNameId}', ['as' => 'ajax.rice-form-map.wands', 'uses' => 'WebRiceFormMapController@getWandsByRiceName']);
            });

            // User interests (web portal users + user_interested_map_table)
            Route::get('user-interests', ['as' => 'user-interests', 'uses' => 'UserInterestsController@index']);
            Route::get('user-interests/ajax/forms', ['as' => 'user-interests.ajax.forms', 'uses' => 'UserInterestsController@ajaxFormsByRiceName']);
            Route::get('user-interests/ajax/wands', ['as' => 'user-interests.ajax.wands', 'uses' => 'UserInterestsController@ajaxWandsByRiceForm']);

            //Sample Registers
            Route::group(['module'=>'sample_register','icon'=>'fa-database'], function() {
                Route::get('sample-registers', ['as' => 'sample-registers', 'uses' => 'SampleRegistersController@index','action'=>'view']);
                Route::get('sample-registers/create/{sample?}', ['as' => 'create.sample-register', 'uses' => 'SampleRegistersController@create','action'=>'create']);
                Route::post('sample-registers/save', ['as' => 'save.sample-register', 'uses' => 'SampleRegistersController@save','action'=>'create']);
                Route::get('sample-registers/edit/{id}', ['as' => 'edit.sample-register', 'uses' => 'SampleRegistersController@edit','action'=>'edit']);
                Route::put('sample-registers/update/{id}', ['as' => 'update.sample-register', 'uses' => 'SampleRegistersController@update','action'=>'edit']);
                Route::delete('sample-registers/delete/{id}', ['as' => 'delete.sample-register', 'uses' => 'SampleRegistersController@delete','action'=>'delete']);
            });

            //Sample Outwards
            Route::group(['module'=>'sample_outward','icon'=>'fa-shopping-basket'], function() {
                Route::get('sample-outwards', ['as' => 'sample-outwards', 'uses' => 'SampleOutwardsController@index','action'=>'view']);
                Route::get('sample-outwards/create', ['as' => 'create.sample-outward', 'uses' => 'SampleOutwardsController@create','action'=>'create']);
                Route::post('sample-outwards/save', ['as' => 'save.sample-outward', 'uses' => 'SampleOutwardsController@save','action'=>'create']);
                Route::get('sample-outwards/edit/{id}', ['as' => 'edit.sample-outward', 'uses' => 'SampleOutwardsController@edit','action'=>'edit']);
                Route::put('sample-outwards/update/{id}', ['as' => 'update.sample-outward', 'uses' => 'SampleOutwardsController@update','action'=>'edit']);
                Route::delete('sample-outwards/delete/{id}', ['as' => 'delete.sample-outward', 'uses' => 'SampleOutwardsController@delete','action'=>'delete']);
            });

            //Cooking Report
            Route::group(['module'=>'cooking_report','icon'=>'fa-address-book-o'], function() {
                Route::get('cooking/reports', ['as' => 'cooking-reports', 'uses' => 'CookingController@index','action'=>'view']);
                Route::get('cooking/reports/create', ['as' => 'create.cooking-report', 'uses' => 'CookingController@create','action'=>'create']);
                Route::post('cooking/reports/save', ['as' => 'save.cooking-report', 'uses' => 'CookingController@save','action'=>'create']);
                Route::get('cooking/reports/edit/{id}', ['as' => 'edit.cooking-report', 'uses' => 'CookingController@edit','action'=>'edit']);
                Route::put('cooking/reports/update/{id}', ['as' => 'update.cooking-report', 'uses' => 'CookingController@update','action'=>'edit']);
                Route::delete('cooking/reports/delete/{id}', ['as' => 'delete.cooking-report', 'uses' => 'CookingController@delete','action'=>'delete']);
            });

            //Loading Report
            Route::get('loading/reports', ['as'=>'loading-reports','uses'=>'LoadingReportController@index']);
            Route::get('loading/reports/create',['as'=>'create.loading-report','uses'=>'LoadingReportController@create']);
            Route::post('loading/reports/save',['as'=>'save.loading-report','uses'=>'LoadingReportController@save']);
            Route::get('loading/reports/edit/{id}',['as'=>'edit.loading-report','uses'=>'LoadingReportController@edit']);
            Route::put('loading/reports/update/{id}',['as'=>'update.loading-report','uses'=>'LoadingReportController@update']);
            Route::delete('loading/reports/delete/{id}',['as'=>'delete.loading-report','uses'=>'LoadingReportController@delete']);

            // Live Prices Report
            Route::get('reports/live-prices', [\App\Http\Controllers\ReportController::class, 'livePrices'])->name('reports.live-prices');

            //Sample Lab Report
            Route::group(['module'=>'sample_analysis_report','icon'=>'fa-flask'], function() {
                Route::get('sample-lab/reports', ['as' => 'sample-lab-reports', 'uses' => 'SampleLabReportController@index','action'=>'view']);
                Route::get('sample-lab/reports/create', ['as' => 'create.sample-lab-report', 'uses' => 'SampleLabReportController@create','action'=>'create']);
                Route::post('sample-lab/reports/save', ['as' => 'save.sample-lab-report', 'uses' => 'SampleLabReportController@save','action'=>'create']);
                Route::get('sample-lab/reports/edit/{id}', ['as' => 'edit.sample-lab-report', 'uses' => 'SampleLabReportController@edit','action'=>'edit']);
                Route::put('sample-lab/reports/update/{id}', ['as' => 'update.sample-lab-report', 'uses' => 'SampleLabReportController@update','action'=>'edit']);
                Route::delete('sample-lab/reports/delete/{id}', ['as' => 'delete.sample-lab-report', 'uses' => 'SampleLabReportController@delete','action'=>'delete']);
            });

            //Deals
            Route::group(['module'=>'deals','icon'=>'fa-thumbs-up'], function() {
                Route::get('deals', ['as' => 'deals', 'uses' => 'DealsController@index','action'=>'view']);
                Route::get('deals/create', ['as' => 'deals.create', 'uses' => 'DealsController@create','action'=>'create']);
                Route::post('deals/save', ['as' => 'deals.save', 'uses' => 'DealsController@save','action'=>'create']);
                Route::get('deals/edit/{id}', ['as' => 'deals.edit', 'uses' => 'DealsController@edit','action'=>'edit']);
                Route::put('deals/update/{id}', ['as' => 'deals.update', 'uses' => 'DealsController@update','action'=>'edit']);
                Route::delete('deals/delete/{id}', ['as' => 'deals.delete', 'uses' => 'DealsController@delete','action'=>'delete']);
            });

            //Deal Lab Report
            Route::group(['module'=>'deal_lab_report','icon'=>'fa-handshake-o'], function() {
                Route::get('deal-lab/reports', ['as' => 'deal-lab-reports', 'uses' => 'DealLabReportController@index','action'=>'view']);
                Route::get('deal-lab/reports/create', ['as' => 'create.deal-lab-report', 'uses' => 'DealLabReportController@create','action'=>'create']);
                Route::post('deal-lab/reports/save', ['as' => 'save.deal-lab-report', 'uses' => 'DealLabReportController@save','action'=>'create']);
                Route::get('deal-lab/reports/edit/{id}', ['as' => 'edit.deal-lab-report', 'uses' => 'DealLabReportController@edit','action'=>'edit']);
                Route::put('deal-lab/reports/update/{id}', ['as' => 'update.deal-lab-report', 'uses' => 'DealLabReportController@update','action'=>'edit']);
                Route::delete('deal-lab/reports/delete/{id}', ['as' => 'delete.deal-lab-report', 'uses' => 'DealLabReportController@delete','action'=>'delete']);
            });

            //Offers
            Route::group(['module'=>'offers','icon'=>'fa-thumbs-o-up'], function() {
                Route::get('offers', ['as' => 'offers', 'uses' => 'OffersController@index','action'=>'view']);
                Route::get('offers/create', ['as' => 'create.offer', 'uses' => 'OffersController@create','action'=>'create']);
                Route::post('offers/save', ['as' => 'save.offer', 'uses' => 'OffersController@save','action'=>'create']);
                Route::get('offers/edit/{id}', ['as' => 'edit.offer', 'uses' => 'OffersController@edit','action'=>'edit']);
                Route::put('offers/update/{id}', ['as' => 'update.offer', 'uses' => 'OffersController@update','action'=>'edit']);
                Route::delete('offers/delete/{id}', ['as' => 'delete.offer', 'uses' => 'OffersController@delete','action'=>'delete']);
            });

            //Documents
            Route::group(['module'=>'documents','icon'=>'fa-file-text'], function() {
                Route::get('documents', ['as' => 'documents', 'uses' => 'DocumentsController@index','action'=>'view']);
                Route::get('documents/create', ['as' => 'create.document', 'uses' => 'DocumentsController@create','action'=>'create']);
                Route::post('documents/save', ['as' => 'save.document', 'uses' => 'DocumentsController@save','action'=>'create']);
                Route::get('documents/edit/{id}', ['as' => 'edit.document', 'uses' => 'DocumentsController@edit','action'=>'edit']);
                Route::put('documents/update/{id}', ['as' => 'update.document', 'uses' => 'DocumentsController@update','action'=>'edit']);
                Route::delete('documents/delete/{id}', ['as' => 'delete.document', 'uses' => 'DocumentsController@delete','action'=>'delete']);
            });

            //Payment Reminders
            Route::group(['module'=>'payment_reminders','icon'=>'fa-bell-o'], function() {
                Route::get('reminders', ['as' => 'payment_reminders', 'uses' => 'PaymentReminderController@index','action'=>'view']);
                Route::get('reminders/create', ['as' => 'create.reminder', 'uses' => 'PaymentReminderController@create','action'=>'create']);
                Route::post('reminders/save', ['as' => 'save.reminder', 'uses' => 'PaymentReminderController@save','action'=>'create']);
                Route::get('reminders/edit/{id}', ['as' => 'edit.reminder', 'uses' => 'PaymentReminderController@edit','action'=>'edit']);
                Route::put('reminders/update/{id}', ['as' => 'update.reminder', 'uses' => 'PaymentReminderController@update','action'=>'edit']);
                Route::delete('reminders/delete/{id}', ['as' => 'delete.reminder', 'uses' => 'PaymentReminderController@delete','action'=>'delete']);
            });

            //Live Prices
            Route::group(['module'=>'live_prices','icon'=>'fa-inr'], function(){
                Route::get('live/price/events', ['as' => 'live.price.events', 'uses' => 'LivePriceEventController@index', 'action' => 'view']);
                Route::get('live/price/events/create', ['as' => 'create.live.price.event', 'uses' => 'LivePriceEventController@create', 'action' => 'create']);
                Route::post('live/price/events/save', ['as' => 'save.live.price.event', 'uses' => 'LivePriceEventController@save', 'action' => 'create']);
                Route::get('live/price/events/edit/{id}', ['as' => 'edit.live.price.event', 'uses' => 'LivePriceEventController@edit', 'action' => 'edit']);
                Route::put('live/price/events/update/{id}', ['as' => 'update.live.price.event', 'uses' => 'LivePriceEventController@update', 'action' => 'edit']);
                Route::delete('live/price/events/delete/{id}', ['as' => 'delete.live.price.event', 'uses' => 'LivePriceEventController@delete', 'action' => 'delete']);
                Route::match(['get','post'],'live/price/{rice_name?}',['as'=>'live_prices','uses'=>'LivePricesController@index','action'=>'create']);
                Route::post('live/prices/save/',['as'=>'save.price','uses'=>'LivePricesController@savePrice','action'=>'create']);
                Route::post('live/prices/save/for/single',['as'=>'save.price.for.single','uses'=>'LivePricesController@savePriceSingle']);
                Route::get('price/delete/{id}',['as'=>'delete.price','uses'=>'LivePricesController@delete','action'=>'delete']);
            });

            // Notify web users (Live Prices submenu)
            Route::get('notify/web-user', ['as' => 'notify.web.user', 'uses' => 'NotifyWebUserController@index']);
            Route::post('notify/web-user', ['as' => 'notify.web.user.store', 'uses' => 'NotifyWebUserController@store']);
            Route::get('notify/web-user/categories/{roleId}', ['as' => 'notify.web.user.categories', 'uses' => 'NotifyWebUserController@categoriesByRole']);
            Route::get('notify/web-user/users', ['as' => 'notify.web.user.users', 'uses' => 'NotifyWebUserController@usersByRoleCategory']);

            //Ports
            Route::group(['module'=>'ports','icon'=>'fa-bus'], function(){
                Route::get('ports',['as'=>'ports','uses'=>'PortsController@index','action'=>'create']);
                Route::post('ports/save',['as'=>'ports.save','uses'=>'PortsController@save','action'=>'create']);
            });

            Route::POST('upload/ports' , ['as' => 'upload.image.state' , 'uses' => 'PortsController@uploadStateImage']);

            Route::get('update/live/price/market/status/{status}',['as'=>'update.live.price.market.status','uses'=>'LivePricesController@updateMarketStatus']);
            Route::post('update/live/price/quality/status',['as'=>'update.live.price.quality.status','uses'=>'LivePricesController@updateQualityStatus']);

            // App settings (Call Now + market schedule)
            Route::get('settings', ['as' => 'settings.index', 'uses' => 'SettingsController@index']);
            Route::post('settings', ['as' => 'settings.update', 'uses' => 'SettingsController@update']);

            // Upcoming rice price closings (festival / strike days)
            Route::get('upcoming-rice-price-closings', ['as' => 'rice-price-closings.index', 'uses' => 'RicePriceClosingController@index']);
            Route::post('upcoming-rice-price-closings', ['as' => 'rice-price-closings.store', 'uses' => 'RicePriceClosingController@store']);
            Route::put('upcoming-rice-price-closings/{id}', ['as' => 'rice-price-closings.update', 'uses' => 'RicePriceClosingController@update']);
            Route::delete('upcoming-rice-price-closings/{id}', ['as' => 'rice-price-closings.destroy', 'uses' => 'RicePriceClosingController@destroy']);

            //Plan
            Route::get('plan',['as'=>'plan.create','uses'=>'PlanController@index']);
            Route::post('plan/save',['as'=>'plan.save','uses'=>'PlanController@save']);
            Route::post('plan/update',['as'=>'plan.update','uses'=>'PlanController@updatePlan']);


            //dollarExcel
            Route::get('excel',['as'=>'dollarExcel.create','uses'=>'DollarController@index']);
            Route::post('excel/save',['as'=>'dollarExcel.save','uses'=>'DollarController@save']);

            Route::get('excel/ocean/freight',['as'=>'dollarExcel.create.ocean.freight','uses'=>'DollarController@indexFreight']);
            Route::post('dollar/save/ocean/freight',['as'=>'dollarExcel.save.ocean.freight','uses'=>'DollarController@saveOceanFreight']);
            
            Route::get('excel/quality/master',['as'=>'dollarExcel.create.quality.master','uses'=>'DollarController@qualityMaster']);
            Route::post('dollar/save/quality/master',['as'=>'dollarExcel.save.quality.master','uses'=>'DollarController@saveQualityMaster']);
            
            Route::get('dollarExcel/default/value/master',['as'=>'dollarExcel.default.value.master','uses'=>'DollarController@defaultValueMaster']);
            Route::post('save/dollarExcel/default/value/master',['as'=>'dollarExcel.default.value.master.save','uses'=>'DollarController@saveDefaultValueMaster']);
            
            Route::get('domestic/transport/master',['as'=>'domestic.transport.master','uses'=>'DollarController@domesticTransportMaster']);
            Route::post('save/domestic/transport/master',['as'=>'domestic.transport.master.save','uses'=>'DollarController@saveDomestictransportMaster']);
            
            Route::get('vendor/category/master',['as'=>'vendor.category.master','uses'=>'DollarController@vendorCategoryMaster']);
            Route::post('save/vendor/category/master',['as'=>'vendor.category.master.save','uses'=>'DollarController@saveVendorCategoryVendor']);
            
            Route::get('bag/vendor/master',['as'=>'bag.vendor.master','uses'=>'DollarController@bagVendorMaster']);
            Route::post('save/bag/vendor/master',['as'=>'bag.vendor.master.save','uses'=>'DollarController@saveBagVendor']);

            // Bulk import portal vendors / other service providers (Excel per category)
            Route::get('vendor-bulk-import', ['as' => 'vendor-bulk-import', 'uses' => 'VendorBulkImportController@index']);
            Route::get('vendor-bulk-import/sample', ['as' => 'vendor-bulk-import.sample', 'uses' => 'VendorBulkImportController@sample']);
            Route::post('vendor-bulk-import/import', ['as' => 'vendor-bulk-import.import', 'uses' => 'VendorBulkImportController@import']);
            


            //Ajax Routes
            Route::post('city/save',['as'=>'save.city.modal','uses'=>'AjaxController@saveCity']);
            Route::get('sample/register/{sntc_no}',['as'=>'sample.register.details','uses'=>'AjaxController@getSampleRegisterFromSntc']);
            Route::get('deal/lab/{sntc_no}',['as'=>'deal.lab.report.details','uses'=>'AjaxController@getDataForDealLabReport']);
            Route::get('push/notification' , ['as' => 'send.push.notification' , 'uses' => 'NotificationController@index']);
            Route::POST('send/push/notification' , ['as' => 'post.push.notification' , 'uses' => 'NotificationController@sendNotification']);
            Route::get('push/notification/v2', ['as' => 'push.notification.v2', 'uses' => 'PushNotificationV2Controller@index']);
            Route::post('push/notification/v2', ['as' => 'push.notification.v2.store', 'uses' => 'PushNotificationV2Controller@store']);
            Route::get('push/notification/v2/categories/{roleId}', ['as' => 'push.notification.v2.categories', 'uses' => 'PushNotificationV2Controller@categoriesByRole']);
            Route::get('trial/period' , ['as' => 'trial.period' , 'uses' => 'TrialPeriodController@index']);
            Route::post('trial/period/save' , ['as' => 'trialPeriod.savee' , 'uses' => 'TrialPeriodController@save']);



            Route::get('rice/query/master' ,            ['as' => 'rice.query.master',           'uses' => 'Controller@riceQualityMaster']);
            Route::post('update/rice/query/master' ,    ['as' => 'update.rice.query.master',    'uses' => 'Controller@updateRiceQualityMaster']);
            Route::get('activate/query/{id}' ,          ['as' => 'activate.query',              'uses' => 'Controller@activateQuery']);
            Route::get('rice/query/master/accept/{id}', ['as' => 'rice.query.master.accept',    'uses' => 'Controller@riceQualityMasterAccept']);
            Route::get('rice/query/master/sold/{id}', ['as' => 'rice.query.master.sold',    'uses' => 'Controller@updateQueryMasterStatusAsSold']);



            Route::get('rice/name/order', ['as' => 'rice.name.order',    'uses' => 'Controller@riceNameOrder']);
            Route::POST('update/rice/name/order', ['as' => 'update.rice.name.order',    'uses' => 'Controller@updateRiceNameOrder']);

            Route::get('rice/form/order', ['as' => 'rice.form.order',    'uses' => 'Controller@riceFormOrder']);
            Route::POST('update/rice/form/order', ['as' => 'update.rice.form.order',    'uses' => 'Controller@updateRiceFormOrder']);



            //paddy
            Route::get('list/web/paddy/state',      ['as' => 'list.web.paddy.state',    'uses' => 'PaddyStateController@listWebPaddyState']);
            Route::get('create/web/paddy/state',      ['as' => 'create.web.paddy.state',    'uses' => 'PaddyStateController@createWebPaddyState']);
            Route::POST('save/web/paddy/state',   ['as' => 'save.web.paddy.state',    'uses' => 'PaddyStateController@saveWebPaddyState']);
            Route::get('edit/web/paddy/state/{paddyStateId}',      ['as' => 'edit.web.paddy.state',    'uses' => 'PaddyStateController@editWebPaddyState']);
            Route::POST('update/web/paddy/state',   ['as' => 'update.web.paddy.state',    'uses' => 'PaddyStateController@updateWebPaddyState']);
            Route::get('update/status/web/paddy/state/{paddyStateId}',   ['as' => 'update.status.web.paddy.state',    'uses' => 'PaddyStateController@updateState']);
            Route::post('update/order/web/paddy/state', ['as' => 'update.order.web.paddy.state', 'uses' => 'PaddyStateController@updateOrder']);

                        
            Route::get('list/web/paddy/mandi',                  ['as' => 'list.web.paddy.mandi',    'uses' => 'PaddyMandiController@listWebPaddyMandi']);
            Route::get('create/web/paddy/mandi',                ['as' => 'create.web.paddy.mandi',    'uses' => 'PaddyMandiController@createWebPaddyMandi']);
            Route::POST('save/web/paddy/mandi',                 ['as' => 'save.web.paddy.mandi',    'uses' => 'PaddyMandiController@saveWebPaddyMandi']);
            Route::get('edit/web/paddy/mandi/{paddyMandiId}',   ['as' => 'edit.web.paddy.mandi',    'uses' => 'PaddyMandiController@editWebPaddyMandi']);
            Route::POST('update/web/paddy/mandi',               ['as' => 'update.web.paddy.mandi',    'uses' => 'PaddyMandiController@updateWebPaddyMandi']);
            Route::get('update/status/web/paddy/mandi/{paddyMandiId}',   ['as' => 'update.status.web.paddy.mandi',    'uses' => 'PaddyMandiController@updateStatus']);
            Route::post('update/order/web/paddy/mandi', ['as' => 'update.order.web.paddy.mandi', 'uses' => 'PaddyMandiController@updateOrder']);

            // paddy quality master
            Route::get('list/paddy/quality', ['as' => 'list.paddy.quality', 'uses' => 'PaddyQualityController@listPaddyQuality']);
            Route::get('create/paddy/quality', ['as' => 'create.paddy.quality', 'uses' => 'PaddyQualityController@createPaddyQuality']);
            Route::POST('save/paddy/quality', ['as' => 'save.paddy.quality', 'uses' => 'PaddyQualityController@savePaddyQuality']);
            Route::get('edit/paddy/quality/{id}', ['as' => 'edit.paddy.quality', 'uses' => 'PaddyQualityController@editPaddyQuality']);
            Route::POST('update/paddy/quality', ['as' => 'update.paddy.quality', 'uses' => 'PaddyQualityController@updatePaddyQuality']);
            Route::get('update/status/paddy/quality/{id}', ['as' => 'update.status.paddy.quality', 'uses' => 'PaddyQualityController@updateStatus']);
            Route::post('update/order/paddy/quality', ['as' => 'update.order.paddy.quality', 'uses' => 'PaddyQualityController@updateOrder']);

            // paddy sell queries
            Route::get('list/paddy/sell/queries', ['as' => 'list.paddy.sell.queries', 'uses' => 'PaddySellQueryController@index']);
            Route::get('view/paddy/sell/query/{id}', ['as' => 'view.paddy.sell.query', 'uses' => 'PaddySellQueryController@view']);
            Route::get('download/paddy/sell/query/image/{id}', ['as' => 'download.paddy.sell.query.image', 'uses' => 'PaddySellQueryController@downloadImage']);
            Route::get('convert/paddy/sell/query/{id}', ['as' => 'convert.paddy.sell.query', 'uses' => 'PaddySellQueryController@convertToTrade']);
            Route::post('convert/paddy/sell/query/{id}', ['as' => 'save.convert.paddy.sell.query', 'uses' => 'PaddySellQueryController@saveConvertToTrade']);
            Route::get('close/paddy/sell/query/{id}', ['as' => 'close.paddy.sell.query', 'uses' => 'PaddySellQueryController@close']);

            // paddy trades
            Route::get('list/paddy/trades', ['as' => 'list.paddy.trades', 'uses' => 'PaddySellQueryController@listTrades']);
            Route::get('create/paddy/trade', ['as' => 'create.paddy.trade', 'uses' => 'PaddySellQueryController@createTrade']);
            Route::post('save/paddy/trade', ['as' => 'save.paddy.trade', 'uses' => 'PaddySellQueryController@saveTrade']);
            Route::get('edit/paddy/trade/{id}', ['as' => 'edit.paddy.trade', 'uses' => 'PaddySellQueryController@editTrade']);
            Route::post('update/paddy/trade/{id}', ['as' => 'update.paddy.trade', 'uses' => 'PaddySellQueryController@updateTrade']);
            Route::get('view/paddy/trade/{id}', ['as' => 'view.paddy.trade', 'uses' => 'PaddySellQueryController@viewTrade']);
            Route::get('close/paddy/trade/{id}', ['as' => 'close.paddy.trade', 'uses' => 'PaddySellQueryController@closeTrade']);
            Route::post('update/paddy/trade/status/{id}', ['as' => 'update.paddy.trade.status', 'uses' => 'PaddySellQueryController@updateTradeStatus']);
            Route::post('update/paddy/trade/is-new/{id}', ['as' => 'update.paddy.trade.is_new', 'uses' => 'PaddySellQueryController@updateTradeIsNew']);
            Route::post('update/paddy/trade/hotdeal/{id}', ['as' => 'update.paddy.trade.hotdeal', 'uses' => 'PaddySellQueryController@updateTradeHotdeal']);
            Route::get('update/paddy/market/status/{tradeStatus}', ['as' => 'update.paddy.market.status', 'uses' => 'PaddySellQueryController@updateMarketStatus']);




        });

        Route::group(['middleware'=>'field_runner'], function(){

            //Samples
            Route::group(['module'=>'sample_collection_report','icon'=>'fa-file-text-o'], function() {
                Route::get('samples', ['as' => 'samples', 'uses' => 'SamplesController@index','action'=>'view']);
                Route::get('samples/create', ['as' => 'create.sample', 'uses' => 'SamplesController@create','action'=>'create']);
                Route::post('samples/save', ['as' => 'save.sample', 'uses' => 'SamplesController@save','action'=>'create']);
                Route::get('samples/edit/{id}', ['as' => 'edit.sample', 'uses' => 'SamplesController@edit','action'=>'edit']);
                Route::put('samples/update/{id}', ['as' => 'update.sample', 'uses' => 'SamplesController@update','action'=>'edit']);
                Route::delete('samples/delete/{id}', ['as' => 'delete.sample', 'uses' => 'SamplesController@delete','action'=>'delete']);
            });

            //Couriers
            Route::group(['module'=>'courier','icon'=>'fa-envelope-o'], function() {
                Route::get('couriers', ['as' => 'couriers', 'uses' => 'CouriersController@index','action'=>'view']);
                Route::get('couriers/create', ['as' => 'create.courier', 'uses' => 'CouriersController@create','action'=>'create']);
                Route::post('couriers/save', ['as' => 'save.courier', 'uses' => 'CouriersController@save','action'=>'create']);
                Route::get('couriers/edit/{id}', ['as' => 'edit.courier', 'uses' => 'CouriersController@edit','action'=>'edit']);
                Route::put('couriers/update/{id}', ['as' => 'update.courier', 'uses' => 'CouriersController@update','action'=>'edit']);
                Route::delete('couriers/delete/{id}', ['as' => 'delete.courier', 'uses' => 'CouriersController@delete','action'=>'delete']);
            });
        });

    });

    Route::group(['prefix' => 'master', 'middleware' => 'auth'] , function(){
        Route::get('/' ,                        ['as' => 'master.index'         ,'uses' => 'MasterController@index' ] );

        //rice type
        Route::get('list/rice/type' ,           ['as' => 'master.list.rice.type'        ,'uses' => 'MasterController@listRiceType' ] );
        Route::post('create/rice/type' ,        ['as' => 'master.create.rice.type'      ,'uses' => 'MasterController@createRiceType' ] );
        Route::get('delete/rice/type/{id}' ,    ['as' => 'master.delete.rice.type'      ,'uses' => 'MasterController@deleteRiceType' ] );
        Route::get('rice/type/change/status/{id}/{status}' , ['as' => 'master.change.rice.type.status' ,'uses' => 'MasterController@changeRiceTypeStatus' ] );
        Route::get('get/rice/type/{id}' ,       ['as' => 'master.get.rice.type'         ,'uses' => 'MasterController@getRiceTypeById'] );
        Route::POST('update/rice/type' ,        ['as' => 'master.update.rice.type'      ,'uses' => 'MasterController@updateRiceTypeById'] );
        Route::post('update/rice/type/description', ['as' => 'master.update.rice.type.description', 'uses' => 'MasterController@updateRiceTypeDescription']);

        // rice Quality
        Route::get('list/rice/quality' ,            ['as' => 'master.list.rice.quality'     ,'uses' => 'MasterController@listRiceQuality' ] );
        Route::post('create/rice/quality' ,         ['as' => 'master.create.rice.quality'   ,'uses' => 'MasterController@createRiceQuality' ] );
        Route::get('delete/rice/qualitie/{id}',      ['as' => 'master.delete.rice.quality'   ,'uses' => 'MasterController@deleteRiceQuality' ] );
        Route::get('rice/quality/change/status/{id}/{status}', ['as' => 'master.change.rice.quality.status', 'uses' => 'MasterController@changeRiceQualityStatus']);

        // rice brand forms
        Route::get('brand/list/rice/quality' ,            ['as' => 'master.list.rice.brand.quality'     ,'uses' => 'MasterController@listRiceBrandQuality' ] );
        Route::post('brand/create/rice/quality' ,         ['as' => 'master.create.rice.brand.quality'   ,'uses' => 'MasterController@createRiceBrandQuality' ] );
        Route::get('brand/delete/rice/qualitie/{id}',      ['as' => 'master.delete.rice.brand.quality'   ,'uses' => 'MasterController@deleteRiceBrandQuality' ] );
        Route::get('brand/edit/rice/quality/{id}',         ['as' => 'master.edit.rice.brand.quality'     ,'uses' => 'MasterController@editRiceBrandQuality' ] );
        Route::post('brand/update/rice/quality/{id}',      ['as' => 'master.update.rice.brand.quality'   ,'uses' => 'MasterController@updateRiceBrandQuality' ] );


        Route::get('edit/rice/quality/{id}',      ['as' => 'master.edit.rice.quality'   ,'uses' => 'MasterController@editRiceQuality' ] );


        Route::get('get/rice/quality/{id}' ,        ['as' => 'master.get.rice.quality'      ,'uses' => 'MasterController@getRicequalityById'] );
        Route::POST('update/rice/quality' ,         ['as' => 'master.update.rice.quality'   ,'uses' => 'MasterController@updateRiceQualityById'] );

        //rice City
        Route::get('list/city' ,                ['as' => 'master.list.city'     ,'uses' => 'MasterController@listCity' ] );
        Route::post('create/city' ,             ['as' => 'master.create.city'   ,'uses' => 'MasterController@createCity' ] );
        Route::get('delete/city/{id}' ,         ['as' => 'master.delete.city'   ,'uses' => 'MasterController@deleteCity' ] );
        Route::get('get/rice/city/{id}' ,       ['as' => 'master.get.city'      ,'uses' => 'MasterController@getCityById'] );
        Route::POST('update/rice/city' ,        ['as' => 'master.update.city'   ,'uses' => 'MasterController@updateCityById'] );
        Route::POST('update/city/order' ,        ['as' => 'master.update.city.order'   ,'uses' => 'MasterController@changeCityOrder'] );
        Route::get('city/status/{city}' ,       ['as' => 'master.city.changeStatus'   ,'uses' => 'MasterController@statusCity'] );


        //Transport States
        Route::get('list/state' ,               ['as' => 'master.transport.list.state'    ,'uses' => 'MasterController@listPort' ] );
        Route::post('create/state' ,            ['as' => 'master.transport.create.state'  ,'uses' => 'MasterController@createPort' ] );
        Route::get('delete/state/{id}' ,        ['as' => 'master.transport.delete.state'  ,'uses' => 'MasterController@deletePort' ] );
        Route::get('edit/state/{id}' ,          ['as' => 'master.transport.edit.state'    ,'uses' => 'MasterController@editPort']);
        Route::post('update/state' ,            ['as' => 'master.transport.update.state'  ,'uses' => 'MasterController@updatePort']);


        //Transport route
        Route::get('list/route' ,               ['as' => 'master.transport.list.route'      ,'uses' => 'MasterController@listRoute' ] );
        Route::post('create/route' ,            ['as' => 'master.transport.create.route'    ,'uses' => 'MasterController@createRoute' ] );
        Route::get('delete/route/{id}' ,        ['as' => 'master.transport.delete.route'    ,'uses' => 'MasterController@deleteRoute' ] );
        Route::put('get/transport/route/{id}' , ['as' => 'master.transport.update.route'    ,'uses' => 'MasterController@updateTransportRoute' ] );
        Route::get('get/route/transport/{id}' , ['as' => 'master.get.transport.route'       ,'uses' => 'MasterController@getTransportRoute' ] );
        Route::get('delete/route/transport/{id}' , ['as' => 'master.delete.transport.route'       ,'uses' => 'MasterController@deleteStatePort' ] );

        //Transport ports
        // Route::get('list/ports' ,            ['as' => 'master.transport.list.ports'    ,'uses' => 'MasterController@listPort' ] );
        // Route::post('create/ports' ,         ['as' => 'master.transport.create.ports'  ,'uses' => 'MasterController@createPort' ] );
        // Route::delete('delete/ports/{id}' ,  ['as' => 'master.transport.delete.ports'  ,'uses' => 'MasterController@deletePort' ] );


        // change date of existing user
        Route::get('change/existing/date' , ['as' => 'change.date.of.existing.user'      ,'uses' => 'MasterController@changeDateofExistingUser' ] );
        Route::POST('save/trial/period' ,   ['as' => 'trialPeriod.save'      ,'uses' => 'MasterController@saveTrialPeriod' ] );

        // change date of existing user
        Route::get('change/trial/period/date' , ['as' => 'change.date.trial.period'      ,'uses' => 'MasterController@changeTrialPeriodDate' ] );
        Route::POST('save/trial/month/period' ,   ['as' => 'trialPeriodMonth.save'      ,'uses' => 'MasterController@trialPeriodMonthSave' ] );

        // create.version
        Route::get('create/version', ['as' => 'create.version', 'uses' => 'MasterController@createVersion']);
        // save.version
        Route::post('save/version', ['as' => 'save.version', 'uses' => 'MasterController@saveVersion']);

        Route::get('create/calculator' , ['as' => 'create.calculator' , 'uses' => 'MasterController@createCalculator']);
        Route::get('export/calculator' , ['as' => 'export.calculator' , 'uses' => 'MasterController@exportCalculator']);
        Route::get('report/usd/prices' , ['as' => 'report.calculator' , 'uses' => 'MasterController@USDPriceReport']);
        Route::get('delete/rice/quality/{id}' , ['as' => 'delete.rice.quality' , 'uses' => 'MasterController@deleteRiceQualityUSD']);
        Route::get('edit/rice/quality/{id}' , ['as' => 'edit.rice.quality' , 'uses' => 'MasterController@editRiceQualityUSD']);
        Route::POST('save/calculator' , ['as' => 'calculator.save' , 'uses' => 'MasterController@saveCalculator']);
        Route::POST('update/calculator' , ['as' => 'calculator.update' , 'uses' => 'MasterController@updateCalculator']);
        
        Route::GET('clone/calculator/{id}' , ['as' => 'clone.rice.quality' , 'uses' => 'MasterController@updateToTodaysCalculation']);


        Route::get('get/usd/coupons' , [ 'as' => 'get.usd.coupons' , 'uses' => 'USDPlanController@index']);
        Route::get('status/usd/coupons/{id}' , [ 'as' => 'change.status.usd.coupon' , 'uses' => 'USDPlanController@ChangeStatus']);
        Route::POST('save/usd/coupon' , [ 'as' => 'save.usd.coupon' , 'uses' => 'USDPlanController@saveUSDPlan']);

        Route::get('get/usd/plan' , [ 'as' => 'get.usd.plan' , 'uses' => 'USDPlanController@Planindex']);
        Route::get('status/usd/plan/{id}' , [ 'as' => 'change.status.usd.plan' , 'uses' => 'USDPlanController@PlanChangeStatus']);
        Route::POST('save/usd/plan' , [ 'as' => 'save.usd.plan' , 'uses' => 'USDPlanController@PlansaveUSDPlan']);

        Route::get('other/rice/forms' , [ 'as' => 'master.rice.form.milestone3' , 'uses' => 'MasterController@riceFormMilestone']);
        Route::get('create/other/rice/forms' , [ 'as' => 'master.create.rice.form.milestone3' , 'uses' => 'MasterController@createRiceFormMilestone']);
        Route::POST('save/other/rice/forms' , [ 'as' => 'master.save.rice.form.milestone3' , 'uses' => 'MasterController@SaveRiceFormMilestone']);
        Route::get('edit/other/rice/forms/{id}' , [ 'as' => 'master.edit.rice.form.milestone3' , 'uses' => 'MasterController@editRiceFormMilestone']);
        Route::put('update/other/rice/forms/{id}' , [ 'as' => 'master.update.rice.form.milestone3' , 'uses' => 'MasterController@updateRiceFormMilestone']);
        Route::delete('delete/other/rice/forms/{id}' , [ 'as' => 'master.delete.rice.form.milestone3' , 'uses' => 'MasterController@deleteRiceFormMilestone']);
        Route::get('rice/form/3/change/status/{id}/{status}' , [ 'as' => 'master.change.rice.form.milestone3.status' , 'uses' => 'MasterController@changeRiceFormMilestone3Status' ]);
        Route::get('export/other/rice/forms' , [ 'as' => 'master.export.rice.form.milestone3' , 'uses' => 'MasterController@exportRiceFormMilestone']);

        // Master Export Routes
        Route::get('export/rice/form',        ['as' => 'master.export.rice.form',       'uses' => 'MasterController@exportRiceForm']);
        Route::get('export/rice/quality',     ['as' => 'master.export.rice.quality',    'uses' => 'MasterController@exportRiceQuality']);
        Route::get('export/city',             ['as' => 'master.export.city',            'uses' => 'MasterController@exportCity']);
        Route::get('export/state',            ['as' => 'master.export.state',           'uses' => 'MasterController@exportState']);
        Route::get('export/rice/brand/form',  ['as' => 'master.export.rice.brand.form', 'uses' => 'MasterController@exportRiceBrandForm']);

        Route::get('news/runner' , [ 'as' => 'master.news.runner' , 'uses' => 'NewsRunnerController@index']);
        Route::post('create/news/runner' , [ 'as' => 'master.post.news.runner' , 'uses' => 'NewsRunnerController@create']);
        Route::get('update/news/status/{newsId}/{status}' , [ 'as' => 'master.news.change.status' , 'uses' => 'NewsRunnerController@updateStatus']);
        Route::get('news/runner/edit/{newsId}' , [ 'as' => 'master.news.runner.edit' , 'uses' => 'NewsRunnerController@edit']);
        Route::post('update/news/runner/{newsId}' , [ 'as' => 'master.news.runner.update' , 'uses' => 'NewsRunnerController@update']);

        Route::get('web/news/runner' , [ 'as' => 'web.master.news.runner' , 'uses' => 'NewsRunnerController@webIndex']);
        Route::post('web/create/news/runner' , [ 'as' => 'web.master.post.news.runner' , 'uses' => 'NewsRunnerController@webCreate']);
        Route::get('web/update/news/status/{newsId}/{status}' , [ 'as' => 'web.master.news.change.status' , 'uses' => 'NewsRunnerController@webUpdateStatus']);
        Route::get('web/news/runner/edit/{newsId}' , [ 'as' => 'web.master.news.runner.edit' , 'uses' => 'NewsRunnerController@webEdit']);
        Route::post('web/update/news/runner/{newsId}' , [ 'as' => 'web.master.news.runner.update' , 'uses' => 'NewsRunnerController@webUpdate']);
        
    });


    Route::get('contact/detail/master' , ['as' => 'contact.details.master' , 'uses' => 'ContactController@index']);
    Route::POST('contact/save/master' , ['as' => 'contact.save' , 'uses' => 'ContactController@createContact']);


    Route::get('terms/condition' , [ 'as' => 'terms.condition' , 'uses' => 'USDPlanController@termCondition']);
    Route::POST('save/terms/condition' , [ 'as' => 'save.terms.condition' , 'uses' => 'USDPlanController@saveTermCondition']);

    Route::POST('send/seller/confirm/message', [ 'as' => 'send.seller.confirm.message' , 'uses' => 'USDPlanController@sendSellerConfirmMessage']);


    Auth::routes();
    Route::POST('change/chat/status' , ['as' => 'change.chat.status' , 'uses' => 'UsersController@changeChatStatus']);

    Route::POST('hot/deal/push/notification' , ['as' => 'post.hot.deal.push.notification' , 'uses' => 'NotificationController@hotDealPushNotification']);

    Route::GET('hot/deal/notification/master' , ['as' => 'hot.deal.notification.master' , 'uses' => 'NotificationController@hotDealIndex']);

    Route::GET('packing/public/master' , ['as' => 'public.packing.master' , 'uses' => 'PublicPackingMasterController@index']);
    Route::GET('packing/public/master/create' , ['as' => 'public.packing.master.create' , 'uses' => 'PublicPackingMasterController@create']);
    Route::POST('packing/public/master/store' , ['as' => 'public.packing.master.store' , 'uses' => 'PublicPackingMasterController@store']);
    Route::GET('packing/public/master/edit/{id}' , ['as' => 'public.packing.master.edit' , 'uses' => 'PublicPackingMasterController@edit']);
    Route::POST('packing/public/master/update' , ['as' => 'public.packing.master.update' , 'uses' => 'PublicPackingMasterController@update']);
    Route::GET('packing/public/master/change/status/{id}' , ['as' => 'public.packing.master.change.status' , 'uses' => 'PublicPackingMasterController@changeStatus']);
    Route::POST('public/packing/master/controller' , ['as' => 'public.packing.master.controller' , 'uses' => 'PublicPackingMasterController@save']);

    Route::GET('update/hot/deal/status/{statusType}/{hotDealNotifId}' , ['as' => 'update.hot.deal.status' , 'uses' => 'NotificationController@updateHotDealStatus']);
    Route::get('logout','Auth\LoginController@logout');

    Route::GET('brands' , ['as' => 'master.brand' , 'uses' => 'BrandController@index']);
    Route::GET('brands/create' , ['as' => 'master.brand.create' , 'uses' => 'BrandController@create']);
    Route::POST('brands/save' , ['as' => 'master.brand.save' , 'uses' => 'BrandController@save']);
    Route::GET('brands/edit/{brandId}' , ['as' => 'master.brand.edit' , 'uses' => 'BrandController@edit']);
    Route::POST('brands/update' , ['as' => 'master.brand.update' , 'uses' => 'BrandController@update']);
    Route::get('brands/change/status/{brandid}' , ['as' => 'master.brand.change.status' , 'uses' => 'BrandController@changeStatus']);
    Route::get('delete/banner/attachment/{bannerId}' , ['as'=>'delete.banner.attachment' , 'uses' => 'BrandController@deleteBrand']);
    Route::POST('change/brand/order' , ['as'=>'change.brand.order' , 'uses' => 'BrandController@changeBrandOrder']);


    Route::GET('wand' , ['as' => 'master.wand' , 'uses' => 'WandController@index']);
    Route::GET('wand/create/{formId}' , ['as' => 'master.wand.create' , 'uses' => 'WandController@create']);
    Route::POST('wand/save' , ['as' => 'master.wand.save' , 'uses' => 'WandController@save']);
    Route::GET('wand/edit/{WandId}' , ['as' => 'master.wand.edit' , 'uses' => 'WandController@edit']);
    Route::POST('wand/update' , ['as' => 'master.wand.update' , 'uses' => 'WandController@update']);
    Route::get('wand/change/status/{Wandid}' , ['as' => 'master.wand.change.status' , 'uses' => 'WandController@changeStatus']);
    Route::get('wand/export' , ['as' => 'master.wand.export' , 'uses' => 'WandController@export']);



    Route::get('list/sell/queries/INR' , ['as' => 'master.list.sell.queries.INR' , 'uses' => 'MasterController@listSellQueries']);
    Route::get('list/sell/queries/INR/{sellQueryId}' , ['as' => 'master.view.sell.query.INR' , 'uses' => 'MasterController@viewSellQuery']);
    Route::get('list/sell/queries/INR/{sellQueryId}/download/{field}' , ['as' => 'master.download.sell.query.file' , 'uses' => 'MasterController@downloadSellQueryFile']);
    Route::get('list/sell/queries/INR/{sellQueryId}/download-all' , ['as' => 'master.download.sell.query.files' , 'uses' => 'MasterController@downloadSellQueryAllFiles']);
    Route::get('list/future/sell/queries/INR' , ['as' => 'master.future.list.sell.queries.INR' , 'uses' => 'MasterController@listFutureSellQueries']);


    Route::POST('update/remarks/sale/query' , ['as' => 'master.update.remarks.saleOrder' , 'uses' => 'MasterController@updateRemarksSaleQuery']);
    Route::POST('update/remarks/buy/query' , ['as' => 'master.update.remarks.buyOrder' , 'uses' => 'MasterController@updateRemarksBuyQuery']);

    Route::get('close/sell/queries/{sellQueryId}' , ['as' => 'close.sell.queries' , 'uses' => 'MasterController@closeSellQueries']);
    Route::get('move/sell/queries/{sellQueryId}' , ['as' => 'move.to.trade.sell.queries' , 'uses' => 'MasterController@moveToTradeSellQueries']);
    Route::get('convert/queries/{type}/{id}' , ['as' => 'convert.to.trade.queries' , 'uses' => 'MasterController@convertToTradeQueries']);

        Route::get('list/buy/queries/INR' , ['as' => 'master.list.buy.queries.INR' , 'uses' => 'MasterController@listBuyQueries']);
        Route::get('export/buy/queries/INR' , ['as' => 'master.export.buy.queries.INR' , 'uses' => 'MasterController@exportBuyQueriesINR']);
        Route::get('export/future/buy/queries/INR' , ['as' => 'master.export.future.buy.queries.INR' , 'uses' => 'MasterController@exportFutureBuyQueriesINR']);
        Route::get('export/sell/queries/INR' , ['as' => 'master.export.sell.queries.INR' , 'uses' => 'MasterController@exportSellQueriesINR']);
        Route::get('export/future/sell/queries/INR' , ['as' => 'master.export.future.sell.queries.INR' , 'uses' => 'MasterController@exportFutureSellQueriesINR']);
    Route::get('list/future/buy/queries/INR' , ['as' => 'master.future.list.buy.queries.INR' , 'uses' => 'MasterController@listFutureBuyQueries']);
    Route::get('close/buy/queries/{buyQueryId}' , ['as' => 'close.buy.queries' , 'uses' => 'MasterController@closeBuyQueries']);
    Route::get('move/buy/queries/{buyQueryId}' , ['as' => 'move.to.trade.buy.queries' , 'uses' => 'MasterController@moveToTradeBuyQueries']);

    // trade
    Route::GET('trade' , ['as' => 'master.trade' , 'uses' => 'TradeController@index']);
    Route::GET('trade/create' , ['as' => 'master.trade.create' , 'uses' => 'TradeController@create']);
    Route::POST('trade/save' , ['as' => 'master.trade.save' , 'uses' => 'TradeController@save']);
    Route::GET('trade/edit/{tradeId}' , ['as' => 'master.trade.edit' , 'uses' => 'TradeController@edit']);
    Route::POST('trade/update' , ['as' => 'master.trade.update' , 'uses' => 'TradeController@update']);
    Route::post('trade/update-packing/{tradeId}', ['as' => 'master.trade.update.packing', 'uses' => 'TradeController@updatePacking']);
    Route::post('trade/bulk-update-valid-days', ['as' => 'master.trade.bulk.update.valid.days', 'uses' => 'TradeController@bulkUpdateValidDays']);
    Route::get('trade/change/status/{tradeid}/{status}' , ['as' => 'master.trade.change.status' , 'uses' => 'TradeController@changeStatus']);
    Route::GET('update/trade/status/{tradeStatus}', ['as' => 'master.update.trade.create',    'uses' => 'TradeController@updateTradeStatus']);
    Route::POST('trade/purge-old', ['as' => 'master.trade.purge.old', 'uses' => 'TradeController@purgeOldByStatus']);
    Route::get('trade/get-categories-by-role', ['as' => 'master.trade.categories.by.role', 'uses' => 'TradeController@getCategoriesByRoleJson']);
    Route::get('trade/web-notification-users', ['as' => 'master.trade.web.notification.users', 'uses' => 'TradeController@getWebUsersForCategoriesJson']);
    Route::get('trade/interested-users', ['as' => 'master.trade.interested.users', 'uses' => 'TradeController@getInterestedUsersForTradeJson']);

    //paid email
    Route::GET('get/latest/date/live/prices', ['as' => 'master.get.latest.price',    'uses' => 'Controller@getLatestPrices']);



    Route::get('web/plans/keys' , ['as' => 'list.web.plans.keys' , 'uses' => 'WebPlanController@indexKeys']);
    Route::get('web/plans/keys/create' , ['as' => 'list.web.plans.keys.create' , 'uses' => 'WebPlanController@createKeys']);
    Route::post('web/plans/keys/save' , ['as' => 'web.plans.keys.save' , 'uses' => 'WebPlanController@saveKeys']);
    Route::get('web/plans/keys/edit/{webPlanKeyId}' , ['as' => 'web.plans.keys.edit' , 'uses' => 'WebPlanController@editKeys']);
    Route::post('web/plans/keys/update' , ['as' => 'web.plans.keys.update' , 'uses' => 'WebPlanController@updateKeys']);
    Route::get('web/plans/keys/status/update/{id}' , ['as' => 'web.plans.keys.status.update' , 'uses' => 'WebPlanController@updateKeyStatus']);
    Route::post('web/plans/keys/order' , ['as' => 'web.plans.keys.order' , 'uses' => 'WebPlanController@changeKeyOrder']);



    Route::get('payments', ['as' => 'web-payments', 'uses' => 'WebPaymentController@index']);
    Route::get('payments/invoice/{id}', ['as' => 'web-payments.invoice', 'uses' => 'WebPaymentController@downloadInvoice']);

    Route::get('web/plans' , ['as' => 'list.web.plans' , 'uses' => 'WebPlanController@indexPlan']);
    Route::get('web/plans/create' , ['as' => 'list.web.plans.create' , 'uses' => 'WebPlanController@createPlan']);
    Route::post('web/plans/save' , ['as' => 'web.plans.save' , 'uses' => 'WebPlanController@savePlan']);
    Route::get('web/plans/edit/{webPlanId}' , ['as' => 'web.plans.edit' , 'uses' => 'WebPlanController@editPlan']);
    Route::post('web/plans/update' , ['as' => 'web.plans.update' , 'uses' => 'WebPlanController@updatePlan']);
    Route::get('web/plans/status/update/{id}' , ['as' => 'web.status' , 'uses' => 'WebPlanController@updateStatus']);



    Route::get('testimonial', ['as' => 'testimonial.index' , 'uses' => 'TestimonialController@index']);
    Route::POST('testimonial/show', ['as' => 'testimonial.show' , 'uses' => 'TestimonialController@show']);
    Route::get('testimonial/create', ['as' => 'testimonial.create' , 'uses' => 'TestimonialController@create']);
    Route::POST('testimonial/save', ['as' => 'testimonial.save' , 'uses' => 'TestimonialController@save']);
    Route::get('testimonial/edit/{id}', ['as' => 'testimonial.edit' , 'uses' => 'TestimonialController@edit']);
    Route::POST('testimonial/update', ['as' => 'testimonial.update' , 'uses' => 'TestimonialController@update']);
    Route::get('testimonial/delete', ['as' => 'testimonial.delete' , 'uses' => 'TestimonialController@delete']);
    Route::get('testimonial/change-status/{id}/{status}', ['as' => 'testimonial.change-status' , 'uses' => 'TestimonialController@changeStatus']);


    Route::get('testimonial/video', ['as' => 'testimonial.video.index' , 'uses' => 'TestimonialController@videoIndex']);
    Route::POST('testimonial/video/show', ['as' => 'testimonial.video.show' , 'uses' => 'TestimonialController@videoShow']);
    Route::get('testimonial/video/create', ['as' => 'testimonial.video.create' , 'uses' => 'TestimonialController@videoCreate']);
    Route::POST('testimonial/video/save', ['as' => 'testimonial.video.save' , 'uses' => 'TestimonialController@videoSave']);
    Route::get('testimonial/video/edit/{id}', ['as' => 'testimonial.video.edit' , 'uses' => 'TestimonialController@videoEdit']);
    Route::POST('testimonial/video/update', ['as' => 'testimonial.video.update' , 'uses' => 'TestimonialController@videoUpdate']);
    Route::POST('testimonial/video/update-order', ['as' => 'testimonial.video.update-order' , 'uses' => 'TestimonialController@videoUpdateOrder']);
    Route::get('testimonial/video/delete/{testimonialId}', ['as' => 'testimonial.video.delete' , 'uses' => 'TestimonialController@videoDelete']);


    Route::get('rice/grade', ['as' => 'rice.grade', 'uses' => 'GradeController@index']);
    Route::get('rice/grade/create', ['as' => 'create.rice.grade', 'uses' => 'GradeController@create']);
    Route::post('rice/grade/save', ['as' => 'save.rice.grade', 'uses' => 'GradeController@save']);
    Route::get('rice/grade/edit/{id}', ['as' => 'edit.rice.grade', 'uses' => 'GradeController@editGrade']);
    Route::put('rice/grade/update/{id}', ['as' => 'update.rice.grade', 'uses' => 'GradeController@GradeUpdate']);
    Route::delete('rice/grade/delete/{id}', ['as' => 'delete.rice.grade', 'uses' => 'GradeController@deleteGrade']);


    // routes/web.php (add these routes)
    Route::get('paddy-prices', ['as' => 'list.paddy.price', 'uses' => 'PaddyPriceController@index']);
    Route::get('paddy-prices/search-records', ['as' => 'search.paddy.price.records', 'uses' => 'PaddyPriceController@searchRecords']);
    Route::get('paddy-prices/opening-closing', ['as' => 'paddy.price.opening.closing', 'uses' => 'PaddyPriceController@openingClosingLookup']);
    Route::post('save/paddy-price-defaults', ['as' => 'save.paddy.price.defaults', 'uses' => 'PaddyPriceController@saveDefaults']);
    Route::get('create/paddy-prices', ['as' => 'create.paddy.price', 'uses' => 'PaddyPriceController@create']);
    Route::post('save/paddy-prices', ['as' => 'save.paddy.price', 'uses' => 'PaddyPriceController@store']);
    Route::get('paddy-prices/{id}/edit', ['as' => 'edit.paddy.price', 'uses' => 'PaddyPriceController@edit']);
    Route::put('paddy-prices/{id}', ['as' => 'update.paddy.price', 'uses' => 'PaddyPriceController@update']);
    Route::post('paddy-prices/delete/{id}', ['as' => 'delete.paddy.price', 'uses' => 'PaddyPriceController@destroy']);



    Route::get('get/web/brands' , ['as' => 'get.web.brands.list' , 'uses' => 'WebBrandController@showBrandsToAdmin']);
    Route::get('get/web/brands/{id}' , ['as' => 'get.web.brands.show' , 'uses' => 'WebBrandController@showBrandToAdmin']);
    Route::get('toggle/web/brands/status/{id}' , ['as' => 'toggle.web.brands.status' , 'uses' => 'WebBrandController@toggleWebBrandsStatus']);
    Route::post('update/order/web/brands' , ['as' => 'update.order.web.brands' , 'uses' => 'WebBrandController@updateWebBrandOrder']);

    Route::get('get/web/rice-bag-products', ['as' => 'get.web.rice.bag.products.list', 'uses' => 'WebRiceBagProductController@showProductsToAdmin']);
    Route::get('get/web/rice-bag-products/{id}', ['as' => 'get.web.rice.bag.products.show', 'uses' => 'WebRiceBagProductController@showProductToAdmin']);
    Route::post('toggle/web/rice-bag-products/status/{id}', ['as' => 'toggle.web.rice.bag.products.status', 'uses' => 'WebRiceBagProductController@toggleWebRiceBagProductStatus']);

    Route::get('get/web/cartoon-products', ['as' => 'get.web.cartoon.products.list', 'uses' => 'WebCartoonProductController@showProductsToAdmin']);
    Route::get('get/web/cartoon-products/{id}', ['as' => 'get.web.cartoon.products.show', 'uses' => 'WebCartoonProductController@showProductToAdmin']);
    Route::post('toggle/web/cartoon-products/status/{id}', ['as' => 'toggle.web.cartoon.products.status', 'uses' => 'WebCartoonProductController@toggleStatus']);

    Route::get('get/web/cylinder-products', ['as' => 'get.web.cylinder.products.list', 'uses' => 'WebCylinderProductController@showProductsToAdmin']);
    Route::get('get/web/cylinder-products/{id}', ['as' => 'get.web.cylinder.products.show', 'uses' => 'WebCylinderProductController@showProductToAdmin']);
    Route::post('toggle/web/cylinder-products/status/{id}', ['as' => 'toggle.web.cylinder.products.status', 'uses' => 'WebCylinderProductController@toggleStatus']);

    Route::get('get/web/lab-equipment-products', ['as' => 'get.web.lab.equipment.products.list', 'uses' => 'WebLabEquipmentProductController@showProductsToAdmin']);
    Route::get('get/web/lab-equipment-products/{id}', ['as' => 'get.web.lab.equipment.products.show', 'uses' => 'WebLabEquipmentProductController@showProductToAdmin']);
    Route::post('toggle/web/lab-equipment-products/status/{id}', ['as' => 'toggle.web.lab.equipment.products.status', 'uses' => 'WebLabEquipmentProductController@toggleStatus']);

    Route::get('get/web/machinery-equipment-products', ['as' => 'get.web.machinery.equipment.products.list', 'uses' => 'WebMachineryEquipmentProductController@showProductsToAdmin']);
    Route::get('get/web/machinery-equipment-products/{id}', ['as' => 'get.web.machinery.equipment.products.show', 'uses' => 'WebMachineryEquipmentProductController@showProductToAdmin']);
    Route::post('toggle/web/machinery-equipment-products/status/{id}', ['as' => 'toggle.web.machinery.equipment.products.status', 'uses' => 'WebMachineryEquipmentProductController@toggleStatus']);

    Route::get('get/web/clearing-agent-vendors', ['as' => 'get.web.clearing.agent.vendors.list', 'uses' => 'WebClearingAgentProductController@showVendorsToAdmin']);
    Route::get('get/web/clearing-agent-products', ['as' => 'get.web.clearing.agent.products.list', 'uses' => 'WebClearingAgentProductController@showProductsToAdmin']);
    Route::get('get/web/clearing-agent-products/{id}', ['as' => 'get.web.clearing.agent.products.show', 'uses' => 'WebClearingAgentProductController@showProductToAdmin']);
    Route::post('toggle/web/clearing-agent-products/status/{id}', ['as' => 'toggle.web.clearing.agent.products.status', 'uses' => 'WebClearingAgentProductController@toggleStatus']);

    Route::get('get/web/forwarder-vendors', ['as' => 'get.web.forwarder.vendors.list', 'uses' => 'WebForwarderProductController@showVendorsToAdmin']);
    Route::get('get/web/forwarder-products', ['as' => 'get.web.forwarder.products.list', 'uses' => 'WebForwarderProductController@showProductsToAdmin']);
    Route::get('get/web/forwarder-products/{id}', ['as' => 'get.web.forwarder.products.show', 'uses' => 'WebForwarderProductController@showProductToAdmin']);
    Route::post('toggle/web/forwarder-products/status/{id}', ['as' => 'toggle.web.forwarder.products.status', 'uses' => 'WebForwarderProductController@toggleStatus']);
    Route::get('get/web/domestic-freight-vendors', ['as' => 'get.web.domestic.freight.vendors.list', 'uses' => 'DomesticFreightVendorController@index']);
    Route::get('get/web/domestic-freight-vendors/{userId}/charges', ['as' => 'get.web.domestic.freight.vendors.charges', 'uses' => 'DomesticFreightVendorController@charges']);
    Route::post('toggle/web/domestic-freight-charges/status/{id}', ['as' => 'toggle.web.domestic.freight.charges.status', 'uses' => 'DomesticFreightVendorController@toggleChargeStatus']);
    Route::post('ask-vendor/web/{kind}-products/{id}', ['as' => 'ask.vendor.product', 'uses' => 'VendorProductReviewController@askVendor'])
        ->where('kind', 'rice_bag|cartoon|cylinder|lab_equipment|machinery_equipment|clearing_agent|forwarder');



    Route::get('web/users' , ['as' => 'web.user' , 'uses' => 'UsersController@webusers']);
    Route::post('web/users/account-updates/read-all' , ['as' => 'web.user.account-updates.read-all' , 'uses' => 'UsersController@markAllWebUserAccountUpdatesRead']);
    Route::post('web/users/account-updates/{id}/read' , ['as' => 'web.user.account-updates.read' , 'uses' => 'UsersController@markWebUserAccountUpdateRead'])->whereNumber('id');
    Route::get('mark/as/viewed' , ['as' => 'mark.as.viewed' , 'uses' => 'UsersController@markAsViewed']);

    Route::get('activity/last-login-users', ['as' => 'activity.last-login-users', 'uses' => 'ActivityLogController@lastLoginUsers']);
    Route::get('activity/plan-page', ['as' => 'activity.plan-page', 'uses' => 'ActivityLogController@planPageUsers']);
    Route::post('activity/plan-page/resend', ['as' => 'activity.plan-page.resend', 'uses' => 'ActivityLogController@sendPlanPageTrialReminders']);
    Route::post('activity/plan-page/sample', ['as' => 'activity.plan-page.sample', 'uses' => 'ActivityLogController@sendPlanPageTrialReminderSample']);
    Route::get('activity/new-users', ['as' => 'activity.new-users', 'uses' => 'ActivityLogController@newUsers']);
    Route::get('activity/about-to-expire-users', ['as' => 'activity.about-to-expire-users', 'uses' => 'ActivityLogController@aboutToExpireUsers']);
    Route::post('activity/about-to-expire-users/sample', ['as' => 'activity.about-to-expire-users.sample', 'uses' => 'ActivityLogController@sendAboutToExpireReminderSample']);
    Route::post('activity/about-to-expire-users/run', ['as' => 'activity.about-to-expire-users.run', 'uses' => 'ActivityLogController@runAboutToExpireReminders']);
    Route::post('activity/about-to-expire-users/resend', ['as' => 'activity.about-to-expire-users.resend', 'uses' => 'ActivityLogController@sendAboutToExpireReminders']);
    Route::get('activity/expired-users', ['as' => 'activity.expired-users', 'uses' => 'ActivityLogController@expiredUsers']);
    Route::post('activity/expired-users/resend', ['as' => 'activity.expired-users.resend', 'uses' => 'ActivityLogController@sendExpiredPlanReminders']);
    Route::post('activity/expired-users/sample', ['as' => 'activity.expired-users.sample', 'uses' => 'ActivityLogController@sendExpiredPlanReminderSample']);
    Route::get('activity/expiring-users', ['as' => 'activity.expiring-users', 'uses' => 'ActivityLogController@expiringUsers']);
    Route::get('activity/incomplete-profile-users', ['as' => 'activity.incomplete-profile-users', 'uses' => 'ActivityLogController@incompleteProfileUsers']);
    Route::post('activity/incomplete-profile-users/resend', ['as' => 'activity.incomplete-profile-users.resend', 'uses' => 'ActivityLogController@resendIncompleteProfileReminders']);
    Route::post('activity/incomplete-profile-users/sample', ['as' => 'activity.incomplete-profile-users.sample', 'uses' => 'ActivityLogController@sendIncompleteProfileReminderSample']);
    Route::get('activity/trial-users', ['as' => 'activity.trial-users', 'uses' => 'ActivityLogController@trialUsers']);
    Route::get('activity/subscribed-users', ['as' => 'activity.subscribed-users', 'uses' => 'ActivityLogController@subscribedUsers']);



});
