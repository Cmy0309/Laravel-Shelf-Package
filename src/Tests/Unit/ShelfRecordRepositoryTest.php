<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Repositories\ShelfRecordRepository;

class ShelfRecordRepositoryTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('shelf_user_titles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('title_id');
            $table->string('status');
            $table->timestamps();
        });
    }

    /** Without a Data Access restriction, as with a policy that grants the all scope. */
    public function test_get_shelf_record_list_has_only_the_given_users_records(): void
    {
        DB::table('shelf_user_titles')->insert([
            ['user_id' => 7, 'title_id' => 1, 'status' => 'completed'],
            ['user_id' => 8, 'title_id' => 1, 'status' => 'completed'],
            ['user_id' => 7, 'title_id' => 2, 'status' => 'interested'],
        ]);

        $list = (new ShelfRecordRepository)->getShelfRecordList(7, 1, 10);

        $this->assertSame(2, $list->total());
        $this->assertSame([7, 7], $list->getCollection()->pluck('user_id')->map(fn ($id): int => (int) $id)->all());
    }

    public function test_get_shelf_record_list_filters_cannot_reach_another_users_records(): void
    {
        DB::table('shelf_user_titles')->insert([
            ['user_id' => 7, 'title_id' => 1, 'status' => 'completed'],
            ['user_id' => 8, 'title_id' => 1, 'status' => 'completed'],
        ]);
        $repository = new ShelfRecordRepository;

        $this->assertSame(0, $repository->getShelfRecordList(7, 1, 10, ['user_id' => ['$eq' => 8]])->total());

        $list = $repository->getShelfRecordList(7, 1, 10, ['$or' => [['user_id' => ['$eq' => 8]], ['status' => ['$eq' => 'completed']]]]);
        $this->assertSame([7], $list->getCollection()->pluck('user_id')->map(fn ($id): int => (int) $id)->all());
    }
}
