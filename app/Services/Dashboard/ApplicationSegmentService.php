<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Satu query lamaran (dengan opsi dan status) untuk donut, matriks segmentasi, top lokasi,
 * dan kartu "Prioritas vs hasil". "Dapat respon" = pernah dibalas dan bukan ditolak.
 */
final class ApplicationSegmentService
{
    private const NONE = 'Tidak diisi';

    public function __construct(private readonly ApplicationStatsService $stats) {}

    /**
     * @return array{
     *     rows: list<array<string, int|string>>,
     *     priority: list<array{label: string, n: int, resp: int, ghost: int, rej: int}>
     * }
     */
    public function build(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $jobs = $user->jobPostings()
            ->with(['status', 'industry', 'workSystem', 'contract', 'source', 'priority', 'location'])
            ->whereBetween('applied_at', [$from->toDateString(), $to->toDateString()])
            ->orderBy('id')
            ->get();

        $responded = $this->stats->respondedIds($jobs);

        return [
            'rows' => $this->rows($jobs, $responded),
            'priority' => $this->priority($jobs, $responded),
        ];
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array<int, int>  $responded
     * @return list<array<string, int|string>>
     */
    private function rows(Collection $jobs, array $responded): array
    {
        return $jobs->map(fn (JobPosting $job): array => [
            'industry' => $job->industry?->value ?? self::NONE,
            'work_system' => $job->workSystem?->value ?? self::NONE,
            'location' => $job->location?->value ?? self::NONE,
            'contract' => $job->contract?->value ?? self::NONE,
            'source' => $job->source?->value ?? self::NONE,
            'priority' => $job->priority?->value ?? self::NONE,
            'responded' => isset($responded[$job->id]) ? 1 : 0,
        ])->values()->all();
    }

    /**
     * Persentase bulat; "tanpa kabar" menyerap sisa pembulatan supaya totalnya 100.
     *
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array<int, int>  $responded
     * @return list<array{label: string, n: int, resp: int, ghost: int, rej: int}>
     */
    private function priority(Collection $jobs, array $responded): array
    {
        return $jobs
            ->filter(fn (JobPosting $job) => $job->priority !== null)
            ->groupBy('priority_id')
            ->map(function (Collection $group) use ($responded): array {
                $n = $group->count();
                $rejected = $group->filter(fn (JobPosting $job) => $this->isRejected($job))->count();
                $replied = $group->filter(
                    fn (JobPosting $job) => isset($responded[$job->id]) && ! $this->isRejected($job),
                )->count();

                $resp = (int) round($replied / $n * 100);
                $rej = (int) round($rejected / $n * 100);

                return [
                    'label' => (string) $group->first()->priority->value,
                    'n' => $n,
                    'resp' => $resp,
                    'ghost' => max(0, 100 - $resp - $rej),
                    'rej' => $rej,
                    'weight' => (int) $group->first()->priority->weight,
                ];
            })
            ->sortBy('weight')
            ->map(fn (array $row): array => array_diff_key($row, ['weight' => true]))
            ->values()
            ->all();
    }

    private function isRejected(JobPosting $job): bool
    {
        $key = $job->status?->stage_key;
        $key = $key instanceof StageKey ? $key->value : $key;

        return $key === StageKey::Rejected->value;
    }
}
