<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AllUsersDatatableAjaxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('web_business_details');
        Schema::dropIfExists('category');
        Schema::dropIfExists('field_runners');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('vendorcategory');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('chatStatus');
        Schema::dropIfExists('users');

        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->integer('role')->nullable();
            $t->integer('bagCategory')->nullable()->default(0);
            $t->string('mobile')->nullable();
            $t->integer('userType')->default(1);
            $t->string('user_from')->nullable()->default('app');
            $t->string('companyname')->nullable();
            $t->string('country')->nullable();
            $t->integer('usd_role')->nullable()->default(0);
            $t->tinyInteger('is_usd_active')->default(0);
            $t->tinyInteger('is_INR_active')->nullable()->default(0);
            $t->date('expired_on')->nullable();
            $t->rememberToken()->nullable();
            $t->timestamps();
        });
        Schema::create('roles', function ($t) {
            $t->increments('id');
            $t->string('role_name')->nullable();
            $t->text('modules')->nullable();
        });
        Schema::create('chatStatus', function ($t) {
            $t->increments('id');
            $t->integer('status')->nullable();
        });
        Schema::create('modules', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('icon')->nullable();
            $t->string('slug')->nullable();
            $t->integer('sort_order')->nullable();
            $t->integer('status')->nullable();
            $t->integer('is_treeview')->nullable();
        });
        Schema::create('permissions', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('module_id')->nullable();
            $t->string('route_name')->nullable();
            $t->integer('status')->nullable();
        });
        Schema::create('vendorcategory', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->integer('status')->nullable();
        });
        Schema::create('category', function ($t) {
            $t->increments('id');
            $t->string('category')->nullable();
        });
        Schema::create('web_business_details', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->integer('selected_category')->nullable();
        });
        Schema::create('field_runners', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->integer('designation')->nullable();
        });
        Schema::create('designations', function ($t) {
            $t->increments('id');
            $t->string('designation')->nullable();
        });

        DB::table('roles')->insert([
            ['id' => 2, 'role_name' => 'Admin', 'modules' => json_encode([])],
            ['id' => 4, 'role_name' => 'Seller', 'modules' => json_encode([])],
            ['id' => 5, 'role_name' => 'Buyer', 'modules' => json_encode([])],
        ]);
        DB::table('category')->insert([
            ['id' => 3, 'category' => 'Basmati'],
            ['id' => 7, 'category' => 'Non Basmati'],
        ]);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
    }

    public function test_admin_can_open_all_users_page(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/administrator/get/all/users')
            ->assertOk()
            ->assertSee('users-table', false)
            ->assertSee('User From', false);
    }

    public function test_all_users_ajax_returns_rows_when_a_user_has_no_matching_role(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();

        User::create([
            'name' => 'Seller User',
            'email' => 'seller@example.com',
            'password' => bcrypt('secret'),
            'role' => 4,
            'mobile' => '8888888888',
            'userType' => 1,
            'user_from' => 'app',
        ]);

        User::create([
            'name' => 'Portal User',
            'email' => 'portal@example.com',
            'password' => bcrypt('secret'),
            'role' => 0,
            'mobile' => '7777777777',
            'userType' => 2,
            'user_from' => 'web',
        ]);

        $ajax = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json, text/javascript, */*; q=0.01',
            ])
            ->get('/administrator/get/all/users?draw=1&columns[0][data]=id&columns[0][name]=id&columns[0][searchable]=true&columns[0][orderable]=true&order[0][column]=0&order[0][dir]=desc&start=0&length=10&search[value]=');

        $ajax->assertOk();
        $ajax->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $ajax->assertJsonMissingPath('error');
        $ajax->assertJsonFragment(['name' => 'Portal User', 'mobile' => '7777777777', 'user_from' => 'Web']);
        $ajax->assertJsonFragment(['name' => 'Seller User', 'role' => 'Seller', 'user_from' => 'App']);
        $this->assertSame(3, $ajax->json('recordsTotal'));
        $this->assertCount(3, $ajax->json('data'));
    }

    public function test_all_users_date_filter_ajax_returns_json(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();

        $ajax = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json, text/javascript, */*; q=0.01',
            ])
            ->get('/administrator/get/total/users/filter?from=2020-01-01&to=2030-01-01&draw=1&columns[0][data]=id&order[0][column]=0&order[0][dir]=desc&start=0&length=10&search[value]=');

        $ajax->assertOk();
        $ajax->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $ajax->assertJsonMissingPath('error');
    }

    public function test_all_users_csv_excel_and_pdf_export_download(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();
        User::create([
            'name' => 'Seller User',
            'email' => 'seller@example.com',
            'password' => bcrypt('secret'),
            'role' => 4,
            'mobile' => '8888888888',
        ]);

        foreach (['csv' => 'csv', 'excel' => 'xlsx', 'pdf' => 'pdf'] as $action => $extension) {
            $this->app->forgetInstance('datatables.request');
            $this->app->forgetInstance('datatables');

            $export = $this->actingAs($admin)
                ->get('/administrator/get/all/users?action='.$action);

            $export->assertOk();
            $this->assertStringContainsString(
                'attachment',
                (string) $export->headers->get('content-disposition')
            );
            $this->assertStringContainsString(
                '.'.$extension,
                (string) $export->headers->get('content-disposition')
            );
        }
    }

    public function test_filtered_users_csv_export_download(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();
        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');

        $export = $this->actingAs($admin)
            ->get('/administrator/get/total/users/filter?from=2020-01-01&to=2030-01-01&action=csv');

        $export->assertOk();
        $this->assertStringContainsString(
            'attachment',
            (string) $export->headers->get('content-disposition')
        );
    }

    public function test_usd_users_page_lists_usd_users_by_id_desc(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();
        $admin->update(['is_usd_active' => 1]);

        $older = User::create(['name' => 'Older USD', 'email' => 'older@example.com', 'role' => 0, 'usd_role' => 4, 'bagCategory' => 3, 'is_usd_active' => 1, 'is_INR_active' => 0, 'companyname' => 'Gulf Rice', 'country' => 'UAE']);
        User::create(['name' => 'Domestic', 'email' => 'domestic@example.com', 'role' => 4, 'usd_role' => 4, 'is_usd_active' => 1, 'is_INR_active' => 1]);
        User::create(['name' => 'INR Only', 'email' => 'inr@example.com', 'role' => 4, 'is_usd_active' => 0, 'is_INR_active' => 1]);
        $newer = User::create(['name' => 'Newer USD', 'email' => 'newer@example.com', 'role' => 5, 'usd_role' => 5, 'is_usd_active' => 1, 'is_INR_active' => null, 'userType' => 2, 'user_from' => 'web']);
        DB::table('web_business_details')->insert([
            'user_id' => $newer->id,
            'selected_category' => 7,
        ]);

        $this->actingAs($admin)
            ->get('/administrator/get/usd/users')
            ->assertOk()
            ->assertSee('usd-users-table', false)
            ->assertSee('usd-users-search', false)
            ->assertSee(route('get.usd.users'), false);

        $columns = [];
        foreach (['id', 'name', 'email', 'mobile', 'companyname', 'country', 'category', 'usd_role', 'user_from', 'expired_on', 'created_at'] as $column) {
            $columns[] = ['data' => $column, 'name' => $column, 'searchable' => 'true', 'orderable' => 'true'];
        }
        $params = [
            'draw' => 1,
            'columns' => $columns,
            'order' => [['column' => 0, 'dir' => 'desc']],
            'start' => 0,
            'length' => 25,
            'search' => ['value' => ''],
        ];
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $ajax = $this->actingAs($admin)->withHeaders($headers)
            ->get('/administrator/get/usd/users?'.http_build_query($params));
        $ajax->assertOk()->assertJsonMissingPath('error');
        $this->assertSame([$newer->id, $older->id], array_map('intval', array_column($ajax->json('data'), 'id')));
        $ajax->assertJsonFragment(['name' => 'Older USD', 'usd_role' => 'Seller (4)', 'category' => 'Basmati (3)', 'companyname' => 'Gulf Rice']);
        $ajax->assertJsonFragment(['name' => 'Newer USD', 'usd_role' => 'Buyer (5)', 'category' => 'Non Basmati (7)', 'user_from' => 'Web']);

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $params['search']['value'] = 'Gulf';
        $search = $this->actingAs($admin)->withHeaders($headers)
            ->get('/administrator/get/usd/users?'.http_build_query($params));
        $search->assertOk()->assertJsonMissingPath('error');
        $this->assertSame([$older->id], array_map('intval', array_column($search->json('data'), 'id')));

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $params['search']['value'] = '';
        $categorySearch = $this->actingAs($admin)->withHeaders($headers)
            ->get('/administrator/get/usd/users?q='.urlencode('Non Basmati').'&'.http_build_query($params));
        $categorySearch->assertOk()->assertJsonMissingPath('error');
        $this->assertSame([$newer->id], array_map('intval', array_column($categorySearch->json('data'), 'id')));

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $roleSearch = $this->actingAs($admin)->withHeaders($headers)
            ->get('/administrator/get/usd/users?q='.urlencode('Seller (4)').'&'.http_build_query($params));
        $roleSearch->assertOk()->assertJsonMissingPath('error');
        $this->assertSame([$older->id], array_map('intval', array_column($roleSearch->json('data'), 'id')));

        $this->flushHeaders();
        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $this->actingAs($admin)
            ->get('/administrator/get/usd/users?q='.urlencode('Seller'))
            ->assertOk()
            ->assertSee('value="Seller"', false);

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');
        $export = $this->flushHeaders()->actingAs($admin)->get('/administrator/get/usd/users?action=csv');
        $export->assertOk();
        $this->assertStringContainsString('USD_Users_', (string) $export->headers->get('content-disposition'));
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
            'mobile' => '9999999999',
            'userType' => 1,
            'user_from' => 'app',
        ]);
    }
}
