<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages;

use App\Modules\AcademyPages\Banners\AcademySectionBannerTargetProvider;
use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\Sections\AboutUsSection;
use App\Modules\AcademyPages\Sections\AchievementsSection;
use App\Modules\AcademyPages\Sections\ClothingPolicySection;
use App\Modules\AcademyPages\Sections\ContactNumbersSection;
use App\Modules\AcademyPages\Sections\FaqSection;
use App\Modules\AcademyPages\Sections\FirstTeamSection;
use App\Modules\AcademyPages\Sections\GoalkeeperSchoolSection;
use App\Modules\AcademyPages\Sections\HeaderSection;
use App\Modules\AcademyPages\Sections\OurPagesSection;
use App\Modules\AcademyPages\Sections\PartnersSection;
use App\Modules\AcademyPages\Sections\PrivacyPolicySection;
use App\Modules\AcademyPages\Sections\RefundPolicySection;
use App\Modules\AcademyPages\Sections\RegulationsSection;
use App\Modules\AcademyPages\Sections\SponsorsSection;
use App\Modules\AcademyPages\Sections\TermsSection;
use App\Modules\AcademyPages\Sections\TrainingProgramsSection;
use App\Modules\AcademyPages\Sections\VisionMissionSection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AcademyPagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            HeaderSection::class,
            AboutUsSection::class,
            VisionMissionSection::class,
            AchievementsSection::class,
            FirstTeamSection::class,
            TrainingProgramsSection::class,
            GoalkeeperSchoolSection::class,
            SponsorsSection::class,
            PartnersSection::class,
            FaqSection::class,
            ContactNumbersSection::class,
            OurPagesSection::class,
            RegulationsSection::class,
            TermsSection::class,
            ClothingPolicySection::class,
            PrivacyPolicySection::class,
            RefundPolicySection::class,
        ], 'academy.sections');

        $this->app->tag(AcademySectionBannerTargetProvider::class, 'banners.targets');

        $this->app->singleton(SectionRegistry::class, static function (Application $app): SectionRegistry {
            /** @var iterable<AcademySectionDefinition> $definitions */
            $definitions = $app->tagged('academy.sections');

            return new SectionRegistry($definitions);
        });
    }
}
