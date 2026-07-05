<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ContactInfo;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Interest;
use App\Models\JourneyStep;
use App\Models\Profile;
use App\Models\SkillCategory;
use App\Models\Social;
use App\Models\SpokenLanguage;
use Illuminate\Database\Seeder;

/**
 * Imports the portfolio's original hard-coded content (formerly resources/js/data/*.js
 * plus resources/js/locales/{en,fr}.json) into the database, so the dynamic backend
 * launches pre-populated with the exact live portfolio. Every translatable field is
 * seeded with both its English and French value.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProfile();
        $this->seedSpokenLanguages();
        $this->seedInterests();
        $this->seedJourney();
        $this->seedSkills();
        $this->seedExperiences();
        $this->seedEducation();
        $this->seedSocials();
        $this->seedContacts();
    }

    private function seedProfile(): void
    {
        Profile::query()->delete();

        Profile::create([
            'name' => 'Sergiu Grigore Turcanu',
            'handle' => 'sergiu',
            'host' => 'portfolio',
            'avatar' => '/images/PortfolioTest.jpg',
            'email' => 'sergiugrigoreturcanu@gmail.com',
            'location' => 'Montréal, Canada',
            'timezone' => 'UTC−5 (EST)',
            'experience_since' => 2019,
            'bio' => [
                'en' => 'Backend-focused engineer who enjoys the puzzles behind the product: clean architecture, reliable APIs, and systems that scale.',
                'fr' => "Ingénieur orienté backend qui aime les casse-têtes derrière le produit : une architecture propre, des API fiables et des systèmes qui passent à l'échelle.",
            ],
            'roles' => [
                'en' => [
                    'Senior Backend Developer',
                    'API & Microservices Engineer',
                    'Payments & Systems Developer',
                    'Problem Solver',
                ],
                'fr' => [
                    'Développeur Backend Senior',
                    'Ingénieur API & Microservices',
                    'Développeur Paiements & Systèmes',
                    'Résolveur de Problèmes',
                ],
            ],
        ]);
    }

    private function seedSpokenLanguages(): void
    {
        $languages = [
            ['key' => 'english', 'level' => 'Good', 'label' => ['en' => 'English', 'fr' => 'Anglais']],
            ['key' => 'french', 'level' => 'Good', 'label' => ['en' => 'French', 'fr' => 'Français']],
            ['key' => 'romanian', 'level' => 'Good', 'label' => ['en' => 'Romanian', 'fr' => 'Roumain']],
            ['key' => 'russian', 'level' => 'Beginner', 'label' => ['en' => 'Russian', 'fr' => 'Russe']],
            ['key' => 'japanese', 'level' => 'Beginner', 'label' => ['en' => 'Japanese', 'fr' => 'Japonais']],
        ];

        SpokenLanguage::query()->delete();
        foreach ($languages as $position => $language) {
            SpokenLanguage::create([...$language, 'position' => $position]);
        }
    }

    private function seedInterests(): void
    {
        $interests = [
            ['key' => 'coding', 'is_main' => true, 'label' => ['en' => 'Coding', 'fr' => 'Programmation']],
            ['key' => 'badminton', 'is_main' => false, 'label' => ['en' => 'Badminton', 'fr' => 'Badminton']],
            ['key' => 'languages', 'is_main' => false, 'label' => ['en' => 'Learning new languages', 'fr' => 'Apprendre de nouvelles langues']],
            ['key' => 'gaming', 'is_main' => false, 'label' => ['en' => 'Gaming', 'fr' => 'Jeux vidéo']],
            ['key' => 'hardware', 'is_main' => false, 'label' => ['en' => 'Tinkering with hardware', 'fr' => 'Bricolage matériel']],
            ['key' => 'hiking', 'is_main' => false, 'label' => ['en' => 'Hiking', 'fr' => 'Randonnée']],
            ['key' => 'exploring', 'is_main' => false, 'label' => ['en' => 'Exploring', 'fr' => 'Exploration']],
            ['key' => 'documentaries', 'is_main' => false, 'label' => ['en' => 'Documentaries', 'fr' => 'Documentaires']],
        ];

        Interest::query()->delete();
        foreach ($interests as $position => $interest) {
            Interest::create([...$interest, 'position' => $position]);
        }
    }

    private function seedJourney(): void
    {
        $steps = [
            [
                'icon' => 'LightBulb',
                'title' => ['en' => 'The Spark', 'fr' => "L'Étincelle"],
                'era' => ['en' => 'age 16', 'fr' => 'à 16 ans'],
                'description' => [
                    'en' => 'It started at 16 with pure curiosity and an obsession with tutorials — I needed to know how my favourite websites and games were actually built. That itch to look under the hood quickly turned into a lifelong drive to create digital things from scratch.',
                    'fr' => 'Tout a commencé à 16 ans par pure curiosité et une obsession pour les tutoriels — je devais savoir comment mes sites et jeux préférés étaient réellement construits. Cette envie de regarder sous le capot est vite devenue une passion durable : créer des choses numériques de zéro.',
                ],
                'tags' => [
                    'en' => ['curiosity', 'tutorials', 'the web'],
                    'fr' => ['curiosité', 'tutoriels', 'le web'],
                ],
            ],
            [
                'icon' => 'IconAngleBrackets',
                'title' => ['en' => 'Learning the Craft', 'fr' => 'Apprendre le Métier'],
                'era' => ['en' => 'age 18', 'fr' => 'à 18 ans'],
                'description' => [
                    'en' => "By 18 the curiosity had become code. Building my first projects in PHP and C++, I realised the part I loved wasn't the finished screen — it was the puzzle behind it. The logic, the data flow, the architecture. That's where backend development quietly became home.",
                    'fr' => "À 18 ans, la curiosité était devenue du code. En réalisant mes premiers projets en PHP et C++, j'ai compris que ce que j'aimais n'était pas l'écran final — c'était le casse-tête derrière. La logique, le flux de données, l'architecture. C'est là que le développement backend est discrètement devenu mon univers.",
                ],
                'tags' => [
                    'en' => ['PHP', 'C++', 'first projects'],
                    'fr' => ['PHP', 'C++', 'premiers projets'],
                ],
            ],
            [
                'icon' => 'Briefcase',
                'title' => ['en' => 'Professional Growth', 'fr' => 'Croissance Professionnelle'],
                'era' => ['en' => '2019 → today', 'fr' => "2019 → aujourd'hui"],
                'description' => [
                    'en' => 'In the working world my skills grew past syntax into the whole lifecycle — planning, risk, code quality, and shipping reliable systems at scale. PHP is my specialty, but I move comfortably across JS/TS, C#, Go and more, gravitating to payments and high-throughput services.',
                    'fr' => 'Dans le monde professionnel, mes compétences ont dépassé la syntaxe pour embrasser tout le cycle de vie — planification, gestion du risque, qualité du code et livraison de systèmes fiables à grande échelle. PHP est ma spécialité, mais je navigue aisément entre JS/TS, C#, Go et plus, avec un penchant pour les paiements et les services à haut débit.',
                ],
                'tags' => [
                    'en' => ['architecture', 'APIs', 'scale', 'payments'],
                    'fr' => ['architecture', 'API', 'échelle', 'paiements'],
                ],
            ],
            [
                'icon' => 'Layers',
                'title' => ['en' => 'Going Deeper', 'fr' => 'Aller Plus Loin'],
                'era' => ['en' => 'self-taught', 'fr' => 'autodidacte'],
                'description' => [
                    'en' => 'Outside the day job I taught myself the systems side of the craft — containerising apps with Docker, orchestrating them on Kubernetes, and splitting monoliths into clean microservices. I went deep on data too: warehouses for analytics and serious database optimisation to keep queries fast and cheap.',
                    'fr' => "En dehors du travail, j'ai appris en autodidacte le versant systèmes du métier — conteneuriser des applications avec Docker, les orchestrer sur Kubernetes et découper des monolithes en microservices propres. Je me suis aussi plongé dans les données : entrepôts pour l'analytique et optimisation poussée des bases pour garder des requêtes rapides et économiques.",
                ],
                'tags' => [
                    'en' => ['Docker', 'Kubernetes', 'microservices', 'data warehouses', 'DB optimization'],
                    'fr' => ['Docker', 'Kubernetes', 'microservices', 'entrepôts de données', 'optimisation BD'],
                ],
            ],
            [
                'icon' => 'GraduationCap',
                'title' => ['en' => 'Always Learning', 'fr' => 'Toujours Apprendre'],
                'era' => ['en' => 'ongoing', 'fr' => 'en cours'],
                'description' => [
                    'en' => "I'm pursuing a Computer Science degree at Université Laval in parallel with my career — a few courses each semester, after hours. It's not about the title; it's about sharpening the fundamentals and staying curious. The 16-year-old chasing tutorials never really left.",
                    'fr' => "Je poursuis un diplôme en informatique à l'Université Laval en parallèle de ma carrière — quelques cours par session, après le travail. Ce n'est pas une question de titre, mais d'affûter les fondamentaux et de rester curieux. L'ado de 16 ans qui dévorait les tutoriels n'est jamais vraiment parti.",
                ],
                'tags' => [
                    'en' => ['CS degree', 'after-hours', 'fundamentals'],
                    'fr' => ['diplôme info', 'après le travail', 'fondamentaux'],
                ],
            ],
        ];

        JourneyStep::query()->delete();
        foreach ($steps as $position => $step) {
            JourneyStep::create([...$step, 'position' => $position]);
        }
    }

    private function seedSkills(): void
    {
        $categories = [
            [
                'slug' => 'languages',
                'variable' => 'languages',
                'accent' => 'emerald',
                'label' => ['en' => 'Languages', 'fr' => 'Langages'],
                'skills' => [
                    ['name' => 'PHP', 'level' => 100],
                    ['name' => 'JavaScript', 'level' => 80],
                    ['name' => 'TypeScript', 'level' => 80],
                    ['name' => 'C#', 'level' => 60],
                    ['name' => 'Go', 'level' => 60],
                    ['name' => 'C++', 'level' => 50],
                ],
            ],
            [
                'slug' => 'databases',
                'variable' => 'databases',
                'accent' => 'sky',
                'label' => ['en' => 'Databases', 'fr' => 'Bases de données'],
                'skills' => [
                    ['name' => 'MySQL', 'level' => 100],
                    ['name' => 'Firestore', 'level' => 100],
                    ['name' => 'Redis', 'level' => 70],
                    ['name' => 'MS SQL Server', 'level' => 70],
                    ['name' => 'MongoDB', 'level' => 60],
                    ['name' => 'Elasticsearch', 'level' => 75],
                ],
            ],
            [
                'slug' => 'frameworks',
                'variable' => 'frameworks',
                'accent' => 'violet',
                'label' => ['en' => 'Frameworks', 'fr' => 'Frameworks'],
                'skills' => [
                    ['name' => 'Laravel', 'level' => 100],
                    ['name' => 'Vue.js', 'level' => 90],
                    ['name' => 'Laravel Nova', 'level' => 90],
                    ['name' => 'Node-RED', 'level' => 90],
                    ['name' => 'Node.js', 'level' => 80],
                    ['name' => 'Tailwind CSS', 'level' => 70],
                    ['name' => 'Blazor', 'level' => 60],
                    ['name' => 'jQuery', 'level' => 60],
                    ['name' => '.NET', 'level' => 60],
                    ['name' => 'React', 'level' => 50],
                    ['name' => 'WordPress', 'level' => 40],
                    ['name' => 'AngularJS', 'level' => 30],
                    ['name' => 'CodeIgniter', 'level' => 30],
                ],
            ],
            [
                'slug' => 'ai',
                'variable' => 'aiTools',
                'accent' => 'rose',
                'label' => ['en' => 'AI Tools', 'fr' => 'Outils IA'],
                'skills' => [
                    ['name' => 'Claude', 'level' => null],
                    ['name' => 'ChatGPT', 'level' => null],
                    ['name' => 'Gemini', 'level' => null],
                    ['name' => 'Devin AI', 'level' => null],
                ],
            ],
            [
                'slug' => 'tools',
                'variable' => 'tools',
                'accent' => 'amber',
                'label' => ['en' => 'Tools', 'fr' => 'Outils'],
                'skills' => [
                    ['name' => 'PhpStorm', 'level' => 100],
                    ['name' => 'Postman', 'level' => 100],
                    ['name' => 'PHPUnit', 'level' => 100],
                    ['name' => 'Git', 'level' => 100],
                    ['name' => 'BitBucket', 'level' => 90],
                    ['name' => 'GitHub', 'level' => 90],
                    ['name' => 'GitLab', 'level' => 90],
                    ['name' => 'OpsGenie', 'level' => 80],
                    ['name' => 'Pinia', 'level' => 80],
                    ['name' => 'Linux', 'level' => 80],
                    ['name' => 'Jira', 'level' => 80],
                    ['name' => 'Vite', 'level' => 80],
                    ['name' => 'GCP', 'level' => 70],
                    ['name' => 'Docker', 'level' => 70],
                    ['name' => 'VS Code', 'level' => 60],
                    ['name' => 'Confluence', 'level' => 60],
                    ['name' => 'Kubernetes', 'level' => 50],
                ],
            ],
        ];

        SkillCategory::query()->delete();
        foreach ($categories as $categoryPosition => $category) {
            $skills = $category['skills'];
            unset($category['skills']);

            $model = SkillCategory::create([...$category, 'position' => $categoryPosition]);

            foreach ($skills as $skillPosition => $skill) {
                $model->skills()->create([
                    ...$skill,
                    'icon' => $skill['name'],
                    'position' => $skillPosition,
                ]);
            }
        }
    }

    private function seedExperiences(): void
    {
        Experience::query()->delete();

        foreach ($this->experiences() as $position => $experience) {
            $roles = $experience['roles'];
            $stacks = $experience['stacks'];
            unset($experience['roles'], $experience['stacks']);

            $model = Experience::create([...$experience, 'position' => $position]);

            foreach ($roles as $rolePosition => $role) {
                $model->roles()->create([...$role, 'position' => $rolePosition]);
            }

            foreach ($stacks as $stackPosition => $stack) {
                $model->stacks()->create([...$stack, 'position' => $stackPosition]);
            }
        }
    }

    private function experiences(): array
    {
        return [
            [
                'company' => 'Aylo',
                'link' => 'https://aylo.com',
                'roles' => [
                    [
                        'start_date' => '2025-02-01',
                        'end_date' => null,
                        'title' => ['en' => 'Senior Software Developer', 'fr' => 'Développeur Logiciel Senior'],
                        'description' => [
                            'en' => 'Worked in a microservices environment, maintaining multiple services concurrently. New features required careful, coordinated changes across interconnected services, and close collaboration with cross-functional teams to ship reliably.',
                            'fr' => "Travail dans un environnement microservices, en maintenant plusieurs services en parallèle. Les nouvelles fonctionnalités exigeaient des changements soigneux et coordonnés à travers des services interconnectés, ainsi qu'une collaboration étroite avec des équipes pluridisciplinaires pour livrer de façon fiable.",
                        ],
                        'responsibilities' => [
                            'en' => [
                                'Designed and implemented robust APIs and integrated third-party services.',
                                'Managed CI/CD pipelines and upheld code quality through reviews and testing.',
                                'Developed and optimized payment processing features and microservices.',
                                'Integrated third-party payment gateways with security compliance (e.g. PCI-DSS).',
                                'Built core payment infrastructure with a focus on scalability and reliability.',
                                'Monitored and resolved production issues across payment workflows.',
                            ],
                            'fr' => [
                                "Conception et implémentation d'API robustes et intégration de services tiers.",
                                'Gestion des pipelines CI/CD et maintien de la qualité du code par les revues et les tests.',
                                'Développement et optimisation de fonctionnalités de traitement des paiements et de microservices.',
                                'Intégration de passerelles de paiement tierces dans le respect des normes de sécurité (p. ex. PCI-DSS).',
                                "Construction de l'infrastructure de paiement centrale axée sur l'évolutivité et la fiabilité.",
                                'Surveillance et résolution des incidents en production sur les flux de paiement.',
                            ],
                        ],
                    ],
                    [
                        'start_date' => '2023-08-01',
                        'end_date' => '2025-01-01',
                        'title' => ['en' => 'Intermediate Software Developer', 'fr' => 'Développeur Logiciel Intermédiaire'],
                        'description' => [
                            'en' => 'Part of the Payment Services team, building and maintaining high-performance backend services supporting internal platforms and user-facing payment flows.',
                            'fr' => "Membre de l'équipe Services de Paiement, à construire et maintenir des services backend hautes performances soutenant les plateformes internes et les parcours de paiement des utilisateurs.",
                        ],
                        'responsibilities' => ['en' => [], 'fr' => []],
                    ],
                ],
                'stacks' => [
                    ['category' => 'languages', 'accent' => 'emerald', 'items' => ['PHP', 'JavaScript', 'TypeScript', 'Go', 'C#', 'GraphQL']],
                    ['category' => 'databases', 'accent' => 'sky', 'items' => ['Firestore', 'Redis']],
                    ['category' => 'frameworks', 'accent' => 'violet', 'items' => ['Laravel', '.NET', 'React', 'Node-RED', 'Blazor']],
                    ['category' => 'tools', 'accent' => 'amber', 'items' => ['PhpStorm', 'Rider', 'Git', 'GitLab', 'Postman', 'Docker', 'Kubernetes', 'GCP', 'Azure', 'Elasticsearch', 'OpsGenie', 'Jira', 'PHPUnit', 'Linux']],
                ],
            ],
            [
                'company' => 'Tollé',
                'link' => 'https://agencetolle.com',
                'roles' => [
                    [
                        'start_date' => '2020-11-01',
                        'end_date' => '2023-07-01',
                        'title' => ['en' => 'Junior Backend Developer', 'fr' => 'Développeur Backend Junior'],
                        'description' => [
                            'en' => 'Specialized in backend development of ERP platforms, helping clients digitalize and streamline their daily business operations.',
                            'fr' => 'Spécialisé dans le développement backend de plateformes ERP, aidant les clients à numériser et fluidifier leurs opérations quotidiennes.',
                        ],
                        'responsibilities' => [
                            'en' => [
                                'Designed and built custom ERP modules tailored to client needs.',
                                'Automated business processes: inventory, invoicing, and reporting.',
                                'Conducted code reviews and enforced backend development standards.',
                                'Worked closely with clients to gather requirements and provide support.',
                            ],
                            'fr' => [
                                'Conception et réalisation de modules ERP sur mesure adaptés aux besoins des clients.',
                                'Automatisation des processus métier : inventaire, facturation et rapports.',
                                'Réalisation de revues de code et application des standards de développement backend.',
                                'Collaboration étroite avec les clients pour recueillir les besoins et offrir du support.',
                            ],
                        ],
                    ],
                ],
                'stacks' => [
                    ['category' => 'languages', 'accent' => 'emerald', 'items' => ['PHP', 'JavaScript', 'TypeScript', 'HTML', 'CSS']],
                    ['category' => 'databases', 'accent' => 'sky', 'items' => ['MySQL', 'Redis', 'MS SQL Server']],
                    ['category' => 'frameworks', 'accent' => 'violet', 'items' => ['Laravel', 'Vue.js', 'Tailwind CSS', 'WordPress']],
                    ['category' => 'tools', 'accent' => 'amber', 'items' => ['PhpStorm', 'DataGrip', 'Git', 'Postman', 'BitBucket', 'Jira', 'Laravel Nova', 'Vite']],
                ],
            ],
            [
                'company' => 'Spordle',
                'link' => 'https://spordle.com',
                'roles' => [
                    [
                        'start_date' => '2020-07-01',
                        'end_date' => '2020-11-01',
                        'title' => ['en' => 'Junior Web Developer', 'fr' => 'Développeur Web Junior'],
                        'description' => [
                            'en' => "Implemented new features and enhancements for Spordle's suite of web services supporting sports organizations and leagues.",
                            'fr' => 'Implémentation de nouvelles fonctionnalités et améliorations pour la suite de services web de Spordle, au service des organisations et ligues sportives.',
                        ],
                        'responsibilities' => [
                            'en' => [
                                'Developed front-end and back-end features to improve platform functionality.',
                                'Built and maintained RESTful APIs for sports data management.',
                                'Collaborated with UI/UX teams to enhance user experience.',
                                'Resolved bugs and optimized code for performance.',
                            ],
                            'fr' => [
                                'Développement de fonctionnalités front-end et back-end pour enrichir la plateforme.',
                                "Création et maintenance d'API RESTful pour la gestion des données sportives.",
                                "Collaboration avec les équipes UI/UX pour améliorer l'expérience utilisateur.",
                                'Résolution de bogues et optimisation du code pour la performance.',
                            ],
                        ],
                    ],
                    [
                        'start_date' => '2020-01-01',
                        'end_date' => '2020-04-01',
                        'title' => ['en' => 'Web Developer Intern', 'fr' => 'Stagiaire Développeur Web'],
                        'description' => [
                            'en' => 'Developed and maintained internal and external web applications, implemented new features, and optimized code for performance.',
                            'fr' => "Développement et maintenance d'applications web internes et externes, ajout de nouvelles fonctionnalités et optimisation du code pour la performance.",
                        ],
                        'responsibilities' => ['en' => [], 'fr' => []],
                    ],
                ],
                'stacks' => [
                    ['category' => 'languages', 'accent' => 'emerald', 'items' => ['PHP', 'JavaScript', 'HTML', 'CSS']],
                    ['category' => 'databases', 'accent' => 'sky', 'items' => ['MySQL']],
                    ['category' => 'frameworks', 'accent' => 'violet', 'items' => ['CodeIgniter']],
                    ['category' => 'tools', 'accent' => 'amber', 'items' => ['VS Code', 'Postman', 'Git', 'openSUSE', 'Linux', 'Jira']],
                ],
            ],
            [
                'company' => 'Polygon',
                'link' => 'https://polygon.ca/en/',
                'roles' => [
                    [
                        'start_date' => '2019-06-01',
                        'end_date' => '2019-08-01',
                        'title' => ['en' => 'Web Developer Intern', 'fr' => 'Stagiaire Développeur Web'],
                        'description' => [
                            'en' => 'Supported development and maintenance of internal and external web applications, working with senior developers across front-end and back-end tasks while learning modern tooling and best practices.',
                            'fr' => "Appui au développement et à la maintenance d'applications web internes et externes, en travaillant avec des développeurs seniors sur des tâches front-end et back-end tout en apprenant les outils modernes et les bonnes pratiques.",
                        ],
                        'responsibilities' => [
                            'en' => [
                                'Assisted in developing, testing, and debugging responsive web applications.',
                                'Collaborated with the design team to implement UI/UX improvements.',
                                'Participated in code reviews and agile development workflows.',
                            ],
                            'fr' => [
                                "Participation au développement, aux tests et au débogage d'applications web responsives.",
                                "Collaboration avec l'équipe de design pour mettre en œuvre des améliorations UI/UX.",
                                'Participation aux revues de code et aux processus de développement agile.',
                            ],
                        ],
                    ],
                ],
                'stacks' => [
                    ['category' => 'languages', 'accent' => 'emerald', 'items' => ['C#', 'JavaScript', 'HTML', 'CSS']],
                    ['category' => 'databases', 'accent' => 'sky', 'items' => ['MS SQL Server']],
                    ['category' => 'frameworks', 'accent' => 'violet', 'items' => ['AngularJS', '.NET']],
                    ['category' => 'tools', 'accent' => 'amber', 'items' => ['VS Code', 'Git']],
                ],
            ],
        ];
    }

    private function seedEducation(): void
    {
        $schools = [
            [
                'school' => 'Université Laval',
                'link' => 'https://www.ulaval.ca/',
                'credential' => ['en' => "Bachelor's degree, Computer Science", 'fr' => 'Baccalauréat, Informatique'],
                'period' => ['en' => 'Jul 2025 — Jul 2028', 'fr' => 'juil. 2025 — juil. 2028'],
                'description' => [
                    'en' => "Pursuing a part-time Bachelor's — three courses per semester, studied after work — to deepen my computer-science foundations and keep sharpening my skills. It runs entirely on my own time, so it complements my full-time role rather than competing with it.",
                    'fr' => "Baccalauréat à temps partiel — trois cours par session, étudiés après le travail — pour approfondir mes bases en informatique et continuer d'affûter mes compétences. Il se déroule entièrement sur mon temps personnel, en complément de mon emploi à temps plein plutôt qu'en concurrence avec lui.",
                ],
            ],
            [
                'school' => 'Collège Lionel-Groulx',
                'link' => 'https://clg.qc.ca/',
                'credential' => ['en' => 'DEC, Computer Programming/Programmer, General', 'fr' => "DEC, Techniques de l'informatique"],
                'period' => ['en' => '2017 — 2020', 'fr' => '2017 — 2020'],
                'description' => [
                    'en' => 'Built my core engineering foundation: raw coding skills, REST APIs, web CRUD apps and MVC architecture, game development, and server management. Worked across C++, C#, Java, PHP, JavaScript/TypeScript, Oracle, MySQL and SQL Server, plus mobile development — alongside project management in Agile/Scrum (sprints, planning poker).',
                    'fr' => "J'y ai bâti mes fondations d'ingénierie : compétences de programmation, API REST, applications web CRUD et architecture MVC, développement de jeux et gestion de serveurs. J'ai travaillé avec C++, C#, Java, PHP, JavaScript/TypeScript, Oracle, MySQL et SQL Server, en plus du développement mobile — le tout avec de la gestion de projet en Agile/Scrum (sprints, planning poker).",
                ],
            ],
        ];

        Education::query()->delete();
        foreach ($schools as $position => $school) {
            Education::create([...$school, 'position' => $position]);
        }
    }

    private function seedSocials(): void
    {
        $socials = [
            ['label' => 'GitHub', 'href' => 'https://github.com/syteks', 'icon' => 'GitHub'],
            ['label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/in/sergiu-turcanu-169b81190/', 'icon' => 'LinkedIn'],
            ['label' => 'Instagram', 'href' => 'https://www.instagram.com/sergiuthefirst', 'icon' => 'Instagram'],
        ];

        Social::query()->delete();
        foreach ($socials as $position => $social) {
            Social::create([...$social, 'position' => $position]);
        }
    }

    private function seedContacts(): void
    {
        $contacts = [
            [
                'type' => 'email',
                'value' => 'sergiugrigoreturcanu@gmail.com',
                'href' => 'mailto:sergiugrigoreturcanu@gmail.com',
                'icon' => 'Mail',
                'label' => ['en' => 'Email', 'fr' => 'Courriel'],
            ],
        ];

        ContactInfo::query()->delete();
        foreach ($contacts as $position => $contact) {
            ContactInfo::create([...$contact, 'position' => $position]);
        }
    }
}
