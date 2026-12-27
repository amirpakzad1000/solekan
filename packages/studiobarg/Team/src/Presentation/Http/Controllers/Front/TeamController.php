<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Http\Controllers\Front;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Studiobarg\Team\Application\Commands\SubmitTeamInquiryCommand;
use Studiobarg\Team\Application\Handlers\GetActiveTeamMembersHandler;
use Studiobarg\Team\Application\Handlers\GetTeamMemberDetailHandler;
use Studiobarg\Team\Application\Handlers\SubmitTeamInquiryHandler;
use Studiobarg\Team\Application\Queries\GetActiveTeamMembersQuery;
use Studiobarg\Team\Application\Queries\GetTeamMemberDetailQuery;
use Studiobarg\Team\Domain\Ports\TeamAuthorArticlesPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Presentation\Http\Requests\SubmitTeamInquiryRequest;

final class TeamController extends Controller
{
    public function __construct(
        private readonly GetActiveTeamMembersHandler $activeMembersHandler,
        private readonly GetTeamMemberDetailHandler $detailHandler,
        private readonly SubmitTeamInquiryHandler $inquiryHandler,
        private readonly TeamSeoPortInterface $seoPort,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamAuthorArticlesPortInterface $authorArticlesPort,
    ) {}

    public function index(string $locale): View
    {
        $members = $this->activeMembersHandler->handle(new GetActiveTeamMembersQuery(
            locale: $locale,
        ));

        $canonicalUrl = Route::has('team.index')
            ? route('team.index', ['locale' => $locale])
            : url("/{$locale}/team");

        $hreflangUrls = $this->buildArchiveHreflangs();
        $seoHead = $this->seoPort->buildArchiveMeta($locale, $canonicalUrl, $hreflangUrls);

        return view('team::front.index', [
            'members'     => $members,
            'seoHead'     => $seoHead,
            'locale'      => $locale,
            'isRtl'       => $locale === 'fa',
            'hasSeoModule' => class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $member = $this->detailHandler->handle(new GetTeamMemberDetailQuery(
            identifier: $slug,
            locale: $locale,
            bySlug: true,
            onlyActive: true,
        ));

        if ($member === null) {
            abort(404);
        }

        $canonicalUrl = Route::has('team.show')
            ? route('team.show', ['locale' => $locale, 'slug' => $member->slug])
            : url("/{$locale}/team/{$member->slug}");

        $hreflangUrls = $this->buildMemberHreflangs($member->id);
        $seoHead = $this->seoPort->buildMemberMeta($member, $locale, $canonicalUrl, $hreflangUrls);
        $authorArticles = $this->authorArticlesPort->getRecentByAuthor($member->userId, $locale, 3);

        return view('team::front.show', [
            'member'         => $member,
            'seoHead'        => $seoHead,
            'authorArticles' => $authorArticles,
            'locale'         => $locale,
            'isRtl'          => $locale === 'fa',
            'hasSeoModule'   => class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class),
            'canSubmitInquiry' => $this->inquiryHandler->isAvailable(),
        ]);
    }

    public function submitInquiry(SubmitTeamInquiryRequest $request, string $locale, string $slug): RedirectResponse
    {
        $member = $this->detailHandler->handle(new GetTeamMemberDetailQuery(
            identifier: $slug,
            locale: $locale,
            bySlug: true,
            onlyActive: true,
        ));

        if ($member === null) {
            abort(404);
        }

        $clean = $request->sanitized();

        abort_unless($this->inquiryHandler->isAvailable(), 503, __('team::team.details.inquiry_unavailable', [], $locale));

        $submitted = $this->inquiryHandler->handle(new SubmitTeamInquiryCommand(
            teamMemberId: $member->id,
            teamMemberName: $member->name,
            senderName: $clean['name'],
            senderEmail: $clean['email'],
            website: $clean['website'],
            message: $clean['message'],
            locale: $locale,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        ));

        $response = redirect()->route('team.show', ['locale' => $locale, 'slug' => $member->slug]);

        if (! $submitted) {
            return $response
                ->withInput($request->only(['name', 'email', 'website', 'message']))
                ->with('team_inquiry_error', __('team::team.details.inquiry_unavailable', [], $locale));
        }

        return $response->with('team_inquiry_success', __('team::team.details.inquiry_success', [], $locale));
    }

    /**
     * @return array<string, string>
     */
    private function buildArchiveHreflangs(): array
    {
        $urls = [];
        foreach ((array) config('team.locales', ['fa', 'en']) as $loc) {
            $loc = (string) $loc;
            $urls[$loc] = Route::has('team.index')
                ? route('team.index', ['locale' => $loc])
                : url("/{$loc}/team");
        }

        return $urls;
    }

    /**
     * @return array<string, string>
     */
    private function buildMemberHreflangs(string $memberId): array
    {
        $urls = [];
        foreach ((array) config('team.locales', ['fa', 'en']) as $loc) {
            $loc = (string) $loc;
            $locSlug = $this->slugPort->getActiveSlug($memberId, $loc);
            if ($locSlug !== null && $locSlug !== '') {
                $urls[$loc] = Route::has('team.show')
                    ? route('team.show', ['locale' => $loc, 'slug' => $locSlug])
                    : url("/{$loc}/team/{$locSlug}");
            }
        }

        return $urls;
    }
}
