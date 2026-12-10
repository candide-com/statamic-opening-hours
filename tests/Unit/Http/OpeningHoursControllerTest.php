<?php

namespace Candide\StatamicOpeningHours\Tests\Unit\Http;

use Candide\StatamicOpeningHours\Http\Controllers\OpeningHoursController;
use Candide\StatamicOpeningHours\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class OpeningHoursControllerTest extends TestCase
{
    protected string $contentPath;

    protected function setUp(): void
    {
        parent::setUp();

        Collection::make('opening-hours')->save();

        Entry::make()
            ->collection('opening-hours')
            ->slug('beezantium')
            ->data([
                'title' => 'Beezantium',
                'booking_link' => 'https://example.com/book',
                'icon' => 'cursive-b-icon.svg',
            ])
            ->save();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->contentPath);

        parent::tearDown();
    }

    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $this->contentPath = __DIR__.'/../../storage/content-'.uniqid();

        $app['config']->set('statamic.stache.stores.collections.directory', $this->contentPath.'/collections');
        $app['config']->set('statamic.stache.stores.entries.directory', $this->contentPath.'/collections');
        $app['config']->set('statamic.stache.watcher', false);
    }

    private function savedSection(): \Statamic\Entries\Entry
    {
        return Entry::query()
            ->where('collection', 'opening-hours')
            ->where('slug', 'beezantium')
            ->first();
    }

    /** @test */
    public function a_field_left_out_of_a_saved_section_is_removed_from_the_entry()
    {
        // Statamic drops cleared fields from replicator rows before saving,
        // so a cleared booking link arrives as a missing key.
        (new OpeningHoursController)->putData([
            'is_closed' => false,
            'sections' => [
                ['slug' => 'beezantium', 'title' => 'Beezantium', 'icon' => 'cursive-b-icon.svg'],
            ],
        ]);

        $this->assertNull($this->savedSection()->get('booking_link'));
        $this->assertSame('cursive-b-icon.svg', $this->savedSection()->get('icon'));
    }

    /** @test */
    public function a_section_field_saved_as_null_is_removed_from_the_entry()
    {
        (new OpeningHoursController)->putData([
            'is_closed' => false,
            'sections' => [
                ['slug' => 'beezantium', 'title' => 'Beezantium', 'booking_link' => null],
            ],
        ]);

        $this->assertFalse($this->savedSection()->data()->has('booking_link'));
    }

    /** @test */
    public function entry_data_outside_the_blueprint_is_kept()
    {
        $entry = $this->savedSection();
        $entry->set('template', 'opening-hours')->save();

        (new OpeningHoursController)->putData([
            'is_closed' => false,
            'sections' => [
                ['slug' => 'beezantium', 'title' => 'Beezantium'],
            ],
        ]);

        $this->assertSame('opening-hours', $this->savedSection()->get('template'));
    }
}
