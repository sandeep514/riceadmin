<style type="text/css">
    .skin-blue .main-header .logo{
        background-color: red;
        opacity: 0.7;
    }
    .skin-blue .main-header .navbar{
        background-color: red;
    }
</style>
<aside class="main-sidebar">
    <section class="sidebar">
        <div class="user-panel">
            <div class="pull-left image">
                <img src="dist/img/user2-160x160.jpg" class="img-circle" alt="User Image">
            </div>
            <div class="pull-left info">
                <p>test Admin</p>
                <div>
                    <div class="">
                        @if( ChatStatus::getStatus() == 0 )
                            <form method="POST" action="{{ route('change.chat.status') }}">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="status" value="1">
                                <button type="submit" class="btn btn-xs btn-primary">Enable Chat</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('change.chat.status') }}">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="status" value="0">
                                <button type="submit" class="btn btn-xs btn-danger">Disable Chat</button>
                            </form>                        
                        @endif
                    </div> 
                </div>  
            </div>
        </div>
        <!-- sidebar search -->
        <div class="sidebar-form" style="margin:10px 10px 5px;">
            <div class="input-group">
                <input type="text" id="sidebar-menu-search" class="form-control" placeholder="Search menu..." autocomplete="off">
                <span class="input-group-btn">
                    <button type="button" id="sidebar-menu-search-clear" class="btn btn-flat" title="Clear" style="display:none;">
                        <i class="fa fa-times"></i>
                    </button>
                    <button type="button" class="btn btn-flat" tabindex="-1" aria-hidden="true">
                        <i class="fa fa-search"></i>
                    </button>
                </span>
            </div>
        </div>
        <p id="sidebar-menu-search-empty" class="text-center" style="display:none;color:#b8c7ce;font-size:12px;padding:8px 10px;">No menu items match.</p>
        @php
            $currentRoute = request()->route()->getName();
        @endphp
        <!-- /.sidebar search -->
        <!-- sidebar menu: : style can be found in sidebar.less -->
        <ul class="sidebar-menu" data-widget="tree">
            <li class="header">MAIN NAVIGATION FOR INR </li>
            <li class="{{ ($currentRoute == 'home')?'active':'' }}">
                <a href="{{ route('home') }}">
                    <i class="fa fa-dashboard"></i> <span>Dashboard</span>
                </a>
            </li>

            @if(auth()->check() && auth()->user()->role == 2 && auth()->user()->id == 1)

                <li class="treeview {{ ((in_array($currentRoute,['users','create.user','edit.user','designations']) && in_array(request()->role, [2,3,4,5])) || in_array($currentRoute,['analyser-accounts.index','analyser-accounts.create','analyser-accounts.edit','get.usd.users']))?'active':'' }}">
                    <a href="javascript:void(0)">
                        <i class="fa fa-users"></i> <span>User Management</span>
                        <span class="pull-right-container">
                                <i class="fa fa-angle-left pull-right"></i>
                           </span>
                    </a>
                    <ul class="treeview-menu">
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '2')?'active':'' }}"><a href="{{ route('users','2') }}"><i class="fa fa-circle-o"></i> Admin</a></li>
                        <!-- <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '3')?'active':'' }}"><a href="{{ route('users','3') }}"><i class="fa fa-circle-o"></i> Employees</a></li> -->
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '4')?'active':'' }}"><a href="{{ route('users','4') }}"><i class="fa fa-circle-o"></i> Seller</a></li>
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '5')?'active':'' }}"><a href="{{ route('users','5') }}"><i class="fa fa-circle-o"></i> Buyer</a></li>

                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '8')?'active':'' }}">
                            <a href="{{ route('users','8') }}"><i class="fa fa-circle-o"></i> Guest</a>
                        </li>

                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '6')?'active':'' }}">
                            <a href="{{ route('users','6') }}"><i class="fa fa-circle-o"></i> Supplier</a>
                        </li>
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '7')?'active':'' }}">
                            <a href="{{ route('users','7') }}"><i class="fa fa-circle-o"></i> Broker</a>
                        </li>

                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '9')?'active':'' }}">
                            <a href="{{ route('users','9') }}"><i class="fa fa-circle-o"></i> Buyer & Seller</a>
                        </li>
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '10')?'active':'' }}">
                            <a href="{{ route('users','10') }}"><i class="fa fa-circle-o"></i> Farmer</a>
                        </li>
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '11')?'active':'' }}">
                            <a href="{{ route('users','11') }}"><i class="fa fa-circle-o"></i> Vendor</a>
                        </li>
                        <li class="{{ (in_array($currentRoute, ['users','create.user','edit.user'], true) && (string) request()->role === '12')?'active':'' }}">
                            <a href="{{ route('users','12') }}"><i class="fa fa-circle-o"></i> Service Provider</a>
                        </li>
                        <li class="{{ (in_array($currentRoute, ['analyser-accounts.index','analyser-accounts.create','analyser-accounts.edit'], true))?'active':'' }}">
                            <a href="{{ route('analyser-accounts.index') }}"><i class="fa fa-circle-o"></i> Data Analyst</a>
                        </li>
                        <li class="{{ $currentRoute === 'get.new.vendors' ? 'active' : '' }}">
                            <a href="{{ route('get.new.vendors') }}"><i class="fa fa-circle-o"></i> New Vendors</a>
                        </li>

                        <li class="{{ $currentRoute === 'get.usd.users' ? 'active' : '' }}">
                            <a href="{{ route('get.usd.users') }}"><i class="fa fa-circle-o"></i> USD Users</a>
                        </li>

                        <li class="{{ in_array($currentRoute, ['get.total.users', 'get.total.users.with.date.filter'], true) ? 'active' : '' }}">
                            <a href="{{ route('get.total.users') }}"><i class="fa fa-circle-o"></i> Total Users </a>
                        </li>


                    </ul>
                </li>
                <li class="{{ (in_array($currentRoute,['modules','permissions']))?'active':'' }}">
                    <a href="{{ route('modules') }}">
                        <i class="fa fa-users"></i> <span>Modules & Permissions</span>
                    </a>
                </li>
                <li class="{{ (in_array($currentRoute,['roles','create.role','edit.role']))?'active':'' }}">
                    <a href="{{ route('roles') }}">
                        <i class="fa fa-id-badge"></i> <span>Roles</span>
                    </a>
                </li>
            @endif

            @php
                $modules = \App\Module::modulesList();
            @endphp

            @foreach($modules as $key => $module)
                @php
                    $routes = $module->permissions->map(function($item){
                        return $item->route_name;
                    });
                @endphp
                @if($module->is_treeview)
                    <li class="treeview {{ (in_array($currentRoute,$routes->toArray()))?'active':'' }}">
                        <a href="javascript:void(0)">
                            <i class="fa {{ $module->icon }}"></i> <span>{{ $module->name }}</span>
                            <span class="pull-right-container">
                                <i class="fa fa-angle-left pull-right"></i>
                           </span>
                        </a>

                        <ul class="treeview-menu">
                            @php
                                $viewPermission = $module->permissions->where('action','view');
                                $createPermission = $module->permissions->where('action','create');
                                $hasViewPermission = (!$viewPermission->isEmpty())?true:false;
                                $hasCreatePermission = (!$createPermission->isEmpty())?true:false;
                            @endphp
                            @if($hasViewPermission)
                                <li class="{{ ($currentRoute == $viewPermission->first()->route_name)?'active':'' }}"><a href="{{ route($viewPermission->first()->route_name) }}"><i class="fa fa-circle-o"></i> List Records</a></li>
                            @endif
                            @if($hasCreatePermission)
                                <li class="{{ ($currentRoute == $createPermission->first()->route_name)?'active':'' }}"><a href="{{ route($createPermission->first()->route_name) }}"><i class="fa fa-circle-o"></i> Create New</a></li>
                            @endif
                            @if($module->slug == 'live_prices')
                                <li class="{{ in_array($currentRoute, ['live.price.events','create.live.price.event','edit.live.price.event']) ? 'active' : '' }}">
                                    <a href="{{ route('live.price.events') }}"><i class="fa fa-circle-o"></i> Live Prices Events</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @else
                    <li class="{{ ($currentRoute == $module->slug)?'active':'' }}">
                        <a href="{{ route($module->slug) }}">
                            <i class="fa {{ $module->icon }}"></i> <span>{{ $module->name }}</span>
                        </a>
                    </li>
                @endif
                @if($module->slug == 'live_prices')
                    <li class="{{ ($currentRoute == 'notify.web.user') ? 'active' : '' }}">
                        <a href="{{ route('notify.web.user') }}">
                            <i class="fa fa-bullhorn"></i> <span>Notify Web User</span>
                        </a>
                    </li>
                @endif
            @endforeach

            <li class="{{ (in_array($currentRoute,['gallery','gallery.create','gallery.delete']))?'active':'' }}">
                <a href="{{ route('gallery') }}">
                    <i class="fa fa-address-card-o"></i> <span>Gallery</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['ports','ports.create','ports.delete']))?'active':'' }}">
                <a href="{{ route('ports') }}">
                    <i class="fa fa-address-card-o"></i> <span>Transport</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['plan.create']))?'active':'' }}">
                <a href="{{ route('plan.create') }}">
                    <i class="fa fa-address-card-o"></i> <span>Plan</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['plan.create']))?'active':'' }}">
                <a href="{{ route('get.usd.coupons') }}">
                    <i class="fa fa-address-card-o"></i> <span>Coupons</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['plan.create']))?'active':'' }}">
                <a href="{{ route('get.usd.plan') }}">
                    <i class="fa fa-address-card-o"></i> <span>USD Plans</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['send.push.notification']))?'active':'' }}">
                <a href="{{ route('send.push.notification') }}">
                    <i class="fa fa-address-card-o"></i> <span>Push Notification</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['push.notification.v2','push.notification.v2.store']))?'active':'' }}">
                <a href="{{ route('push.notification.v2') }}">
                    <i class="fa fa-bell"></i> <span>Push Notification new version</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['trial.period']))?'active':'' }}">
                <a href="{{ route('trial.period') }}">
                    <i class="fa fa-address-card-o"></i> <span>User App Trial</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.index']))?'active':'' }}">
                <a href="{{ route('master.index') }}">
                    <i class="fa fa-address-card-o"></i> <span>Master</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.rice.form.milestone3','master.create.rice.form.milestone3','master.edit.rice.form.milestone3']))?'active':'' }}">
                <a href="{{ route('master.rice.form.milestone3') }}">
                    <i class="fa fa-address-card-o"></i> <span>Rice Form 3</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.paddy.quality','create.paddy.quality','edit.paddy.quality']))?'active':'' }}">
                <a href="{{ route('list.paddy.quality') }}">
                    <i class="fa fa-address-card-o"></i> <span>Paddy Quality</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['change.date.of.existing.user']))?'active':'' }}">
                <a href="{{ route('change.date.of.existing.user') }}">
                    <i class="fa fa-address-card-o"></i> <span>Change Date of Existing User</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['change.date.trial.period']))?'active':'' }}">
                <a href="{{ route('change.date.trial.period') }}">
                    <i class="fa fa-address-card-o"></i> <span>Change Trial Period</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['create.version']))?'active':'' }}">
                <a href="{{ route('create.version') }}">
                    <i class="fa fa-address-card-o"></i> <span>Version</span>
                </a>
            </li>
            
            <li class="{{ (in_array($currentRoute,['create.calculator']))?'active':'' }}">
                <a href="{{ route('create.calculator') }}">
                    <i class="fa fa-address-card-o"></i> <span>Calculator</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['report.calculator']))?'active':'' }}">
                <a href="{{ route('report.calculator') }}">
                    <i class="fa fa-address-card-o"></i> <span>USD Pricing Report</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice.name.order']))?'active':'' }}">
                <a href="{{ route('rice.name.order') }}">
                    <i class="fa fa-address-card-o"></i> <span>Rice Name Order</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice.form.order']))?'active':'' }}">
                <a href="{{ route('rice.form.order') }}">
                    <i class="fa fa-address-card-o"></i> <span>Rice Form Order</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['designations','create.designation','edit.designation']))?'active':'' }}">
                <a href="{{ route('designations') }}">
                    <i class="fa fa-address-card-o"></i> <span>Designations</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['site.policies','create.site.policy','edit.site.policy']))?'active':'' }}">
                <a href="{{ route('site.policies') }}">
                    <i class="fa fa-file-text-o"></i> <span>Site Policies</span>
                </a>
            </li>

        </ul>

        <!-- for Dollar $ -->
        <ul class="sidebar-menu" data-widget="tree">
            <li class="header">MAIN NAVIGATION FOR DOLLAR </li>

            <li class="{{ (in_array($currentRoute,['dollarExcel','dollarExcel.create','dollarExcel.delete']))?'active':'' }}">
                <a href="{{ route('dollarExcel.create') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>FOB Cost</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['dollarExcel.create.ocean.freight']))?'active':'' }}">
                <a href="{{ route('dollarExcel.create.ocean.freight') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Ocean Freight</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['dollarExcel.create.quality.master']))?'active':'' }}">
                <a href="{{ route('dollarExcel.create.quality.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Quality Master</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['dollarExcel.default.value.master']))?'active':'' }}">
                <a href="{{ route('dollarExcel.default.value.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Default Values Master</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['domestic.transport.master']))?'active':'' }}">
                <a href="{{ route('domestic.transport.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Domestic Transport Master</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['vendor.category.master']))?'active':'' }}">
                <a href="{{ route('vendor.category.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Vendor Category Master</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['bag.vendor.master']))?'active':'' }}">
                <a href="{{ route('bag.vendor.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Other Services Master</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['rice.query.master']))?'active':'' }}">
                <a href="{{ route('rice.query.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Rice Queries</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['contact.details.master']))?'active':'' }}">
                <a href="{{ route('contact.details.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Contact Details</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['hot.deal.notification.master']))?'active':'' }}">
                <a href="{{ route('hot.deal.notification.master') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Hot Deal Notification</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['public.packing.master','public.packing.master.create','public.packing.master.edit']))?'active':'' }}">
                <a href="{{ route('public.packing.master') }}">
                    <i class="fa fa-address-card-o"></i>
                    <span>Public Packing</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.brand']))?'active':'' }}">
                <a href="{{ route('master.brand') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Brands</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.wand']))?'active':'' }}">
                <a href="{{ route('master.wand') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Wands</span>
                </a>
            </li>
            <li class="{{ in_array($currentRoute, ['quality-grade-map', 'create.quality-grade-map', 'edit.quality-grade-map'], true) ? 'active' : '' }}">
                <a href="{{ route('quality-grade-map') }}">
                    <i class="fa fa-random"></i>
                    <span>Quality Grade Map</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.list.sell.queries.INR']))?'active':'' }}">
                <a href="{{ route('master.list.sell.queries.INR') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Seller Queries INR</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.future.list.sell.queries.INR']))?'active':'' }}">
                <a href="{{ route('master.future.list.sell.queries.INR') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Future Seller Queries INR</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.list.buy.queries.INR']))?'active':'' }}">
                <a href="{{ route('master.list.buy.queries.INR') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Buyer Queries INR</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.future.list.buy.queries.INR']))?'active':'' }}">
                <a href="{{ route('master.future.list.buy.queries.INR') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Future Buyer Queries INR</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.trade']))?'active':'' }}">
                <a href="{{ route('master.trade') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Trades</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['web.master.news.runner']))?'active':'' }}">
                <a href="{{ route('web.master.news.runner') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Web News Runner</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['master.news.runner']))?'active':'' }}">
                <a href="{{ route('master.news.runner') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>News Runner</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['testimonial.index']))?'active':'' }}">
                <a href="{{ route('testimonial.index') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Testimonial</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['testimonial.video.index']))?'active':'' }}">
                <a href="{{ route('testimonial.video.index') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Testimonial Video</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice.grade']))?'active':'' }}">
                <a href="{{ route('rice.grade') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Grade</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice.grade']))?'active':'' }}">
                <a href="{{ route('rice.grade') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Rice Opening / Closing</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.web.plans.keys']))?'active':'' }}">
                <a href="{{ route('list.web.plans.keys') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Web Plans Keys</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.web.plans']))?'active':'' }}">
                <a href="{{ route('list.web.plans') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Web Plans</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['web-payments','web-payments.invoice']))?'active':'' }}">
                <a href="{{ route('web-payments') }}">
                    <i class="fa fa-credit-card"></i>
                    <span>Payments</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['web-side-menu','create.web-side-menu','edit.web-side-menu']))?'active':'' }}">
                <a href="{{ route('web-side-menu') }}">
                    <i class="fa fa-bars"></i> 
                    <span>Web Side Menu</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['web-access','create.web-access','edit.web-access']))?'active':'' }}">
                <a href="{{ route('web-access') }}">
                    <i class="fa fa-lock"></i> 
                    <span>Web Access</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['post-a-job','create.post-a-job','edit.post-a-job','post-a-job.applications']))?'active':'' }}">
                <a href="{{ route('post-a-job') }}">
                    <i class="fa fa-briefcase"></i>
                    <span>Post a job</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['role-category-map.index']))?'active':'' }}">
                <a href="{{ route('role-category-map.index') }}">
                    <i class="fa fa-sitemap"></i>
                    <span>Role Category Map</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['category-masters','create.category-master','edit.category-master']))?'active':'' }}">
                <a href="{{ route('category-masters') }}">
                    <i class="fa fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice-form-parent-map','create.rice-form-parent-map','edit.rice-form-parent-map']))?'active':'' }}">
                <a href="{{ route('rice-form-parent-map') }}">
                    <i class="fa fa-code-fork"></i>
                    <span>Rice Form Parent Map</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['rice-form-map','create.rice-form-map','edit.rice-form-map']))?'active':'' }}">
                <a href="{{ route('rice-form-map') }}">
                    <i class="fa fa-sitemap"></i>
                    <span>Rice Form Map</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['avg-length-map','create.avg-length-map','edit.avg-length-map']))?'active':'' }}">
                <a href="{{ route('avg-length-map') }}">
                    <i class="fa fa-arrows-h"></i>
                    <span>Avg Length Map</span>
                </a>
            </li>
            <li class="treeview {{ (in_array($currentRoute,['vendor-specifications','create.vendor-specification','edit.vendor-specification','vendor-spec-fors','create.vendor-spec-for','edit.vendor-spec-for','cartoon-types','create.cartoon-type','edit.cartoon-type','cylinder-types','create.cylinder-type','edit.cylinder-type','lab-equipments','create.lab-equipment','edit.lab-equipment','machinery-equipments','create.machinery-equipment','edit.machinery-equipment','bag-sizes','create.bag-size','edit.bag-size','carton-sizes','create.carton-size','edit.carton-size','cylinder-sizes','create.cylinder-size','edit.cylinder-size','vendor-packing-types','create.vendor-packing-type','edit.vendor-packing-type','vendor-currencies','create.vendor-currency']))?'active':'' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-handshake-o"></i>
                    <span>Vendor Flow</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="{{ in_array($currentRoute, ['vendor-spec-fors','create.vendor-spec-for','edit.vendor-spec-for']) ? 'active' : '' }}">
                        <a href="{{ route('vendor-spec-fors') }}"><i class="fa fa-circle-o"></i> Spec For</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['vendor-specifications','create.vendor-specification','edit.vendor-specification']) ? 'active' : '' }}">
                        <a href="{{ route('vendor-specifications') }}"><i class="fa fa-circle-o"></i> Specification</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['cartoon-types','create.cartoon-type','edit.cartoon-type']) ? 'active' : '' }}">
                        <a href="{{ route('cartoon-types') }}"><i class="fa fa-circle-o"></i> Carton Type</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['cylinder-types','create.cylinder-type','edit.cylinder-type']) ? 'active' : '' }}">
                        <a href="{{ route('cylinder-types') }}"><i class="fa fa-circle-o"></i> Cylinder Type</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['vendor-packing-types','create.vendor-packing-type','edit.vendor-packing-type']) ? 'active' : '' }}">
                        <a href="{{ route('vendor-packing-types') }}"><i class="fa fa-circle-o"></i> Vendor Packing Type</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['bag-sizes','create.bag-size','edit.bag-size']) ? 'active' : '' }}">
                        <a href="{{ route('bag-sizes') }}"><i class="fa fa-circle-o"></i> Bag Size</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['carton-sizes','create.carton-size','edit.carton-size']) ? 'active' : '' }}">
                        <a href="{{ route('carton-sizes') }}"><i class="fa fa-circle-o"></i> Carton Size</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['cylinder-sizes','create.cylinder-size','edit.cylinder-size']) ? 'active' : '' }}">
                        <a href="{{ route('cylinder-sizes') }}"><i class="fa fa-circle-o"></i> Cylinder Size</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['lab-equipments','create.lab-equipment','edit.lab-equipment']) ? 'active' : '' }}">
                        <a href="{{ route('lab-equipments') }}"><i class="fa fa-circle-o"></i> Lab Equipment</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['machinery-equipments','create.machinery-equipment','edit.machinery-equipment']) ? 'active' : '' }}">
                        <a href="{{ route('machinery-equipments') }}"><i class="fa fa-circle-o"></i> Machinery Equipment</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['vendor-currencies','create.vendor-currency']) ? 'active' : '' }}">
                        <a href="{{ route('vendor-currencies') }}"><i class="fa fa-circle-o"></i> Currency</a>
                    </li>
                </ul>
            </li>
            @php
                $domesticVendorMasterRoutes = [
                    'domestic-vendor-countries','create.domestic-vendor-country','edit.domestic-vendor-country',
                    'domestic-vendor-states','create.domestic-vendor-state','edit.domestic-vendor-state',
                    'domestic-vendor-cities','create.domestic-vendor-city','edit.domestic-vendor-city',
                    'domestic-vendor-destinations','create.domestic-vendor-destination','edit.domestic-vendor-destination',
                    'domestic-vendor-truck-sizes','create.domestic-vendor-truck-size','edit.domestic-vendor-truck-size',
                ];
                $domesticVendorProductRoutes = [
                    'get.web.domestic.freight.vendors.list',
                    'get.web.domestic.freight.vendors.charges',
                ];
                $domesticVendorRoutes = array_merge($domesticVendorMasterRoutes, $domesticVendorProductRoutes);
            @endphp
            <li class="treeview {{ in_array($currentRoute, $domesticVendorRoutes) ? 'active' : '' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-industry"></i>
                    <span>Domestic Vendor</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="treeview {{ in_array($currentRoute, $domesticVendorMasterRoutes) ? 'active' : '' }}">
                        <a href="javascript:void(0)">
                            <i class="fa fa-circle-o"></i> Masters
                            <span class="pull-right-container">
                                <i class="fa fa-angle-left pull-right"></i>
                            </span>
                        </a>
                        <ul class="treeview-menu">
                            <li class="{{ in_array($currentRoute, ['domestic-vendor-countries','create.domestic-vendor-country','edit.domestic-vendor-country']) ? 'active' : '' }}">
                                <a href="{{ route('domestic-vendor-countries') }}"><i class="fa fa-circle-o"></i> Country</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['domestic-vendor-states','create.domestic-vendor-state','edit.domestic-vendor-state']) ? 'active' : '' }}">
                                <a href="{{ route('domestic-vendor-states') }}"><i class="fa fa-circle-o"></i> State</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['domestic-vendor-cities','create.domestic-vendor-city','edit.domestic-vendor-city']) ? 'active' : '' }}">
                                <a href="{{ route('domestic-vendor-cities') }}"><i class="fa fa-circle-o"></i> City</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['domestic-vendor-destinations','create.domestic-vendor-destination','edit.domestic-vendor-destination']) ? 'active' : '' }}">
                                <a href="{{ route('domestic-vendor-destinations') }}"><i class="fa fa-circle-o"></i> Destination</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['domestic-vendor-truck-sizes','create.domestic-vendor-truck-size','edit.domestic-vendor-truck-size']) ? 'active' : '' }}">
                                <a href="{{ route('domestic-vendor-truck-sizes') }}"><i class="fa fa-circle-o"></i> Truck Size (per MT)</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.domestic.freight.vendors.list', 'get.web.domestic.freight.vendors.charges']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.domestic.freight.vendors.list') }}"><i class="fa fa-circle-o"></i> Domestic Freight Vendors</a>
                    </li>
                </ul>
            </li>
            @php
                $serviceProviderMasterRoutes = [
                    'vendor-port-types','create.vendor-port-type','edit.vendor-port-type',
                    'vendor-container-sizes','create.vendor-container-size','edit.vendor-container-size',
                    'vendor-icd-locations','create.vendor-icd-location','edit.vendor-icd-location',
                    'vendor-indian-ports','create.vendor-indian-port','edit.vendor-indian-port',
                    'vendor-destination-regions','create.vendor-destination-region','edit.vendor-destination-region',
                    'vendor-destination-countries','create.vendor-destination-country','edit.vendor-destination-country',
                    'vendor-destination-ports','create.vendor-destination-port','edit.vendor-destination-port','import.vendor-destination-ports',
                    'vendor-container-particulars','create.vendor-container-particular','edit.vendor-container-particular',
                    'vendor-port-charges','create.vendor-port-charge','edit.vendor-port-charge',
                    'vendor-forwarder-charge-titles','create.vendor-forwarder-charge-title','edit.vendor-forwarder-charge-title',
                ];
                $serviceProviderProductRoutes = [
                    'get.web.clearing.agent.vendors.list',
                    'get.web.clearing.agent.products.list','get.web.clearing.agent.products.show',
                    'get.web.forwarder.vendors.list',
                    'get.web.forwarder.products.list','get.web.forwarder.products.show',
                ];
                $serviceProviderRoutes = array_merge($serviceProviderMasterRoutes, $serviceProviderProductRoutes);
            @endphp
            <li class="treeview {{ in_array($currentRoute, $serviceProviderRoutes) ? 'active' : '' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-truck"></i>
                    <span>Service Providers</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="treeview {{ in_array($currentRoute, $serviceProviderMasterRoutes) ? 'active' : '' }}">
                        <a href="javascript:void(0)">
                            <i class="fa fa-circle-o"></i> Masters
                            <span class="pull-right-container">
                                <i class="fa fa-angle-left pull-right"></i>
                            </span>
                        </a>
                        <ul class="treeview-menu">
                            <li class="{{ in_array($currentRoute, ['vendor-port-types','create.vendor-port-type','edit.vendor-port-type']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-port-types') }}"><i class="fa fa-circle-o"></i> Port Type</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-container-sizes','create.vendor-container-size','edit.vendor-container-size']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-container-sizes') }}"><i class="fa fa-circle-o"></i> Container Size</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-icd-locations','create.vendor-icd-location','edit.vendor-icd-location']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-icd-locations') }}"><i class="fa fa-circle-o"></i> ICD Locations</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-indian-ports','create.vendor-indian-port','edit.vendor-indian-port']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-indian-ports') }}"><i class="fa fa-circle-o"></i> Indian Ports</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-destination-regions','create.vendor-destination-region','edit.vendor-destination-region']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-destination-regions') }}"><i class="fa fa-circle-o"></i> Destination Regions</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-destination-countries','create.vendor-destination-country','edit.vendor-destination-country']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-destination-countries') }}"><i class="fa fa-circle-o"></i> Destination Countries</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-destination-ports','create.vendor-destination-port','edit.vendor-destination-port','import.vendor-destination-ports']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-destination-ports') }}"><i class="fa fa-circle-o"></i> Destination Ports</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-container-particulars','create.vendor-container-particular','edit.vendor-container-particular']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-container-particulars') }}"><i class="fa fa-circle-o"></i> Container Particulars</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-port-charges','create.vendor-port-charge','edit.vendor-port-charge']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-port-charges') }}"><i class="fa fa-circle-o"></i> Port Charges</a>
                            </li>
                            <li class="{{ in_array($currentRoute, ['vendor-forwarder-charge-titles','create.vendor-forwarder-charge-title','edit.vendor-forwarder-charge-title']) ? 'active' : '' }}">
                                <a href="{{ route('vendor-forwarder-charge-titles') }}"><i class="fa fa-circle-o"></i> Forwarder Charge Titles</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ $currentRoute === 'get.web.clearing.agent.vendors.list' ? 'active' : '' }}">
                        <a href="{{ route('get.web.clearing.agent.vendors.list') }}"><i class="fa fa-circle-o"></i> Clearing Agent Vendors</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.clearing.agent.products.list','get.web.clearing.agent.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.clearing.agent.products.list') }}"><i class="fa fa-circle-o"></i> Clearing Agent Charges</a>
                    </li>
                    <li class="{{ $currentRoute === 'get.web.forwarder.vendors.list' ? 'active' : '' }}">
                        <a href="{{ route('get.web.forwarder.vendors.list') }}"><i class="fa fa-circle-o"></i> Forwarder Vendors</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.forwarder.products.list','get.web.forwarder.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.forwarder.products.list') }}"><i class="fa fa-circle-o"></i> Forwarder Products</a>
                    </li>
                </ul>
            </li>
            <li class="treeview {{ (in_array($currentRoute,['get.web.rice.bag.products.list','get.web.rice.bag.products.show','get.web.cartoon.products.list','get.web.cartoon.products.show','get.web.cylinder.products.list','get.web.cylinder.products.show','get.web.lab.equipment.products.list','get.web.lab.equipment.products.show','get.web.machinery.equipment.products.list','get.web.machinery.equipment.products.show','get.web.clearing.agent.vendors.list','get.web.clearing.agent.products.list','get.web.clearing.agent.products.show','get.web.forwarder.vendors.list','get.web.forwarder.products.list','get.web.forwarder.products.show']))?'active':'' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-cubes"></i>
                    <span>Vendor Products</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="{{ in_array($currentRoute, ['get.web.rice.bag.products.list','get.web.rice.bag.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.rice.bag.products.list') }}"><i class="fa fa-circle-o"></i> Rice Bag Products</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.cartoon.products.list','get.web.cartoon.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.cartoon.products.list') }}"><i class="fa fa-circle-o"></i> Carton Products</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.cylinder.products.list','get.web.cylinder.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.cylinder.products.list') }}"><i class="fa fa-circle-o"></i> Cylinder Products</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.lab.equipment.products.list','get.web.lab.equipment.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.lab.equipment.products.list') }}"><i class="fa fa-circle-o"></i> Lab Equipment Products</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.machinery.equipment.products.list','get.web.machinery.equipment.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.machinery.equipment.products.list') }}"><i class="fa fa-circle-o"></i> Machinery Equipment Products</a>
                    </li>
                    <li class="{{ $currentRoute === 'get.web.clearing.agent.vendors.list' ? 'active' : '' }}">
                        <a href="{{ route('get.web.clearing.agent.vendors.list') }}"><i class="fa fa-circle-o"></i> Clearing Agent Vendors</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.clearing.agent.products.list','get.web.clearing.agent.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.clearing.agent.products.list') }}"><i class="fa fa-circle-o"></i> Clearing Agent Charges</a>
                    </li>
                    <li class="{{ $currentRoute === 'get.web.forwarder.vendors.list' ? 'active' : '' }}">
                        <a href="{{ route('get.web.forwarder.vendors.list') }}"><i class="fa fa-circle-o"></i> Forwarder Vendors</a>
                    </li>
                    <li class="{{ in_array($currentRoute, ['get.web.forwarder.products.list','get.web.forwarder.products.show']) ? 'active' : '' }}">
                        <a href="{{ route('get.web.forwarder.products.list') }}"><i class="fa fa-circle-o"></i> Forwarder Products</a>
                    </li>
                </ul>
            </li>
            <li class="treeview {{ (in_array($currentRoute,['reports.live-prices']))?'active':'' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-file-text-o"></i>
                    <span>Reports</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="{{ ($currentRoute == 'reports.live-prices') ? 'active' : '' }}">
                        <a href="{{ route('reports.live-prices') }}"><i class="fa fa-circle-o"></i> Live Prices Report</a>
                    </li>
                </ul>
            </li>
            <li class="header">PADDY</li>
            <li class="{{ (in_array($currentRoute,['list.web.paddy.state']))?'active':'' }}">
                <a href="{{ route('list.web.paddy.state') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Paddy State </span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.web.paddy.mandi']))?'active':'' }}">
                <a href="{{ route('list.web.paddy.mandi') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Paddy Mandi </span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.paddy.price']))?'active':'' }}">
                <a href="{{ route('list.paddy.price') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Paddy Prices </span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.paddy.sell.queries','view.paddy.sell.query','convert.paddy.sell.query']))?'active':'' }}">
                <a href="{{ route('list.paddy.sell.queries') }}">
                    <i class="fa fa-address-card-o"></i>
                    <span>Paddy Sell Queries</span>
                </a>
            </li>
            <li class="{{ (in_array($currentRoute,['list.paddy.trades','view.paddy.trade','create.paddy.trade','edit.paddy.trade']))?'active':'' }}">
                <a href="{{ route('list.paddy.trades') }}">
                    <i class="fa fa-address-card-o"></i>
                    <span>Paddy Trades</span>
                </a>
            </li>
            <li class="header">Web Brands</li>
            <li class="{{ (in_array($currentRoute,['get.web.brands.list','get.web.brands.show']))?'active':'' }}">
                <a href="{{ route('get.web.brands.list') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span>Web Brands</span>
                </a>
            </li>

            <li class="{{ (in_array($currentRoute,['web.user']))?'active':'' }}">
                <a href="{{ route('web.user') }}">
                    <i class="fa fa-address-card-o"></i> 
                    <span style="display: inline-flex;align-items:center;">Web Users &nbsp; <div style="background: white; height: 10px;width: 10px;border-radius: 100px;display: none;" id="hasNewUser"></div> <span id="webUserUpdateCount" style="display:none;margin-left:6px;background:#f39c12;color:#fff;border-radius:10px;padding:0 6px;font-size:11px;line-height:18px;"></span></span>
                </a>
            </li>
            <li class="{{ in_array($currentRoute, ['vendor-bulk-import', 'vendor-bulk-import.sample', 'vendor-bulk-import.import'], true) ? 'active' : '' }}">
                <a href="{{ route('vendor-bulk-import') }}">
                    <i class="fa fa-upload"></i>
                    <span>Import Vendors</span>
                </a>
            </li>
            <li class="treeview {{ in_array($currentRoute, [
                'activity.last-login-users',
                'activity.plan-page',
                'activity.plan-page.resend',
                'activity.plan-page.sample',
                'activity.new-users',
                'activity.about-to-expire-users',
                'activity.about-to-expire-users.sample',
                'activity.about-to-expire-users.run',
                'activity.about-to-expire-users.resend',
                'activity.expired-users',
                'activity.expired-users.resend',
                'activity.expired-users.sample',
                'activity.expiring-users',
                'activity.incomplete-profile-users',
                'activity.incomplete-profile-users.resend',
                'activity.incomplete-profile-users.sample',
                'activity.trial-users',
                'activity.subscribed-users',
            ], true) ? 'active' : '' }}">
                <a href="javascript:void(0)">
                    <i class="fa fa-history"></i>
                    <span>Activity Logs</span>
                    <span class="pull-right-container">
                        <i class="fa fa-angle-left pull-right"></i>
                    </span>
                </a>
                <ul class="treeview-menu">
                    <li class="{{ $currentRoute === 'activity.last-login-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.last-login-users') }}"><i class="fa fa-circle-o"></i> Recently Active Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.plan-page' ? 'active' : '' }}">
                        <a href="{{ route('activity.plan-page') }}"><i class="fa fa-circle-o"></i> Plan Page</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.new-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.new-users') }}"><i class="fa fa-circle-o"></i> New Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.trial-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.trial-users') }}"><i class="fa fa-circle-o"></i> Trial Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.subscribed-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.subscribed-users') }}"><i class="fa fa-circle-o"></i> Subscribed Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.about-to-expire-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.about-to-expire-users') }}"><i class="fa fa-circle-o"></i> About to Expire Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.expired-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.expired-users') }}"><i class="fa fa-circle-o"></i> Expired Users</a>
                    </li>
                    <li class="{{ $currentRoute === 'activity.incomplete-profile-users' ? 'active' : '' }}">
                        <a href="{{ route('activity.incomplete-profile-users') }}"><i class="fa fa-circle-o"></i> Incomplete Profile Users</a>
                    </li>
                </ul>
            </li>
            <li class="{{ ($currentRoute == 'user-interests')?'active':'' }}">
                <a href="{{ route('user-interests') }}">
                    <i class="fa fa-heart-o"></i>
                    <span>User interests</span>
                </a>
            </li>
            
        </ul>
        <!-- for Dollar $ -->
        
        <!-- SQL Import Module -->
        <ul class="sidebar-menu" data-widget="tree">
            <li class="{{ (in_array($currentRoute,['sql-import']))?'active':'' }}">
                <a href="{{ route('sql-import') }}">
                    <i class="fa fa-database"></i> 
                    <span>SQL Import</span>
                </a>
            </li>
            <li class="{{ in_array($currentRoute, ['settings.index', 'settings.update']) ? 'active' : '' }}">
                <a href="{{ route('settings.index') }}">
                    <i class="fa fa-gears"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li class="{{ str_starts_with((string) $currentRoute, 'rice-price-closings.') ? 'active' : '' }}">
                <a href="{{ route('rice-price-closings.index') }}">
                    <i class="fa fa-calendar-times-o"></i>
                    <span>Upcoming Rice Price Closings</span>
                </a>
            </li>
        </ul>
      
    </section>
    <!-- /.sidebar -->
</aside>
<style>
    #sidebar-menu-search {
        background: #374850;
        border-color: #374850;
        color: #fff;
    }
    #sidebar-menu-search::placeholder {
        color: #aaa;
    }
    .sidebar-menu > li.sidebar-search-hidden,
    .sidebar-menu .treeview-menu > li.sidebar-search-hidden,
    .sidebar-menu > li.header.sidebar-search-hidden {
        display: none !important;
    }
</style>
