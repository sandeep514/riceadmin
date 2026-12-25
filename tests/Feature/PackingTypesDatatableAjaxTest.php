<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PackingTypesDatatableAjaxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('packing_types');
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
            $t->string('mobile')->nullable();
            $t->integer('userType')->default(1);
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
        Schema::create('packing_types', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        DB::table('roles')->insert([
            ['id' => 2, 'role_name' => 'Admin', 'modules' => json_encode([])],
        ]);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
    }

    public function test_packing_types_page_renders_server_side_table(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/administrator/packing-types')
            ->assertOk()
            ->assertSee('packingtypes-table', false);
    }

    public function test_packing_types_ajax_returns_json_when_created_at_is_null(): void
    {
        config(['app.debug' => false]);

        $admin = $this->makeAdmin();
        DB::table('packing_types')->insert([
            'name' => 'Loose Pack',
            'created_at' => null,
            'updated_at' => null,
        ]);
        DB::table('packing_types')->insert([
            'name' => 'Jute Bag',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ajax = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json, text/javascript, */*; q=0.01',
            ])
            ->get('/administrator/packing-types?draw=1&columns[0][data]=id&columns[0][name]=id&columns[0][searchable]=true&columns[0][orderable]=true&order[0][column]=0&order[0][dir]=desc&start=0&length=10&search[value]=');

        $ajax->assertOk();
        $ajax->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $ajax->assertJsonMissingPath('error');
        $ajax->assertJsonFragment(['name' => 'Loose Pack']);
        $ajax->assertJsonFragment(['name' => 'Jute Bag']);
        $this->assertSame(2, $ajax->json('recordsTotal'));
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
        ]);
    }
}
