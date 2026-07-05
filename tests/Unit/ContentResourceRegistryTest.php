<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Content\ContentResourceRegistry;
use App\Content\Resources\ExperienceResource;
use App\Content\Resources\SkillResource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContentResourceRegistryTest extends TestCase
{
    private ContentResourceRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new ContentResourceRegistry;
    }

    public function test_it_resolves_a_known_slug_to_its_resource(): void
    {
        $this->assertInstanceOf(SkillResource::class, $this->registry->resolve('skills'));
        $this->assertInstanceOf(ExperienceResource::class, $this->registry->resolve('experiences'));
    }

    public function test_it_rejects_an_unknown_slug(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->registry->resolve('not-a-resource');
    }

    public function test_it_lists_categories_before_dependent_skills(): void
    {
        $slugs = array_keys($this->registry->all());
        $this->assertLessThan(
            array_search('skills', $slugs, true),
            array_search('skill-categories', $slugs, true),
            'skill-categories must be restored before skills to satisfy the foreign key.',
        );
    }
}
