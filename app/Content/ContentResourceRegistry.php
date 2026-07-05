<?php

declare(strict_types=1);

namespace App\Content;

use App\Content\Resources\ContactInfoResource;
use App\Content\Resources\EducationResource;
use App\Content\Resources\ExperienceResource;
use App\Content\Resources\InterestResource;
use App\Content\Resources\JourneyStepResource;
use App\Content\Resources\SkillCategoryResource;
use App\Content\Resources\SkillResource;
use App\Content\Resources\SocialResource;
use App\Content\Resources\SpokenLanguageResource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Maps a public URL slug to its content resource. Ordering matters for
 * bootstrap and restore: parents (skill categories) come before dependents
 * (skills).
 */
class ContentResourceRegistry
{
    /** @var array<string, class-string<ContentResource>> */
    private const RESOURCES = [
        'skill-categories' => SkillCategoryResource::class,
        'skills' => SkillResource::class,
        'experiences' => ExperienceResource::class,
        'education' => EducationResource::class,
        'journey-steps' => JourneyStepResource::class,
        'interests' => InterestResource::class,
        'spoken-languages' => SpokenLanguageResource::class,
        'socials' => SocialResource::class,
        'contacts' => ContactInfoResource::class,
    ];

    public function resolve(string $slug): ContentResource
    {
        $resource = self::RESOURCES[$slug] ?? null;

        if ($resource === null) {
            throw new NotFoundHttpException("Unknown content resource [{$slug}].");
        }

        return app($resource);
    }

    /** @return array<string, ContentResource> */
    public function all(): array
    {
        return array_map(fn (string $class) => app($class), self::RESOURCES);
    }
}
