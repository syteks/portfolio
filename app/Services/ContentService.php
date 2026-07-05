<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactInfo;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Interest;
use App\Models\JourneyStep;
use App\Models\Profile;
use App\Models\ProfilePhoto;
use App\Models\SkillCategory;
use App\Models\Social;
use App\Models\SpokenLanguage;
use Illuminate\Support\Collection;

/**
 * Assembles every content entity into the single document the frontend consumes.
 *
 * The shape mirrors the portfolio's original split: language-neutral `structure`
 * (ids, links, icons, levels — formerly resources/js/data/*.js) and per-locale
 * `messages` (translatable prose — formerly resources/js/locales/*.json), keyed so
 * the existing vue-i18n calls keep working unchanged.
 */
class ContentService
{
    /** @var array<string, Collection|Profile|null> */
    private array $content = [];

    public function payload(): array
    {
        $this->load();

        return [
            'structure' => $this->structure(),
            'messages' => [
                'en' => $this->messages('en'),
                'fr' => $this->messages('fr'),
            ],
        ];
    }

    private function load(): void
    {
        $this->content = [
            'profile' => Profile::first(),
            'photos' => ProfilePhoto::orderBy('position')->get(),
            'languages' => SpokenLanguage::orderBy('position')->get(),
            'interests' => Interest::orderBy('position')->get(),
            'journey' => JourneyStep::orderBy('position')->get(),
            'categories' => SkillCategory::with('skills')->orderBy('position')->get(),
            'experiences' => Experience::with(['roles', 'stacks'])->orderBy('position')->get(),
            'education' => Education::orderBy('position')->get(),
            'socials' => Social::orderBy('position')->get(),
            'contacts' => ContactInfo::orderBy('position')->get(),
        ];
    }

    private function structure(): array
    {
        return [
            'profile' => $this->profileStructure(),
            'skillCategories' => $this->content['categories']->map(fn (SkillCategory $category) => [
                'id' => $category->slug,
                'variable' => $category->variable,
                'accent' => $category->accent,
                'items' => $category->skills->map(fn ($skill) => [
                    'name' => $skill->name,
                    'level' => $skill->level,
                    'icon' => $skill->icon,
                ])->all(),
            ])->all(),
            'experiences' => $this->content['experiences']->map(fn (Experience $experience) => [
                'id' => (string) $experience->id,
                'company' => $experience->company,
                'link' => $experience->link,
                'roles' => $experience->roles->map(fn ($role) => [
                    'date' => [
                        'start' => $role->start_date?->format('Y-m-d'),
                        'end' => $role->end_date?->format('Y-m-d'),
                    ],
                ])->all(),
                'stack' => $experience->stacks->map(fn ($stack) => [
                    'category' => $stack->category,
                    'accent' => $stack->accent,
                    'items' => $stack->items,
                ])->all(),
            ])->all(),
            'education' => $this->content['education']->map(fn (Education $education) => [
                'id' => (string) $education->id,
                'school' => $education->school,
                'link' => $education->link,
            ])->all(),
            'socials' => $this->content['socials']->map(fn (Social $social) => [
                'label' => $social->label,
                'href' => $social->href,
                'icon' => $social->icon,
            ])->all(),
            'contacts' => $this->content['contacts']->map(fn (ContactInfo $contact) => [
                'type' => $contact->type,
                'value' => $contact->value,
                'href' => $contact->href,
                'icon' => $contact->icon,
            ])->all(),
        ];
    }

    private function profileStructure(): array
    {
        $profile = $this->content['profile'];

        return [
            'name' => $profile->name,
            'handle' => $profile->handle,
            'host' => $profile->host,
            'avatar' => $profile->avatar,
            'email' => $profile->email,
            'location' => $profile->location,
            'timezone' => $profile->timezone,
            'experienceSince' => $profile->experience_since,
            'avatars' => $this->content['photos']->map(fn (ProfilePhoto $photo) => $photo->url)->all(),
            'avatarInterval' => $profile->avatar_interval,
            'languages' => $this->content['languages']->map(fn (SpokenLanguage $language) => [
                'key' => $language->key,
                'level' => $language->level,
            ])->all(),
            'interests' => $this->content['interests']->map(fn (Interest $interest) => array_filter([
                'key' => $interest->key,
                'main' => $interest->is_main ?: null,
            ], fn ($value) => $value !== null))->all(),
            'journey' => $this->content['journey']->map(fn (JourneyStep $step) => [
                'icon' => $step->icon,
            ])->all(),
        ];
    }

    private function messages(string $locale): array
    {
        return [
            'hero' => [
                'roles' => $this->content['profile']->getTranslation('roles', $locale),
                'bio' => $this->content['profile']->getTranslation('bio', $locale),
            ],
            'about' => [
                'journey' => $this->content['journey']->map(fn (JourneyStep $step) => [
                    'title' => $step->getTranslation('title', $locale),
                    'era' => $step->getTranslation('era', $locale),
                    'description' => $step->getTranslation('description', $locale),
                    'tags' => $step->getTranslation('tags', $locale),
                ])->all(),
            ],
            'skills' => [
                'categories' => $this->content['categories']
                    ->mapWithKeys(fn (SkillCategory $category) => [
                        $category->slug => $category->getTranslation('label', $locale),
                    ])->all(),
            ],
            'experience' => [
                'companies' => $this->content['experiences']
                    ->mapWithKeys(fn (Experience $experience) => [
                        (string) $experience->id => [
                            'roles' => $experience->roles->map(fn ($role) => [
                                'title' => $role->getTranslation('title', $locale),
                                'description' => $role->getTranslation('description', $locale),
                                'responsibilities' => $role->getTranslation('responsibilities', $locale),
                            ])->all(),
                        ],
                    ])->all(),
            ],
            'education' => [
                'schools' => $this->content['education']
                    ->mapWithKeys(fn (Education $education) => [
                        (string) $education->id => [
                            'credential' => $education->getTranslation('credential', $locale),
                            'period' => $education->getTranslation('period', $locale),
                            'description' => $education->getTranslation('description', $locale),
                        ],
                    ])->all(),
            ],
            'profile' => [
                'languageNames' => $this->content['languages']
                    ->mapWithKeys(fn (SpokenLanguage $language) => [
                        $language->key => $language->getTranslation('label', $locale),
                    ])->all(),
                'interests' => $this->content['interests']
                    ->mapWithKeys(fn (Interest $interest) => [
                        $interest->key => $interest->getTranslation('label', $locale),
                    ])->all(),
                'contacts' => $this->content['contacts']
                    ->mapWithKeys(fn (ContactInfo $contact) => [
                        $contact->type => $contact->getTranslation('label', $locale),
                    ])->all(),
            ],
        ];
    }
}
