<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Billing\Database\Seeders\SubscriptionPlanSeeder;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Database\Seeders\PrivatePackageSeeder;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Seeder;

final class PublicSiteDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SubscriptionPlanSeeder::class,
            PrivatePackageSeeder::class,
        ]);

        $branch = Branch::query()->where('is_active', true)->orderBy('sort_order')->first()
            ?? Branch::query()->create([
                'name_ar' => 'فرع مدينة العبور',
                'name_en' => 'Obour City Branch',
                'sort_order' => 1,
                'phone' => '01001234567',
                'is_active' => true,
            ]);

        if (! $branch->phone) {
            $branch->update(['phone' => '01001234567']);
        }

        // 1. Pitches
        $pitches = [
            [
                'name_ar' => 'ملعب النسر الرئيسي',
                'name_en' => 'Main Eagle Pitch',
                'surface' => PitchSurface::ArtificialTurf,
                'size' => PitchFormat::ElevenByEleven,
                'is_owned' => true,
                'has_lighting' => true,
            ],
            [
                'name_ar' => 'ملعب التدريب السباعي',
                'name_en' => 'Training Pitch 7v7',
                'surface' => PitchSurface::ArtificialTurf,
                'size' => PitchFormat::SevenBySeven,
                'is_owned' => true,
                'has_lighting' => true,
            ],
            [
                'name_ar' => 'ملعب البراعم والحراس',
                'name_en' => 'Cubs & Goalkeepers Pitch',
                'surface' => PitchSurface::ArtificialTurf,
                'size' => PitchFormat::FiveByFive,
                'is_owned' => true,
                'has_lighting' => true,
            ],
        ];

        $pitchModels = [];
        foreach ($pitches as $pitchData) {
            $pitchModels[] = Pitch::withoutGlobalScopes()->firstOrCreate(
                ['branch_id' => $branch->id, 'name_ar' => $pitchData['name_ar']],
                $pitchData + ['branch_id' => $branch->id]
            );
        }

        // 2. Coaches
        $coachesData = [
            [
                'name' => 'كابتن كريم المنياوي',
                'phone' => '01001112201',
                'title_ar' => 'المدير الفني للأكاديمية · رخصة CAF A',
                'title_en' => 'Technical Director · CAF A License',
                'trains_goalkeepers' => false,
            ],
            [
                'name' => 'كابتن أحمد صلاح',
                'phone' => '01001112202',
                'title_ar' => 'مدرب الناشئين والتطوير البدني · رخصة CAF B',
                'title_en' => 'Youth & Physical Coach · CAF B License',
                'trains_goalkeepers' => false,
            ],
            [
                'name' => 'كابتن محمود الشناوي',
                'phone' => '01001112203',
                'title_ar' => 'مدرب حراس المرمى · رخصة CAF GK',
                'title_en' => 'Goalkeeper Coach · CAF GK License',
                'trains_goalkeepers' => true,
            ],
            [
                'name' => 'كابتن عمر طارق',
                'phone' => '01001112204',
                'title_ar' => 'مدرب البراعم والمهارات الفردية · رخصة CAF C',
                'title_en' => 'Cubs & Skills Coach · CAF C License',
                'trains_goalkeepers' => false,
            ],
        ];

        $coachModels = [];
        foreach ($coachesData as $coachData) {
            $coachModels[] = Coach::withoutGlobalScopes()->firstOrCreate(
                ['branch_id' => $branch->id, 'phone' => $coachData['phone']],
                $coachData + ['branch_id' => $branch->id, 'is_on_leave' => false]
            );
        }

        // 3. Teams
        $teamsData = [
            [
                'name_ar' => 'فريق البراعم (تحت 8 سنوات)',
                'name_en' => 'Cubs Squad (U8)',
                'age_min' => 5,
                'age_max' => 8,
                'coach_id' => $coachModels[3]->id,
                'default_pitch_id' => $pitchModels[2]->id,
            ],
            [
                'name_ar' => 'فريق الناشئين (9 – 12 سنة)',
                'name_en' => 'Juniors Squad (U12)',
                'age_min' => 9,
                'age_max' => 12,
                'coach_id' => $coachModels[1]->id,
                'default_pitch_id' => $pitchModels[1]->id,
            ],
            [
                'name_ar' => 'فريق الشباب (13 – 15 سنة)',
                'name_en' => 'Youth Squad (U15)',
                'age_min' => 13,
                'age_max' => 15,
                'coach_id' => $coachModels[0]->id,
                'default_pitch_id' => $pitchModels[0]->id,
            ],
            [
                'name_ar' => 'الفريق الأول (16 – 18 سنة)',
                'name_en' => 'First Team (U18)',
                'age_min' => 16,
                'age_max' => 18,
                'coach_id' => $coachModels[0]->id,
                'default_pitch_id' => $pitchModels[0]->id,
            ],
        ];

        $teamModels = [];
        foreach ($teamsData as $teamData) {
            $teamModels[] = Team::withoutGlobalScopes()->firstOrCreate(
                ['branch_id' => $branch->id, 'name_ar' => $teamData['name_ar']],
                $teamData + ['branch_id' => $branch->id]
            );
        }

        // 4. Weekly Training Sessions (so weekly schedule table is 100% real from DB)
        if (TrainingSession::withoutGlobalScopes()->count() === 0) {
            $baseMonday = now()->startOfWeek();
            $slots = [
                [$teamModels[0], [5, 1], '16:30', '18:00'], // Sat & Tue
                [$teamModels[1], [6, 2], '17:00', '18:30'], // Sun & Wed
                [$teamModels[2], [0, 3], '18:30', '20:00'], // Mon & Thu
                [$teamModels[3], [5, 2, 4], '20:00', '21:30'], // Sat, Wed, Fri
            ];
            foreach ($slots as [$team, $dayOffsets, $start, $end]) {
                foreach ($dayOffsets as $offset) {
                    $day = $baseMonday->copy()->addDays($offset);
                    TrainingSession::withoutGlobalScopes()->create([
                        'branch_id' => $branch->id,
                        'team_id' => $team->id,
                        'coach_id' => $team->coach_id,
                        'pitch_id' => $team->default_pitch_id,
                        'type' => SessionType::Team,
                        'starts_at' => $day->copy()->setTimeFromTimeString($start),
                        'ends_at' => $day->copy()->setTimeFromTimeString($end),
                    ]);
                }
            }
        }

        // 5. Payment Accounts
        $adminId = \App\Modules\Access\Models\User::query()->value('id')
            ?? \App\Modules\Access\Models\User::factory()->create()->id;
        $accounts = [
            [
                'type' => PaymentAccountType::Instapay,
                'provider_label' => 'إنستا باي · InstaPay',
                'account_name' => 'Eagles Football Academy',
                'account_identifier' => 'eagles.obour@instapay',
                'instructions_ar' => 'حوّل قيمة الاشتراك عبر إنستا باي وأرسل صورة الإيصال عبر التطبيق.',
                'instructions_en' => 'Transfer via InstaPay and upload your receipt in the app.',
                'sort_order' => 1,
            ],
            [
                'type' => PaymentAccountType::Wallet,
                'provider_label' => 'فودافون كاش · Vodafone Cash',
                'account_name' => 'أكاديمية النسور - العبور',
                'account_identifier' => '01001234567',
                'instructions_ar' => 'الدفع عبر محفظة فودافون كاش مع تأكيد رقم اللاعب.',
                'instructions_en' => 'Pay via Vodafone Cash and include the player ID.',
                'sort_order' => 2,
            ],
            [
                'type' => PaymentAccountType::BankTransfer,
                'provider_label' => 'تحويل بنكي · CIB',
                'account_name' => 'Eagles Sports Academy LLC',
                'account_identifier' => '100048291044',
                'instructions_ar' => 'تحويل بنكي لحساب الأكاديمية الرسمي بالبنك التجاري الدولي.',
                'instructions_en' => 'Bank transfer to the academy official CIB account.',
                'sort_order' => 3,
            ],
        ];
        foreach ($accounts as $acc) {
            PaymentAccount::query()->firstOrCreate(
                ['account_identifier' => $acc['account_identifier']],
                $acc + [
                    'branch_id' => $branch->id,
                    'is_active' => true,
                    'show_in_app' => true,
                    'created_by' => $adminId,
                ]
            );
        }

        // 6. News Posts
        $news = [
            [
                'title_ar' => 'تتويج فريق الناشئين تحت 12 سنة ببطولة منطقة القاهرة الكبرى',
                'title_en' => 'U12 Juniors Crowned Greater Cairo Regional Champions',
                'body_ar' => 'نجح أبطال أكاديمية النسور مواليد 2014 في حصد لقب بطولة القاهرة الكبرى بعد الفوز في المباراة النهائية بثلاثية نظيفة وسط حضور جماهيري مميز من أولياء الأمور.',
                'body_en' => 'Eagles Academy U12 secured the Greater Cairo title with a 3-0 clean sheet victory in the final in front of proud parents and supporters.',
                'category' => NewsCategory::Matches,
                'image_path' => 'img/1.jfif',
                'days_ago' => 2,
            ],
            [
                'title_ar' => 'بدء اختبارات الموسم الجديد لجميع الفئات السنية بفرع العبور',
                'title_en' => 'New Season Trials Open for All Age Groups in Obour City',
                'body_ar' => 'تعلن أكاديمية النسور عن فتح باب الحجز لحصص التقييم والاختبارات المجانية للاعبين من سن 5 وحتى 18 سنة تحت إشراف الجهاز الفني المعتمد.',
                'body_en' => 'Eagles Academy announces open free assessment trials for players aged 5 to 18 under our CAF-certified coaching staff.',
                'category' => NewsCategory::Academy,
                'image_path' => 'img/4.jfif',
                'days_ago' => 5,
            ],
            [
                'title_ar' => 'معسكر الإعداد البدني والمهاري على الملاعب المضاءة ليلاً',
                'title_en' => 'Evening Technical & Physical Preparation Camp Under Floodlights',
                'body_ar' => 'انطلقت فعاليات المعسكر المسائي لتطوير المهارات الفردية وسرعة اتخاذ القرار داخل الملعب بمشاركة فرق الشباب والناشئين.',
                'body_en' => 'Our evening camp kicked off to sharpen first-touch control, tactical awareness, and decision-making speed.',
                'category' => NewsCategory::Training,
                'image_path' => 'img/3.jfif',
                'days_ago' => 9,
            ],
            [
                'title_ar' => 'رحلة ترفيهية وتدريبية لفرق البراعم بالعين السخنة',
                'title_en' => 'Cubs Squad Training & Recreational Trip to Ain Sokhna',
                'body_ar' => 'يوم رياضي متكامل يجمع بين المباريات الودية وبناء روح الفريق للاعبينا الصغار.',
                'body_en' => 'A full sports day combining friendly matches and team-building activities for our young eagles.',
                'category' => NewsCategory::Trips,
                'image_path' => 'img/2.jfif',
                'days_ago' => 14,
            ],
        ];
        foreach ($news as $item) {
            NewsPost::query()->firstOrCreate(
                ['title_ar' => $item['title_ar']],
                [
                    'title_ar' => $item['title_ar'],
                    'title_en' => $item['title_en'],
                    'body_ar' => $item['body_ar'],
                    'body_en' => $item['body_en'],
                    'category' => $item['category'],
                    'image_path' => $item['image_path'],
                    'status' => NewsStatus::Published,
                    'published_at' => now()->subDays($item['days_ago']),
                    'branch_id' => $branch->id,
                    'author_id' => $adminId,
                ]
            );
        }

        // 7. Sample Players so active player count is real
        if (Player::withoutGlobalScopes()->count() === 0) {
            $guardian = Guardian::query()->firstOrCreate(
                ['phone' => '01099887766'],
                [
                    'name' => 'أحمد عبد الرحمن',
                    'password' => 'password123',
                    'must_change_password' => false,
                ]
            );
            $names = ['يوسف أحمد', 'آدم محمود', 'عمر خالد', 'زياد كريم', 'حمزة طارق', 'مالك وليد', 'سيف الدين', 'أنس محمد'];
            foreach ($names as $idx => $name) {
                $team = $teamModels[$idx % count($teamModels)];
                Player::withoutGlobalScopes()->create([
                    'branch_id' => $branch->id,
                    'guardian_id' => $guardian->id,
                    'team_id' => $team->id,
                    'name' => $name,
                    'birth_date' => now()->subYears($team->age_min + 1)->toDateString(),
                    'status' => PlayerStatus::Active,
                    'registered_via' => RegistrationSource::Manual,
                ]);
            }
        }

        // 8. Academy Sections & Items (editable from Dashboard -> Academy Pages)
        $this->seedSection('header', [
            'title_ar' => 'كن أنت النسر القادم',
            'title_en' => 'Be The Next Eagle',
            'description_ar' => 'ابدأ رحلة لاعبك من العبور للملاعب الكبيرة، مع تدريب احترافي ومتابعة رقمية شاملة لولي الأمر وبيئة تربوية ورياضية آمنة.',
            'description_en' => 'Start your player’s journey from Obour City to the big pitch, with pro coaching, full parent app tracking, and a safe athletic environment.',
            'body_ar' => 'منذ 2016 · مدينة العبور',
            'body_en' => 'Since 2016 · Obour City',
        ], [
            ['title_ar' => 'تأسست 2016', 'title_en' => 'Est. 2016', 'subtitle_ar' => 'خبرة تربوية وفنية', 'subtitle_en' => 'Coaching Excellence'],
            ['title_ar' => 'مدربون معتمدون', 'title_en' => 'CAF Certified', 'subtitle_ar' => 'رخصة الاتحاد الأفريقي', 'subtitle_en' => 'Licensed Staff'],
            ['title_ar' => 'تطبيق لولي الأمر', 'title_en' => 'Parent App', 'subtitle_ar' => 'حضور وتقييمات لحظية', 'subtitle_en' => 'Live Tracking'],
            ['title_ar' => 'ملاعب مضاءة', 'title_en' => 'Floodlit Pitches', 'subtitle_ar' => 'نجيل صناعي معتمد', 'subtitle_en' => 'Pro Artificial Turf'],
        ]);

        $this->seedSection('about_us', [
            'title_ar' => 'نبني لاعباً متكاملاً داخل وخارج الملعب',
            'title_en' => 'Building Complete Players On & Off The Pitch',
            'description_ar' => 'تأسست أكاديمية النسور في مدينة العبور عام 2016 برؤية واضحة: صناعة جيل من اللاعبين يجمع بين المهارة الكروية والانضباط الأخلاقي والتفوق الدراسي.',
            'description_en' => 'Founded in Obour City in 2016, Eagles Academy develops young footballers who combine technical skill, tactical intelligence, and strong character.',
            'body_ar' => 'نعتمد منهجية تدريب أوروبية متدرجة تبدأ من أساسيات الحركة والتحكم بالكرة للبراعم وصولاً إلى التكتيك الجماعي والمنافسات الرسمية للناشئين والشباب.',
            'body_en' => 'Our progressive curriculum takes players from motor fundamentals and ball mastery in Cubs up to competitive tactical play in Youth squads.',
        ], [
            ['title_ar' => 'منهجية تدريب متدرجة حسب المرحلة العمرية', 'title_en' => 'Age-specific progressive coaching methodology'],
            ['title_ar' => 'تقييم فني وبدني شهري لكل لاعب عبر التطبيق', 'title_en' => 'Monthly technical & physical reports in the parent app'],
            ['title_ar' => 'مشاركة مستمرة في الدوريات والبطولات الرسمية', 'title_en' => 'Regular participation in official leagues & tournaments'],
            ['title_ar' => 'أولوية قصوى للسلامة والرعاية الطبية داخل الملعب', 'title_en' => 'Top priority on pitch safety and medical supervision'],
        ]);

        $this->seedSection('vision_mission', [
            'title_ar' => 'رؤيتنا ورسالتنا وقيمنا',
            'title_en' => 'Our Vision, Mission & Values',
            'description_ar' => 'أن نكون الأكاديمية الرائدة في شرق القاهرة لتأهيل النشء كروياً وتربوياً بأعلى المعايير الاحترافية.',
            'description_en' => 'To be East Cairo’s leading academy developing complete youth footballers to professional standards.',
            'body_ar' => 'تقديم تدريب ممتع ومنضبط يصنع الثقة بالنفس ويكتشف المواهب ويؤهلها لأندية القمة.',
            'body_en' => 'Delivering structured, inspiring training that builds confidence and prepares talent for top clubs.',
        ], [
            ['title_ar' => 'الالتزام والانضباط', 'title_en' => 'Discipline', 'subtitle_ar' => 'احترام المواعيد والروح الرياضية قبل أي نتيجة.', 'subtitle_en' => 'Punctuality and sportsmanship above all.'],
            ['title_ar' => 'العمل الجماعي', 'title_en' => 'Teamwork', 'subtitle_ar' => 'النجاح داخل الملعب يبدأ من التعاون والثقة بين الزملاء.', 'subtitle_en' => 'Success on the pitch starts with mutual trust.'],
            ['title_ar' => 'التطوير المستمر', 'title_en' => 'Growth', 'subtitle_ar' => 'قياسات دورية للأداء البدني والمهاري لكل لاعب.', 'subtitle_en' => 'Continuous tracking of technical & physical progress.'],
            ['title_ar' => 'الشغف والمتعة', 'title_en' => 'Passion', 'subtitle_ar' => 'حب كرة القدم هو الوقود الحقيقي للاستمرار والإبداع.', 'subtitle_en' => 'Love of the game fuels creativity and resilience.'],
        ]);

        $this->seedSection('achievements', [
            'title_ar' => 'بطولات بيحققها لاعيبتنا',
            'title_en' => 'Championships Won by Our Eagles',
            'description_ar' => 'ألقاب ومراكز متقدمة في البطولات الرسمية والودية على مستوى القاهرة الكبرى.',
            'description_en' => 'Trophies and podium finishes across Greater Cairo official and invitational tournaments.',
        ], [
            ['title_ar' => 'بطل دوري القاهرة للناشئين U12', 'title_en' => 'Cairo U12 League Champions', 'subtitle_ar' => 'المركز الأول · 2026', 'subtitle_en' => '1st Place · 2026', 'data' => ['medal' => 'gold', 'year' => '2026']],
            ['title_ar' => 'كأس العبور الرمضاني للشباب U15', 'title_en' => 'Obour U15 Cup Winners', 'subtitle_ar' => 'المركز الأول · 2025', 'subtitle_en' => '1st Place · 2025', 'data' => ['medal' => 'gold', 'year' => '2025']],
            ['title_ar' => 'وصيف بطولة شرق القاهرة للبراعم', 'title_en' => 'East Cairo Cubs Runners-Up', 'subtitle_ar' => 'المركز الثاني · 2025', 'subtitle_en' => '2nd Place · 2025', 'data' => ['medal' => 'silver', 'year' => '2025']],
            ['title_ar' => 'أفضل أكاديمية تنظيمياً · مهرجان الصيف', 'title_en' => 'Best Organized Academy Award', 'subtitle_ar' => 'شهادة تقدير · 2025', 'subtitle_en' => 'Honor Award · 2025', 'data' => ['medal' => 'bronze', 'year' => '2025']],
        ]);

        $this->seedSection('goalkeeper_school', [
            'title_ar' => 'مدرسة حراس المرمى المتخصصة',
            'title_en' => 'Specialized Goalkeeper School',
            'description_ar' => 'برنامج فني متخصص لتدريب حراس المرمى على رد الفعل، التمركز، اللعب بالقدم، والخروج للعرضيات تحت إشراف مدرب حراس معتمد.',
            'description_en' => 'Dedicated goalkeeper training covering reflexes, positioning, distribution, and aerial command under a certified GK coach.',
            'body_ar' => 'جلستان أسبوعياً بتدريبات فردية وجماعية مخصصة لحراس كل المراحل السنية.',
            'body_en' => 'Two specialized sessions per week tailored to goalkeepers across all age groups.',
        ], []);

        $this->seedSection('sponsors', [
            'title_ar' => 'الرعاة الرسميون',
            'title_en' => 'Official Sponsors',
        ], [
            ['title_ar' => 'أفق سبورتس', 'title_en' => 'Ofoq Sports', 'subtitle_ar' => 'التجهيزات الرياضية', 'subtitle_en' => 'Sports Gear'],
            ['title_ar' => 'العبور ميديكال كير', 'title_en' => 'Obour Medical Care', 'subtitle_ar' => 'الرعاية الطبية', 'subtitle_en' => 'Medical Partner'],
            ['title_ar' => 'إيجيبت نيوترشن', 'title_en' => 'Egypt Nutrition', 'subtitle_ar' => 'التغذية الرياضية', 'subtitle_en' => 'Sports Nutrition'],
            ['title_ar' => 'نادي العبور الرياضي', 'title_en' => 'Obour Sporting Club', 'subtitle_ar' => 'شريك الملاعب', 'subtitle_en' => 'Facility Partner'],
        ]);

        $this->seedSection('contact_numbers', [
            'title_ar' => 'زورنا في مدينة العبور',
            'title_en' => 'Visit Us in Obour City',
        ], [
            ['title_ar' => 'الهاتف الرئيسي', 'title_en' => 'Main Phone', 'data' => ['type' => 'phone', 'value' => '01001234567']],
            ['title_ar' => 'واتساب التسجيل', 'title_en' => 'Registration WhatsApp', 'data' => ['type' => 'whatsapp', 'value' => '+201001234567']],
            ['title_ar' => 'البريد الإلكتروني', 'title_en' => 'Email', 'data' => ['type' => 'email', 'value' => 'info@eaglesacademy.eg']],
            ['title_ar' => 'العنوان', 'title_en' => 'Address', 'data' => ['type' => 'address', 'value' => 'مدينة العبور، الحي التاسع، طريق مصر الإسماعيلية الصحراوي']],
            ['title_ar' => 'ساعات العمل', 'title_en' => 'Working Hours', 'data' => ['type' => 'hours', 'value' => 'يومياً من 3:00 عصراً حتى 10:30 مساءً']],
        ]);

        $this->seedSection('faq', [
            'title_ar' => 'الأسئلة الشائعة',
            'title_en' => 'Frequently Asked Questions',
        ], [
            [
                'title_ar' => 'هل يوجد حصة تجريبية قبل الاشتراك؟',
                'title_en' => 'Is there a trial session before subscribing?',
                'subtitle_ar' => 'نعم، نوفر حصة تقييم وتجربة مجانية للاعب لتحديد المستوى والفريق المناسب قبل إتمام الاشتراك.',
                'subtitle_en' => 'Yes, we offer a free assessment trial session to place your child in the right squad before subscribing.',
            ],
            [
                'title_ar' => 'ما هي الأوراق المطلوبة عند التقديم؟',
                'title_en' => 'What documents are required to join?',
                'subtitle_ar' => 'صورة شهادة ميلاد اللاعب، صورة شخصية حديثة، وشهادة لياقة طبية يمكن رفعها مباشرة عبر تطبيق ولي الأمر.',
                'subtitle_en' => 'Player birth certificate copy, recent photo, and a medical fitness certificate uploadable via the parent app.',
            ],
            [
                'title_ar' => 'هل يوجد خصم للأشقاء؟',
                'title_en' => 'Do you offer sibling discounts?',
                'subtitle_ar' => 'نعم، تطبق الأكاديمية خصماً تلقائياً للأشقاء المسجلين في نفس الوقت وفق سياسة الاشتراكات المعتمدة.',
                'subtitle_en' => 'Yes, automatic sibling discounts apply when two or more siblings are enrolled together.',
            ],
            [
                'title_ar' => 'كيف يتابع ولي الأمر حضور وتقييم ابنه؟',
                'title_en' => 'How do parents track attendance and progress?',
                'subtitle_ar' => 'من خلال تطبيق أكاديمية النسور يحصل ولي الأمر على إشعار فوري بالحضور وتقرير فني وبدني دوري.',
                'subtitle_en' => 'Through the Eagles Academy app, parents receive instant attendance alerts and periodic technical reports.',
            ],
        ]);

        // 9. Legal & Policy Sections
        $this->seedSection('regulations', [
            'title_ar' => 'لوائح الأكاديمية',
            'title_en' => 'Academy Regulations',
            'description_ar' => 'القواعد المنظمة للحضور والانضباط وسلامة اللاعبين داخل ملاعب أكاديمية النسور.',
            'description_en' => 'Rules governing attendance, discipline, and player safety at Eagles Academy.',
            'body_ar' => 'تلتزم إدارة الأكاديمية واللاعبون وأولياء الأمور باللوائح المنظمة للعملية التدريبية لضمان بيئة آمنة واحترافية للجميع.',
            'body_en' => 'Management, players, and parents commit to academy regulations to maintain a safe and professional training environment.',
        ], [
            ['title_ar' => 'الحضور قبل التمرين بـ 15 دقيقة', 'title_en' => 'Arrive 15 Minutes Early', 'subtitle_ar' => 'يرجى التواجد قبل موعد الحصة لتجهيز اللاعب وبدء الإحماء مع الفريق.', 'subtitle_en' => 'Players should arrive 15 minutes before kickoff for warm-up.'],
            ['title_ar' => 'الالتزام بالروح الرياضية', 'title_en' => 'Sportsmanship & Respect', 'subtitle_ar' => 'احترام المدربين والزملاء والحكام شرط أساسي للاستمرار في الأكاديمية.', 'subtitle_en' => 'Respect for coaches, teammates, and referees is mandatory.'],
        ]);

        $this->seedSection('terms', [
            'title_ar' => 'الشروط والأحكام',
            'title_en' => 'Terms & Conditions',
            'description_ar' => 'الشروط والأحكام الخاصة بالتسجيل والاشتراكات واستخدام خدمات الأكاديمية والتطبيق.',
            'description_en' => 'Terms and conditions for registration, subscriptions, and using academy services.',
            'body_ar' => 'بتسجيل اللاعب في أكاديمية النسور يقر ولي الأمر بالموافقة على الشروط المنظمة للاشتراك الشهري والربع سنوي وحجوزات التدريب الخاص.',
            'body_en' => 'By registering a player, the guardian agrees to the terms governing monthly/quarterly subscriptions and private training bookings.',
        ], [
            ['title_ar' => 'الشهادة الطبية اللياقة', 'title_en' => 'Medical Fitness Certificate', 'subtitle_ar' => 'يلتزم ولي الأمر بتقديم شهادة لياقة طبية سارية لممارسة كرة القدم.', 'subtitle_en' => 'A valid medical fitness certificate is required for participation.'],
            ['title_ar' => 'تجديد الاشتراك الشهري', 'title_en' => 'Subscription Renewal', 'subtitle_ar' => 'يُجدد الاشتراك قبل انتهاء المدة لضمان استمرار إدراج اللاعب في قوائم الفرق.', 'subtitle_en' => 'Subscriptions renew prior to expiry to maintain squad placement.'],
        ]);

        $this->seedSection('clothing_policy', [
            'title_ar' => 'سياسة الملابس الرياضية',
            'title_en' => 'Sports Clothing Policy',
            'description_ar' => 'الضوابط الخاصة بالزي الرسمي للأكاديمية وأحذية اللعب وواقيات الساق.',
            'description_en' => 'Guidelines for official academy kit, turf footwear, and shin guards.',
            'body_ar' => 'الالتزام بالزي الرسمي ووسائل الحماية يقلل من الإصابات ويعزز الهوية الجماعية للفريق.',
            'body_en' => 'Wearing official kit and protective gear reduces injury risk and strengthens team identity.',
        ], [
            ['title_ar' => 'ارتداء الطقم الرسمي وواقي الساق', 'title_en' => 'Official Kit & Shin Guards', 'subtitle_ar' => 'يُمنع دخول الملعب بدون واقي الساق (الشين جارد) وحذاء النجيل الصناعي المناسب.', 'subtitle_en' => 'Shin guards and turf-appropriate boots are mandatory on the pitch.'],
        ]);

        $this->seedSection('privacy_policy', [
            'title_ar' => 'سياسة الخصوصية',
            'title_en' => 'Privacy Policy',
            'description_ar' => 'كيف نحمي بيانات اللاعبين وأولياء الأمور والصور والتقارير الطبية داخل النظام والتطبيق.',
            'description_en' => 'How we protect player and guardian data, photos, and medical records.',
            'body_ar' => 'تتعهد أكاديمية النسور بالحفاظ على سرية كافة البيانات الشخصية لولي الأمر واللاعب وعدم مشاركتها مع أي طرف ثالث إلا بموافقة كتابية أو لمقتضيات القيد الرسمي.',
            'body_en' => 'Eagles Academy protects all personal, contact, and medical data of players and guardians and never shares it with third parties without consent.',
        ], [
            ['title_ar' => 'حماية البيانات الشخصية', 'title_en' => 'Personal Data Protection', 'subtitle_ar' => 'تُستخدم بيانات التواصل فقط لإدارة التدريبات والإشعارات الرسمية عبر التطبيق.', 'subtitle_en' => 'Contact details are used solely for training operations and official notifications.'],
            ['title_ar' => 'الخصوصية الإعلامية', 'title_en' => 'Media & Photography', 'subtitle_ar' => 'يمكن لولي الأمر طلب عدم نشر صور اللاعب على المنصات العامة في أي وقت.', 'subtitle_en' => 'Guardians may opt out of public media photography at any time.'],
        ]);

        $this->seedSection('refund_policy', [
            'title_ar' => 'سياسة الاسترداد والإلغاء',
            'title_en' => 'Refund & Cancellation Policy',
            'description_ar' => 'ضوابط تجميد الاشتراك أو استرداد الرسوم وإلغاء حصص التدريب الخاص.',
            'description_en' => 'Rules for subscription freezing, fee refunds, and private session cancellations.',
            'body_ar' => 'نوفر مرونة واضحة لأولياء الأمور في حالات التجميد الطبي أو السفر وفق الضوابط المعتمدة.',
            'body_en' => 'We provide clear flexibility for medical freezes or travel according to approved academy policy.',
        ], [
            ['title_ar' => 'تجميد الاشتراك', 'title_en' => 'Subscription Freeze', 'subtitle_ar' => 'يُسمح بتجميد الاشتراك في حالات الإصابات أو السفر بعد إخطار الإدارة مسبقاً.', 'subtitle_en' => 'Subscriptions may be frozen for documented medical or travel reasons.'],
            ['title_ar' => 'إلغاء الحصص الخاصة', 'title_en' => 'Private Session Cancellation', 'subtitle_ar' => 'يجب إلغاء أو تعديل موعد الحصة الخاصة قبلها بـ 24 ساعة على الأقل.', 'subtitle_en' => 'Private sessions must be cancelled or rescheduled at least 24 hours in advance.'],
        ]);
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  list<array<string, mixed>>  $items
     */
    private function seedSection(string $key, array $attributes, array $items): void
    {
        $section = AcademySection::query()->firstOrCreate(
            ['key' => $key],
            $attributes + ['is_visible' => true]
        );

        $section->update($attributes + ['is_visible' => true]);

        if ($section->items()->count() === 0 && $items !== []) {
            foreach ($items as $idx => $itemData) {
                AcademyItem::query()->create([
                    'section_id' => $section->id,
                    'sort_order' => $idx + 1,
                    'title_ar' => $itemData['title_ar'] ?? null,
                    'title_en' => $itemData['title_en'] ?? null,
                    'subtitle_ar' => $itemData['subtitle_ar'] ?? null,
                    'subtitle_en' => $itemData['subtitle_en'] ?? null,
                    'image_path' => $itemData['image_path'] ?? null,
                    'data' => $itemData['data'] ?? null,
                ]);
            }
        }
    }
}
